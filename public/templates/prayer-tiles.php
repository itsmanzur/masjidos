<?php
/**
 * Template for the Prayer Tiles design: five prayers and a countdown to the next jamaat.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

$itmms_strings = [
	'en' => [
		/* translators: %s: Prayer name. */
		'jamaat'  => __( '%s jamaat', 'masjidos' ),
		/* translators: 1: Hours, 2: minutes. */
		'hours'   => __( '%1$s h %2$s min left', 'masjidos' ),
		/* translators: %s: Minutes. */
		'minutes' => __( '%s min left', 'masjidos' ),
		'adhan'   => __( 'Adhan', 'masjidos' ),
	],
	'bn' => [
		'jamaat'  => '%s জামাত',
		'hours'   => 'আর %1$s ঘণ্টা %2$s মিনিট বাকি',
		'minutes' => 'আর %s মিনিট বাকি',
		'adhan'   => 'আজান',
	],
	'ar' => [
		'jamaat'  => 'إقامة %s',
		'hours'   => 'متبقٍ %1$s س و%2$s د',
		'minutes' => 'متبقٍ %s د',
		'adhan'   => 'الأذان',
	],
];
$itmms_text  = $itmms_strings[ $language ] ?? $itmms_strings['en'];
$itmms_zone  = new DateTimeZone( (string) ( $settings['timezone'] ?? wp_timezone_string() ) );
$itmms_now   = time();
$itmms_tiles = [];
$itmms_next  = 0;
$itmms_sun   = '';

foreach ( $data['prayers'] as $itmms_prayer ) {
	$itmms_key   = (string) ( $itmms_prayer['key'] ?? '' );
	$itmms_label = $this->prayer_label( $itmms_key, $language, (string) $itmms_prayer['name'] );
	$itmms_adhan = ITMMS_Hijri::format_clock( (string) $itmms_prayer['time'], $language );
	if ( 'sunrise' === $itmms_key ) {
		$itmms_sun = $itmms_label . ' ' . $itmms_adhan;
	}
	if ( 'extra' === ( $itmms_prayer['kind'] ?? '' ) || in_array( $itmms_key, [ 'ishraq', 'zawal', 'sunrise' ], true ) ) {
		continue;
	}

	$itmms_iqamah = $show_iqamah ? (string) ( $itmms_prayer['iqamah'] ?? '' ) : '';
	try {
		$itmms_at = '' !== $itmms_iqamah
			? new DateTimeImmutable( (string) ( $data['date'] ?? 'today' ) . ' ' . $itmms_iqamah, $itmms_zone )
			: new DateTimeImmutable( (string) ( $itmms_prayer['raw'] ?? 'now' ), $itmms_zone );
	} catch ( Exception $itmms_error ) {
		continue;
	}

	$itmms_tiles[] = [
		'name'  => $itmms_label,
		'title' => '' !== $itmms_iqamah ? sprintf( $itmms_text['jamaat'], $itmms_label ) : $itmms_label,
		'time'  => '' !== $itmms_iqamah ? ITMMS_Hijri::format_clock( $itmms_iqamah, $language ) : $itmms_adhan,
		'adhan' => '' !== $itmms_iqamah ? $itmms_adhan : '',
		'at'    => $itmms_at->getTimestamp(),
	];
}

foreach ( $itmms_tiles as $itmms_index => $itmms_tile ) {
	if ( $itmms_tile['at'] > $itmms_now ) {
		$itmms_next = $itmms_index;
		break;
	}
}
if ( ! $itmms_tiles ) {
	return;
}

$itmms_left = $itmms_tiles[ $itmms_next ]['at'] - $itmms_now;
$itmms_left = (int) ceil( ( $itmms_left < 0 ? $itmms_left + DAY_IN_SECONDS : $itmms_left ) / 60 );
$itmms_left = $itmms_left >= 60
	? sprintf( $itmms_text['hours'], (string) floor( $itmms_left / 60 ), (string) ( $itmms_left % 60 ) )
	: sprintf( $itmms_text['minutes'], (string) $itmms_left );
$itmms_foot = array_filter( [ $date_label, $hijri_label, $itmms_sun ] );
$itmms_data = [
	'language' => $language,
	'zone'     => $itmms_zone->getOffset( new DateTimeImmutable( 'now' ) ),
	'hours'    => $itmms_text['hours'],
	'minutes'  => $itmms_text['minutes'],
	'tiles'    => array_map(
		static function ( array $tile ): array {
			return [
				'title' => $tile['title'],
				'time'  => $tile['time'],
				'at'    => $tile['at'],
			];
		},
		$itmms_tiles
	),
];
?>
<div class="itmms-public-prayer itmms-public-prayer--tiles itmms-public-prayer--lang-<?php echo esc_attr( $language ); ?>" data-itmms-tiles="<?php echo esc_attr( (string) wp_json_encode( $itmms_data ) ); ?>">
	<div class="itmms-public-prayer__head">
		<div>
			<h2><?php echo esc_html( $atts['title'] ); ?> <?php echo $this->render_admin_quick_edit( 'admin.php?page=masjidos#prayer-times', $language ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
			<p class="itmms-public-prayer__pick"><span><?php echo esc_html( $itmms_tiles[ $itmms_next ]['title'] ); ?></span> <b><?php echo esc_html( $itmms_tiles[ $itmms_next ]['time'] ); ?></b></p>
		</div>
		<p class="itmms-public-prayer__left"><?php echo esc_html( ITMMS_Hijri::number( $itmms_left, $language ) ); ?></p>
	</div>
	<div class="itmms-public-prayer__tiles">
		<?php foreach ( $itmms_tiles as $itmms_index => $itmms_tile ) : ?>
			<button type="button" class="itmms-public-prayer__tile" aria-pressed="<?php echo $itmms_index === $itmms_next ? 'true' : 'false'; ?>">
				<span><?php echo esc_html( $itmms_tile['name'] ); ?></span>
				<strong><?php echo esc_html( $itmms_tile['time'] ); ?></strong>
				<?php if ( $itmms_tile['adhan'] ) : ?>
					<small><?php echo esc_html( $itmms_text['adhan'] . ' ' . $itmms_tile['adhan'] ); ?></small>
				<?php endif; ?>
			</button>
		<?php endforeach; ?>
	</div>
	<?php if ( $itmms_foot ) : ?>
		<p class="itmms-public-prayer__foot"><?php echo esc_html( implode( ' · ', $itmms_foot ) ); ?></p>
	<?php endif; ?>
</div>
