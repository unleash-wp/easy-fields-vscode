# Changelog

All notable changes to this extension are listed here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the versions
follow [Semantic Versioning](https://semver.org/).

## [1.1.1] - 2026-12-22

### Changed

- The description and the README say first that the snippets are for WordPress.

### Fixed

- `ef-get-link` opens the link in a new tab if the editor chose that.

## [1.1.0] - 2026-12-22

### Added

- Twig snippets for Timber themes: a template for a block, values, links, post
  fields, options and conditions.
- `ef-render-twig` for a `render.php` that hands the block to a Twig template.
- Visual Studio Code knows `.twig` files, so the snippets work without another
  extension.

## [1.0.0] - 2026-12-22

### Added

- Snippets for `block.php` and `render.php`.
- A snippet for every field type of Easy Fields, with its options.
- Snippets for conditions, post fields, field groups and options pages.
- Snippets for adding fields to other blocks and for block folders of a plugin.
- Snippets for reading and writing values.
- PHP snippets for registering and extending field types and for the hooks of
  Easy Fields.
- JavaScript snippets for your own field types, for fields in JavaScript blocks
  and for the library window.
- Snippets work in empty PHP files and come before Emmet in PHP, JSX and TSX
  files.
