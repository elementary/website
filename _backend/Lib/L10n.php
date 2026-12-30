<?php

/**
 * _backend/Lib/L10n.php
 * All of the main translation logic
 */

namespace App\Lib;

class L10n
{

    /**
     * directory
     * The directory that holds all translation files
     *
     * @var string
     */
    public static $directory = __DIR__ . '/../../_lang';

    /**
     * imagesDirectory
     * The directory that holds the built images served to visitors
     *
     * @var string
     */
    public static $imagesDirectory = __DIR__ . '/../../images';

    /**
     * blacklistedPages
     * A list of basic regex functions used for black listing translatble pages
     *
     * @var array
     */
    public static $blacklistedPages = array(
        '/CODE_OF_CONDUCT.md/',
        '/LICENSE.md/',
        '/README.md/',
        '/router.php/',
        '/SECURITY.md/',
        '/TRANSLATE.md/',
    );

    /**
     * language_folders
     * Returns a list of all languages the website currently has.
     * NOTE: this does not return a list of enabled languages.
     *
     * @return array A list of languages we currently have
     */
    public static function languageFolders()
    {
        $languages = array();

        foreach (glob(static::$directory . '/*/', GLOB_ONLYDIR) as $path) {
            $languages[] = basename($path);
        }

        return $languages;
    }

    /**
     * pages
     * Returns a list of pages that we can translate.
     *
     * @return array A list of pages we can translate
     */
    public static function pages()
    {
        $rootDirectory = static::$directory . '/..';

        $files = array_merge(
            glob($rootDirectory . '/*.{php,md}', GLOB_BRACE),
            glob($rootDirectory . '/docs/*.md'),
            glob($rootDirectory . '/docs/code/*.md'),
            glob($rootDirectory . '/store/*.php'),
            glob($rootDirectory . '/_templates/*.php')
        );

        $pages = array();

        foreach ($files as $file) {
            $blacklisted = false;

            foreach (static::$blacklistedPages as $reg) {
                if (preg_match($reg, $file)) {
                    $blacklisted = true;
                }
            }

            if ($blacklisted === false) {
                $pages[] = $file;
            }
        }

        return $pages;
    }

    /**
     * languageDirectory
     * Returns the directory for a language
     *
     * @param  string $lang The language code
     * @return string       Directory the language files are in
     */
    public static function languageDirectory($lang)
    {
        return realpath(static::$directory . '/' . $lang);
    }

    protected $available_langs = array(
        'en' => 'English',
        'ar' => 'العَرَبِيَّة‎‎',
        'be' => 'Беларуская',
        'ca' => 'català',
        'cs' => 'čeština',
        'da' => 'Dansk',
        'de' => 'Deutsch',
        'es' => 'Español',
        'fa' => 'فارسی',
        'fi' => 'Finnish',
        'fr' => 'Français',
        'gl' => 'Galego',
        'he' => 'עִברִית',
        'id' => 'Bahasa Indonesia',
        'it' => 'Italiano',
        'ja' => '日本語',
        'ko' => '한국어',
        'lt' => 'Lietuvių kalba',
        'ms' => 'bahasa Melayu',
        'mr' => 'मराठी',
        'nb' => 'Bokmål',
        'nl' => 'Nederlands',
        'nn' => 'Nynorsk',
        'pa' => 'ਪੰਜਾਬੀ',
        'pl' => 'Polski',
        'pt_BR' => 'Português (Brasil)',
        'pt' => 'Português (Portugal)',
        'ru' => 'Русский',
        'sk' => 'Slovak',
        'sv' => 'Swedish',
        'tr' => 'Türkçe',
        'uk' => 'українська',
        'vi' => 'Tiếng Việt',
        'zh_CN' => '简体中文',
    );

    protected $lang = 'en';

    protected $route = null;

    protected $domain = null;

    protected $translations = array();

    public function __construct($lang = null)
    {
        if (empty($lang)) {
            $lang = $this->getPageLang();
        }
        $this->lang = $lang;
    }

