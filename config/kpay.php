<?php

/*
|--------------------------------------------------------------------------
| Configuration KPay
|--------------------------------------------------------------------------
|
| Toutes les valeurs sensibles proviennent EXCLUSIVEMENT des variables
| d'environnement. Aucune clé ne doit être écrite en dur dans ce fichier.
| Voir docs-kpay.md pour le détail des endpoints et des règles métier.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Connexion à l'API
    |--------------------------------------------------------------------------
    |
    | L'URL de base est identique en sandbox et en production : c'est le
    | préfixe de la clé d'API (kpay_test_ / kpay_live_) qui détermine
    | l'environnement côté KPay.
    |
    */

    'base_url' => env('KPAY_BASE_URL', 'https://admin.kpay.site'),

    'api_key' => env('KPAY_API_KEY'),

    'secret_key' => env('KPAY_SECRET_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Secrets de signature
    |--------------------------------------------------------------------------
    |
    | webhook_secret : vérification de l'en-tête X-KPAY-Signature (HMAC-SHA256
    |                  calculé sur le corps BRUT du webhook).
    | gateway_secret : vérification de la query signée du retour passerelle
    |                  (chaîne « status|reference|externalId|ts »).
    |
    | Ces deux secrets sont DISTINCTS l'un de l'autre.
    |
    */

    'webhook_secret' => env('KPAY_WEBHOOK_SECRET'),

    'gateway_secret' => env('KPAY_GATEWAY_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Paramètres métier par défaut
    |--------------------------------------------------------------------------
    */

    // Opérateur utilisé par défaut lorsqu'aucun provider n'est fourni/déduit.
    'default_provider' => env('KPAY_DEFAULT_PROVIDER', 'MTN_MOMO_CMR'),

    // Devise de référence de la plateforme (zone CEMAC / Cameroun).
    'currency' => env('KPAY_CURRENCY', 'XAF'),

    // Montant minimum d'un encaissement (50 XAF en zone Cameroun).
    'min_amount' => (int) env('KPAY_MIN_AMOUNT', 50),

    // Montant minimum d'un retrait (100 XAF en zone Cameroun).
    'min_withdrawal_amount' => (int) env('KPAY_MIN_WITHDRAWAL_AMOUNT', 100),

    /*
    |--------------------------------------------------------------------------
    | URL publique du backend
    |--------------------------------------------------------------------------
    |
    | KPay doit pouvoir JOINDRE ce serveur depuis l'extérieur : pour envoyer
    | les webhooks, et pour y rediriger le navigateur du client après un
    | paiement par passerelle. `APP_URL` vaut souvent http://localhost en
    | développement, ce qui est injoignable pour KPay : on utilise donc une
    | variable dédiée.
    |
    |   En local  : l'URL du tunnel (ngrok, cloudflared…)
    |   En prod   : le domaine réel du backend
    |
    | Repli sur APP_URL si la variable n'est pas définie.
    |
    */

    'public_url' => rtrim((string) env('KPAY_PUBLIC_URL', env('APP_URL', 'http://localhost')), '/'),

    /*
    |--------------------------------------------------------------------------
    | URLs de redirection de la passerelle hébergée
    |--------------------------------------------------------------------------
    |
    | returnUrl est REQUIS pour toute initialisation en mode GATEWAY
    | (carte bancaire / PayPal). KPay y redirige le client avec une query
    | signée que l'on vérifie avant toute décision métier.
    |
    */

    'return_url' => env(
        'KPAY_RETURN_URL',
        rtrim((string) env('KPAY_PUBLIC_URL', env('APP_URL', 'http://localhost')), '/') . '/api/payments/kpay/return'
    ),

    'cancel_url' => env(
        'KPAY_CANCEL_URL',
        rtrim((string) env('KPAY_PUBLIC_URL', env('APP_URL', 'http://localhost')), '/') . '/api/payments/kpay/cancel'
    ),

    /*
    |--------------------------------------------------------------------------
    | URLs de rappel (webhooks) à déclarer sur admin.kpay.site
    |--------------------------------------------------------------------------
    |
    | Exposées par la commande `php artisan kpay:urls` pour être copiées
    | telles quelles dans le tableau de bord KPay.
    |
    */

    'webhook_paths' => [
        'generic' => '/api/webhooks/kpay',
        'deposits' => '/api/webhooks/deposits',
        'payouts' => '/api/webhooks/payouts',
        'refunds' => '/api/webhooks/refunds',
    ],

    /*
    |--------------------------------------------------------------------------
    | Client HTTP : délais et réessais
    |--------------------------------------------------------------------------
    |
    | KPay limite à 100 req/min (20 req/min pour l'init passerelle). Sur 429
    | ou 5xx on applique un backoff exponentiel (1 s, 2 s, 4 s…).
    |
    */

    'timeout' => (int) env('KPAY_TIMEOUT', 30),

    'connect_timeout' => (int) env('KPAY_CONNECT_TIMEOUT', 10),

    // Nombre TOTAL de tentatives (1 = aucun réessai).
    'retry_times' => (int) env('KPAY_RETRY_TIMES', 3),

    // Délai de base du backoff exponentiel, en millisecondes.
    'retry_base_delay' => (int) env('KPAY_RETRY_BASE_DELAY', 1000),

    /*
    |--------------------------------------------------------------------------
    | Journalisation
    |--------------------------------------------------------------------------
    |
    | Canal de log dédié aux échanges avec KPay. Les clés et secrets sont
    | systématiquement masqués avant écriture.
    |
    */

    'log_channel' => env('KPAY_LOG_CHANNEL', 'kpay'),

    /*
    |--------------------------------------------------------------------------
    | Sécurité du retour passerelle
    |--------------------------------------------------------------------------
    |
    | Âge maximum toléré du paramètre « ts » du retour passerelle (anti-rejeu).
    | La documentation impose un rejet au-delà de 10 minutes.
    |
    */

    'gateway_return_max_age' => (int) env('KPAY_GATEWAY_RETURN_MAX_AGE', 600),

    /*
    |--------------------------------------------------------------------------
    | Catalogue des opérateurs (codes provider EXACTS)
    |--------------------------------------------------------------------------
    |
    | Valeurs acceptées dans le champ « provider » des endpoints
    | d'initialisation. Le pays et la devise en sont déduits par KPay.
    |
    */

    'providers' => [
        'MTN_MOMO_BEN',
        'MOOV_BEN',
        'MTN_MOMO_CMR',
        'ORANGE_CMR',
        'MTN_MOMO_CIV',
        'ORANGE_CIV',
        'VODACOM_MPESA_COD',
        'AIRTEL_COD',
        'ORANGE_COD',
        'AIRTEL_GAB',
        'MPESA_KEN',
        'AIRTEL_COG',
        'MTN_MOMO_COG',
        'AIRTEL_RWA',
        'MTN_MOMO_RWA',
        'FREE_SEN',
        'ORANGE_SEN',
        'ORANGE_SLE',
        'AIRTEL_OAPI_UGA',
        'MTN_MOMO_UGA',
        'AIRTEL_OAPI_ZMB',
        'MTN_MOMO_ZMB',
        'ZAMTEL_ZMB',
    ],

    /*
    |--------------------------------------------------------------------------
    | Libellés commerciaux des opérateurs
    |--------------------------------------------------------------------------
    |
    | Correspondance « code provider KPay » => « nom lisible » affiché au
    | donateur (messages d'erreur, liste de disponibilité, alternatives
    | proposées). Toute entrée absente retombe sur le code brut.
    |
    */

    'provider_labels' => [
        'MTN_MOMO_BEN' => 'MTN Bénin',
        'MOOV_BEN' => 'Moov Bénin',
        'MTN_MOMO_CMR' => 'MTN Cameroun',
        'ORANGE_CMR' => 'Orange Cameroun',
        'MTN_MOMO_CIV' => "MTN Côte d'Ivoire",
        'ORANGE_CIV' => "Orange Côte d'Ivoire",
        'VODACOM_MPESA_COD' => 'Vodacom M-Pesa RD Congo',
        'AIRTEL_COD' => 'Airtel RD Congo',
        'ORANGE_COD' => 'Orange RD Congo',
        'AIRTEL_GAB' => 'Airtel Gabon',
        'MPESA_KEN' => 'M-Pesa Kenya',
        'AIRTEL_COG' => 'Airtel Congo',
        'MTN_MOMO_COG' => 'MTN Congo',
        'AIRTEL_RWA' => 'Airtel Rwanda',
        'MTN_MOMO_RWA' => 'MTN Rwanda',
        'FREE_SEN' => 'Free Sénégal',
        'ORANGE_SEN' => 'Orange Sénégal',
        'ORANGE_SLE' => 'Orange Sierra Leone',
        'AIRTEL_OAPI_UGA' => 'Airtel Ouganda',
        'MTN_MOMO_UGA' => 'MTN Ouganda',
        'AIRTEL_OAPI_ZMB' => 'Airtel Zambie',
        'MTN_MOMO_ZMB' => 'MTN Zambie',
        'ZAMTEL_ZMB' => 'Zamtel Zambie',
    ],

    /*
    |--------------------------------------------------------------------------
    | Disponibilité des opérateurs
    |--------------------------------------------------------------------------
    |
    | Durée de mise en cache (secondes) de GET /api/v1/payments/availability.
    | KPay met déjà ces données en cache une minute de son côté.
    |
    */

    'availability_cache_ttl' => (int) env('KPAY_AVAILABILITY_CACHE_TTL', 60),

];
