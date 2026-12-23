/**
 * MasjidOS inside the Elementor editor: the template library and editing of module data.
 */
( function ( wp, $ ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var components = wp.components;
	var __ = wp.i18n.__;
	var config = window.itmmsElementor;
	var siteData = window.itmmsSiteData;
	var MARK = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M12 2c-1 1.6-4.6 3.3-4.6 6.6V10H5v11h5v-4a2 2 0 0 1 4 0v4h5V10h-2.4V8.6C16.6 5.3 13 3.6 12 2Z"/></svg>';

	function mount( element ) {
		var root = document.createElement( 'div' );
		document.body.appendChild( root );
		if ( wp.element.createRoot ) {
			wp.element.createRoot( root ).render( element );
		} else {
			wp.element.render( element, root );
		}
	}

	function toast( message ) {
		window.elementor.notifications.showToast( { message: message } );
	}

	/* ------------------------------------------------------ Template library */

	/* The real page in a frame, scaled down to the width of the window. */
	function Preview( props ) {
		var box = useRef();
		var width = useState( 0 );
		var loading = useState( true );
		var url = wp.url.addQueryArgs( config.previewUrl, props.query );

		useEffect( function () {
			function measure() {
				width[ 1 ]( box.current ? box.current.clientWidth : 0 );
			}
			measure();
			window.addEventListener( 'resize', measure );
			return function () {
				window.removeEventListener( 'resize', measure );
			};
		}, [] );
		useEffect( function () {
			loading[ 1 ]( true );
		}, [ url ] );

		var scale = width[ 0 ] / 1200;
		return el( 'div', { className: 'itmms-elementor-preview', ref: box },
			scale ? el( 'iframe', {
				src: url,
				title: __( 'Design preview', 'masjidos' ),
				style: { height: 100 / scale + '%', transform: 'scale(' + scale + ')' },
				onLoad: function () {
					loading[ 1 ]( false );
				}
			} ) : null,
			loading[ 0 ] ? el( 'div', { className: 'itmms-elementor-preview__wait' }, el( components.Spinner ) ) : null
		);
	}

	function pageContainer() {
		return window.elementor.getPreviewContainer();
	}

	/* Position after the selected element's section, otherwise at the end. */
	function insertPosition() {
		var children = pageContainer().children;
		var selected = window.elementor.selection && window.elementor.selection.getElements()[ 0 ];
		while ( selected && selected.parent && selected.parent !== pageContainer() ) {
			selected = selected.parent;
		}
		var index = selected ? children.indexOf( selected ) : -1;
		return -1 === index ? children.length : index + 1;
	}

	function insert( elements, options, template, message ) {
		var $e = window.$e;
		var log = $e.internal( 'document/history/start-log', { type: 'add', title: template.title } );
		var added;
		try {
			if ( options.replaceAll ) {
				$e.run( 'document/elements/empty', { force: true } );
			}
			added = $e.run( 'document/elements/import', {
				model: new window.Backbone.Model( { title: template.title } ),
				// Elementor keeps the objects it gets, so hand over a copy.
				data: { content: JSON.parse( JSON.stringify( elements ) ) },
				options: { at: options.replaceAll ? 0 : insertPosition() }
			} );
		} finally {
			$e.internal( 'document/history/end-log', { id: log } );
		}
		toast( message );
		if ( added && added[ 0 ] && added[ 0 ].view ) {
			window.elementor.helpers.scrollToView( added[ 0 ].view.$el, 200 );
		}

		var page = window.elementor.settings.page;
		if ( options.fullWidth && page.model.get( 'template' ) !== window.itmmsTemplates.pageTemplate ) {
			// Elementor saves a draft and loads the page again after this.
			$e.run( 'document/elements/settings', {
				container: page.getEditedView().getContainer(),
				settings: { template: window.itmmsTemplates.pageTemplate },
				options: { external: true }
			} );
		}
	}

	var openLibrary = function () {};

	window.itmmsLibraryHost = {
		request: { builder: 'elementor' },
		contentOf: function ( response ) {
			return response.elements;
		},
		preview: function ( elements, query ) {
			return el( Preview, { query: query } );
		},
		hasContent: function () {
			return pageContainer().children.length > 0;
		},
		use: insert,
		notice: config.hasContainers ? null : el( components.Notice, { status: 'warning', isDismissible: false },
			__( 'These designs need the Container feature of Elementor, which is off on this site.', 'masjidos' ), ' ',
			el( 'a', { href: config.featuresUrl, target: '_blank' }, __( 'Open Elementor features', 'masjidos' ) )
		),
		mount: function ( library, open ) {
			openLibrary = open;
			mount( library );
		}
	};

	/* A button next to Elementor's own ones for adding a section and a template. */
	function addSectionButton() {
		var template = document.getElementById( 'tmpl-elementor-add-section' );
		var before = '<div class="elementor-add-section-drag-title">';
		if ( ! template || -1 !== template.textContent.indexOf( 'itmms-add-design' ) ) {
			return;
		}
		var label = _.escape( __( 'MasjidOS templates', 'masjidos' ) );
		template.textContent = template.textContent.replace( before,
			'<button type="button" class="elementor-add-section-area-button itmms-add-design" title="' + label + '" aria-label="' + label + '">' + MARK + '</button>' + before
		);
	}

	/* The same in Elementor's top bar, where the version of Elementor has one. */
	function addTopBarButton() {
		var bar = window.elementorV2 && window.elementorV2.editorAppBar;
		if ( ! bar || ! bar.toolsMenu || ! bar.toolsMenu.registerAction ) {
			return;
		}
		bar.toolsMenu.registerAction( {
			id: 'masjidos-templates',
			priority: 40,
			props: {
				title: __( 'MasjidOS templates', 'masjidos' ),
				icon: function () {
					return el( 'span', { className: 'itmms-top-bar-icon', dangerouslySetInnerHTML: { __html: MARK } } );
				},
				onClick: function () {
					openLibrary();
				}
			}
		} );
	}

	/* ----------------------------------------------------------- Module data */

	/* Draw every MasjidOS widget on the page again. */
	function refreshWidgets( container ) {
		container.children.forEach( function ( child ) {
			if ( 0 === String( child.model.get( 'widgetType' ) || '' ).indexOf( 'masjidos_' ) ) {
				child.model.renderRemoteServer();
			}
			refreshWidgets( child );
		} );
	}

	function DataWindow( props ) {
		var record = siteData.use( props.id );
		var revision = record.record ? record.record.revision : '';
		var shown = useRef( '' );

		useEffect( function () {
			if ( shown.current && revision !== shown.current ) {
				refreshWidgets( pageContainer() );
				toast( __( 'Saved for the whole site.', 'masjidos' ) );
			}
			shown.current = revision;
		}, [ revision ] );

		function close() {
			if ( record.dirty ) {
				if ( ! window.confirm( __( 'Close without saving? Your changes will be lost.', 'masjidos' ) ) ) {
					return;
				}
				record.reset();
			}
			props.onClose();
		}

		return el( components.Modal, {
			title: siteData.title( props.id ),
			className: 'itmms-elementor-data',
			// A click beside the window must not throw away what was typed.
			shouldCloseOnClickOutside: false,
			onRequestClose: close
		}, el( 'div', { className: 'itmms-data-panel' }, siteData.fields( props.id, record ) ) );
	}

	function DataWindows() {
		var open = useState( '' );

		useEffect( function () {
			config.modules.forEach( function ( id ) {
				window.elementor.channels.editor.on( 'itmms:edit:' + id, function () {
					open[ 1 ]( id );
				} );
			} );
			window.addEventListener( 'beforeunload', function ( event ) {
				var core = wp.data.select( 'core' );
				if ( config.modules.some( function ( id ) {
					return core.hasEditsForEntityRecord( 'masjidos', 'editor-data', id );
				} ) ) {
					event.preventDefault();
					event.returnValue = '';
				}
			} );
		}, [] );

		return open[ 0 ] ? el( DataWindow, {
			key: open[ 0 ],
			id: open[ 0 ],
			onClose: function () {
				open[ 1 ]( '' );
			}
		} ) : null;
	}

	/* ----------------------------------------------------------------- Start */

	addSectionButton();
	addTopBarButton();
	$( addSectionButton );

	function watchPreview() {
		if ( window.elementor.$previewContents ) {
			window.elementor.$previewContents.off( '.itmms' ).on( 'click.itmms', '.itmms-add-design', function () {
				openLibrary();
			} );
		}
	}

	function start() {
		window.elementor.on( 'preview:loaded', watchPreview );
		watchPreview();
		mount( el( DataWindows ) );
	}

	// Elementor prints the script that starts it before this one.
	if ( window.elementor && window.elementor.channels && window.elementor.channels.editor ) {
		start();
	} else {
		$( window ).one( 'elementor:init', start );
	}
}( window.wp, window.jQuery ) );
