<?php
/**
 * Page that shows one design of the template library.
 *
 * @package MasjidOS
 *
 * @var array<int,array<string,mixed>> $elements Elements.
 * @var ITMMS_Elementor_Preview_CSS    $css      Their CSS.
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<?php wp_head(); ?>
	<?php $css->print_css(); ?>
	<style>body { margin: 0; } body a, body button { pointer-events: none; }</style>
</head>
<body <?php body_class( 'elementor-page' ); ?>>
	<?php
	ITMMS_Elementor_Templates::render( $elements );
	wp_footer();
	?>
</body>
</html>
