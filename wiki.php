<?php
define("QW_VERSION", "0.0.1");

if (!file_exists("config.php") || !file_exists("Parsedown.php") || !file_exists("helpers.php") || !file_exists("locales.php")) {
    die("Error: Missing core files (config.php, helpers.php, etc.).");
}

include_once "config.php";
include_once "Parsedown.php";
include_once "helpers.php";

//=============================================================//

if (!is_dir(QW_DIR_WIKI)) {
    mkdir(QW_DIR_WIKI, 0755, true);
}

$i18n = include "locales.php";

$userLang = $_GET['lang'] ?? $_COOKIE['qwiki_lang'] ?? QW_DEFAULT_LANG;
$activeLang = (isset($i18n[$userLang])) ? $userLang : "en";

if (isset($_GET['lang']) && $_GET['lang'] === $activeLang) {
    setcookie('qwiki_lang', $activeLang, time() + (86400 * 30), "/", "", false, true);
}
$lang = $i18n[$activeLang];

$requestedPage = $_GET["page"] ?? QW_PAGE_INDEX;
$requestedPage = preg_replace('/[^a-zA-Z0-9\/_-]/', '', $requestedPage);
$requestedPage = trim($requestedPage, "/");

if ($requestedPage === "__wiki__/info" && QW_DISABLE_INFO_PAGE) {
    $requestedPage = QW_PAGE_404;
}

$segments = array_filter(explode("/", $requestedPage), function ($s) {
    return $s !== "" && $s !== "." && $s !== "..";
});
$safePagePath = implode(DIRECTORY_SEPARATOR, $segments) ?: QW_PAGE_INDEX;

$filePath = null;
$candidates = [
    QW_DIR_WIKI . DIRECTORY_SEPARATOR . $safePagePath . "." . $userLang . ".md",
    QW_DIR_WIKI . DIRECTORY_SEPARATOR . $safePagePath . "." . $activeLang . ".md",
    QW_DIR_WIKI . DIRECTORY_SEPARATOR . $safePagePath . ".md"
];

foreach ($candidates as $candidate) {
    if (file_exists($candidate)) {
        $filePath = $candidate;
        break;
    }
}

if (!$filePath) {
    $filePath = QW_DIR_WIKI . DIRECTORY_SEPARATOR . QW_PAGE_404 . ".md";
}

$markdown = file_exists($filePath) ? file_get_contents($filePath) : "# " . $lang['404_title'] . "\n" . $lang['404_body'];

if (file_exists($filePath)) {
    $fileModTimestamp = filemtime($filePath);
    $fileCreationTimestamp = filectime($filePath);
} else {
    $fileModTimestamp = time();
    $fileCreationTimestamp = time();
}

$parsedown = new Parsedown();
// Resolve wiki-links [[slug|title]] or [[slug]] BEFORE Markdown parsing
// to avoid issues with special characters like underscores in slugs.
$content = preg_replace_callback('/\[\[([^|\]]+)(?:\|([^\]]+))?\]\]/', function($matches) use ($safePagePath) {
    $slug = trim($matches[1]);
    $title = isset($matches[2]) ? trim($matches[2]) : $slug;
    
    // Resolve relative paths
    $page = $slug;
    if (strpos($slug, './') === 0 || strpos($slug, '../') === 0) {
        $dir = dirname($safePagePath);
        $parts = array_filter(explode('/', $dir . '/' . $slug), function($p) { return $p !== '' && $p !== '.'; });
        $stack = [];
        foreach ($parts as $part) {
            if ($part === '..') {
                array_pop($stack);
            } else {
                $stack[] = $part;
            }
        }
        $page = implode('/', $stack);
    }
    
    return '<a href="?page=' . urlencode($page) . '">' . $title . '</a>';
}, $markdown);

$contentHtml = $parsedown->text($content);

$title = QW_SITE_NAME;
if (preg_match('/<h1>(.*?)<\/h1>/', $contentHtml, $matches)) {
    $title = html_entity_decode(strip_tags($matches[1]), ENT_QUOTES, 'UTF-8') . " | " . QW_SITE_NAME;
}

$translations = get_available_translations($safePagePath, QW_DIR_WIKI, $i18n);
unset($translations[$activeLang]);

$translationsHtml = "";
if (!empty($translations)) {
    $translationsHtml = '<div class="page-translations"><em>' . $lang['available_in'] . ': </em>';
    foreach ($translations as $code => $name) {
        $translationsHtml .= '<a href="?page=' . urlencode($requestedPage) . '&lang=' . $code . '">' . htmlspecialchars($name) . '</a> ';
    }
    $translationsHtml .= '</div>';
}

$sidebarPath = QW_DIR_WIKI . DIRECTORY_SEPARATOR . "sidebar.md";
if (file_exists($sidebarPath)) {
    $sidebarHtml = $parsedown->text(file_get_contents($sidebarPath));
} else {
    $sidebarHtml = get_wiki_sitemap(QW_DIR_WIKI, $activeLang);
}

$langListHtml = "";
foreach ($i18n as $code => $data) {
    $langListHtml .= '<li><a href="?page=' . urlencode($requestedPage) . '&lang=' . $code . '">' . htmlspecialchars($data['lang_name']) . '</a></li>';
}

