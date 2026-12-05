<?php

return [
    /*
    | Tax rates are intentionally unset until the business/accounting team
    | confirms the applicable rates. Values are percentages (e.g. 20.00).
    | EUR and MAD remain separate currencies and are never converted here.
    */
    'tax_rates' => [
        'EUR' => null,
        'MAD' => null,
    ],

    // EUR conference rates are explicitly advertised HT; MAD equipment prices
    // have no HT/TTC basis declared in the current catalogue.
    'price_basis' => [
        'EUR' => 'ht',
        'MAD' => null,
    ],
];
