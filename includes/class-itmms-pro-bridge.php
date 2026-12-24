<?php
/**
 * Free ↔ Pro bridge helpers (read-only detection + marketing URLs).
 *
 * Free never loads Pro PHP. Pro defines MASJIDOS_PRO_ACTIVE when bootstrapped.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether MasjidOS Pro is active (defined by the Pro plugin).
 */
function masjidos_pro_is_active(): bool {
	return defined( 'MASJIDOS_PRO_ACTIVE' ) && MASJIDOS_PRO_ACTIVE;
}

/**
 * Marketing / purchase URL for MasjidOS Pro.
 */
function masjidos_pro_url(): string {
	/**
	 * Filter the MasjidOS Pro marketing URL shown in Free upsell UI.
	 *
	 * @param string $url Absolute URL.
	 */
	return (string) apply_filters( 'masjidos_pro_url', 'https://masjidos.thereadscope.com/#pro-suite' );
}

/**
 * Page about Pro for the current user: inside MasjidOS while Pro is not active and
 * the user can open MasjidOS, else the website.
 */
function masjidos_pro_page_url(): string {
	if ( ! masjidos_pro_is_active() ) {
		foreach ( [ 'manage_options', 'itmms_manage_prayers', 'itmms_manage_events', 'itmms_manage_announcements', 'itmms_view_reports', 'itmms_manage_settings' ] as $capability ) {
			if ( current_user_can( $capability ) ) {
				return admin_url( 'admin.php?page=masjidos&itmms_view=pro' );
			}
		}
	}

	return masjidos_pro_url();
}

/**
 * Plans on the Pro page. Keep them in step with the prices of the checkout.
 *
 * @return array<int,array<string,mixed>>
 */
function masjidos_pro_plans(): array {
	$checkout = 'https://checkout.freemius.com/plugin/42277/plan/73589/licenses/%d/?billing_cycle=annual';

	/**
	 * Filter the plans on the Pro page. An empty list hides prices and buttons.
	 *
	 * @param array<int,array<string,mixed>> $plans Plans with name, yearly price, number of sites and checkout URL.
	 */
	return array_values(
		(array) apply_filters(
			'masjidos_pro_plans',
			[
				[
					'name'  => 'Pro',
					'price' => '$49',
					'sites' => 1,
					'url'   => sprintf( $checkout, 1 ),
				],
				[
					'name'  => 'Pro Network',
					'price' => '$149',
					'sites' => 10,
					'url'   => sprintf( $checkout, 10 ),
				],
			]
		)
	);
}

/**
 * Docs / learn-more URL for MasjidOS Pro.
 */
function masjidos_pro_docs_url(): string {
	/**
	 * Filter the MasjidOS Pro documentation URL.
	 *
	 * @param string $url Absolute URL.
	 */
	return (string) apply_filters( 'masjidos_pro_docs_url', masjidos_pro_url() );
}

/**
 * Payload localized to the admin SPA for Pro awareness (info only).
 *
 * @return array<string,mixed>
 */
function masjidos_pro_localize(): array {
	$active = masjidos_pro_is_active();

	/**
	 * Pro plugin injects Docs tab sections here (shortcodes, attributes, notes).
	 * Free only renders the payload — Pro owns the content.
	 *
	 * @param array<int,array<string,mixed>> $docs Sections.
	 */
	$docs = (array) apply_filters( 'masjidos_pro_docs', [] );

	return [
		'active'  => $active,
		'url'     => masjidos_pro_url(),
		'docsUrl' => masjidos_pro_docs_url(),
		'label'   => $active
			? __( 'MasjidOS Pro is active', 'masjidos' )
			: __( 'Unlock with MasjidOS Pro', 'masjidos' ),
		'cta'     => $active
			? __( 'Open Pro', 'masjidos' )
			: __( 'Learn about Pro', 'masjidos' ),
		'docs'    => $docs,
		'plans'   => $active ? [] : masjidos_pro_plans(),
		'siteUrl' => masjidos_pro_url(),
	];
}
