<?php
/**
 * Checks the snippets against the code of an installed Easy Fields plugin.
 *
 * Usage: php tests/check.php <path to a git checkout of easy-fields>
 *
 * @package easy-fields-vscode
 * @license GPL-2.0-or-later
 */

$root   = dirname( __DIR__ );
$plugin = rtrim( $argv[1] ?? '', '/' );
if ( ! is_file( $plugin . '/library/load.php' ) ) {
	fwrite( STDERR, "Usage: php tests/check.php <path to a git checkout of easy-fields>\n" );
	exit( 2 );
}
require __DIR__ . '/stubs.php';
require $plugin . '/library/load.php';
foreach ( glob( $plugin . '/fields/*/*.php' ) as $file ) {
	require_once $file;
}

$fail = 0;
function fail( string $text ): void {
	global $fail;
	++$fail;
	echo "FAIL $text\n";
}

function lint( string $code, string $what ): void {
	$tmp = tempnam( sys_get_temp_dir(), 'ef' );
	file_put_contents( $tmp, $code );
	exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $tmp ) . ' 2>&1', $out, $status );
	unlink( $tmp );
	if ( 0 !== $status ) {
		fail( "$what: " . implode( ' ', $out ) );
	}
}

/** What VS Code inserts when every blank keeps its default. */
function expand( array $body ): string {
	$code = implode( "\n", $body );
	$code = preg_replace( '/(?<!\\\\)\$\{\d+\|([^,|}]*)[^}]*\|\}/', '$1', $code );
	$code = preg_replace( '/(?<!\\\\)\$\{\d+(?::([^}]*))?\}/', '$1', $code );
	$code = preg_replace( '/(?<!\\\\)\$\d+/', '', $code );
	return str_replace( '\\$', '$', $code );
}

function check_fields( array $fields, string $what ): void {
	foreach ( \UnleashWP\Fields\validate\group( $fields ) as $problem ) {
		fail( "$what: {$problem['path']} {$problem['message']}" );
	}
}

function check_block( array $args, string $what ): void {
	// A block folder brings render.php as the render callback.
	if ( ! isset( $args['extends'] ) ) {
		$args['render_callback'] = static fn() => '';
	}
	foreach ( \UnleashWP\Fields\validate\block( $args ) as $problem ) {
		fail( "$what: {$problem['path']} {$problem['message']}" );
	}
}

// Every JSON file parses.
foreach ( array( 'package.json', 'snippets/php.json', 'snippets/php-files.json', 'snippets/js.json', 'snippets/twig.json' ) as $file ) {
	if ( ! is_array( json_decode( file_get_contents( "$root/$file" ), true ) ) ) {
		fail( "$file is no JSON" );
	}
}

// Snippets: syntax, and the fields they insert.
$inline   = json_decode( file_get_contents( "$root/snippets/php.json" ), true );
$files    = json_decode( file_get_contents( "$root/snippets/php-files.json" ), true );
$snippets = array_merge( $inline, $files );
$scripts  = json_decode( file_get_contents( "$root/snippets/js.json" ), true );
$twig     = json_decode( file_get_contents( "$root/snippets/twig.json" ), true );
$types    = array();
$texts    = '';
foreach ( array_count_values( array_column( $snippets, 'prefix' ) ) as $prefix => $count ) {
	if ( $count > 1 ) {
		fail( "the prefix $prefix is used $count times" );
	}
}
foreach ( $snippets as $title => $snippet ) {
	$code   = expand( $snippet['body'] );
	$texts .= $code;
	$prefix = $snippet['prefix'];
	if ( str_starts_with( $code, '<?php' ) ) {
		lint( $code, $prefix );
	} elseif ( str_starts_with( $code, "'" ) ) {
		$entry = "<?php return array( $code );";
		lint( $entry, $prefix );
		if ( str_starts_with( $prefix, 'ef-field-' ) ) {
			$field = eval( substr( $entry, 5 ) );
			$types[ current( $field )['type'] ] = true;
			check_fields( $field, $prefix );
		}
	} else {
		lint( "<?php $code", $prefix );
	}
	if ( 'ef-block' === $prefix ) {
		$args = eval( substr( str_replace( "exit;", 'return;', $code ), 5 ) );
		check_block( $args, $prefix );
	}
}

