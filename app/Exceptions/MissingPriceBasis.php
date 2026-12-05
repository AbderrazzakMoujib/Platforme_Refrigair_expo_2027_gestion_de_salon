<?php

namespace App\Exceptions;

use RuntimeException;

class MissingPriceBasis extends RuntimeException
{
    public static function forCurrency(string $currency): self
    {
        return new self("The source price basis (HT/TTC) must be confirmed for {$currency} before creating an order.");
    }
}
