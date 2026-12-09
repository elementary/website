<?php

if (!isset($l10n)) {
    $l10n = new \App\Lib\L10n();
}
$page['lang'] = $l10n->lang();
if (!isset($page['lang'])) {
    $page['lang'] = 'en';
}

$page['lang-root'] = $sitewide['root'];
if ($page['lang'] != 'en') {
    $page['lang-root'] .= $page['lang'].'/';
}
if (!isset($page['path'])) {
    $page['path'] = \App\Lib\LanguageRoute::parse(str_replace($sitewide['root'], '/', $sitewide['path']))['rest'];
}
if (!isset($page['name'])) {
    $page['name'] = trim(preg_replace('#\.php$#', '', $page['path']), '/');
    if (empty($page['name'])) {
        $page['name'] = 'index';
    }
}
if (isset($page['title'])) {
    $page['title'] = $l10n->translate($page['title'], $page['name']);
}

if (!isset($page['styles'])) {
    $page['styles'] = array();
}
if (!isset($page['script-plugins'])) {
    $page['script-plugins'] = array();
}
if (!isset($page['scripts'])) {
    $page['scripts'] = array();
}

$scriptsManifest = json_decode(file_get_contents(__DIR__.'/../scripts/manifest.json', true), true);
$stylesManifest = json_decode(file_get_contents(__DIR__.'/../styles/manifest.json', true), true);

$l10n->init();
$l10n->setDomain('layout');
$l10n->beginHtmlTranslation();

?>

