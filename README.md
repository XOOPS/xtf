# XTF, XOOPS Theme Framework

Building blocks for the themes of XOOPS 4.0, for the site and for the administration.

> **Alpha, for XOOPS 4.0.** Names and methods can still change before 1.0.0. Do not use it on a live site yet.

| Part | What it does |
|---|---|
| `Theme` | Manifest of a theme, registry, and the choice of the theme for a page |
| `Asset` | Styles, scripts and design tokens |
| `Layout` | Slots of a page and the widgets in them |
| `Customizer` | Settings of a theme with a preview |
| `Dashboard`, `Navigation` | Start page and menus of the administration |
| `Marketplace` | Export and import of a theme with its settings |
| `Preferences` | Choices of the visitor, such as dark mode |
| `Scaffold` | Makes the files of a new theme |
| `I18n` | Languages that are written from right to left |

XTF needs XMF 2.0 and PHP 8.4.

## Tests

```bash
composer install
composer test
```

## License

GNU GPL 2.0 or later, see [LICENSE](LICENSE). Part of the [XOOPS Project](https://xoops.org).
