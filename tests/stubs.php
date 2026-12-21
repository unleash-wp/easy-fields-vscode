<?php
/**
 * The few WordPress functions the plugin's library needs to check definitions without a site.
 *
 * @package easy-fields-vscode
 * @license GPL-2.0-or-later
 */

define( 'ABSPATH', '/' );
define( 'WP_DEBUG', true );
$GLOBALS['hooks'] = array();
$GLOBALS['wrong'] = array();

function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['hooks'][ $hook ][ $priority ][] = array( $callback, $args );
	return true;
}
function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	return add_filter( $hook, $callback, $priority, $args );
}
function apply_filters( $hook, $value, ...$more ) {
	$callbacks = $GLOBALS['hooks'][ $hook ] ?? array();
	ksort( $callbacks );
	foreach ( $callbacks as $list ) {
		foreach ( $list as list( $callback, $args ) ) {
			$value = $callback( ...array_slice( array_merge( array( $value ), $more ), 0, $args ) );
		}
	}
	return $value;
}
function has_filter( $hook ) {
	return isset( $GLOBALS['hooks'][ $hook ] );
}
function do_action( $hook, ...$more ) {}
function run_init(): void {
	$callbacks = $GLOBALS['hooks']['init'] ?? array();
	ksort( $callbacks );
	foreach ( $callbacks as $list ) {
		foreach ( $list as list( $callback ) ) {
			// Only closures: the plugin's own need a whole site.
			if ( $callback instanceof Closure ) {
				$callback();
			}
		}
	}
}
function _doing_it_wrong( $where, $message, $version ) {
	$GLOBALS['wrong'][] = $message;
}
function __( $text, $domain = 'default' ) {
	return $text;
}
function esc_html( $text ) {
	return htmlspecialchars( (string) $text );
}
function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

// Core marks the attributes of a PHP-only block with this function; the library asks for it.
function wp_mark_auto_generate_control_attributes( $args ) {
	if ( empty( $args['supports']['autoRegister'] ) ) {
		return $args;
	}
	foreach ( $args['attributes'] ?? array() as $name => $attribute ) {
		$args['attributes'][ $name ]['autoGenerateControl'] = true;
	}
	return $args;
}
add_filter( 'register_block_type_args', 'wp_mark_auto_generate_control_attributes' );

// Only the core block the snippets extend.
class WP_Block_Type_Registry {
	public static function get_instance(): self {
		return new self();
	}
	public function get_registered( $name ) {
		return 'core/button' === $name ? (object) array( 'attributes' => array( 'text' => array( 'type' => 'rich-text' ), 'url' => array( 'type' => 'string' ) ) ) : null;
	}
}