<!doctype html>
<!--[if IE]><html lang="<?php echo $page['lang']; ?>" class="ie-legacy"><![endif]-->
<!--[if !IE]><!--><html lang="<?php echo $page['lang']; ?>"><!--<![endif]-->
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0">

        <meta name="description" content="<?php echo !empty($page['description']) ? $page['description'] : $sitewide['description']; ?>">
        <meta name="author"      content="<?php echo !empty($page['author']) ? $page['author'] : $sitewide['author']; ?>">

        <?php if (!empty($page['theme-color'])) { ?>
        <meta name="theme-color" content="<?php echo $page['theme-color']; ?>">
        <?php } ?>

        <meta name="twitter:card"        content="summary_large_image">
        <meta name="twitter:site"        content="@elementary">
        <meta name="twitter:creator"     content="@elementary">

        <meta property="og:title"       content="<?php echo !empty($page['title']) ? $page['title'] : $sitewide['title']; ?>" />
        <meta property="og:description" content="<?php echo !empty($page['description']) ? $page['description'] : $sitewide['description']; ?>" />
        <meta property="og:image"       content="<?php echo !empty($page['image']) ? $page['image'] : $sitewide['image']; ?>" />

        <meta itemprop="name"        content="<?php echo !empty($page['title']) ? $page['title'] : $sitewide['title']; ?>" />
        <meta itemprop="description" content="<?php echo !empty($page['description']) ? $page['description'] : $sitewide['description']; ?>" />
        <meta itemprop="image"       content="<?php echo !empty($page['image']) ? $page['image'] : $sitewide['image']; ?>" />

        <meta name="apple-mobile-web-app-title" content="elementary">
        <link rel="manifest" href="/manifest.json">

        <title data-l10n-off><?php echo !empty($page['title']) ? $page['title'] : $sitewide['title']; ?></title>

        <base href="<?php echo $sitewide['root']; ?>">

        <link rel="shortcut icon" href="favicon.ico">
        <link rel="apple-touch-icon" href="images/launcher-icons/apple-touch-icon.png">
        <link rel="icon" type="image/png" href="images/favicon.png" sizes="256x256">

        <?php if (!in_array($page['name'], ['403', '404', '410', 'capnet-assist'], true)) { ?>
        <link rel="canonical" href="<?php echo \App\Lib\LanguageRoute::url($page['lang'], $page['path']); ?>">
            <?php foreach ($l10n->listLangs() as $langCode => $langName) { ?>
        <link rel="alternate" hreflang="<?php echo str_replace('_', '-', $langCode); ?>" href="<?php echo \App\Lib\LanguageRoute::url($langCode, $page['path']); ?>">
            <?php } ?>
        <link rel="alternate" hreflang="x-default" href="<?php echo \App\Lib\LanguageRoute::url('en', $page['path']); ?>">
        <?php } ?>

        <link rel="stylesheet" href="https://pro.fontawesome.com/releases/v5.15.4/css/all.css" integrity="sha384-rqn26AG5Pj86AF4SO72RK5fyefcQ/x32DNQfChxWvbXIyXFePlEktwD18fEz+kQU" crossorigin="anonymous">
        <link rel="stylesheet" type="text/css" media="all" href="<?php echo $stylesManifest["styles/main.css"]?>">

        <?php foreach ($page['styles'] as $style) { ?>
        <link rel="stylesheet" type="text/css" media="all" href="<?php echo $stylesManifest[$style]?>">
        <?php } ?>

        <?php if (!isset($scriptless) || $scriptless === false) { ?>
        <script src="<?php echo $scriptsManifest["scripts/runtime.js"]?>"></script>
        <script src="<?php echo $scriptsManifest["scripts/main.js"]?>" async></script>

            <?php if (!empty($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] == 'elementary.io') { ?>
        <script async defer data-domain="elementary.io" src="https://plausible.io/js/script.js"></script>
            <?php } ?>
        <script>window.plausible = window.plausible || function() { (window.plausible.q = window.plausible.q || []).push(arguments) }</script>

            <?php
            // loads all async javascript tags here
            foreach ($page['scripts'] as $one => $two) {
                $src = (!is_string($one)) ? $two : $one;
                $atr = (is_array($two)) ? $two : array();

                if (!isset($atr['async'])) {
                    $atr['async'] = true;
                }

                $atr_string = "";
                foreach ($atr as $name => $setting) {
                    if (is_bool($setting) && $setting === true) {
                        $atr_string .= ' ' . $name;
                    } elseif (!is_bool($setting)) {
                        $atr_string .= ' ' . $name . '="' . $setting . '"';
                    }
                }
                ?>
        <script src="<?php echo $scriptsManifest[$src] ?>"<?php echo $atr_string ?>></script>
            <?php } ?>
        <?php } ?>
    </head>
    <body class="page-<?php echo $page['name']; ?>">
        <nav>
            <button class="menu-button" title="Toggle navigation menu" aria-label="Toggle navigation menu" aria-expanded="false"><?php include __DIR__.'/../images/menu.svg'; ?></button>
            <div class="nav-content">
                <ul>
                    <li><a href="<?php echo $page['lang-root']; ?>" class="logomark" aria-label="Home"><span aria-hidden="true"><?php include __DIR__.'/../images/logomark.svg'; ?></span></a></li>
                    <li><a href="<?php echo $page['lang-root'].'support'; ?>">Support</a></li>
                    <li><a href="https://developer.elementary.io" target="_self">Developer</a></li>
                    <li><a href="<?php echo $page['lang-root'].'get-involved'; ?>">Get Involved</a></li>
                    <li><a href="https://store.elementary.io" target="_self">Store</a></li>
                    <li><a href="https://blog.elementary.io" target="_self">Blog</a></li>
                </ul>
                <ul class="right">
                    <li><a href="https://youtube.com/user/elementaryproject" target="_blank" rel="noopener" data-l10n-off aria-label="YouTube" title="YouTube"><i aria-hidden="true" class="fab fa-youtube"></i></a></li>
                    <li><a href="https://mastodon.social/@elementary" target="_blank" rel="noopener me" data-l10n-off aria-label="Mastodon" title="Mastodon"><i aria-hidden="true" class="fab fa-mastodon"></i></a></li>
                    <li><a href="https://discord.gg/pCenUBu" target="_blank" rel="noopener" data-l10n-off aria-label="Discord" title="Discord"><i aria-hidden="true" class="fab fa-discord"></i></a></li>
                </ul>
            </div>
        </nav>

        <noscript>
            <div id="js-alert">
                <p><strong>JavaScript is required</strong> for parts of this site, like downloading elementary OS and some interactive components.</p>
            </div>
        </noscript>

        <div id="content-container">

<?php

$l10n->setDomain($page['name']);
