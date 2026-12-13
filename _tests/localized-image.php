<?php

/**
 * _tests/localized-image.php
 * Checks L10n::localizedImage() picks a localized screenshot when one
 * exists for the page language and falls back to the original otherwise.
 * Run as `php _tests/localized-image.php`.
 */

require_once __DIR__ . '/../_backend/vendor/autoload.php';

echo "###################################\n";
echo "Starting localized image checks\n";
echo "###################################\n";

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

// Point the lookup at a scratch images/ tree with a few localized files
$imagesDirectory = sys_get_temp_dir() . '/elementary-localized-image-' . uniqid();
$fixtures = array(
    'screenshots/fr/desktop.jpg',
    'screenshots/pt_BR/mail.png',
    'screenshots/pt/mail.png',
    'screenshots/pt/files.png',
    'screenshots/hu/desktop.jpg',
    'fr/preview.png',
);

$originalImagesDirectory = \App\Lib\L10n::$imagesDirectory;
\App\Lib\L10n::$imagesDirectory = $imagesDirectory;

foreach ($fixtures as $fixture) {
    $path = $imagesDirectory . '/' . $fixture;
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0777, true);
    }
    file_put_contents($path, '');
}

$french = new \App\Lib\L10n('fr');
$english = new \App\Lib\L10n('en');
$brazilian = new \App\Lib\L10n('pt_BR');

check(
    'localized screenshot used',
    $french->localizedImage('images/screenshots/desktop.jpg'),
    'images/screenshots/fr/desktop.jpg'
);
check(
    'missing localized screenshot falls back to original',
    $french->localizedImage('images/screenshots/files.png'),
    'images/screenshots/files.png'
);
check(
    'english keeps original',
    $english->localizedImage('images/screenshots/desktop.jpg'),
    'images/screenshots/desktop.jpg'
);
check(
    'region code wins over base language',
    $brazilian->localizedImage('images/screenshots/mail.png'),
    'images/screenshots/pt_BR/mail.png'
);
check(
    'base language used when region code is missing',
    $brazilian->localizedImage('images/screenshots/files.png'),
    'images/screenshots/pt/files.png'
);
check(
    'unknown language keeps original',
    $french->localizedImage('images/screenshots/desktop.jpg', 'hu'),
    'images/screenshots/desktop.jpg'
);
check(
    'image without category',
    $french->localizedImage('images/preview.png'),
    'images/fr/preview.png'
);
check(
    'non image path untouched',
    $french->localizedImage('scripts/main.js'),
    'scripts/main.js'
);
check(
    'path traversal untouched',
    $french->localizedImage('images/../secret.png'),
    'images/../secret.png'
);

foreach ($fixtures as $fixture) {
    unlink($imagesDirectory . '/' . $fixture);
}
rmdir($imagesDirectory . '/screenshots/fr');
rmdir($imagesDirectory . '/screenshots/pt_BR');
rmdir($imagesDirectory . '/screenshots/pt');
rmdir($imagesDirectory . '/screenshots/hu');
rmdir($imagesDirectory . '/screenshots');
rmdir($imagesDirectory . '/fr');
rmdir($imagesDirectory);
\App\Lib\L10n::$imagesDirectory = $originalImagesDirectory;

if ($failures > 0) {
    echo $failures . " check(s) failed\n";
    exit(1);
}

echo "###################################\n";
echo "Localized image checks complete!\n";
echo "###################################\n";
