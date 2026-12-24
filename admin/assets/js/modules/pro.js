/**
 * MasjidOS Admin - What MasjidOS Pro adds (shown while Pro is not active).
 */
( function () {
	'use strict';

	var __ = window.wp.i18n.__;
	var sprintf = window.wp.i18n.sprintf;
	var esc = window.itmms.esc;
	var DIGITS = { bn: '০১২৩৪৫৬৭৮৯', ar: '٠١٢٣٤٥٦٧٨٩' };

	window.itmms.pro = {
		proHtml: proHtml,
		bindProEvents: bindProEvents
	};

	/** Write the digits of a text in the language of the screen. */
	function digits( text ) {
		var set = DIGITS[ ( window.itmms.data || {} ).uiLanguage ];
		return set ? String( text ).replace( /\d/g, function ( digit ) { return set.charAt( Number( digit ) ); } ) : String( text );
	}

	/** Group an amount the way the language does: 6,20,000 in Bangla. */
	function amount( value ) {
		return value.toLocaleString( 'bn' === ( window.itmms.data || {} ).uiLanguage ? 'en-IN' : 'en-US' );
	}

	function text( value ) {
		return esc( digits( value ) );
	}

	/* ------------------------------------------------------------- Content */

	function areas() {
		var block = __( 'Block and widget', 'masjidos' );
		var admin = __( 'Admin', 'masjidos' );

		return [
			{
				id: 'money',
				label: __( 'Donations and accounts', 'masjidos' ),
				heading: __( 'From collecting donations to showing the accounts', 'masjidos' ),
				items: [
					[ __( 'Donation form and campaigns', 'masjidos' ), __( 'Donations by bKash, Nagad, cash and bank. Everyone sees how close the goal is.', 'masjidos' ), block ],
					[ __( 'Regular giving', 'masjidos' ), __( 'Weekly, monthly or yearly pledges.', 'masjidos' ), block ],
					[ __( 'Funds and accounts', 'masjidos' ), __( 'Zakat and Sadaqah in separate funds. Income, expenses, budgets and month lock.', 'masjidos' ), admin ],
					[ __( 'Transparency report', 'masjidos' ), __( 'The community sees income and expenses. Names of donors stay private.', 'masjidos' ), block ],
					[ __( 'Collections board', 'masjidos' ), __( 'Collections of Jumuah, Eid and Shab-e-Barat, also on the TV display.', 'masjidos' ), block ],
					[ __( 'Donation kiosk', 'masjidos' ), __( 'Donations on a tablet at the door of the masjid.', 'masjidos' ), block ]
				],
				sample: moneySample
			},
			{
				id: 'people',
				label: __( 'Members and committee', 'masjidos' ),
				heading: __( 'Members, dues and the work of the committee', 'masjidos' ),
				items: [
					[ __( 'Member directory', 'masjidos' ), __( 'Members with their families, with CSV import and export.', 'masjidos' ), block ],
					[ __( 'Dues and reminders', 'masjidos' ), __( 'See whose dues are open and remind them by email.', 'masjidos' ), admin ],
					[ __( 'Member cards', 'masjidos' ), __( 'Cards that are ready to print.', 'masjidos' ), admin ],
					[ __( 'Attendance report', 'masjidos' ), __( 'Attendance of meetings and programs, ready to print.', 'masjidos' ), admin ],
					[ __( 'Shura and committee', 'masjidos' ), __( 'Minutes of meetings, and leave of the imam and muazzin.', 'masjidos' ), admin ],
					[ __( 'WhatsApp and SMS', 'masjidos' ), __( 'Send donation receipts and urgent news.', 'masjidos' ), admin ]
				],
				sample: peopleSample
			},
			{
				id: 'school',
				label: __( 'Maktab', 'masjidos' ),
				heading: __( 'From admission to the report card', 'masjidos' ),
				items: [
					[ __( 'Classes and admission', 'masjidos' ), __( 'Parents apply for admission on the website.', 'masjidos' ), block ],
					[ __( 'Attendance and monthly fees', 'masjidos' ), __( 'Fees, receipts, and reminders for open fees.', 'masjidos' ), admin ],
					[ __( 'Hifz and sabak', 'masjidos' ), __( 'Juz, sabak and tajweed progress of every student.', 'masjidos' ), admin ],
					[ __( 'Exams and report cards', 'masjidos' ), __( 'Enter the marks to get the grade, and print it on A4.', 'masjidos' ), admin ],
					[ __( 'Parent portal', 'masjidos' ), __( 'A page where parents see attendance and progress.', 'masjidos' ), block ],
					[ __( 'Teacher portal', 'masjidos' ), __( 'Teachers see only their own classes and take attendance.', 'masjidos' ), __( 'Its own page', 'masjidos' ) ]
				],
				sample: schoolSample
			},
			{
				id: 'booking',
				label: __( 'Booking and volunteers', 'masjidos' ),
				heading: __( 'See if the hall is free without a phone call', 'masjidos' ),
				items: [
					[ __( 'Hall and room booking', 'masjidos' ), __( 'Two bookings can never share the same time.', 'masjidos' ), block ],
					[ __( 'Booking approval', 'masjidos' ), __( 'The committee decides, and the applicant gets an email.', 'masjidos' ), admin ],
					[ __( 'Booking calendar and slip', 'masjidos' ), __( 'All bookings of the month on one page, with a slip to print.', 'masjidos' ), admin ],
					[ __( 'Volunteer shifts', 'masjidos' ), __( 'Show how many helpers each job needs. People sign up themselves.', 'masjidos' ), block ]
				],
				sample: bookingSample
			},
			{
				id: 'ramadan',
				label: __( 'Ramadan and zakat', 'masjidos' ),
				heading: __( 'Ready for Ramadan', 'masjidos' ),
				items: [
					[ __( 'Suhoor and iftar', 'masjidos' ), __( 'Times of the whole month, with today marked.', 'masjidos' ), block ],
					[ __( 'Iftar sponsoring', 'masjidos' ), __( 'People see which days are open and sponsor an iftar.', 'masjidos' ), block ],
					[ __( 'Application for zakat', 'masjidos' ), __( 'A confidential application, reviewed by the committee.', 'masjidos' ), block ],
					[ __( 'Ramadan designs', 'masjidos' ), __( 'A Ramadan look for prayer times, the monthly timetable and notices.', 'masjidos' ), block ]
				],
				sample: ramadanSample
			},
			{
				id: 'janazah',
				label: __( 'Janazah and certificates', 'masjidos' ),
				heading: __( 'Quick help in hard times', 'masjidos' ),
				items: [
					[ __( 'Cemetery register', 'masjidos' ), __( 'Burials by section, row and grave.', 'masjidos' ), admin ],
					[ __( 'Grave search', 'masjidos' ), __( 'Families find a grave by name.', 'masjidos' ), block ],
					[ __( 'Janazah news', 'masjidos' ), __( 'Inform everyone by WhatsApp and SMS with one click.', 'masjidos' ), admin ],
					[ __( 'Certificates', 'masjidos' ), __( 'Certificates for nikah, yearly donations and volunteers.', 'masjidos' ), admin ],
					[ __( 'Certificate check', 'masjidos' ), __( 'Anyone can check a certificate by its number.', 'masjidos' ), block ]
				],
				sample: janazahSample
			},
			{
				id: 'design',
				label: __( 'Designs', 'masjidos' ),
				heading: __( 'A complete website, ready to use', 'masjidos' ),
				items: [
					[ sprintf( /* translators: %d: number of designs */ __( '%d more templates', 'masjidos' ), 26 ), __( 'Websites, pages and sections. Insert one and make it yours.', 'masjidos' ), __( 'Gutenberg and Elementor', 'masjidos' ) ],
					[ sprintf( /* translators: %d: number of designs */ __( '%d more widget designs', 'masjidos' ), 11 ), __( 'For prayer times, Jumuah, the monthly timetable and notices.', 'masjidos' ), block ],
					[ sprintf( /* translators: %d: number of pages */ __( 'A %d-page website in one click', 'masjidos' ), 10 ), __( 'Homepage, donations, maktab, janazah and more, with the menu.', 'masjidos' ), admin ]
				],
				sample: function () { return '<div class="itmms-pro-tiles itmms-pro-tiles--small">' + tiles() + '</div>'; }
			}
		];
	}

	function comparison() {
		var yes = __( 'Included', 'masjidos' );
		var no = __( 'Not included', 'masjidos' );

		return [
			[ __( 'Prayer times, Jumuah and Islamic calendar', 'masjidos' ), yes, yes ],
			[ __( 'Notices, events, khutbahs and Ask the Imam', 'masjidos' ), yes, yes ],
			[ __( 'Quran, hadith and duas', 'masjidos' ), yes, yes ],
			[ __( 'TV display', 'masjidos' ), yes, __( 'With collections', 'masjidos' ) ],
			[ __( 'Blocks', 'masjidos' ), 19, 37 ],
			[ __( 'Ready-made templates', 'masjidos' ), 4, 30 ],
			[ __( 'Online donations and accounts', 'masjidos' ), no, yes ],
			[ __( 'Members, dues and committee', 'masjidos' ), no, yes ],
			[ __( 'Maktab, hall booking and volunteers', 'masjidos' ), no, yes ],
			[ __( 'Zakat, cemetery and certificates', 'masjidos' ), no, yes ],
			[ __( 'WhatsApp and SMS', 'masjidos' ), no, yes ]
		].map( function ( row ) {
			return '<tr><th scope="row">' + esc( row[0] ) + '</th>' +
				'<td' + ( row[1] === no ? ' class="is-missing"' : '' ) + '>' + text( row[1] ) + '</td>' +
				'<td class="is-pro">' + text( row[2] ) + '</td></tr>';
		} ).join( '' );
	}

	/* ------------------------------------------------------------- Samples */

	function row( title, detail, status, waiting ) {
		return '<div class="itmms-pro-row"><div><strong>' + text( title ) + '</strong><small>' + text( detail ) + '</small></div>' +
			'<span class="itmms-pro-status' + ( waiting ? ' is-waiting' : '' ) + '">' + text( status ) + '</span></div>';
	}

	function bar( percent ) {
		return '<div class="itmms-pro-bar"><i style="width:' + Number( percent ) + '%"></i></div>';
	}

	function moneySample() {
		return '<h4>' + esc( __( 'New masjid building', 'masjidos' ) ) + '</h4>' +
			'<div class="itmms-pro-goal"><strong>' + text( amount( 620000 ) ) + '</strong><span>' + text( sprintf( /* translators: %s: amount */ __( 'Goal %s', 'masjidos' ), amount( 1000000 ) ) ) + '</span></div>' +
			bar( 62 ) +
			row( __( 'Abdul Karim', 'masjidos' ), 'bKash · ' + amount( 5000 ), __( 'Confirmed', 'masjidos' ) ) +
			row( __( 'Anonymous donor', 'masjidos' ), __( 'Cash', 'masjidos' ) + ' · ' + amount( 2000 ), __( 'Waiting', 'masjidos' ), true ) +
			row( __( 'Jumuah collection', 'masjidos' ), __( 'Donation box', 'masjidos' ) + ' · ' + amount( 18400 ), __( 'In the accounts', 'masjidos' ) );
	}

	function peopleSample() {
		return '<div class="itmms-pro-card"><div><span>' + esc( __( 'Member card', 'masjidos' ) ) + '</span><em>' + esc( __( 'Life member', 'masjidos' ) ) + '</em></div>' +
				'<strong>' + esc( __( 'Muhammad Yusuf', 'masjidos' ) ) + '</strong><small>' + text( sprintf( /* translators: %s: member number */ __( 'Member no. %s', 'masjidos' ), '0042' ) ) + '</small></div>' +
			row( __( 'Yearly dues', 'masjidos' ), __( '12 members still open', 'masjidos' ), __( 'Remind', 'masjidos' ), true ) +
			row( __( 'Committee meeting', 'masjidos' ), __( 'Minutes and decisions', 'masjidos' ), __( 'Print', 'masjidos' ) ) +
			row( __( 'Leave of the imam', 'masjidos' ), __( 'Substitute: Hafiz Salman', 'masjidos' ), __( 'Approved', 'masjidos' ) );
	}

	function schoolSample() {
		return '<h4>' + esc( __( 'Hifz class today', 'masjidos' ) ) + '</h4>' +
			[ [ __( 'Aisha', 'masjidos' ), 22 ], [ __( 'Ibrahim', 'masjidos' ), 12 ], [ __( 'Maryam', 'masjidos' ), 5 ] ].map( function ( student ) {
				return '<div class="itmms-pro-student"><div><strong>' + esc( student[0] ) + '</strong><span>' +
					text( sprintf( /* translators: %d: number of juz */ __( '%d juz', 'masjidos' ), student[1] ) ) + '</span></div>' + bar( Math.round( student[1] / 30 * 100 ) ) + '</div>';
			} ).join( '' ) +
			row( __( 'Fees of this month', 'masjidos' ), __( '3 students still open', 'masjidos' ), __( 'Remind', 'masjidos' ), true ) +
			row( __( 'Attendance today', 'masjidos' ), __( '18 of 20 students', 'masjidos' ), __( 'Taken', 'masjidos' ) );
	}

	function bookingSample() {
		var days = '';
		for ( var day = 1; day <= 28; day++ ) {
			var state = [ 5, 12, 13, 19, 26 ].indexOf( day ) !== -1 ? ' class="is-booked"' : ( [ 8, 21 ].indexOf( day ) !== -1 ? ' class="is-waiting"' : '' );
			days += '<span' + state + '>' + text( day ) + '</span>';
		}
		return '<h4>' + esc( __( 'Community hall', 'masjidos' ) ) + '</h4>' +
			'<div class="itmms-pro-days" aria-hidden="true">' + days + '</div>' +
			'<div class="itmms-pro-legend"><span class="is-booked">' + esc( __( 'Booked', 'masjidos' ) ) + '</span><span class="is-waiting">' + esc( __( 'Waiting for approval', 'masjidos' ) ) + '</span></div>' +
			row( __( 'Parking on Friday', 'masjidos' ), __( 'Volunteer shift', 'masjidos' ), __( '2 needed', 'masjidos' ), true );
	}

	function ramadanSample() {
		return '<div class="itmms-pro-night"><em>' + text( sprintf( /* translators: %d: day of Ramadan */ __( 'Ramadan %d', 'masjidos' ), 12 ) ) + '</em>' +
				'<div><span>' + esc( __( 'Suhoor ends', 'masjidos' ) ) + '<strong>' + text( '4:52' ) + '</strong></span><span>' + esc( __( 'Iftar', 'masjidos' ) ) + '<strong>' + text( '6:04' ) + '</strong></span></div></div>' +
			row( __( 'Iftar on 13 Ramadan', 'masjidos' ), __( 'Sponsored by a family', 'masjidos' ), __( 'Taken', 'masjidos' ) ) +
			row( __( 'Iftar on 14 Ramadan', 'masjidos' ), __( 'No sponsor yet', 'masjidos' ), __( 'Still open', 'masjidos' ), true ) +
			row( __( 'Application for zakat', 'masjidos' ), __( 'Reviewed in confidence', 'masjidos' ), __( '4 new', 'masjidos' ) );
	}

	function janazahSample() {
		return '<div class="itmms-pro-certificate"><strong>' + esc( __( 'Nikah certificate', 'masjidos' ) ) + '</strong><small>' + text( sprintf( /* translators: %s: certificate number */ __( 'No. %s', 'masjidos' ), 'MOS-0017' ) ) + '</small>' +
				'<span class="itmms-pro-status">' + esc( __( 'Checked and genuine', 'masjidos' ) ) + '</span></div>' +
			row( __( 'Grave search', 'masjidos' ), __( 'Section B · Row 3 · Grave 12', 'masjidos' ), __( 'Found', 'masjidos' ) ) +
			row( __( 'Janazah news', 'masjidos' ), __( 'To everyone by WhatsApp and SMS', 'masjidos' ), __( 'Send', 'masjidos' ), true );
	}

	function tiles() {
		return [
			[ 'minar', __( 'Minar', 'masjidos' ) ],
			[ 'ramadan', __( 'Ramadan', 'masjidos' ) ],
			[ 'donation', __( 'Donation Center', 'masjidos' ) ],
			[ 'maktab', __( 'Maktab Admission', 'masjidos' ) ]
		].map( function ( tile ) {
			return '<figure class="itmms-pro-tile is-' + tile[0] + '"><div>' + picture( tile[0] ) + '</div><figcaption>' + esc( tile[1] ) + '</figcaption></figure>';
		} ).join( '' );
	}

	function picture( name ) {
		return '<img src="' + esc( ( window.itmms.data || {} ).assetsUrl + 'img/pro-' + name + '.svg' ) + '" alt="" loading="lazy">';
	}

	/* ---------------------------------------------------------------- Page */

	function buyLink( plan, className ) {
		return '<a class="itmms-pro-button ' + className + '" href="' + esc( plan.url ) + '" target="_blank" rel="noopener noreferrer">' + esc( __( 'Get Pro', 'masjidos' ) ) + '</a>';
	}

	function planHtml( plan, index ) {
		var sites = Number( plan.sites ) > 1
			? sprintf( /* translators: %d: number of websites */ __( 'For up to %d websites', 'masjidos' ), Number( plan.sites ) )
			: __( 'For one website', 'masjidos' );

		return '<article class="itmms-pro-plan' + ( index === 0 ? ' is-main' : '' ) + '">' +
			'<h4>' + esc( plan.name ) + '</h4>' +
			( plan.price ? '<p class="itmms-pro-price"><strong>' + text( plan.price ) + '</strong> ' + esc( __( 'per year', 'masjidos' ) ) + '</p>' : '' ) +
			'<p>' + text( sites ) + '</p>' + buyLink( plan, index === 0 ? 'is-primary' : 'is-outline' ) +
		'</article>';
	}

	function question( title, answer, open ) {
		return '<details' + ( open ? ' open' : '' ) + '><summary>' + esc( title ) + '</summary><p>' + esc( answer ) + '</p></details>';
	}

	function heading( title, note ) {
		return '<header class="itmms-pro-heading"><h3>' + esc( title ) + '</h3>' + ( note ? '<p>' + text( note ) + '</p>' : '' ) + '</header>';
	}

	function proHtml() {
		var pro = ( window.itmms.data || {} ).pro || {};
		if ( pro.active ) {
			return '';
		}

		var plans = Array.isArray( pro.plans ) ? pro.plans : [];
		var list = areas();
		var current = ( window.itmms.state || {} ).proArea || list[0].id;

		return '<div class="itmms-pro-page">' +
			'<section class="itmms-pro-hero">' + picture( 'minar' ) +
				'<div><h2>' + esc( __( 'All the work of your masjid in one place', 'masjidos' ) ) + '</h2>' +
				'<p>' + esc( __( 'Donations, accounts, members, maktab and booking. Everything in the free plugin stays, and Pro adds to it.', 'masjidos' ) ) + '</p>' +
				'<div class="itmms-pro-actions">' +
					( plans.length ? '<button type="button" class="itmms-pro-button is-gold" data-pro-scroll="plans">' + esc( __( 'Get Pro', 'masjidos' ) ) + '</button>' : '' ) +
					'<button type="button" class="itmms-pro-button is-light" data-pro-scroll="compare">' + esc( __( 'Compare Free and Pro', 'masjidos' ) ) + '</button>' +
				'</div></div>' +
			'</section>' +

			'<section>' + heading( __( 'What you can do with Pro', 'masjidos' ), __( 'Choose an area to see an example.', 'masjidos' ) ) +
				'<div class="itmms-pro-areas">' + list.map( function ( area ) {
					return '<button type="button" data-pro-area="' + area.id + '" aria-pressed="' + ( area.id === current ) + '">' + esc( area.label ) + '</button>';
				} ).join( '' ) + '</div>' +
				list.map( function ( area ) {
					return '<div class="itmms-pro-panel" data-pro-panel="' + area.id + '"' + ( area.id === current ? '' : ' hidden' ) + '>' +
						'<div class="itmms-pro-features"><h4>' + esc( area.heading ) + '</h4><ul>' + area.items.map( function ( item ) {
							return '<li><div><strong>' + text( item[0] ) + '</strong><span>' + esc( item[2] ) + '</span></div><p>' + esc( item[1] ) + '</p></li>';
						} ).join( '' ) + '</ul></div>' +
						'<div class="itmms-pro-sample"><div>' + area.sample() + '</div><p>' + esc( __( 'Shown with sample data', 'masjidos' ) ) + '</p></div>' +
					'</div>';
				} ).join( '' ) +
			'</section>' +

			'<section>' + heading( __( 'Ready-made designs', 'masjidos' ), sprintf( /* translators: %d: number of designs */ __( '%d Pro designs that work in Gutenberg and Elementor.', 'masjidos' ), 26 ) ) +
				'<div class="itmms-pro-tiles">' + tiles() + '</div>' +
			'</section>' +

			'<section data-pro-section="compare">' + heading( __( 'Free and Pro compared', 'masjidos' ) ) +
				'<table class="itmms-pro-table"><thead><tr><th scope="col">' + esc( __( 'Feature', 'masjidos' ) ) + '</th><th scope="col">' + esc( __( 'Free', 'masjidos' ) ) + '</th><th scope="col" class="is-pro">Pro</th></tr></thead>' +
				'<tbody>' + comparison() + '</tbody></table>' +
			'</section>' +

			( plans.length ? '<section data-pro-section="plans">' + heading( __( 'Get MasjidOS Pro', 'masjidos' ), __( 'The checkout opens in a new tab. The 14-day refund terms are shown there.', 'masjidos' ) ) +
				'<div class="itmms-pro-plans">' + plans.map( planHtml ).join( '' ) + '</div></section>' : '' ) +

			'<section>' + heading( __( 'Good to know', 'masjidos' ) ) +
				'<div class="itmms-pro-questions">' +
					question( __( 'Will my data stay?', 'masjidos' ), __( 'Yes. Pro is a separate plugin that runs together with the free one. Your prayer times, notices and pages stay as they are.', 'masjidos' ), true ) +
					question( __( 'What happens when the license ends?', 'masjidos' ), __( 'Pro features pause and the free part keeps working. Donations, accounts and members stay on your website and come back when you renew.', 'masjidos' ) ) +
					question( __( 'How do I switch Pro on?', 'masjidos' ), __( 'Upload and activate the MasjidOS Pro plugin. Then enter your license key under MasjidOS → Pro License.', 'masjidos' ) ) +
				'</div>' +
				( pro.siteUrl ? '<p class="itmms-pro-more"><a href="' + esc( pro.siteUrl ) + '" target="_blank" rel="noopener noreferrer">' + esc( __( 'Read more on the MasjidOS website', 'masjidos' ) ) + '</a></p>' : '' ) +
			'</section>' +
		'</div>';
	}

	function bindProEvents( app ) {
		var page = app.querySelector( '.itmms-pro-page' );
		if ( ! page ) {
			return;
		}

		page.addEventListener( 'click', function ( event ) {
			var area = event.target.closest( '[data-pro-area]' );
			if ( area ) {
				var id = area.getAttribute( 'data-pro-area' );
				window.itmms.state.proArea = id;
				page.querySelectorAll( '[data-pro-area]' ).forEach( function ( button ) {
					button.setAttribute( 'aria-pressed', String( button === area ) );
				} );
				page.querySelectorAll( '[data-pro-panel]' ).forEach( function ( panel ) {
					panel.hidden = panel.getAttribute( 'data-pro-panel' ) !== id;
				} );
				return;
			}

			var scroll = event.target.closest( '[data-pro-scroll]' );
			var section = scroll && page.querySelector( '[data-pro-section="' + scroll.getAttribute( 'data-pro-scroll' ) + '"]' );
			if ( section ) {
				var still = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
				section.scrollIntoView( { behavior: still ? 'auto' : 'smooth', block: 'start' } );
			}
		} );
	}
}() );
