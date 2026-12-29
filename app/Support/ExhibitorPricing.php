<?php

namespace App\Support;

use App\Models\Equipment;
use App\Models\Exhibitor;
use App\Models\CateringProduct;
use App\Models\Slot;
use App\Models\Space;
use App\Enums\SlotStatus;
use Illuminate\Validation\ValidationException;

class ExhibitorPricing
{
    /** ISO 3166-1 alpha-2 country codes. */
    private const COUNTRY_CODES = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW';

    /** @return array<string, string> ISO code => localized country name */
    public static function countries(): array
    {
        $codes = preg_split('/\s+/', self::COUNTRY_CODES) ?: [];
        $countries = [];

        foreach ($codes as $code) {
            $name = class_exists(\Locale::class)
                ? \Locale::getDisplayRegion('und-'.$code, 'fr')
                : $code;

            $countries[$code] = $name !== '' && $name !== $code ? $name : $code;
        }

        asort($countries, SORT_LOCALE_STRING);

        return $countries;
    }

    public static function isCountryCode(mixed $countryCode): bool
    {
        return is_string($countryCode)
            && in_array(strtoupper(trim($countryCode)), array_keys(self::countries()), true);
    }

    public static function currency(Exhibitor $exhibitor): string
    {
        $country = strtoupper(trim((string) $exhibitor->country_code));

        if ($country === '') {
            throw ValidationException::withMessages([
                'country_code' => "Le pays de l'entreprise doit être renseigné avant cette opération tarifée.",
            ]);
        }

        if (! self::isCountryCode($country)) {
            throw ValidationException::withMessages([
                'country_code' => "Le pays de l'entreprise n'est pas un code ISO 3166-1 alpha-2 valide.",
            ]);
        }

        return $country === 'MA' ? 'MAD' : 'EUR';
    }

    /** Returns null for display when the country or the selected grid is not configured. */
    public static function equipmentForDisplay(Exhibitor $exhibitor, Equipment $equipment): ?array
    {
        if (! filled($exhibitor->country_code) || ! self::isCountryCode($exhibitor->country_code)) {
            return null;
        }

        $currency = strtoupper($exhibitor->country_code) === 'MA' ? 'MAD' : 'EUR';
        $amount = $currency === 'MAD' ? $equipment->price : $equipment->price_eur;

        return self::displayResult($amount, $currency);
    }

    public static function equipment(Exhibitor $exhibitor, Equipment $equipment): array
    {
        $currency = self::currency($exhibitor);
        $amount = $currency === 'MAD' ? $equipment->price : $equipment->price_eur;

        return self::requiredResult($amount, $currency);
    }

    /** Catering prices are independent per currency; this method never converts between grids. */
    public static function cateringForDisplay(Exhibitor $exhibitor, CateringProduct $product): ?array
    {
        if (! filled($exhibitor->country_code) || ! self::isCountryCode($exhibitor->country_code)) {
            return null;
        }

        $currency = strtoupper($exhibitor->country_code) === 'MA' ? 'MAD' : 'EUR';
        $amount = $currency === 'MAD' ? $product->price_mad : $product->price_eur;
        $basis = $currency === 'MAD' ? $product->price_basis_mad : $product->price_basis_eur;
        $result = self::displayResult($amount, $currency);

        return $result ? [...$result, 'price_basis' => $basis] : null;
    }

    /** Required server-side Catering price. Browser-provided amounts are never accepted. */
    public static function catering(Exhibitor $exhibitor, CateringProduct $product): array
    {
        $currency = self::currency($exhibitor);
        $amount = $currency === 'MAD' ? $product->price_mad : $product->price_eur;
        $basis = $currency === 'MAD' ? $product->price_basis_mad : $product->price_basis_eur;

        if (! is_numeric($amount) || (float) $amount <= 0) {
            throw ValidationException::withMessages([
                'items' => "Le tarif {$currency} de « {$product->name} » n’est pas configuré. La commande ne peut pas être enregistrée.",
            ]);
        }

        return [...self::requiredResult($amount, $currency), 'price_basis' => $basis ?: 'reference'];
    }

    /** Returns null for display when the selected country's grid has no configured amount. */
    public static function conferenceForDisplay(Exhibitor $exhibitor, Space $space): ?array
    {
        if (! filled($exhibitor->country_code) || ! self::isCountryCode($exhibitor->country_code)) {
            return null;
        }

        $currency = strtoupper($exhibitor->country_code) === 'MA' ? 'MAD' : 'EUR';

        return self::displayResult($space->priceForCurrency($currency), $currency);
    }

    public static function conference(Exhibitor $exhibitor, Space $space): array
    {
        $currency = self::currency($exhibitor);

        return self::requiredResult($space->priceForCurrency($currency), $currency);
    }

    /** Legacy confirmed reservations predate the currency field and were priced in EUR. */
    public static function slot(Exhibitor $exhibitor, Slot $slot): ?array
    {
        if ($slot->status->isSold() && (int) $slot->exhibitor_id === (int) $exhibitor->id) {
            $currency = $slot->price_currency ?: 'EUR';

            return self::displayResult($slot->price_excl_tax, $currency);
        }

        return $slot->space
            ? self::conferenceForDisplay($exhibitor, $slot->space)
            : null;
    }

    public static function format(string|float|int $amount, string $currency): string
    {
        return number_format((float) $amount, 2, ',', ' ').' '.($currency === 'MAD' ? 'DH' : '€');
    }

    private static function displayResult(mixed $price, string $currency): ?array
    {
        if (! is_numeric($price) || (float) $price <= 0) {
            return null;
        }

        return ['amount' => number_format((float) $price, 2, '.', ''), 'currency' => $currency];
    }

    private static function requiredResult(mixed $price, string $currency): array
    {
        $result = self::displayResult($price, $currency);

        if ($result === null) {
            throw ValidationException::withMessages([
                'price' => "Le tarif {$currency} n'est pas encore configuré. Veuillez contacter l'Administrateur.",
            ]);
        }

        return $result;
    }
}
