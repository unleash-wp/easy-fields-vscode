# Easy Fields Snippets

PHP snippets for [Easy Fields](https://support.unleash-wp.com/en/guides/easy-fields/introduction).
Type a prefix in a PHP file, press Tab and fill in the blanks.

## Install

From a copy of this repository:

```sh
npx @vscode/vsce package
code --install-extension easy-fields-snippets-0.1.0.vsix
```

Or without packaging: copy the folder to
`~/.vscode/extensions/unleash-wp.easy-fields-snippets-0.1.0` and restart
Visual Studio Code.

## Snippets

| Prefix | Inserts |
|---|---|
| `ef-block` | `blocks/<slug>/block.php` |
| `ef-render` | `blocks/<slug>/render.php` |
| `ef-field-...` | one field, for example `ef-field-image` or `ef-field-select` |
| `ef-conditions` | a condition for a field |
| `ef-field-php` | `fields/<post-type>/<field>/field.php` |
| `ef-group-file` | `fields/<post-type>/group.php` |
| `ef-group` | a field group in PHP |
| `ef-options-page` | an options page with a field |
| `ef-extend-block` | fields on a block you did not write |
| `ef-block-folders` | block folders of a plugin |
| `ef-get`, `ef-get-html`, `ef-get-link` | read a block value |
| `ef-get-post` | read a post field |
| `ef-get-option`, `ef-update-option` | read or write an option field |

`ef-field-...` snippets are entries of an `easy_fields` array, except
`ef-field-php`, which is a whole file.

## Checks

```sh
php tests/check.php /path/to/wp-content/plugins/easy-fields
```

It checks every snippet against the plugin's code: PHP syntax, function and
filter names, field types, options and unique prefixes.

Templates to copy into a theme:
[easy-fields-dev-setup](https://github.com/unleash-wp/easy-fields-dev-setup).

## License

GPL-2.0-or-later.
