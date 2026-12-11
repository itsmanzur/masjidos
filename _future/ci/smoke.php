<?php
/**
 * CI smoke test, run with `wp eval-file`: render every MasjidOS shortcode and
 * call the main REST routes, failing on any PHP warning raised by the plugin.
 */

$problems = [];

set_error_handler(
	static function ( $severity, $message, $file, $line ) use ( &$problems ) {
		if ( false !== strpos( str_replace( '\\', '/', $file ), '/plugins/masjidos/' ) ) {
			$problems[] = "$message in $file:$line";
		}
		return false;
	}
);

if ( ! defined( 'ITMMS_VERSION' ) ) {
	WP_CLI::error( 'MasjidOS is not active.' );
}

wp_set_current_user( 1 );

global $shortcode_tags;
$tags = array_filter(
	array_keys( $shortcode_tags ),
	static function ( $tag ) {
		return 0 === strpos( $tag, 'masjidos_' );
	}
);
if ( ! $tags ) {
	WP_CLI::error( 'No MasjidOS shortcodes registered.' );
}
foreach ( $tags as $tag ) {
	do_shortcode( "[$tag]" );
}

$requests = [
	[ 'GET', '/dashboard', null ],
	[ 'GET', '/settings', null ],
	[ 'GET', '/prayer-times/today', null ],
	[ 'POST', '/prayer-times/preview', [ 'latitude' => 23.8103, 'longitude' => 90.4125 ] ],
];
$namespace = 'masjidos/v1';
foreach ( $requests as $item ) {
	$request = new WP_REST_Request( $item[0], '/' . $namespace . $item[1] );
	if ( null !== $item[2] ) {
		$request->set_header( 'content-type', 'application/json' );
		$request->set_body( wp_json_encode( $item[2] ) );
	}
	$response = rest_do_request( $request );
	if ( $response->get_status() >= 400 ) {
		$problems[] = "{$item[0]} {$item[1]} returned {$response->get_status()}";
	}
}

if ( $problems ) {
	WP_CLI::error( implode( "\n", array_unique( $problems ) ) );
}
WP_CLI::success( count( $tags ) . ' shortcodes and ' . count( $requests ) . ' REST routes OK on PHP ' . PHP_VERSION );