    public function init()
    {
        global $page; // Global site variables

        if (defined('HTML_I18N')) {
            return;
        }

        // Error pages keep their status: no redirects and no cookie
        if (isset($page['name']) && in_array($page['name'], ['403', '404', '410'], true)) {
            return;
        }

        $route = $this->routeDecision();

        if ($route['vary']) {
            header('Vary: Accept-Language, Cookie');
        }

        if ($route['cookie'] !== null) {
            setcookie('language', $route['cookie'], time() + 60*60*24*30, '/'); // 30 days
        }

        if ($route['status'] !== null) {
            header('Location: '.$route['location'], true, $route['status']);
            exit();
        }
    }

    /**
     * Decides the language, redirect and cookie for this request
     *
     * @return array See LanguageRoute::decide()
     */
    public function routeDecision()
    {
        if ($this->route !== null) {
            return $this->route;
        }

        if (empty($_SERVER['REQUEST_URI'])) {
            $this->route = ['lang' => 'en', 'status' => null, 'location' => null, 'cookie' => null, 'vary' => false];
        } else {
            $this->route = LanguageRoute::decide($_SERVER['REQUEST_URI'], [$this, 'isLang'], $this->userLang());
        }

        return $this->route;
    }

    public function listLangs()
    {
        return $this->available_langs;
    }

    // DEPRECATED: use the static function instead
    public function langDir($lang)
    {
        return static::languageDirectory($lang);
    }

    /**
     * localizedImage
     * Returns the path to a localized version of an image when one exists
     * for the current language, inserting the language code after the
     * image category: images/screenshots/desktop.jpg becomes
     * images/screenshots/fr/desktop.jpg on a French page. Falls back to
     * the base language (pt_BR to pt) and then to the original path, so
     * languages without a localized screenshot keep the English one.
     *
     * @param  string $path Image path starting with images/
     * @param  string $lang Language code, defaults to the page language
     * @return string       Image path to use for this language
     */
    public function localizedImage($path, $lang = null)
    {
        if (empty($lang)) {
            $lang = $this->lang;
        }

        if (!is_string($path) || strpos($path, 'images/') !== 0 || strpos($path, '..') !== false) {
            return $path;
        }

        $candidates = array($lang);
        $baseLang = explode('_', $lang)[0];
        if ($baseLang !== $lang) {
            $candidates[] = $baseLang;
        }

        foreach ($candidates as $candidate) {
            if ($candidate === 'en' || !$this->isLang($candidate)) {
                continue;
            }

            $categoryEnd = strpos($path, '/', strlen('images/'));
            if ($categoryEnd !== false) {
                $localized = substr($path, 0, $categoryEnd + 1) . $candidate . '/' .
                    substr($path, $categoryEnd + 1);
            } else {
                $localized = 'images/' . $candidate . '/' . substr($path, strlen('images/'));
            }

            $localizedFile = static::$imagesDirectory . '/' .
                substr($localized, strlen('images/'));
            if (is_file($localizedFile)) {
                return $localized;
            }
        }

        return $path;
    }

    public function isLang($lang)
    {
        if (!is_string($lang)) {
            return false;
        }
        if (!preg_match('#^[a-z]{2}(_([A-Z]{2}|[A-Z][a-z]+))?$#', $lang)) {
            return false;
        }
        if ($lang == 'en') {
            return true;
        }

        return array_key_exists($lang, $this->available_langs);
    }