$htmlTemplate = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{TITLE}}</title>
    <style>
        :root {
            --dw-bg: #fff; --dw-page-bg: #fff; --dw-border: #ccc;
            --dw-text: #333; --dw-link: #0000ee; --dw-link-hover: #0000ff;
            --dw-header-bg: #eee; --dw-trace-bg: #f5f5f5; --dw-sidebar-bg: #f9f9f9;
        }
        body { font-family: Arial, sans-serif; background-color: var(--dw-bg); color: var(--dw-text); margin: 0; padding: 0; display: flex; flex-direction: column; min-height: 100vh; }
        header { padding: 10px 20px; border-bottom: 1px solid var(--dw-border); display: flex; justify-content: space-between; align-items: center; }
        header h1 { margin: 0; font-size: 1.5rem; }
        .trace { background-color: var(--dw-trace-bg); padding: 5px 20px; font-size: 0.8rem; border-bottom: 1px solid var(--dw-border); }
        .wrapper { display: flex; flex: 1; max-width: 1200px; margin: 0 auto; width: 100%; }
        aside { width: 250px; padding: 20px; background-color: var(--dw-sidebar-bg); border-right: 1px solid var(--dw-border); }
        aside h3 { font-size: 1rem; border-bottom: 1px solid #ccc; padding-bottom: 5px; margin-top: 0; }
        aside ul { list-style: none; padding: 0; margin-bottom: 20px; }
        aside ul ul { padding-left: 15px; font-size: 0.9em; margin-bottom: 0; }
        aside li { margin-bottom: 5px; }
        aside a { text-decoration: none; color: var(--dw-link); font-size: 0.9rem; }
        main { flex: 1; padding: 20px 40px; background: var(--dw-page-bg); position: relative; }
        .page-translations { margin-bottom: 20px; padding: 10px; background: #f9f9f9; border: 1px solid #eee; font-size: 0.85rem; }
        .page-translations a { margin-left: 10px; text-decoration: none; font-weight: bold; }
        .prose h1 { border-bottom: 2px solid #ccc; padding-bottom: 5px; }
        .prose h2 { border-bottom: 1px solid #ccc; padding-bottom: 3px; margin-top: 2rem; }
        .prose a { color: var(--dw-link); text-decoration: none; }
        .prose a:hover { text-decoration: underline; }
        .prose blockquote { border-left: 3px solid #ccc; padding-left: 15px; margin: 20px 0; font-style: italic; color: #666; }
        .prose pre { background: #f8f8f8; border: 1px solid #ddd; padding: 10px; overflow-x: auto; font-family: monospace; }
        .prose code { background: #f4f4f4; padding: 2px 4px; border-radius: 3px; font-family: monospace; }
        footer { padding: 20px; border-top: 1px solid var(--dw-border); text-align: right; font-size: 0.8rem; color: #666; }
        .footer-logo { font-weight: bold; color: #ccc; cursor: pointer; }
        @media (max-width: 768px) { .wrapper { flex-direction: column; } aside { width: 100%; border-right: none; border-bottom: 1px solid var(--dw-border); } }
    </style>
</head>
<body>
    <header>
        <div class="site-header">
            <h1><a href="?page=index" style="text-decoration:none; color:inherit;">{{SITE_NAME}}</a></h1>
            <small>{{SITE_TAGLINE}}</small>
        </div>
    </header>
    <div class="trace">
        {{L_TRACE}}: <a href="?page=index">{{L_START}}</a> » {{PAGE_BREADCRUMB}}
    </div>
    <div class="wrapper">
        <aside>
            <h3>{{L_NAV}}</h3>
            {{SIDEBAR}}

            <h3>{{L_LANGS}}</h3>
            <ul>
                {{LANG_LIST}}
            </ul>
        </aside>
        <main>
            {{TRANSLATIONS}}
            <article class="prose">{{CONTENT}}</article>
        </main>
    </div>
    <footer>
        <div class="footer-info">{{L_LAST_MOD}}: {{LAST_MOD}}</div>
        <div class="footer-info">{{L_CREATION}}: {{CREATION}}</div>
        <div class="footer-logo" onclick="window.location.href='https://github.com/kerem3338/qwiki';">{{L_DRIVEN_BY}} Qwiki</div>
    </footer>
</body>
</html>
HTML;

$tpl = new QTemplate($htmlTemplate);
$tpl->setI18n($i18n, $activeLang);
$tpl->set("TITLE", $title)->set("SITE_NAME", QW_SITE_NAME)->set("SITE_TAGLINE", QW_SITE_TAGLINE);
$tpl->set("QWIKI_INFO", sprintf(
    "Qwiki %s - Modular Markdown Wiki Engine<br>Running on %s<br>Memory Usage: %.2f MB
<br>Server Software: %s<br><br>QWiki is licensed under The MIT License",
    QW_VERSION,
    php_uname('s'),
    memory_get_usage() / 1048576,
    $_SERVER['SERVER_SOFTWARE']
));
$tpl->set("CONTENT", $contentHtml)->set("SIDEBAR", $sidebarHtml)->set("PAGE", $requestedPage ?: QW_PAGE_INDEX);
$tpl->set("TRANSLATIONS", $translationsHtml)->set("LANG_LIST", $langListHtml);
$tpl->set("PAGE_BREADCRUMB", str_replace(DIRECTORY_SEPARATOR, " » ", $safePagePath ?: QW_PAGE_INDEX));
$tpl->set("L_NAV", $lang['nav'])->set("L_HOME", $lang['home'])->set("L_ABOUT", $lang['about']);
$tpl->set("L_LANGS", $lang['langs'])->set("L_TRACE", $lang['trace'])->set("L_START", $lang['start']);
$tpl->set("L_LAST_MOD", $lang['last_mod'])->set("L_DRIVEN_BY", $lang['driven_by']);

// File timestamps
$modTime = filemtime($filePath);
$createTime = filectime($filePath);

$tpl->set("L_CREATION", $lang['creation'] ?? "Created");
$tpl->set("LAST_MOD", date("Y/m/d H:i", $modTime));
$tpl->set("CREATION", date("Y/m/d H:i", $createTime));

echo $tpl->render();