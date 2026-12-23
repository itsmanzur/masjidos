<?php
/**
 * Page template for classic themes: header and footer of the theme, content across the full width.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="itmms-page-full-width">
	<?php
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	?>
</main>
<?php
get_footer();
