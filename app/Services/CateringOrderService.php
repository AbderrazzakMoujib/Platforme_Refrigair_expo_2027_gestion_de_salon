<?php

namespace App\Services;

use App\Enums\CateringOrderStatus;
use App\Models\CateringOrder;
use App\Models\CateringOrderEvent;
use App\Models\CateringOrderItem;
use App\Models\CateringProduct;
use App\Models\CateringSetting;
use App\Models\Exhibitor;
use App\Models\User;
use App\Notifications\CateringOrderRegisteredNotification;
use App\Support\ExhibitorPricing;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Collection;

class CateringOrderService
{
    /** Validate the fixed salon dates and configured advance deadline in Casablanca. */
    public function assertConsumptionDateAllowed(string $date, ?CarbonImmutable $now = null): void
    {
        $timezone = 'Africa/Casablanca';
        $now = ($now ?? CarbonImmutable::now($timezone))->setTimezone($timezone);
        $consumptionDate = CarbonImmutable::parse($date, $timezone)->startOfDay();
        $settings = CateringSetting::current();
        $firstSalonDay = CarbonImmutable::parse($settings->salon_starts_on->format('Y-m-d'), $timezone)->startOfDay();
        $lastSalonDay = CarbonImmutable::parse($settings->salon_ends_on->format('Y-m-d'), $timezone)->startOfDay();

        if ($consumptionDate->lt($firstSalonDay) || $consumptionDate->gt($lastSalonDay)) {
            throw ValidationException::withMessages(['consumption_date' => 'La date doit correspondre à un jour du salon, du '.$firstSalonDay->format('d/m/Y').' au '.$lastSalonDay->format('d/m/Y').'.']);
        }

        $deadlineDate = $consumptionDate->subDays($settings->minimum_lead_days);

        if ($now->startOfDay()->gt($deadlineDate)) {
            throw ValidationException::withMessages(['consumption_date' => 'Le délai minimum de précommande est dépassé pour cette date.']);
        }

        if ($now->startOfDay()->equalTo($deadlineDate) && $settings->cutoff_time !== null) {
            [$hour, $minute] = array_map('intval', explode(':', substr($settings->cutoff_time, 0, 5)));
            $cutoff = $deadlineDate->setTime($hour, $minute);

            if ($now->gt($cutoff)) {
                throw ValidationException::withMessages(['consumption_date' => 'L’heure limite de précommande est dépassée.']);
            }
        }
    }

    /**
     * Create an exhibitor preorder from catalog IDs and quantities only.
     * No price or currency supplied by the browser is read.
     *
     * @param array<string, mixed> $payload
     */
    public function createOrder(User $user, array $payload, ?CarbonImmutable $now = null): CateringOrder
    {
        $data = Validator::make($payload, [
            'consumption_date' => ['required', 'date_format:Y-m-d'],
            'idempotency_key' => ['nullable', 'uuid'],
            'pickup_name' => ['required', 'string', 'max:191'],
            'pickup_phone' => ['required', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.options' => ['nullable', 'array', 'max:20'],
            'items.*.options.*' => ['nullable', 'string', 'max:191'],
        ])->validate();

        $this->assertConsumptionDateAllowed($data['consumption_date'], $now);

        $quantitiesByProduct = collect($data['items'])
            ->groupBy(fn (array $item): int => (int) $item['product_id'])
            ->map(fn ($items): int => $items->sum(fn (array $item): int => (int) $item['quantity']));

        if ($quantitiesByProduct->contains(fn (int $quantity): bool => $quantity > 1000)) {
            throw ValidationException::withMessages([
                'items' => 'La quantité totale d’une même formule ne peut pas dépasser 1 000 unités par précommande.',
            ]);
        }

        return DB::transaction(function () use ($user, $data): CateringOrder {
            abort_unless($user->is_active && $user->role?->value === 'exposant', 403);
            $exhibitor = Exhibitor::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $currency = ExhibitorPricing::currency($exhibitor);
            $productIds = collect($data['items'])->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
            $products = CateringProduct::query()->orderable()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages(['items' => 'Une formule est inactive ou indisponible. Actualisez le catalogue puis réessayez.']);
            }

            $pricedItems = [];
            $totalCents = 0;
            foreach ($data['items'] as $submitted) {
                $product = $products->get((int) $submitted['product_id']);
                $tariff = ExhibitorPricing::catering($exhibitor, $product);
                if ($tariff['currency'] !== $currency) {
                    throw new \LogicException('La devise du tarif Catering ne correspond pas au pays de l’Exposant.');
                }
                $quantity = (int) $submitted['quantity'];
                $options = $submitted['options'] ?? [];
                $choiceGroups = $product->compositionChoiceGroups();
                $choiceOptions = $product->compositionChoiceOptions();
                if (collect($choiceOptions)->contains(fn (array $allowed): bool => $allowed === [])) {
                    throw ValidationException::withMessages([
                        'items' => 'Les choix de composition de cette formule ne sont pas encore entièrement configurés depuis le menu de vente.',
                    ]);
                }

                $optionKeys = array_keys($options);
                $hasInvalidChoice = collect($options)->contains(
                    fn ($value, $key): bool => ! isset($choiceOptions[$key]) || ! in_array($value, $choiceOptions[$key], true)
                );
                if (array_diff($optionKeys, array_keys($choiceGroups)) !== []
                    || ($choiceGroups !== [] && array_diff(array_keys($choiceGroups), $optionKeys) !== [])
                    || $hasInvalidChoice
                    || ($choiceGroups === [] && $options !== [])) {
                    throw ValidationException::withMessages([
                        'items' => 'Vérifiez les choix de composition sélectionnés pour chaque formule.',
                    ]);
                }
                $unitCents = (int) round((float) $tariff['amount'] * 100);
                $lineCents = $unitCents * $quantity;
                $totalCents += $lineCents;
                $pricedItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'tariff' => $tariff,
                    'options' => $options !== [] ? $options : null,
                    'line_total' => number_format($lineCents / 100, 2, '.', ''),
                ];
            }

            $commercial = $exhibitor->commercial()->first();
            $order = CateringOrder::query()->create([
                'reference' => 'CAT-'.Str::upper((string) Str::ulid()),
                'idempotency_key' => $data['idempotency_key'] ?? (string) Str::uuid(),
                'exhibitor_id' => $exhibitor->id,
                'commercial_id' => $exhibitor->commercial_id,
                'exhibitor_company_snapshot' => $exhibitor->company_name,
                'commercial_name_snapshot' => $commercial?->name,
                'consumption_date' => $data['consumption_date'],
                'pickup_name' => $data['pickup_name'],
                'pickup_phone' => $data['pickup_phone'],
                'stand_number' => $exhibitor->stand_number,
                'status' => 'registered',
                'total_reference' => number_format($totalCents / 100, 2, '.', ''),
                'currency' => $currency,
            ]);

            foreach ($pricedItems as $line) {
                /** @var CateringProduct $product */
                $product = $line['product'];
                CateringOrderItem::query()->create([
                    'catering_order_id' => $order->id,
                    'catering_product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'composition_snapshot' => filled($product->composition)
                        ? $product->composition
                        : implode("\n", $product->fixedCompositionLines()),
                    'options_snapshot' => $line['options'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['tariff']['amount'],
                    'line_total' => $line['line_total'],
                    'currency' => $line['tariff']['currency'],
                    'price_basis' => $line['tariff']['price_basis'],
                ]);
            }

            CateringOrderEvent::query()->create([
                'catering_order_id' => $order->id,
                'actor_id' => $user->id,
                'event' => 'order_registered',
                'from_status' => null,
                'to_status' => CateringOrderStatus::Registered->value,
                'metadata' => null,
            ]);

            return $order->load('items');
        });
    }

