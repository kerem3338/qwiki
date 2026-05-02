# Customization & Templating

Qwiki features a powerful and recursive template engine that allows you to customize the look and feel of your wiki.

## Template Tags
You can use the following tags in your HTML template or even inside your Markdown files:

### Site Info
- `{{SITE_NAME}}`: The value of `QW_SITE_NAME`.
- `{{SITE_TAGLINE}}`: The value of `QW_SITE_TAGLINE`.

### Translations
- `{{ translate:KEY:LANG }}`: Get a specific translation.
- `{{ translate:KEY:SITE_LANG }}`: Get a translation for the current visitor's language.

### Content
- `{{CONTENT}}`: The rendered Markdown of the current page.
- `{{SIDEBAR}}`: The dynamic sitemap or manual `sidebar.md`.
- `{{PAGE_BREADCRUMB}}`: The navigation trace (e.g., Home > docs > index).

## Example: Sidebar
You can create a `wiki/sidebar.md` to override the automatic sitemap. Here is an example:

```markdown
### Navigation
- [[index|Home]]
- [[docs/index|Docs]]

### Languages
- [Türkçe](?page={{PAGE}}&lang=tr)
- [English](?page={{PAGE}}&lang=en)
```

Return to [[docs/index|Documentation]].
