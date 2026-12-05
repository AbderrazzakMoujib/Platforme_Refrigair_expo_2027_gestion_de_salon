<?php

namespace App\Exceptions;

use RuntimeException;

class MissingTaxRate extends RuntimeException
{
    public static function forCurrency(string $currency): self
    {
        return new self("A tax rate must be configured for {$currency} before creating an order.");
    }
}
