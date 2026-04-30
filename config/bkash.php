<?php

return [

    /*
     * Set true for sandbox (testing), false for production.
     */
    'sandbox' => env('BKASH_SANDBOX', true),

    /*
     * bKash Tokenized Checkout credentials.
     * Get these from the bKash merchant portal.
     */
    'app_key'    => env('BKASH_APP_KEY'),
    'app_secret' => env('BKASH_APP_SECRET'),
    'username'   => env('BKASH_USERNAME'),
    'password'   => env('BKASH_PASSWORD'),

    /*
     * The URL bKash redirects to after payment (success/failure/cancel).
     * Must be a publicly accessible URL.
     */
    'callback_url' => env('BKASH_CALLBACK_URL', '/bkash/callback'),

    /*
     * After payment processing, redirect user to these URLs.
     */
    'redirect' => [
        'success'   => env('BKASH_SUCCESS_URL', '/bkash/success'),
        'failed'    => env('BKASH_FAILED_URL', '/bkash/failed'),
        'cancelled' => env('BKASH_CANCELLED_URL', '/bkash/cancelled'),
    ],

    /*
     * Default currency (BDT only supported by bKash).
     */
    'currency' => 'BDT',

    /*
     * Default intent: 'sale' for direct payment, 'authorization' for hold.
     */
    'intent' => 'sale',

    /*
     * Store payment records in the database.
     */
    'store_in_db' => true,

    /*
     * Database table name for bKash payment records.
     */
    'table_name' => 'bkash_payments',

    /*
     * Cache key for the bKash access token.
     */
    'token_cache_key' => 'bkash_access_token',

];