    /** Persist a preorder and its Finance invoice request atomically, idempotently, and notify only after commit. */
    public function submitOrder(User $user, array $payload, string $rcNumber, OrderService $finance, ?CarbonImmutable $now = null): CateringOrder
    {
        return DB::transaction(function () use ($user, $payload, $rcNumber, $finance, $now): CateringOrder {
            abort_unless($user->is_active && $user->role?->value === 'exposant', 403);
            $exhibitor = Exhibitor::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $idempotencyKey = $payload['idempotency_key'] ?? null;
            if (! is_string($idempotencyKey) || ! Str::isUuid($idempotencyKey)) {
                throw ValidationException::withMessages(['idempotency_key' => 'Rechargez le formulaire avant de soumettre la commande.']);
            }

            $existing = CateringOrder::query()->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
            if ($existing) {
                abort_unless((int) $existing->exhibitor_id === (int) $exhibitor->id, 409);
                return $existing->load('items');
            }

            $order = $this->createOrder($user, $payload, $now);
            $finance->requestForCatering($user, $order, $rcNumber, $idempotencyKey);

            DB::afterCommit(function () use ($order, $user): void {
                $user->notify(new CateringOrderRegisteredNotification($order->id, $order->reference));
                $admins = User::query()->where('is_active', true)->whereIn('role', ['admin', 'responsable_technique'])->get();
                if ($admins->isNotEmpty()) {
                    Notification::send($admins, new CateringOrderRegisteredNotification($order->id, $order->reference));
                }
            });

            return $order->load('items');
        });
    }

    /**
     * Submit one independent Catering order and Finance request per consumption day.
     * All days are validated before writes and then committed atomically.
     *
     * @param array<string, mixed> $payload
     * @return Collection<int, CateringOrder>
     */
    public function submitMultiDayOrders(User $user, array $payload, string $rcNumber, OrderService $finance, ?CarbonImmutable $now = null): Collection
    {
        $data = Validator::make($payload, [
            'idempotency_key' => ['required', 'uuid'],
            'days' => ['required', 'array', 'min:1', 'max:3'],
            'days.*.consumption_date' => ['required', 'date_format:Y-m-d', 'distinct'],
            'days.*.pickup_name' => ['required', 'string', 'max:191'],
            'days.*.pickup_phone' => ['required', 'string', 'max:50'],
            'days.*.items' => ['required', 'array', 'min:1', 'max:50'],
            'days.*.items.*.product_id' => ['required', 'integer', 'min:1'],
            'days.*.items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'days.*.items.*.options' => ['nullable', 'array', 'max:20'],
            'days.*.items.*.options.*' => ['nullable', 'string', 'max:191'],
        ])->validate();

        foreach ($data['days'] as $day) {
            $this->assertConsumptionDateAllowed($day['consumption_date'], $now);
        }

        return DB::transaction(function () use ($user, $data, $rcNumber, $finance, $now): Collection {
            $orders = collect();

            foreach ($data['days'] as $day) {
                $orders->push($this->submitOrder($user, [
                    'idempotency_key' => $this->dayIdempotencyKey($data['idempotency_key'], $day['consumption_date']),
                    'consumption_date' => $day['consumption_date'],
                    'pickup_name' => $day['pickup_name'],
                    'pickup_phone' => $day['pickup_phone'],
                    'items' => $day['items'],
                ], $rcNumber, $finance, $now));
            }

            return $orders;
        });
    }

    private function dayIdempotencyKey(string $batchKey, string $date): string
    {
        $hex = substr(hash('sha256', $batchKey.'|'.$date), 0, 32);
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x03) | 0x08);

        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20, 12));
    }
}
