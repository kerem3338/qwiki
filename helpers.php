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
        // This merges the Markdown body, Sidebar, and Translation list into the template.
        $replace = [];
        $rawKeys = ['CONTENT', 'SIDEBAR', 'TRANSLATIONS'];
        foreach ($rawKeys as $key) {
            if (isset($this->vars[$key])) {
                $replace['{{' . $key . '}}'] = $this->vars[$key];
                $replace['{{ ' . $key . ' }}'] = $this->vars[$key];
            }
        }
        $output = strtr($output, $replace);

        // 2. Resolve variables and translations recursively on the full merged output.
        // (Max 3 levels to resolve tags within variables or translated strings)
        for ($i = 0; $i < 3; $i++) {
            $changed = false;
            $output = preg_replace_callback('/{{\s*(.*?)\s*}}/', function($matches) use (&$changed) {
                $raw = trim($matches[1]);
                
                // Do not re-process raw injection keys if they appear as text in the content.
                if (in_array($raw, ['CONTENT', 'SIDEBAR', 'TRANSLATIONS'])) {
                    return $matches[0];
                }

                // Support {{ translate:KEY:LANG }} or {{ translate:KEY:SITE_LANG }}
                if (strpos($raw, 'translate:') === 0) {
                    $changed = true;
                    $parts = explode(':', $raw);
                    $key = strtolower(trim($parts[1] ?? ''));
                    $langCode = trim($parts[2] ?? 'SITE_LANG');
                    
                    if ($langCode === 'SITE_LANG') {
                        $langCode = $this->activeLang;
                    }
                    
                    return $this->i18n[$langCode][$key] ?? $matches[0];
                }

                $key = $raw;
                if (!isset($this->vars[$key])) return $matches[0];
                
                $changed = true;
                $val = $this->vars[$key];
                return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
            }, $output);

            if (!$changed) break;
        }

        return $output;
    }
}

function get_wiki_sitemap($dir, $activeLang = "en", $base = "") {
    $html = "<ul>";
    $items = array_diff(scandir($dir), [".", "..", "404.md", "sidebar.md"]);
    
    $processedSlugs = [];

    foreach ($items as $item) {
        if (strpos($item, "__") === 0 && substr($item, -2) === "__") continue;
        
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            $folderTitle = ucwords(str_replace(["-", "_"], " ", $item));
            $slug = $base . $item;
            
            $indexPath = $path . DIRECTORY_SEPARATOR . "index." . $activeLang . ".md";
            if (!file_exists($indexPath)) $indexPath = $path . DIRECTORY_SEPARATOR . "index.md";
            
            if (file_exists($indexPath)) {
                $indexContent = file_get_contents($indexPath);
                if (preg_match('/^#\s+(.+)$/m', $indexContent, $matches)) {
                    $folderTitle = trim($matches[1]);
                }
                $html .= "<li><a href='?page=" . urlencode($slug . "/index") . "'><strong>" . htmlspecialchars($folderTitle) . "</strong></a>" . get_wiki_sitemap($path, $activeLang, $slug . "/") . "</li>";
            } else {
                $html .= "<li><strong>" . htmlspecialchars($folderTitle) . "</strong>" . get_wiki_sitemap($path, $activeLang, $slug . "/") . "</li>";
            }
        } else if (pathinfo($item, PATHINFO_EXTENSION) === "md") {
            $filename = pathinfo($item, PATHINFO_FILENAME);
            $parts = explode(".", $filename);
            $slug = $parts[0];
            
            if (in_array($slug, $processedSlugs)) continue;
            if ($slug === "index" && $base !== "") continue;
            
            $processedSlugs[] = $slug;
            
            $bestFile = $slug . "." . $activeLang . ".md";
            if (!file_exists($dir . DIRECTORY_SEPARATOR . $bestFile)) {
                $bestFile = $slug . ".md";
                if (!file_exists($dir . DIRECTORY_SEPARATOR . $bestFile)) continue;
            }
            
            $pageContent = file_get_contents($dir . DIRECTORY_SEPARATOR . $bestFile);
            $title = ucwords(str_replace(["-", "_"], " ", $slug));
            if (preg_match('/^#\s+(.+)$/m', $pageContent, $matches)) {
                $title = trim($matches[1]);
            }
            
            $html .= "<li><a href='?page=" . urlencode($base . $slug) . "'>" . htmlspecialchars($title) . "</a></li>";
        }
    }
    return $html . "</ul>";
}

function get_available_translations($slug, $wikiRoot, $i18n) {
    $translations = [];
    $fullPath = $wikiRoot . DIRECTORY_SEPARATOR . $slug;
    $dir = dirname($fullPath);
    $baseName = basename($slug);
    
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
