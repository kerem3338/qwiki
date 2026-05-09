# Getting Started

Qwiki is designed to be up and running in minutes. Follow these simple steps:

## 1. Installation
Upload the following core files to your web server:
- `wiki.php`: The main entry point and engine.
- `config.php`: Centralized site-wide settings.
- `helpers.php`: Core logic and template engine.
- `locales.php`: Language translations for the UI.
- `Parsedown.php`: The Markdown parser.

## 2. Configuration
Open `config.php` and update the constants:
- `QW_SITE_NAME`: Your project's name.
- `QW_SITE_TAGLINE`: A short description.
- `QW_DIR_WIKI`: Folder for your content (default is `wiki`).
- `QW_DISABLE_INFO_PAGE`: Set to `true` to hide the system info page.

## 3. Creating Content
Create a folder named `wiki` (or whatever you set in `QW_DIR_WIKI`). 
Drop your `.md` files here. They will automatically appear in the sidebar!

## 4. Multi-language
To translate a page, just create a copy with the language code:
- `index.md` (English default)
- `index.tr.md` (Turkish version)

Return to [[docs/index|Documentation]].