// VS Code treats an empty PHP file as HTML, so snippets that open with <?php
// are registered for both languages, from a file of their own.
foreach ( $snippets as $title => $snippet ) {
	if ( str_starts_with( $snippet['body'][0], '<?php' ) !== isset( $files[ $title ] ) ) {
		fail( "{$snippet['prefix']} is in the wrong snippets file" );
	}
}
$contributes = json_decode( file_get_contents( "$root/package.json" ), true )['contributes'];
foreach ( array( 'php', 'html' ) as $language ) {
	if ( ! in_array( array( 'language' => $language, 'path' => './snippets/php-files.json' ), $contributes['snippets'], true ) ) {
		fail( "php-files.json is not registered for $language" );
	}
}
// Without this, Emmet comes first and Tab inserts <ef-block></ef-block>.
if ( 'top' !== ( $contributes['configurationDefaults']['[php]']['editor.snippetSuggestions'] ?? '' ) ) {
	fail( 'snippets do not come before Emmet in PHP files' );
}

// JavaScript: syntax, and only names the contract gives to other plugins.
$tmp = sys_get_temp_dir() . '/ef-snippet-' . getmypid() . '.js';
$js  = '';
foreach ( $scripts as $snippet ) {
	$code = expand( $snippet['body'] );
	$js  .= $code;
	file_put_contents( $tmp, "( attributes, setAttributes ) => {\n$code\n};" );
	exec( 'node --check ' . escapeshellarg( $tmp ) . ' 2>&1', $out, $status );
	if ( 0 !== $status ) {
		fail( "{$snippet['prefix']}: " . implode( ' ', $out ) );
	}
	$out = array();
}
unlink( $tmp );
$contract = is_file( "$plugin/docs/contracts.md" ) ? file_get_contents( "$plugin/docs/contracts.md" ) : '';
if ( '' === $contract ) {
	fail( 'docs/contracts.md is missing, use a checkout of the plugin' );
}
// The contract names these too, but as internal or as part of another plugin.
$closed = array( 'FieldPanels', 'syncRequired', 'RowList', 'RowSubField', 'PlainField' );
preg_match_all( '/\b(?:unleashwp\.)?(fields|ui)\.([A-Za-z]+)/', $js, $members, PREG_SET_ORDER );
foreach ( $members as $member ) {
	// The filter name unleashwp.fields.component is checked with the hooks.
	if ( 'component' !== $member[2] && ( in_array( $member[2], $closed, true ) || ! str_contains( $contract, "unleashwp.{$member[1]}.{$member[2]}(" ) ) ) {
		fail( "unleashwp.{$member[1]}.{$member[2]} is not public" );
	}
}
preg_match_all( "/addFilter\( '([^']+)'/", $js, $hooks );
foreach ( $hooks[1] as $hook ) {
	if ( ! str_contains( $contract, "`$hook`" ) ) {
		fail( "the JavaScript filter $hook is not public" );
	}
}
preg_match_all( "/add_(?:filter|action)\(\s*'([^']+)'/", $texts, $hooks );
foreach ( array_diff( $hooks[1], array( 'init' ) ) as $hook ) {
	if ( ! preg_match( "/^\| `$hook` \| (?!.*\bPro\)).*$/m", $contract ) && ! in_array( $hook, array( 'easy_fields_block_folders' ), true ) ) {
		fail( "the hook $hook is not public" );
	}
}

// Hook snippets take as many arguments as they name, and no more than the hook gives.
foreach ( $snippets as $snippet ) {
	$code = expand( $snippet['body'] );
	if ( ! preg_match( "/^add_(?:filter|action)\\(\\s*'((?:easy|unleashwp)_fields_\\w+)',\\s*function \\( ([^)]*) \\)/", $code, $hook ) ) {
		continue;
	}
	$named = substr_count( $hook[2], '$' );
	$taken = preg_match( '/\n\t},\n\t\d+,\n\t(\d+)\n\);/', $code, $count ) ? (int) $count[1] : 1;
	$given = 0;
	if ( preg_match( "/^\\| `{$hook[1]}` \\| [^|]* \\| `([^`]*)`/m", $contract, $row ) ) {
		$given = substr_count( $row[1], '$' );
	}
	if ( $named !== $taken || $named > $given ) {
		fail( "{$snippet['prefix']} names $named arguments, takes $taken, {$hook[1]} gives $given" );
	}
}

