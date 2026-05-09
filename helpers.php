<?php

class QTemplate {
    private $vars = [];
    private $template;
    private $i18n = [];
    private $activeLang = "en";

    public function __construct($templateString) {
        $this->template = $templateString;
    }

    public function set($key, $value) {
        $this->vars[$key] = $value;
        return $this;
    }

    public function setI18n($i18n, $activeLang) {
        $this->i18n = $i18n;
        $this->activeLang = $activeLang;
        return $this;
    }

    public function render() {
        $output = $this->template;

        // 1. Handle raw content injections FIRST using strtr.
        $replace = [];
        $rawKeys = ['CONTENT', 'SIDEBAR', 'TRANSLATIONS', 'LANG_LIST', 'QWIKI_INFO'];
        foreach ($rawKeys as $key) {
            if (isset($this->vars[$key])) {
                $replace['{{' . $key . '}}'] = $this->vars[$key];
                $replace['{{ ' . $key . ' }}'] = $this->vars[$key];
            }
        }
        $output = str_replace(array_keys($replace), array_values($replace), $output);

        // 2. Resolve variables and translations recursively
        for ($i = 0; $i < 3; $i++) {
            $changed = false;
            $output = preg_replace_callback('/{{\s*(.*?)\s*}}/', function($matches) use (&$changed) {
                $raw = trim($matches[1]);
                
                if (in_array($raw, ['CONTENT', 'SIDEBAR', 'TRANSLATIONS', 'LANG_LIST', 'QWIKI_INFO'])) {
                    return $matches[0];
                }

                if (strpos($raw, 'translate:') === 0) {
                    $changed = true;
                    $parts = explode(':', $raw);
                    $key = strtolower(trim($parts[1] ?? ''));
                    $langCode = trim($parts[2] ?? 'SITE_LANG');
                    if ($langCode === 'SITE_LANG') $langCode = $this->activeLang;
                    return $this->i18n[$langCode][$key] ?? $matches[0];
                }

                $key = $raw;
                if (!isset($this->vars[$key])) return $matches[0];
                
                $changed = true;
                $val = $this->vars[$key];
                $rawKeys = ['CONTENT', 'SIDEBAR', 'TRANSLATIONS', 'LANG_LIST', 'QWIKI_INFO'];
                return in_array($key, $rawKeys) ? $val : htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
            }, $output);

            if (!$changed) break;
        }

        return $output;
    }
}

function get_wiki_sitemap($dir, $lang = 'en', $base = '') {
    $html = "<ul>";
    $items = scandir($dir);
    natcasesort($items);

    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || strpos($item, '__') === 0 || substr($item, -2) === '__') continue;
        
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        
        if (is_dir($path)) {
            $title = ucwords($item);
            $indexPath = $path . DIRECTORY_SEPARATOR . "index.md";
            if (file_exists($indexPath)) {
                $content = file_get_contents($indexPath);
                if (preg_match('/^#\s+(.+)$/m', $content, $matches)) $title = trim($matches[1]);
            }
            
            $relPath = ($base ? $base . '/' : '') . $item;
            $html .= "<li><a href='?page=" . urlencode($relPath . "/index") . "'><strong>$title</strong></a>";
            $html .= get_wiki_sitemap($path, $lang, $relPath);
            $html .= "</li>";
        } else {
            if (pathinfo($item, PATHINFO_EXTENSION) !== 'md') continue;
            
            $filename = pathinfo($item, PATHINFO_FILENAME);
            if (strpos($filename, '.') !== false) continue;
            if ($filename === 'index') continue;

            $content = file_get_contents($path);
            $title = ucwords(str_replace(['-', '_'], ' ', $filename));
            if (preg_match('/^#\s+(.+)$/m', $content, $matches)) $title = trim($matches[1]);
            
            $linkPath = ($base ? $base . '/' : '') . $filename;
            $html .= "<li><a href='?page=" . urlencode($linkPath) . "'>$title</a></li>";
        }
    }
    
    $html .= "</ul>";
    return ($html === "<ul></ul>") ? "" : $html;
}

function get_available_translations($slug, $wikiRoot, $i18n) {
    $dir = dirname($wikiRoot . DIRECTORY_SEPARATOR . $slug);
    $baseName = basename($slug);
    $translations = [];
    if (!is_dir($dir)) return [];
    
    $items = scandir($dir);
    foreach ($items as $item) {
        $filename = pathinfo($item, PATHINFO_FILENAME);
        $parts = explode(".", $filename);
        if ($parts[0] === $baseName && isset($parts[1])) {
            $langCode = $parts[1];
            $translations[$langCode] = $i18n[$langCode]['lang_name'] ?? strtoupper($langCode);
        }
    }
    return $translations;
}
