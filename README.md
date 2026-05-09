# Qwiki

Qwiki is a lightweight, modular, and localization-ready wiki engine that turns your Markdown files into a beautiful knowledge base. Inspired by DokuWiki, built for simplicity and modern performance.

## Features
- **Zero Database**: Pure Markdown-based content management.
- **Dynamic Localization**: Automatic language detection and fallback.
- **Modular Config**: Centralized settings in `config.php`.
- **Recursive Sitemap**: Automatic nested sidebar generation.
- **Advanced Templating**: Recursive tag resolution (translations, system info, etc.).
- **Relative Linking**: Native support for `[[./page]]` and `[[../page]]`.
- **Responsive UI**: Modern two-column layout with mobile-first design.

## Installation
```bash
git clone https://github.com/kerem3338/qwiki.git
```
Then just create a `wiki/` directory and start dropping `.md` files.

## Configuration
All settings are managed in `config.php`:
```php
define("QW_SITE_NAME", "My Wiki");
define("QW_DIR_WIKI", "my_content_folder");
define("QW_VERSION", "0.0.1");
```

## Localization
Translate any page by creating a file with the language code suffix:
- `about.md` (English default)
- `about.tr.md` (Turkish version)

## License
Qwiki is licensed under the MIT License.
