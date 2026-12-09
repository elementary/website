<?php

/**
 * _tests/html-translation.php
 * Checks which parts of some HTML L10n::translateHtml() offers for
 * translation, and that it leaves the markup as it was.
 * Run as `php _tests/html-translation.php`.
 */

require_once __DIR__ . '/../_backend/vendor/autoload.php';

echo "################################\n";
echo "Starting HTML translation checks\n";
echo "################################\n";

$failures = 0;

function check($label, $actual, $expected)
{
    global $failures;
    if ($actual !== $expected) {
        $failures++;
        echo 'FAIL: ' . $label . "\n";
        echo '  expected: ' . var_export($expected, true) . "\n";
        echo '  actual:   ' . var_export($actual, true) . "\n";
    }
}

/**
 * Translates some HTML, wrapping each translated string in [ ]
 *
 * @param  string $html The HTML
 * @return array        [output HTML, strings offered for translation]
 */
function translate($html)
{
    $l10n = new \App\Lib\L10n('en');
    $seen = [];
    $output = $l10n->translateHtml($html, function ($id, $domain, $string) use (&$seen) {
        $seen[] = $id;
        return '[' . $string . ']';
    });
    return [$output, $seen];
}

check('text', translate('<p>Hello</p>'), ['<p>[Hello]</p>', ['Hello']]);
check('title translated', translate('<a href="/x" title="Tip">Go</a>'), ['<a  href="/x" title="[Tip]">[Go]</a>', ['Tip', 'Go']]);
check('off as last attribute', translate('<a href="/x" title="Tip" data-l10n-off>Go</a>')[1], ['Tip']);
check('off before title', translate('<a href="/x" data-l10n-off title="Tip">Go</a>'), ['<a  href="/x" data-l10n-off title="Tip">Go</a>', []]);
check('off before alt', translate('<img src="a.png" data-l10n-off alt="Firefox" />'), ['<img  src="a.png" data-l10n-off alt="Firefox"/>', []]);
check('off on its own', translate('<h3 data-l10n-off>Plausible</h3>'), ['<h3  data-l10n-off>Plausible</h3>', []]);
check('boolean before placeholder', translate('<input disabled placeholder="Name">')[1], ['Name']);
check('boolean last', translate('<input placeholder="Name" disabled>'), ['<input  placeholder="[Name]" disabled>', ['Name']]);
check('self-closing alt', translate('<img alt="Logo"/>'), ['<img  alt="[Logo]"/>', ['Logo']]);
check('hidden input', translate('<input type="hidden" value="secret">')[1], []);
check('l10n id', translate('<p data-l10n-id="greeting">Hello</p>')[1], ['greeting']);
check('unquoted kept as is', translate("<img src='a.png' alt='x'>"), ["<img src='a.png' alt='x'>", []]);
check('newline kept as is', translate("<img alt=\"Logo\"\n  src=\"a.png\">"), ["<img  alt=\"[Logo]\"\n  src=\"a.png\">", ['Logo']]);

if ($failures > 0) {
    echo $failures . " check(s) failed\n";
    exit(1);
}

echo "#################################\n";
echo "HTML translation checks complete!\n";
echo "#################################\n";