    public function userLang()
    {
        if (isset($_COOKIE['language']) && $this->isLang($_COOKIE['language'])) {
            return $_COOKIE['language'];
        }

        if (empty($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            return null;
        }

        $languages = explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE']);
        foreach ($languages as $locale_str) {
            $split = array_map('trim', explode(';', $locale_str, 2));
            $lang_tag = $split[0];
            $lang_tag = str_replace('-*', '', $lang_tag);

            if (function_exists('locale_parse')) {
                $locale = locale_parse($lang_tag);
            } else {
                $locale = array('language' => substr($lang_tag, 0, 2));
            }

            if (!empty($locale['region'])) {
                $lang = $locale['language'].'_'.$locale['region'];
                if ($this->isLang($lang)) {
                    return $lang;
                }
            }

            if (!empty($locale['language']) && $this->isLang($locale['language'])) {
                return $locale['language'];
            }
        }

        return null;
    }

    public function loadTranslations($index)
    {
        $lang = $this->lang;

        if (!$this->isLang($lang)) {
            return false;
        }

        $langFile = $this->langDir($lang).'/'.$index.'.json';
        if (!file_exists($langFile)) {
            return false;
        }

        $json = file_get_contents($langFile);
        $translations = json_decode($json, true);
        
        return $translations;
    }

    protected function loadDomain($domain)
    {
        $this->translations[$domain] = $this->loadTranslations($domain);
    }

    public function setDomain($domain)
    {
        if (ob_get_level()) {
            ob_flush(); // Flush output buffer
        }

        $this->domain = $domain;

        if (!isset($this->translations[$domain])) {
            $this->loadDomain($domain);
        }
    }

    /**
     * Translate a string. Returns the original string if no translation was found.
     */
    public function translate($id, $domain = null, $string = null)
    {
        if (empty($domain)) {
            $domain = $this->domain;
        }
        if (empty($string)) {
            $string = $id;
        }
        if (!isset($this->translations[$domain])) {
            $this->loadDomain($domain);
        }

        // Remove newlines and normalize spaces for matching
        $processedId = str_replace(["\r\n", "\n"], " ", $id);
        $processedId = preg_replace('/\s+/', ' ', $processedId);

        // Translations are stored under the English text, whose internal
        // links have no language prefix
        $root = $this->linkRoot();
        $processedId = LanguageRoute::unlocalizeLinks($processedId, $root, $this->lang);

        if (isset($this->translations[$domain][$processedId]) &&
            is_string($this->translations[$domain][$processedId]) &&
            ($this->translations[$domain][$processedId] !== "")) {
            $translated = $this->translations[$domain][$processedId];
            return LanguageRoute::localizeLinks($translated, $root, $this->lang, [$this, 'isLang']);
        } else {
            return $string;
        }
    }

    /**
     * The website root that internal links start with
     *
     * @return string
     */
    protected function linkRoot()
    {
        global $sitewide;

        return isset($sitewide['root']) ? $sitewide['root'] : '';
    }

    /**
     * Translate a HTML string. This includes a minimalist XML parser.
     * Can be provided a $translate callback to override default behaviour.
     * (Useful to extract strings from a file for instance.)
     */
    public function translateHtml($input, $translate = null)
    {
        if (empty($translate)) {
            $translate = array($this, 'translate');
        }

        $output = ''; // Output HTML string

        // Tags that doesn't contain translatable text
        $tagsBlacklist = array('script', 'style', 'kbd', 'code');

        // Attributes that can be translated
        $attrsWhitelist = array(
            'input' => array('placeholder', 'value', 'title'),
            'a' => array('title'),
            'img' => array('alt')
        );

        // Tags included in translation strings when used in <p>, <hX> or <li>
        $ignoredTags = array('a', 'kbd', 'strong', 'em', 'code', 'sup', 'sub');

        // Begin parsing input HTML
        $i = 0;
        $tagName = '';
        $l10nId = '';
        $l10nDisabled = false;
        while ($i < strlen($input)) {
            $char = $input[$i]; // Current char

            if ($char == '<') { // Tag node (<HERE>)
                $next = strpos($input, '>', $i);
                $tag = substr($input, $i + 1, $next - $i - 1);

                // Parse <tag>
                $attrsStart = strpos($tag, ' ');
                if ($attrsStart !== false) { // There are attributes specified
                    $tagName = substr($tag, 0, $attrsStart);
                    $attrs = substr($tag, $attrsStart + 1);

                    // Parse attributes only if it's interesting
                    // (translatable attributes or data-l10n-* attributes)
                    if (isset($attrsWhitelist[$tagName]) || strpos($attrs, 'data-l10n-') !== false) {
                        // Attributes that can be translated in this tag
                        if (isset($attrsWhitelist[$tagName])) {
                            $allowedAttrs = $attrsWhitelist[$tagName];
                        } else {
                            $allowedAttrs = array();
                        }

                        $tag = substr($tag, 0, $attrsStart + 1);

                        // Parse attributes, each either name="value" or a
                        // boolean name (e.g. <input disabled>) in any position
                        $j = 0;
                        while ($j < strlen($attrs)) {
                            if ($attrs[$j] == ' ') {
                                $j++;
                                continue;
                            }

                            if (!preg_match('#\G([a-zA-Z0-9:_-]+)(?:="([^"]*)")?(?=\s|/|$)#', $attrs, $match, 0, $j)) {
                                // Something we can't parse, so keep the rest as it is
                                break;
                            }

                            $name = $match[1];
                            $value = isset($match[2]) ? $match[2] : true;

                            if ($name == 'data-l10n-id') { // Set translation ID for this tag
                                $l10nId = $value;
                            }
                            if ($name == 'data-l10n-off') { // Disable translation for this tag
                                $l10nDisabled = true;
                            }
                            if ($name == 'type' && $value == 'hidden') {
                                $l10nDisabled = true;
                            }
                            if (in_array($name, $allowedAttrs) && is_string($value) && !$l10nDisabled) {
                                // Translate attribute
                                $tag .= ' '.$name.'="'.$translate($value, $this->domain, $value).'"';
                            } else {
                                $tag .= ' '.$match[0];
                            }
                            $j += strlen($match[0]);
                        }
                        if ($j < strlen($attrs)) { // Broke inside the loop, append the remaining chars
                            $tag .= substr($attrs, $j);
                        }
                    }
                } elseif (rtrim($tag, '/ ') != 'br') {
                    // No attributes in this tag
                    // Set current tag, if not a line break
                    $tagName = $tag;
                }

                $output .= '<'.$tag.'>';
            } else { // Text node (<tag>HERE</tag>)
                $next = strpos($input, '<', $i);
                if ($next === false) { // End Of File
                    $next = strlen($input);
                } elseif ($tagName == 'p' || $tagName == 'li' || preg_match('#^h[1-6]$#', $tagName)) {
                    // Do not process ignored tags in <p>, <hX> and <li>
                    $originalNext = $next;
                    $ignoredCount = 0;
                    do {
                        $found = false;
                        foreach ($ignoredTags as $ignoredTag) {
                            if (substr($input, $next + 1, strlen($ignoredTag)) == $ignoredTag) {
                                $nextChar = $input[$next + strlen($ignoredTag) + 1];
                                if ($nextChar == '>' || $nextChar == ' ') {
                                    $tagEnd = strpos($input, '</'.$ignoredTag.'>', $next);
                                    $next = strpos($input, '<', $tagEnd + 1);
                                    $ignoredCount++;
                                    $found = true;
                                    break;
                                }
                            }
                        }
                    } while ($found);

                    // Just one link in the <p> ? Don't ignore it.
                    if ($ignoredCount == 1 && substr($input, $originalNext, 3) == '<a ' && substr($input, $next - 4, 4) == '</a>') {
                        $next = $originalNext;
                    }
                } elseif (in_array($tagName, $tagsBlacklist)) {
                    // Avoid some bugs when < and > are present in script/style tags
                    $closeTag = '</'.$tagName.'>';
                    while (substr($input, $next, strlen($closeTag)) != $closeTag) {
                        $next = strpos($input, '<', $next + 1);
                    }
                }

                // Extract text to translate
                $text = substr($input, $i + 1, $next - $i - 1);
                if ((!in_array($tagName, $tagsBlacklist) || !empty($l10nId)) && !$l10nDisabled) {
                    $cleanedText = trim($text);
                    if (!empty($cleanedText) || !empty($l10nId)) {
                        if (empty($l10nId)) { // data-l10n-id attribute not set, use text as ID
                            $l10nId = $cleanedText;
                        }

                        // Properly re-inject whitespaces
                        $text = substr($text, 0, strpos($text, $cleanedText[0])) .
                            $translate($l10nId, $this->domain, $cleanedText) .
                            substr($text, strrpos($text, substr($cleanedText, -1)) + 1);
                    }
                }

                $output .= $text; // Append text to output

                // Reset per-tag vars
                $l10nId = '';
                $l10nDisabled = false;
            }

            $i = $next; // Jump to next interesting char
        }

        return $output;
    }

    /**
     * Begin to translate outputted HTML.
     */
    public function beginHtmlTranslation()
    {
        if (defined('HTML_I18N')) { // Do not allow nested output buffering
            return;
        }
        define('HTML_I18N', 1);

        ob_start(function ($input) {
            return $this->translateHtml($input);
        });
    }

    /**
     * End outputted HTML translation.
     */
    public function endHtmlTranslation()
    {
        if (!ob_get_level()) {
            return;
        }

        ob_end_flush();
    }

    public function getPageLang()
    {
        $lang = $this->routeDecision()['lang'];
        if (!$this->isLang($lang)) {
            $lang = 'en';
        }
        return $lang;
    }

    public function lang()
    {
        return $this->lang;
    }
}
