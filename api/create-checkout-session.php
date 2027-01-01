<?php

require_once __DIR__ . '/../_backend/bootstrap.php';
require_once __DIR__ . '/../_backend/preload.php';
require_once __DIR__ . '/../_backend/turnstile.php';

$stripe = new \Stripe\StripeClient([
    "api_key" => $config['stripe_sk'],
    "stripe_version" => $config['stripe_version']
]);

if (isset($_POST['amount'])) {
    $amount = is_scalar($_POST['amount']) ? intval($_POST['amount']) : 0;

    // Matches paymentMinimum in _scripts/pages/download.js
    if ($amount < 100) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=utf-8');
        die('The minimum payment is $1.');
    }

    if (!turnstile_verify($config, $_POST['cf-turnstile-response'] ?? null)) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=utf-8');
        die('We could not verify your browser. Please go back, reload the page, and try again.');
    }

    // Never take this from the request, or anyone can create a Checkout page under our name.
    $description = $config['release_title'] . ' ' . $config['release_version'];

    if (isset($_SERVER['HTTPS']) &&
        ($_SERVER['HTTPS'] == 'on' || $_SERVER['HTTPS'] == 1) ||
        isset($_SERVER['HTTP_X_FORWARDED_PROTO']) &&
        $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https') {
        $protocol = 'https://';
    } else {
        $protocol = 'http://';
    }

    $checkout_session = $stripe->checkout->sessions->create([
        'line_items' => [
            [
                'price_data' => [
                    'currency' => 'usd',
                    'product_data' => [
                        'name' => $description,
                    ],
                    'unit_amount' => $amount,
                ],
                'quantity' => 1,
            ]
        ],

        'mode' => 'payment',
        // Shortest lifetime Stripe allows (30 minutes) plus a minute for clock drift. The default is 24 hours.
        'expires_at' => time() + 31 * 60,
        'success_url' => "$protocol$_SERVER[HTTP_HOST]$sitewide[root]?checkout_session_id={CHECKOUT_SESSION_ID}",
        'cancel_url' => "$protocol$_SERVER[HTTP_HOST]$sitewide[root]?checkout_session_id={CHECKOUT_SESSION_ID}",
    ]);

    header("HTTP/1.1 303 See Other");
    header("Location: " . $checkout_session->url);
} else {
    echo $config['stripe_pk'];
}
