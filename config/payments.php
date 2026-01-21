<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Currency Exchange Rates
    |--------------------------------------------------------------------------
    |
    | Define exchange rates for currency conversions.
    | Base currency is XAF (Central African Franc / FCFA)
    |
    */

    'fcfa_to_usd_rate' => env('FCFA_TO_USD_RATE', 655), // 1 USD = 655 FCFA (approximatif)

    /*
    |--------------------------------------------------------------------------
    | Minimum Payment Amounts (in USD for PayPal)
    |--------------------------------------------------------------------------
    */

    'paypal_min_amount_usd' => env('PAYPAL_MIN_AMOUNT_USD', 1), // Minimum 1 USD for PayPal

];
