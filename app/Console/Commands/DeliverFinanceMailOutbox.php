<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Enums\QuoteStatus;
use App\Mail\InvoiceIssuedMail;
use App\Mail\QuoteIssuedMail;
use App\Models\FinanceMailOutbox;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DeliverFinanceMailOutbox extends Command
{
    protected $signature = 'finance:deliver-outbox {--limit=50 : Maximum number of emails to process}';

    protected $description = 'Deliver committed Finance emails from the durable outbox with retry';

    public function handle(): int
    {
        $limit = max(1, min(500, (int) $this->option('limit')));
        $processed = 0;

        while ($processed < $limit) {
            $entry = $this->claimNext();
            if (! $entry) {
                break;
            }

            $processed++;

            try {
                $this->deliver($entry);
                FinanceMailOutbox::query()
                    ->whereKey($entry->id)
                    ->where('claim_token', $entry->claim_token)
                    ->update([
                        'delivered_at' => now(),
                        'claimed_at' => null,
                        'claim_token' => null,
                        'last_error' => null,
                        'updated_at' => now(),
                    ]);
            } catch (Throwable $exception) {
                $attempts = max(1, (int) $entry->attempts);
                $delayMinutes = min(60, 2 ** min(6, $attempts - 1));
                FinanceMailOutbox::query()
                    ->whereKey($entry->id)
                    ->where('claim_token', $entry->claim_token)
                    ->update([
                        'available_at' => now()->addMinutes($delayMinutes),
                        'claimed_at' => null,
                        'claim_token' => null,
                        'last_error' => class_basename($exception),
                        'updated_at' => now(),
                    ]);

                Log::warning('Finance outbox email delivery failed; retry scheduled.', [
                    'outbox_id' => $entry->id,
                    'exception' => get_class($exception),
                    'attempt' => $attempts,
                ]);
            }
        }

        return self::SUCCESS;
    }

    private function claimNext(): ?FinanceMailOutbox
    {
        return DB::transaction(function (): ?FinanceMailOutbox {
            $entry = FinanceMailOutbox::query()
                ->whereNull('delivered_at')
                ->whereNull('discarded_at')
                ->where('available_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('claimed_at')->orWhere('claimed_at', '<', now()->subMinutes(10)))
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $entry) {
                return null;
            }

            $entry->update([
                'attempts' => $entry->attempts + 1,
                'claimed_at' => now(),
                'claim_token' => (string) Str::uuid(),
            ]);

            return $entry->fresh();
        });
    }

    private function deliver(FinanceMailOutbox $entry): void
    {
        if ($entry->message_type === 'quote_issued') {
            $document = $entry->quoteDocument()->with('quote.order.exhibitor')->firstOrFail();
            $quote = $document->quote;
            abort_unless($document->sent_at !== null && in_array($quote->status, [
                QuoteStatus::Issued,
                QuoteStatus::Accepted,
                QuoteStatus::RevisionRequested,
            ], true), 409);

            // A delayed older version should not arrive after a newer quote was sent.
            if ($quote->latestSentDocument()?->isNot($document)) {
                $this->discard($entry);

                return;
            }

            abort_unless(Storage::disk('local')->exists($document->storage_path), 409);
            Mail::to($entry->recipient_email)->send(new QuoteIssuedMail(
                $quote,
                $document,
                route('exhibitor.quotes.download', $quote),
            ));

            return;
        }

        if ($entry->message_type === 'invoice_issued') {
            $document = $entry->invoiceDocument()->with('invoice.order.exhibitor')->firstOrFail();
            $invoice = $document->invoice;
            abort_unless($document->sent_at !== null && $invoice->status === InvoiceStatus::Issued, 409);
            abort_unless(Storage::disk('local')->exists($document->storage_path), 409);

            Mail::to($entry->recipient_email)->send(new InvoiceIssuedMail(
                $invoice,
                $document,
                route('exhibitor.invoices.document', [$invoice, $document]),
            ));

            return;
        }

        throw new \LogicException('Unsupported Finance outbox message type.');
    }

    private function discard(FinanceMailOutbox $entry): void
    {
        FinanceMailOutbox::query()
            ->whereKey($entry->id)
            ->where('claim_token', $entry->claim_token)
            ->update([
                'discarded_at' => now(),
                'claimed_at' => null,
                'claim_token' => null,
                'updated_at' => now(),
            ]);
    }
}
