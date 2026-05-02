# Getting Started

Qwiki is designed to be up and running in minutes. Follow these simple steps:

## 1. Installation
Before running you need a copy of QWiki, you can install source code like below;
```shell
git clone https://github.com/kerem3338/qwiki
```
After that you are ready, {{ translate:see_link:SITE_LANG }}: [[ ./customization|Customization]].
## 2. Configuration
Open `wiki.php` and update the constants at the top:
- `QW_SITE_NAME`: Your project's name.
- `QW_SITE_TAGLINE`: A short description.
- `QW_DIR_WIKI`: Folder for your content (default is `wiki`).

## 3. Creating Content
Create a folder named `wiki` (or whatever you set in `QW_DIR_WIKI`). 
Drop your `.md` files here. They will automatically appear in the sidebar!

## 4. Multi-language
To translate a page, just create a copy with the language code:
- `index.md` (English default)
- `index.tr.md` (Turkish version)

Return to [[docs/index|Documentation]].
