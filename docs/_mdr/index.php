<?php

require_once __DIR__.'/settings.php';

if (is_readable($Request['Directory']) ||
    is_readable($Request['Markdown'])
) {
    if (is_dir($Request['Directory'])) {
        // List pages

        // Header
        require_once $MDR['Core'].'/function.url_to_title.php';
        $page['title'] = url_to_title(basename($Request['Directory']));
        $page['styles'][] = 'styles/docs-index.css';
        include $Templates['Header'];
        echo '<main class="row docs-index" aria-labelledby="docs-index-title">';
        echo '<h1 id="docs-index-title" data-l10n-off>'.htmlspecialchars($page['title']).'</h1>';

        // Find Suitable Files
        require_once $MDR['Core'].'/function.find_files.php';
        $Files = Find_Files($Request['Directory']);
        ksort($Files);

        require_once $MDR['Core'].'/function.title_files.php';
        $Files = Title_Files($Files);

        // List suitable files, or error accordingly.
        if (empty($Files)) {
            // Don't 404, because the directory does exist.
            echo '<p>'.$Lang['en']['NO_FILES_IN_DIRECTORY'].'</p>';
        } else {
            $Summaries = array(
                '/docs/code' => 'Find links to the developer reference and contributor guide.',
                '/docs/installation' => 'Check system requirements, prepare an installer, and install elementary OS.',
                '/docs/learning-the-basics' => 'Learn to navigate the desktop, windows, and workspaces.',
            );
            require_once $MDR['Core'].'/function.list_files.php';
            echo List_Files($Files, true, false, $Summaries);
        }

        // Footer
        echo '</main>';
        include $Templates['Footer'];
    } else {
        // Render the file

        if (is_readable($Request['Directory'])) {
            // Apparently this isn't a directory, just a poorly named file.
            $Content = file_get_contents($Request['Directory']);
            $Request['Source'] = $Request['Directory'];
        } else {
            $Content = file_get_contents($Request['Markdown']);
            $Request['Source'] = $Request['Markdown'];
        }
        $Request['Source'] = str_replace($MDR['Root'], '', $Request['Source']);

        require_once $MDR['Core'].'/function.url_to_title.php';
        $page['title'] = url_to_title(basename($Request['Source'], '.md'));

        // Syntax highlighting
        $page['scripts'] = array(
            'scripts/docs/main.js'
        );

        $page['styles'] = array(
            'styles/solarized_light.css',
            'styles/solarized_dark_bash.css',
            'styles/docs.css'
        );

        include $Templates['Header'];
        echo '<div class="row docs">';
        include $Templates['Alert'];

        $Parsedown = new ParsedownExtra();
        $Content = $Parsedown->text($Content);
        $Content = str_replace('⌘', '&#8984;', $Content);
        $Content = str_replace('{#release_filename}', $config['release_filename'], $Content);
        $Content = str_replace('{#release_sha256}', $config['release_sha256'], $Content);
        $Content = str_replace('{#release_arm_filename}', $config['release_arm_filename'], $Content);
        $Content = str_replace('{#release_arm_sha256}', $config['release_arm_sha256'], $Content);
        $Content = str_replace('{#release_faq}', $config['release_faq'], $Content);

        // Replace any of the scripts specified in the markdown with our cache-busted versions
        // from the manifest
        $scriptPattern = '/src\s*=\s*"(scripts.*.js)"/';
        $Content = preg_replace_callback($scriptPattern, function ($match) use ($scriptsManifest) {
            return str_replace($match[1], $scriptsManifest[$match[1]], $match[0]);
        }, $Content);

        // Markdown can't use lang-root, so give its internal links the page's language
        $Content = \App\Lib\LanguageRoute::localizeLinks($Content, $sitewide['root'], $page['lang'], [$l10n, 'isLang']);

        $Content = $l10n->translateHtml($Content);
        echo $Content;

        echo '</div>';
        include $Templates['Footer'];
    }
} else {
    // Page not found
    header($_SERVER['SERVER_PROTOCOL'].' 404 Not Found');
    include $MDR['Root'].'/404.php';
}
