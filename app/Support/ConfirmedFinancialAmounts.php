<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class ConfirmedFinancialAmounts
{
    /**
     * Validate entered values as cent amounts. The rate is explicit, including
     * 0.00 for a confirmed zero-tax case. A one-cent delta is allowed for
     * line-level rounding in externally prepared documents.
     */
    public static function assertConsistent(
        string|int|float $amountHt,
        string|int|float|null $taxRate,
        string|int|float $taxAmount,
        string|int|float $amountTtc,
    ): void {
        if (! is_numeric($taxRate) || (float) $taxRate < 0 || (float) $taxRate > 100) {
            throw ValidationException::withMessages(['tax_rate' => 'Le taux de TVA confirmé doit être renseigné entre 0 et 100 %.']);
        }

        $htCents = self::cents($amountHt);
        $rateBasisPoints = (int) round((float) $taxRate * 100, 0, PHP_ROUND_HALF_UP);
        $taxCents = self::cents($taxAmount);
        $ttcCents = self::cents($amountTtc);

        if ($htCents <= 0 || $rateBasisPoints < 0 || $rateBasisPoints > 10000 || $taxCents < 0 || $ttcCents <= 0) {
            throw ValidationException::withMessages(['amount_ttc' => 'Les montants confirmés doivent être positifs et le taux de TVA compris entre 0 et 100 %.']);
        }

        if ($htCents + $taxCents !== $ttcCents) {
            throw ValidationException::withMessages(['amount_ttc' => 'Le total TTC doit être égal au montant HT plus la taxe saisie.']);
        }

        $expectedTaxCents = intdiv(($htCents * $rateBasisPoints) + 5000, 10000);
        if (abs($expectedTaxCents - $taxCents) > 1) {
            throw ValidationException::withMessages(['tax_amount' => 'Le montant de TVA ne correspond pas au taux confirmé, à un centime d’arrondi près.']);
        }
    }

    private static function cents(string|int|float $amount): int
    {
        return (int) round((float) $amount * 100, 0, PHP_ROUND_HALF_UP);
    }
}
