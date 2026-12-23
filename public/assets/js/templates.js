/**
 * Small interactions of the ready-made designs. Without this file the links still jump to their section.
 */
( function () {
	'use strict';

	function linksOf( section ) {
		return Array.prototype.filter.call( section.querySelectorAll( '.itmms-tpl-chips a[href^="#"]' ), function ( link ) {
			return link.getAttribute( 'href' ).length > 1;
		} );
	}

	function targetOf( link ) {
		return document.getElementById( decodeURIComponent( link.getAttribute( 'href' ).slice( 1 ) ) );
	}

	/* Elementor prints a notice or event area also while the masjid has none */
	document.querySelectorAll( '.e-con:is(.itmms-tpl-auto, .itmms-tpl-panel, .itmms-tpl-filter)' ).forEach( function ( area ) {
		if ( ! area.querySelector( '[class*="itmms-public-"]' ) ) {
			area.remove();
		}
	} );

	/* All / Notices / Events, and tabs: there every button has its own pane */
	document.querySelectorAll( '.itmms-tpl-filter, .itmms-tpl-tabs' ).forEach( function ( section ) {
		var links = linksOf( section );
		var panels = section.querySelectorAll( '.itmms-tpl-panel, .itmms-tpl-pane' );

		function show( link ) {
			var target = targetOf( link );
			var isPanel = target && ( target.classList.contains( 'itmms-tpl-panel' ) || target.classList.contains( 'itmms-tpl-pane' ) );
			panels.forEach( function ( panel ) {
				panel.hidden = !! isPanel && panel !== target;
			} );
			links.forEach( function ( other ) {
				other.classList.toggle( 'is-on', other === link );
				other.setAttribute( 'aria-pressed', other === link ? 'true' : 'false' );
			} );
		}

		links.forEach( function ( link ) {
			link.setAttribute( 'role', 'button' );
			link.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				show( link );
			} );
			link.addEventListener( 'keydown', function ( event ) {
				if ( ' ' === event.key ) {
					event.preventDefault();
					show( link );
				}
			} );
		} );
		if ( panels.length < 2 && links.length ) {
			links[ 0 ].closest( '.itmms-tpl-chips' ).hidden = true;
		} else if ( links.length ) {
			// After a form was sent the page loads again; open the pane that has the answer.
			var answer = section.querySelector( '.itmms-tpl-pane .is-ok, .itmms-tpl-pane .is-err' );
			var pane = answer && answer.closest( '.itmms-tpl-pane' );
			show( links.filter( function ( link ) {
				return pane && targetOf( link ) === pane;
			} )[ 0 ] || links[ 0 ] );
		}
	} );

	/* Menu that marks the section on screen */
	document.querySelectorAll( '.itmms-tpl-menu' ).forEach( function ( menu ) {
		// A section without content is left out of the page, so leave out its link too.
		var links = linksOf( menu ).filter( function ( link ) {
			var target = targetOf( link );
			link.closest( '.wp-block-button, .elementor-widget-button' ).hidden = ! target;
			return target;
		} );
		var waiting = false;

		function mark() {
			waiting = false;
			var line = menu.getBoundingClientRect().bottom + 60;
			var atEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
			var current = null;
			links.forEach( function ( link, index ) {
				if ( targetOf( link ).getBoundingClientRect().top <= line || ( atEnd && index === links.length - 1 ) ) {
					current = link;
				}
			} );
			links.forEach( function ( link ) {
				var isOn = link === current;
				if ( isOn && ! link.classList.contains( 'is-on' ) ) {
					var row = link.closest( '.itmms-tpl-chips' );
					row.scrollLeft += link.getBoundingClientRect().left - row.getBoundingClientRect().left - 20;
				}
				link.classList.toggle( 'is-on', isOn );
				if ( isOn ) {
					link.setAttribute( 'aria-current', 'location' );
				} else {
					link.removeAttribute( 'aria-current' );
				}
			} );
		}

		window.addEventListener( 'scroll', function () {
			if ( ! waiting ) {
				waiting = true;
				window.requestAnimationFrame( mark );
			}
		}, { passive: true } );
		mark();
	} );

	/* One open question at a time */
	document.querySelectorAll( '.itmms-tpl-question' ).forEach( function ( question ) {
		question.addEventListener( 'toggle', function () {
			if ( ! question.open ) {
				return;
			}
			Array.prototype.forEach.call( question.parentNode.children, function ( other ) {
				if ( other !== question && other.classList.contains( 'itmms-tpl-question' ) ) {
					other.open = false;
				}
			} );
		} );
	} );

	/* Friday checklist, kept on this device until the next Friday has passed */
	document.querySelectorAll( '.itmms-tpl-check' ).forEach( function ( list, listIndex ) {
		var friday = new Date();
		friday.setDate( friday.getDate() + ( 5 - friday.getDay() + 7 ) % 7 );
		var week = friday.getFullYear() + '-' + ( friday.getMonth() + 1 ) + '-' + friday.getDate();
		var key = 'itmms-friday-' + listIndex;
		var saved = {};
		try {
			saved = JSON.parse( window.localStorage.getItem( key ) ) || {};
		} catch ( error ) {}
		var done = saved.week === week && Array.isArray( saved.done ) ? saved.done : [];

		list.setAttribute( 'role', 'group' );
		Array.prototype.forEach.call( list.children, function ( item, index ) {
			function toggle() {
				var isDone = 'true' !== item.getAttribute( 'aria-checked' );
				item.setAttribute( 'aria-checked', isDone ? 'true' : 'false' );
				done = done.filter( function ( value ) {
					return value !== index;
				} ).concat( isDone ? [ index ] : [] );
				try {
					window.localStorage.setItem( key, JSON.stringify( { week: week, done: done } ) );
				} catch ( error ) {}
			}
			item.setAttribute( 'role', 'checkbox' );
			item.setAttribute( 'tabindex', '0' );
			item.setAttribute( 'aria-checked', -1 !== done.indexOf( index ) ? 'true' : 'false' );
			item.addEventListener( 'click', toggle );
			item.addEventListener( 'keydown', function ( event ) {
				if ( ' ' === event.key || 'Enter' === event.key ) {
					event.preventDefault();
					toggle();
				}
			} );
		} );
	} );
}() );
