![Easy Fields: WordPress snippets for Visual Studio Code](https://raw.githubusercontent.com/unleash-wp/easy-fields-vscode/main/images/header.png)

**WordPress snippets for Visual Studio Code.** For developers who build WordPress
blocks, post fields and options pages with
[Easy Fields](https://support.unleash-wp.com/en/guides/easy-fields/introduction), a plugin that adds real fields to
the PHP-only blocks of WordPress. The snippets are for PHP, JavaScript and Twig.

Type a prefix, press Tab and fill in the blanks. All field types come with
their options, so you do not have to look them up.

![Typing ef-block and ef-field snippets until a card block with four fields is ready](https://raw.githubusercontent.com/unleash-wp/easy-fields-vscode/main/images/demo.gif)

The editor in this animation is a drawing of Visual Studio Code with the text
the snippets insert. The field panel at the end is a screenshot of Easy Fields.

## Requirements

- Visual Studio Code 1.151 or newer
- Easy Fields 1.0.0 or newer on your site, with WordPress 7.2+ and PHP 8.1+

Easy Fields is not in the WordPress plugin directory yet. The snippets need it to
work on your site.

## Installation

In Visual Studio Code, open the Extensions view, search for
**Easy Fields Snippets** and choose **Install**. Or start from its page in the
[Visual Studio Marketplace](https://marketplace.visualstudio.com/items?itemName=unleash-wp.easy-fields-snippets).

To install from a file instead, download the `.vsix` from the
[latest release](https://github.com/unleash-wp/easy-fields-vscode/releases/latest), open the menu
with the three dots in the Extensions view and choose **Install from VSIX...**.
A version installed from a file does not update itself.

## Quick start

1. **Make a block folder.** In your theme, create `blocks/card/block.php`. Type
   `ef-block` and press Tab.
2. **Add the output.** Create `blocks/card/render.php` next to it and use
   `ef-render`.
3. **Add more fields.** Inside the `easy_fields` array, use a snippet such as
   `ef-field-image` or `ef-field-link`.

Open a page, add your block and fill in its fields.

The extension lists snippets first in the suggestions of PHP, JSX, TSX and Twig files,
so Tab inserts the snippet and not an HTML tag from Emmet. To change that, set
`editor.snippetSuggestions` for the language, such as `[php]`, in your settings.

## Snippets

### Blocks

| Prefix | Inserts | Goes into |
|---|---|---|
| `ef-block` | A block with one field | `blocks/<slug>/block.php` |
| `ef-render` | Block output with an escaped value | `blocks/<slug>/render.php` |
| `ef-render-twig` | Block output with a Twig template of Timber | `blocks/<slug>/render.php` |
| `ef-extend-block` | Fields on a block you did not write | `functions.php` or a plugin |
| `ef-block-folders` | Block folders of a plugin | your plugin file |

### Text and numbers

| Prefix | Inserts | Goes into |
|---|---|---|
| `ef-field-string` | Text | `easy_fields` array |
| `ef-field-textarea` | Longer text | `easy_fields` array |
| `ef-field-wysiwyg` | Rich text | `easy_fields` array |
| `ef-field-integer` | Whole number with limits | `easy_fields` array |
| `ef-field-number` | Number with limits and steps | `easy_fields` array |
| `ef-field-email` | Email address | `easy_fields` array |
| `ef-field-url` | Web address | `easy_fields` array |
| `ef-field-tel` | Phone number | `easy_fields` array |

### Choices

| Prefix | Inserts | Goes into |
|---|---|---|
| `ef-field-boolean` | Core true or false | `easy_fields` array |
| `ef-field-true-false` | Switch with a message | `easy_fields` array |
| `ef-field-select` | Dropdown | `easy_fields` array |
| `ef-field-radio` | Radio buttons | `easy_fields` array |
| `ef-field-button-group` | Button group | `easy_fields` array |
| `ef-field-checkbox` | Checkboxes | `easy_fields` array |

### Media, links and more

| Prefix | Inserts | Goes into |
|---|---|---|
| `ef-field-image` | Image | `easy_fields` array |
| `ef-field-file` | File | `easy_fields` array |
| `ef-field-link` | Link | `easy_fields` array |
| `ef-field-oembed` | Embed | `easy_fields` array |
| `ef-field-color` | Color | `easy_fields` array |
| `ef-field-date-picker` | Date | `easy_fields` array |
| `ef-field-date-time-picker` | Date and time | `easy_fields` array |
| `ef-field-time-picker` | Time | `easy_fields` array |

### Grouping and conditions

| Prefix | Inserts | Goes into |
|---|---|---|
| `ef-field-tab` | Tab for the fields after it | `easy_fields` array |
| `ef-field-accordion` | Accordion for the fields after it | `easy_fields` array |
| `ef-field-message` | Note between fields | `easy_fields` array |
| `ef-conditions` | Show a field only when another one matches | a field definition |

### Post fields and options pages

| Prefix | Inserts | Goes into |
|---|---|---|
| `ef-field-php` | One post field as a file | `fields/<post-type>/<field>/field.php` |
| `ef-group-file` | Heading and place of the fields | `fields/<post-type>/group.php` |
| `ef-group` | A field group in PHP | `functions.php` or a plugin |
| `ef-options-page` | An options page with a field | `functions.php` or a plugin |

### Reading and writing values

| Prefix | Inserts | Goes into |
|---|---|---|
| `ef-get` | Print a block value, escaped | a template or `render.php` |
| `ef-get-html` | Print a value the plugin escaped | a template or `render.php` |
| `ef-get-link` | Link with address and title | a template or `render.php` |
| `ef-get-post` | Print a post field | a template |
| `ef-get-option` | Print an option field | a template |
| `ef-update-option` | Write an option field | your own PHP code |

### Your own field types and hooks in PHP

| Prefix | Inserts | Goes into |
|---|---|---|
| `ef-type` | Register a field type of your own that stores text | your plugin file |
| `ef-type-script` | Register the editor script of a field type | your plugin file |
| `ef-type-extend` | Add an option and a script to an existing field type | your plugin file |
| `ef-block-js` | Register the block of ef-js-block with its script | your plugin file |
| `ef-ui-assets` | Load the script and style of the library window | your enqueue function |
| `ef-hook-loaded` | Run code once Easy Fields has loaded | your plugin file |
| `ef-hook-value` | Change what easy_fields_get() gives | your plugin file |
| `ef-hook-visible` | Hide a value on the page when its conditions are not met | your plugin file |
| `ef-hook-validate` | Refuse a value of a post field or option | your plugin file |
| `ef-hook-toolbar` | Move a field in the block toolbar or keep it out | your plugin file |
| `ef-hook-bindable` | Choose the fields block bindings may fill | your plugin file |
| `ef-hook-stored-value` | Read a date or link another plugin stored | your plugin file |
| `ef-hook-media` | Load the media library for your field type | your plugin file |

### JavaScript

These work in JavaScript, JSX, TypeScript and TSX files, without a build step.
TypeScript does not know `window.unleashwp` and `wp`, so declare them in your
project.

| Prefix | Inserts | Goes into |
|---|---|---|
| `ef-js-type` | Component of a field type that stores text, with ef-type in PHP | your editor script |
| `ef-js-register` | Register the component of a field type | your editor script |
| `ef-js-register-toolbar` | Register a component and its toolbar variant, type and field need 'toolbar' => true | your editor script |
| `ef-js-get` | The component of a registered field type | your editor script |
| `ef-js-wrap` | Extend the field of an existing type | your editor script |
| `ef-js-control` | Draw a field in a block written in JavaScript | the script of your block |
| `ef-js-toolbar-button` | Draw the toolbar variant of a field type | the script of your block |
| `ef-js-block` | Editor part of a JavaScript block, registered in PHP with ef-block-js | the script of your block |
| `ef-js-shown` | Whether the conditions of a field are met | your editor script |
| `ef-js-library` | Full-screen window with search and tabs | your editor script |
| `ef-js-grid` | Grid of items with preview and name | your editor script |
| `ef-js-loading` | Loading state of the library window | your editor script |
| `ef-js-empty` | Empty state of the library window | your editor script |
| `ef-js-dynamic-input` | Add something beside the input of a dynamic field | your editor script |
| `ef-js-stored-value` | Read a date or link another plugin stored | your editor script |

### Twig

For themes with [Timber](https://timber.github.io/docs/v2/) 2.1 or newer. Use
`ef-render-twig` in `render.php`, then these in the template of the block.
`ef-twig-get-post` is for the templates of your theme, where Timber has `post`.
[Timber and Twig](https://support.unleash-wp.com/en/guides/easy-fields/timber-twig)
explains how they work together.

| Prefix | Inserts | Goes into |
|---|---|---|
| `ef-twig-block` | Template of a block with an image and a title | `views/<name>.twig` |
| `ef-twig-get` | Print a block value, escaped | a Twig template |
| `ef-twig-get-html` | Print a value the plugin escaped | a Twig template |
| `ef-twig-get-link` | Link with address and title | a Twig template |
| `ef-twig-get-post` | Print a post field | a theme template with `post` |
| `ef-twig-get-option` | Print an option field | a Twig template |
| `ef-twig-if` | Show something only while a switch is on or a field is not empty and not 0 | a Twig template |

The language of the file must be Twig. If you set `.twig` files to HTML in
`files.associations`, remove that entry. For colors in Twig files, add a Twig
extension of your choice.

## Examples

A field snippet is one entry of the `easy_fields` array. `ef-field-select`
inserts:

```php
'field_select' => array( 'type' => 'select', 'label' => 'Choose one', 'choices' => array( 'one' => 'One', 'two' => 'Two' ), 'allow_null' => false, 'multiple' => false, 'placeholder' => '' ),
```

`ef-get-link` reads a link field with its title:

```php
$link = (array) easy_fields_get( 'url', $block, array( 'format' => 'array' ) );
if ( ! empty( $link['url'] ) ) {
	printf( '<a href="%s"%s>%s</a>', esc_url( $link['url'] ), $link['target'] ? ' target="_blank" rel="noopener"' : '', esc_html( '' !== $link['title'] ? $link['title'] : $link['url'] ) );
}
```

## More

- [Handbook](https://support.unleash-wp.com/en/guides/easy-fields/introduction): how Easy Fields works.
- [Snippets for VS Code](https://support.unleash-wp.com/en/guides/easy-fields/vscode-snippets): build your first block with the snippets.
- [easy-fields-dev-setup](https://github.com/unleash-wp/easy-fields-dev-setup): theme templates to copy, with blocks, post
  fields and an options page.

## Working on this repository

```sh
php tests/check.php /path/to/a/git/checkout/of/easy-fields
node tests/release.js
node tools/listing/render.js
```

The check reads the plugin's code and tests every snippet against it: PHP
syntax, function and filter names, field types, options, unique prefixes and
the tables above. The second command checks prefixes and the changelog. The
third draws the images again and needs Playwright and ffmpeg.

A tag such as `v1.0.0` on `main` builds the VSIX on GitHub, creates the
release with it and publishes the same file in the Marketplace.
Afterwards, check the Publish run in Actions: the Release run stays green even
if the Marketplace refuses the file.

## License

GPL-2.0-or-later, see `LICENSE`.
