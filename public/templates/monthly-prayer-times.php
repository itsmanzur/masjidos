<?php
/**
 * Template for monthly prayer timetable widget.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="itmms-public-monthly itmms-public-monthly--<?php echo esc_attr( $design ); ?> itmms-public-monthly--lang-<?php echo esc_attr( $language ); ?>"<?php if ( $show_navigation ) : ?> data-itmms-monthly data-endpoint="<?php echo esc_url( rest_url( 'masjidos/v1/prayer-times/monthly' ) ); ?>" data-month="<?php echo esc_attr( (string) $month ); ?>" data-year="<?php echo esc_attr( (string) $year ); ?>" data-current-month="<?php echo esc_attr( $now->format( 'n' ) ); ?>" data-current-year="<?php echo esc_attr( $now->format( 'Y' ) ); ?>" data-design="<?php echo esc_attr( $design ); ?>" data-language="<?php echo esc_attr( $language ); ?>" data-iqamah="<?php echo esc_attr( $show_iqamah ? 'yes' : 'no' ); ?>" data-extras="<?php echo esc_attr( $show_extras ? 'yes' : 'no' ); ?>" data-title="<?php echo esc_attr( (string) $atts['title'] ); ?>" data-error="<?php echo esc_attr( $labels['error'] ); ?>"<?php endif; ?>>
	<div class="itmms-public-monthly__header">
		<div>
			<span class="itmms-public-monthly__eyebrow"><?php echo esc_html( $meta['location'] ?? get_bloginfo( 'name' ) ); ?> <?php echo $this->render_admin_quick_edit( 'prayer-times', $language ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<h2><?php echo esc_html( $atts['title'] ); ?></h2>
			<p>
				<span><?php echo esc_html( ITMMS_Hijri::format_date( 'F Y', (int) gmmktime( 0, 0, 0, (int) $data['month'], 1, (int) $data['year'] ), $language ) ); ?></span>
				<?php if ( ! empty( $hijri_range_label ) ) : ?>
					<span><?php echo esc_html( $hijri_range_label ); ?></span>
				<?php endif; ?>
				<span><?php echo esc_html( (string) ( $data['timezone'] ?? '' ) ); ?></span>
			</p>
		</div>
		<?php if ( $show_navigation ) : ?>
			<div class="itmms-public-monthly__nav" aria-label="<?php echo esc_attr( $labels['navigation'] ); ?>">
				<button type="button" data-itmms-monthly-step="-1" aria-label="<?php echo esc_attr( $labels['previous'] ); ?>" title="<?php echo esc_attr( $labels['previous'] ); ?>">&#8249;</button>
				<label>
					<span class="screen-reader-text"><?php echo esc_html( $labels['month'] ); ?></span>
					<select data-itmms-monthly-month aria-label="<?php echo esc_attr( $labels['month'] ); ?>">
						<?php foreach ( $this->month_names( $language ) as $itmms_number => $itmms_name ) : ?>
							<option value="<?php echo esc_attr( (string) $itmms_number ); ?>" <?php selected( $month, $itmms_number ); ?>><?php echo esc_html( $itmms_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>
					<span class="screen-reader-text"><?php echo esc_html( $labels['year'] ); ?></span>
					<select data-itmms-monthly-year aria-label="<?php echo esc_attr( $labels['year'] ); ?>">
		<?php for ( $itmms_option_year = max( 1970, $year - 5 ); $itmms_option_year <= min( 2099, $year + 5 ); $itmms_option_year++ ) : ?>
							<option value="<?php echo esc_attr( (string) $itmms_option_year ); ?>" <?php selected( $year, $itmms_option_year ); ?>><?php echo esc_html( ITMMS_Hijri::number( (string) $itmms_option_year, $language ) ); ?></option>
						<?php endfor; ?>
					</select>
				</label>
				<button type="button" data-itmms-monthly-step="1" aria-label="<?php echo esc_attr( $labels['next'] ); ?>" title="<?php echo esc_attr( $labels['next'] ); ?>">&#8250;</button>
				<button type="button" class="itmms-public-monthly__current" data-itmms-monthly-current <?php disabled( $month === (int) $now->format( 'n' ) && $year === (int) $now->format( 'Y' ) ); ?>><?php echo esc_html( $labels['current_month'] ); ?></button>
				<button type="button" class="itmms-public-monthly__print" data-itmms-monthly-print><?php echo esc_html( $labels['print'] ); ?></button>
			</div>
			<p class="itmms-public-monthly__error" data-itmms-monthly-error role="status" hidden></p>
		<?php endif; ?>
	</div>
	<div class="itmms-public-monthly__trust">
		<?php foreach ( $trust_items as $itmms_trust_item ) : ?>
			<?php if ( '' !== trim( (string) $itmms_trust_item[1] ) ) : ?>
				<span><b><?php echo esc_html( (string) $itmms_trust_item[0] ); ?></b><?php echo esc_html( (string) $itmms_trust_item[1] ); ?></span>
			<?php endif; ?>
		<?php endforeach; ?>
		<?php if ( ! empty( $trust_note ) ) : ?>
			<p class="itmms-public-monthly__trust-note"><?php echo esc_html( (string) $trust_note ); ?></p>
		<?php endif; ?>
	</div>
	<?php if ( 'compact' === $design ) : ?>
		<div class="itmms-public-monthly__cards">
			<?php foreach ( $data['days'] as $itmms_day ) : ?>
				<?php $itmms_prayers = $this->indexed_prayers( (array) ( $itmms_day['prayers'] ?? [] ) ); ?>
				<article class="itmms-public-monthly__card <?php echo (string) ( $itmms_day['date'] ?? '' ) === $today ? 'is-today' : ''; ?> <?php echo '5' === date_i18n( 'w', strtotime( (string) ( $itmms_day['date'] ?? 'now' ) ) ) ? 'is-friday' : ''; ?>">
					<header>
						<div>
							<strong data-today-label="<?php echo esc_attr( (string) ( $labels['today'] ?? __( 'Today', 'masjidos' ) ) ); ?>"><?php echo esc_html( ITMMS_Hijri::format_date( 'M j', (int) strtotime( (string) ( $itmms_day['date'] ?? 'now' ) ), $language ) ); ?></strong>
							<span><?php echo esc_html( $this->weekday_label( (string) ( $itmms_day['date'] ?? '' ), $language, false ) ); ?></span>
						</div>
					</header>
					<div>
						<?php foreach ( [ 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha' ] as $itmms_key ) : ?>
							<span>
								<b><?php echo esc_html( $this->prayer_label( $itmms_key, $language, ucfirst( $itmms_key ) ) ); ?></b>
								<time><?php echo esc_html( ITMMS_Hijri::format_clock( (string) ( $itmms_prayers[ $itmms_key ]['time'] ?? '' ), $language ) ); ?></time>
							</span>
						<?php endforeach; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<div class="itmms-public-monthly__scroll">
			<table class="itmms-public-monthly__table">
				<caption class="screen-reader-text"><?php echo esc_html( (string) $atts['title'] . ' - ' . (string) ( $data['label'] ?? '' ) ); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php echo esc_html( $labels['date'] ); ?></th>
						<?php foreach ( $prayer_keys as $itmms_key ) : ?>
							<th scope="col" class="itmms-public-monthly__time-heading"><?php echo esc_html( $this->prayer_label( $itmms_key, $language, ucfirst( $itmms_key ) ) ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $data['days'] as $itmms_day ) : ?>
						<?php $itmms_prayers = $this->indexed_prayers( (array) ( $itmms_day['prayers'] ?? [] ) ); ?>
						<tr class="<?php echo (string) ( $itmms_day['date'] ?? '' ) === $today ? 'is-today' : ''; ?> <?php echo '5' === date_i18n( 'w', strtotime( (string) ( $itmms_day['date'] ?? 'now' ) ) ) ? 'is-friday' : ''; ?>">
							<td>
								<strong data-today-label="<?php echo esc_attr( (string) ( $labels['today'] ?? __( 'Today', 'masjidos' ) ) ); ?>"><?php echo esc_html( ITMMS_Hijri::format_date( 'M j', (int) strtotime( (string) ( $itmms_day['date'] ?? 'now' ) ), $language ) ); ?></strong>
								<span><?php echo esc_html( $this->weekday_label( (string) ( $itmms_day['date'] ?? '' ), $language, true ) ); ?></span>
							</td>
							<?php foreach ( $prayer_keys as $itmms_key ) : ?>
								<td class="itmms-public-monthly__time-cell">
									<time><?php echo esc_html( ITMMS_Hijri::format_clock( (string) ( $itmms_prayers[ $itmms_key ]['time'] ?? '' ), $language ) ); ?></time>
									<?php if ( $show_iqamah && ! in_array( $itmms_key, [ 'sunrise', 'ishraq', 'zawal' ], true ) && ! empty( $itmms_prayers[ $itmms_key ]['iqamah'] ) ) : ?>
										<small><?php echo esc_html( $labels['iqamah'] . ' ' . ITMMS_Hijri::format_clock( (string) $itmms_prayers[ $itmms_key ]['iqamah'], $language ) ); ?></small>
									<?php endif; ?>
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