// Twig: only functions the plugin gives to Timber. No bare |e: it encodes a stored entity twice.
$functions = file_get_contents( "$plugin/integrations/twig.php" );
foreach ( $twig as $snippet ) {
	$code = expand( $snippet['body'] );
	preg_match_all( '/\b(\w+)\(/', $code, $calls );
	foreach ( $calls[1] as $call ) {
		if ( ! preg_match( "/'$call'\s*=>/", $functions ) ) {
			fail( "{$snippet['prefix']}: $call() is no Twig function of the plugin" );
		}
	}
	preg_match_all( '/\{\{(.*?)\}\}(?!\})/', $code, $prints );
	foreach ( $prints[1] as $print ) {
		if ( ! preg_match( '/\|esc_(html|url) $|^ wrapper\|raw $|\{ html: true \} \) $/', $print ) ) {
			fail( "{$snippet['prefix']} prints without escaping:$print" );
		}
	}
}
foreach ( array_merge( $snippets, $twig ) as $snippet ) {
	if ( str_ends_with( $snippet['prefix'], '-get-link' ) && ! str_contains( expand( $snippet['body'] ), 'target="_blank"' ) ) {
		fail( "{$snippet['prefix']} drops the new tab an editor chose" );
	}
}
$languages = array_column( $contributes['languages'] ?? array(), 'extensions', 'id' );
// VS Code drops snippets of a language nobody registers, and it has no Twig of its own.
if ( array( '.twig' ) !== ( $languages['twig'] ?? null ) ) {
	fail( 'the language twig is not registered' );
}
$render = expand( $files['Easy Fields: render.php with Twig']['body'] );
if ( ! str_contains( $render, "'wrapper' =>" ) || ! str_contains( $render, "'block'   =>" ) ) {
	fail( 'ef-render-twig does not hand over what the Twig snippets read' );
}

// The JavaScript block has its title and attributes from PHP: both name the same block and attribute.
$prefixed = array_column( $snippets, null, 'prefix' );
$block_php = expand( $prefixed['ef-block-js']['body'] );
$block_js  = expand( array_column( $scripts, null, 'prefix' )['ef-js-block']['body'] );
preg_match( "/registerBlockType\\( '([^']+)'/", $block_js, $name );
preg_match( '/attributes\.(\w+)/', $block_js, $attribute );
if ( ! str_contains( $block_php, "register_block_type(\n\t\t\t'{$name[1]}'" ) || ! str_contains( $block_php, "'{$attribute[1]}' => array( 'type'" ) ) {
	fail( 'ef-block-js and ef-js-block do not fit together' );
}

// The README is the Marketplace page: it lists every prefix.
$readme = file_get_contents( "$root/README.md" );
foreach ( array_merge( $snippets, $scripts, $twig ) as $snippet ) {
	if ( ! str_contains( $readme, "| `{$snippet['prefix']}` |" ) ) {
		fail( "README.md has no row for {$snippet['prefix']}" );
	}
}

// Every field type the plugin has comes with a snippet.
foreach ( \UnleashWP\Fields\validate\catalogue() as $type ) {
	if ( false !== ( $type['active'] ?? true ) && ! isset( $types[ $type['name'] ] ) ) {
		fail( "no snippet for the field type {$type['name']}" );
	}
}

// Every easy_fields_ name used here is a function or filter of the plugin.
$source = '';
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $plugin, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
	if ( 'php' === $file->getExtension() ) {
		$source .= file_get_contents( $file->getPathname() );
	}
}
foreach ( array( 'README.md' ) as $file ) {
	$texts .= file_get_contents( "$root/$file" );
}
preg_match_all( '/\b(?:easy|unleashwp)_fields_[a-z_]*[a-z]\b/', $texts, $found );
foreach ( array_unique( $found[0] ) as $name ) {
	if ( ! preg_match( "/function $name\\(|'$name'/", $source ) ) {
		fail( "$name is not in the plugin" );
	}
}

// Script handles exist in the plugin.
preg_match_all( "/'((?:unleashwp|easy)-fields[a-z-]*)'/", $texts, $handles );
foreach ( array_unique( $handles[1] ) as $handle ) {
	if ( ! str_contains( $source, "'$handle'" ) ) {
		fail( "the script handle $handle is not in the plugin" );
	}
}

// The library takes the field type as the snippet writes it. Last, since it adds a type.
eval( expand( $prefixed['ef-type']['body'] ) );
if ( ! isset( \UnleashWP\Fields\types()['acme/stars']['sanitize'] ) ) {
	fail( 'ef-type is not a field type the library takes' );
}

printf( "%d snippets, %d names: %d failed\n", count( $snippets ) + count( $scripts ) + count( $twig ), count( array_unique( $found[0] ) ), $fail );
exit( $fail ? 1 : 0 );
