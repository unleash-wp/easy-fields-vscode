<?php
/**
 * Checks the snippets against the code of an installed Easy Fields plugin.
 *
 * Usage: php tests/check.php <path to the easy-fields plugin folder>
 *
 * @package easy-fields-vscode
 * @license GPL-2.0-or-later
 */

$root   = dirname( __DIR__ );
$plugin = rtrim( $argv[1] ?? '', '/' );
if ( ! is_file( $plugin . '/library/load.php' ) ) {
	fwrite( STDERR, "Usage: php tests/check.php <path to the easy-fields plugin folder>\n" );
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
foreach ( array( 'package.json', 'snippets/php.json', 'snippets/php-files.json' ) as $file ) {
	if ( ! is_array( json_decode( file_get_contents( "$root/$file" ), true ) ) ) {
		fail( "$file is no JSON" );
	}
}

// Snippets: syntax, and the fields they insert.
$inline   = json_decode( file_get_contents( "$root/snippets/php.json" ), true );
$files    = json_decode( file_get_contents( "$root/snippets/php-files.json" ), true );
$snippets = array_merge( $inline, $files );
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

// The README is the Marketplace page: it lists every prefix.
$readme = file_get_contents( "$root/README.md" );
foreach ( $snippets as $snippet ) {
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
preg_match_all( '/\beasy_fields_[a-z_]*[a-z]\b/', $texts, $found );
foreach ( array_unique( $found[0] ) as $name ) {
	if ( ! preg_match( "/function $name\\(|'$name'/", $source ) ) {
		fail( "$name is not in the plugin" );
	}
}

printf( "%d snippets, %d names: %d failed\n", count( $snippets ), count( array_unique( $found[0] ) ), $fail );
exit( $fail ? 1 : 0 );
