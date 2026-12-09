<?php

/**
 * LanguageRoute.php
 * Parses language codes at the start of an address and decides whether to
 * serve the page, redirect it, set the language cookie or send Vary.
 */

namespace App\Lib;

class LanguageRoute
{
    /**
     * The shape of a language code in an address. Must match the nginx rules.
     */
    const CODE = '[a-z]{2}(?:_[A-Z]{2})?';

    const SITE_URL = 'https://elementary.io';

    /**
     * Splits the leading language codes from a path
     *
     * @param  string $path The request path, starting with /
     * @return array        ['codes' => string[], 'rest' => string]
     */
    public static function parse($path)
    {
        $code = self::CODE;

        // Only codes, with no trailing slash, e.g. /fr/de
        if (preg_match('#^/(' . $code . '(?:/' . $code . ')+)$#', $path, $matches)) {
            return ['codes' => explode('/', $matches[1]), 'rest' => '/'];
        }

        if (preg_match('#^/((?:' . $code . '/)+)(.*)$#', $path, $matches)) {
            $codes = array_values(array_filter(explode('/', $matches[1]), fn($s) => $s !== ''));
            // Extra slashes after the codes would make a redirect target
            // protocol-relative (//evil.com), so collapse them
            return ['codes' => $codes, 'rest' => '/' . ltrim($matches[2], '/\\')];
        }

        return ['codes' => [], 'rest' => $path];
    }

    /**
     * Decides what to do with a request
     *
     * @param  string      $requestUri The original request URI, with query string
     * @param  callable    $isLang     Returns whether a code is an available language
     * @param  string|null $userLang   The cookie or Accept-Language choice, if any
     * @return array                   ['lang', 'status', 'location', 'cookie', 'vary']
     */
    public static function decide($requestUri, callable $isLang, $userLang)
    {
        $path = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }
        $query = parse_url($requestUri, PHP_URL_QUERY);
        $suffix = (is_string($query) && $query !== '') ? '?' . $query : '';

        $result = ['lang' => 'en', 'status' => null, 'location' => null, 'cookie' => null, 'vary' => false];
        $parsed = self::parse($path);

        if (!empty($parsed['codes'])) {
            $valid = null;
            foreach ($parsed['codes'] as $code) {
                if ($isLang($code)) {
                    $valid = $code;
                    break;
                }
            }

            $clean = (($valid === null) ? '' : '/' . $valid) . $parsed['rest'];
            if ($clean !== $path) {
                $result['lang'] = $valid ?? 'en';
                $result['status'] = 301;
                $result['location'] = $clean . $suffix;
                return $result;
            }

            if ($valid === 'en') {
                $result['status'] = 302;
                $result['location'] = $parsed['rest'] . $suffix;
                $result['cookie'] = 'en';
                return $result;
            }

            $result['lang'] = $valid;
            $result['cookie'] = $valid;
            return $result;
        }

        $result['vary'] = true;
        // A language whose code the address can't carry would redirect forever
        $routable = $userLang !== null && preg_match('#^' . self::CODE . '$#', $userLang);
        if ($routable && $userLang !== 'en' && $isLang($userLang)) {
            $result['lang'] = $userLang;
            $result['status'] = 302;
            $result['location'] = '/' . $userLang . $parsed['rest'] . $suffix;
        }

        return $result;
    }

    /**
     * Removes a language's prefix from the internal links in some HTML, so it
     * matches the English source text that translations are stored under
     *
     * @param  string $html The HTML, e.g. a translatable sentence
     * @param  string $root The website root, ending with /
     * @param  string $lang The language code to remove
     * @return string
     */
    public static function unlocalizeLinks($html, $root, $lang)
    {
        if (!self::hasLinks($html, $root, $lang)) {
            return $html;
        }

        return str_replace('href="' . $root . $lang . '/', 'href="' . $root, $html);
    }

    /**
     * Adds a language's prefix to the internal links in some HTML, so they
     * lead to the page in that language without a redirect
     *
     * @param  string   $html   The HTML, e.g. a translated sentence
     * @param  string   $root   The website root, ending with /
     * @param  string   $lang   The language code to add
     * @param  callable $isLang Returns whether a code is an available language
     * @return string
     */
    public static function localizeLinks($html, $root, $lang, callable $isLang)
    {
        if (!self::hasLinks($html, $root, $lang)) {
            return $html;
        }

        // Not //host or /\host, which browsers treat as another site
        $pattern = '#href="' . preg_quote($root, '#') . '(?![/\\\\])([^"]*)"#';

        return preg_replace_callback($pattern, function ($matches) use ($root, $lang, $isLang) {
            // Keep links that already name a language
            $first = explode('/', $matches[1], 2);
            if (count($first) === 2 && $isLang($first[0])) {
                return $matches[0];
            }

            return 'href="' . $root . $lang . '/' . $matches[1] . '"';
        }, $html);
    }

    /**
     * Whether some HTML may have internal links worth rewriting
     *
     * @param  string $html The HTML
     * @param  string $root The website root, ending with /
     * @param  string $lang The language code
     * @return bool
     */
    private static function hasLinks($html, $root, $lang)
    {
        return $lang !== 'en'
            && substr($root, -1) === '/'
            && strpos($html, 'href="' . $root) !== false;
    }

    /**
     * Builds the absolute URL of a page in a language
     *
     * @param  string $lang The language code
     * @param  string $path The page path, starting with /
     * @return string
     */
    public static function url($lang, $path)
    {
        return self::SITE_URL . (($lang === 'en') ? '' : '/' . $lang) . $path;
    }
}
