<?php

/**
 * _backend/turnstile.php
 * Server side validation for Cloudflare Turnstile
 */

/**
 * Checks a Turnstile token. Passes if Turnstile is not configured, and fails if Cloudflare can not be reached.
 *
 * @param array $config Site configuration
 * @param mixed $token Value of the cf-turnstile-response field
 *
 * @return bool True if the request should be allowed
 */
function turnstile_verify(array $config, mixed $token): bool
{
    if (empty($config['turnstile_sitekey']) || empty($config['turnstile_secret'])) {
        return true;
    }

    if (!is_string($token) || $token === '' || strlen($token) > 2048) {
        return false;
    }

    $request = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($request, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'secret' => $config['turnstile_secret'],
            'response' => $token,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
    ]);
    $response = curl_exec($request);

    return is_string($response) && turnstile_accepts(json_decode($response, true));
}

/**
 * Checks a decoded siteverify response.
 *
 * @param mixed $result Decoded JSON response
 *
 * @return bool True if the token is valid and was issued for the checkout form
 */
function turnstile_accepts(mixed $result): bool
{
    return is_array($result)
        && ($result['success'] ?? false) === true
        && ($result['action'] ?? '') === 'checkout';
}
