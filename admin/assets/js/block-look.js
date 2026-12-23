/**
 * Styles tab for every MasjidOS block: colours, type, spacing, border and visibility.
 * Loaded before the blocks are registered, so it can add the shared `look` attribute.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var components = wp.components;
	var blockEditor = wp.blockEditor;

	var isMasjidBlock = function ( name ) {
		return /^masjidos(-pro)?\//.test( name );
	};

	/* What "use on all blocks" copies. Spacing, width and visibility stay with each block. */
	var SHARED = [ 'primary', 'accent', 'bg', 'text', 'heading', 'font', 'zoom', 'borderWidth', 'borderColor', 'radius', 'shadow' ];

	/* Width each widget has out of the box, so the slider starts where the block is. */
	var WIDTHS = {
		'masjidos/prayer-times': 920,
		'masjidos/islamic-calendar': 1080,
		'masjidos/monthly-prayer-times': 1080,
		'masjidos/jumuah': 720,
		'masjidos/ask-imam': 860,
		'masjidos/imam-answers': 860
	};

	function colorSets() {
		var brand = ( window.itmmsBlockData || {} ).brandColor || '#176654';
		var isEmerald = '#176654' === brand;
		return [
			isEmerald ?
				{ name: __( 'Emerald (default)', 'masjidos' ), primary: brand, accent: '#c59a2e', reset: true } :
				{ name: __( 'Brand color (default)', 'masjidos' ), primary: brand, accent: '#c59a2e', reset: true },
			isEmerald ? null : { name: __( 'Emerald', 'masjidos' ), primary: '#176654', accent: '#c59a2e' },
			{ name: __( 'Teal', 'masjidos' ), primary: '#0e6377', accent: '#d9a441' },
			{ name: __( 'Navy', 'masjidos' ), primary: '#1f3f77', accent: '#d4a72c' },
			{ name: __( 'Maroon', 'masjidos' ), primary: '#7a2436', accent: '#c9983a' },
			{ name: __( 'Purple', 'masjidos' ), primary: '#553a80', accent: '#cfa23a' },
			{ name: __( 'Charcoal', 'masjidos' ), primary: '#374151', accent: '#c59a2e' }
		].filter( Boolean );
	}

	/* Any CSS colour, theme variables included, as #rrggbb. */
	function toHex( color ) {
		if ( ! color || /^#[0-9a-f]{6}$/i.test( color ) ) {
			return color || undefined;
		}
		var probe = document.createElement( 'span' );
		probe.style.color = color;
		if ( ! probe.style.color ) {
			return undefined;
		}
		document.body.appendChild( probe );
		var computed = window.getComputedStyle( probe ).color;
		probe.remove();

		var context = document.createElement( 'canvas' ).getContext( '2d' );
		context.fillStyle = computed;
		context.fillRect( 0, 0, 1, 1 );
		return '#' + Array.prototype.slice.call( context.getImageData( 0, 0, 1, 1 ).data, 0, 3 ).map( function ( part ) {
			return ( '0' + part.toString( 16 ) ).slice( -2 );
		} ).join( '' );
	}

	function contrast( first, second ) {
		var light = [ first, second ].map( function ( hex ) {
			var parts = [ 1, 3, 5 ].map( function ( at ) {
				var part = parseInt( hex.substr( at, 2 ), 16 ) / 255;
				return part <= 0.03928 ? part / 12.92 : Math.pow( ( part + 0.055 ) / 1.055, 2.4 );
			} );
			return 0.2126 * parts[ 0 ] + 0.7152 * parts[ 1 ] + 0.0722 * parts[ 2 ];
		} );
		return ( Math.max( light[ 0 ], light[ 1 ] ) + 0.05 ) / ( Math.min( light[ 0 ], light[ 1 ] ) + 0.05 );
	}

	function warning( key, text ) {
		return el( 'p', { key: key, className: 'itmms-look-warning', role: 'status' }, text );
	}

	function LookPanels( props ) {
		var look = props.look || {};
		var Select = window.itmmsSiteData.Select;
		var others = wp.data.useSelect( function ( select ) {
			var store = select( 'core/block-editor' );
			return store.getClientIdsWithDescendants().filter( function ( id ) {
				return id !== props.clientId && isMasjidBlock( store.getBlockName( id ) || '' );
			} );
		}, [ props.clientId ] );
		var themeColors = wp.data.useSelect( function ( select ) {
			return select( 'core/block-editor' ).getSettings().colors;
		}, [] );
		var editor = wp.data.useDispatch( 'core/block-editor' );
		var notices = wp.data.useDispatch( 'core/notices' );

		function change( values ) {
			var next = Object.assign( {}, look, values );
			Object.keys( next ).forEach( function ( key ) {
				if ( undefined === next[ key ] || '' === next[ key ] ) {
					delete next[ key ];
				}
			} );
			props.onChange( Object.keys( next ).length ? next : undefined );
		}

		function color( key, label ) {
			return {
				label: label,
				value: look[ key ],
				onChange: function ( value ) {
					var values = {};
					values[ key ] = toHex( value );
					change( values );
				}
			};
		}

		function range( key, label, min, max, start, help ) {
			return el( components.RangeControl, {
				key: key,
				label: label,
				help: help,
				value: look[ key ],
				initialPosition: start,
				min: min,
				max: max,
				allowReset: true,
				onChange: function ( value ) {
					var values = {};
					values[ key ] = value;
					change( values );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true
			} );
		}

		function choice( key, label, options ) {
			return el( Select, {
				key: key,
				label: label,
				value: look[ key ] || '',
				options: options,
				onChange: function ( value ) {
					var values = {};
					values[ key ] = value;
					change( values );
				}
			} );
		}

		function panel( key, title, children, open ) {
			return el( components.PanelBody, { key: key, title: title, initialOpen: !! open, className: 'itmms-block-panel' }, children );
		}

		function copyToOthers() {
			var select = wp.data.select( 'core/block-editor' );
			var updates = {};
			others.forEach( function ( id ) {
				var next = Object.assign( {}, select.getBlockAttributes( id ).look );
				SHARED.forEach( function ( key ) {
					if ( undefined === look[ key ] ) {
						delete next[ key ];
					} else {
						next[ key ] = look[ key ];
					}
				} );
				updates[ id ] = { look: Object.keys( next ).length ? next : undefined };
			} );
			// One update, so one undo takes it back.
			editor.updateBlockAttributes( others, updates, true );
			notices.createSuccessNotice(
				/* translators: %s: number of blocks. */
				sprintf( __( 'Style copied to %s other blocks.', 'masjidos' ), others.length.toLocaleString( document.documentElement.lang || undefined ) ),
				{ type: 'snackbar' }
			);
		}

		var warnings = [];
		if ( look.primary && contrast( look.primary, '#ffffff' ) < 4.5 ) {
			warnings.push( warning( 'primary', __( 'White text will be hard to read on this main color. Choose a darker one.', 'masjidos' ) ) );
		}
		if ( look.text && contrast( look.text, look.bg || '#ffffff' ) < 4.5 ) {
			warnings.push( warning( 'text', __( 'The text will be hard to read on this background.', 'masjidos' ) ) );
		}

		return [
			panel( 'sets', __( 'Color set', 'masjidos' ), [
				el( 'div', { key: 'sets', className: 'itmms-look-sets' }, colorSets().map( function ( set ) {
					var active = set.reset ? ! look.primary && ! look.accent : look.primary === set.primary && look.accent === set.accent;
					return el( 'button', {
						key: set.name,
						type: 'button',
						className: 'itmms-look-set' + ( active ? ' is-active' : '' ),
						'aria-pressed': active,
						onClick: function () {
							change( set.reset ? { primary: undefined, accent: undefined } : { primary: set.primary, accent: set.accent } );
						}
					},
						el( 'i', { 'aria-hidden': true, style: { background: 'linear-gradient(135deg, ' + set.primary + ' 62%, ' + set.accent + ' 62%)' } } ),
						el( 'span', null, set.name )
					);
				} ) ),
				el( 'div', { key: 'actions', className: 'itmms-look-actions' },
					others.length ? el( components.Button, {
						variant: 'secondary',
						onClick: copyToOthers,
						__next40pxDefaultSize: true
					}, __( 'Use this style on all MasjidOS blocks here', 'masjidos' ) ) : null,
					el( components.Button, {
						variant: 'tertiary',
						disabled: ! Object.keys( look ).length,
						accessibleWhenDisabled: true,
						onClick: function () {
							props.onChange( undefined );
						},
						__next40pxDefaultSize: true
					}, __( 'Reset to original style', 'masjidos' ) )
				)
			], true ),
			el( blockEditor.PanelColorSettings, {
				key: 'colors',
				title: __( 'Colors', 'masjidos' ),
				initialOpen: false,
				enableAlpha: false,
				// Always offer the full picker, also when the theme limits its own blocks to a palette.
				colors: themeColors || [],
				disableCustomColors: false,
				gradients: [],
				disableCustomGradients: true,
				colorSettings: [
					color( 'primary', __( 'Main color', 'masjidos' ) ),
					color( 'accent', __( 'Accent color', 'masjidos' ) ),
					color( 'bg', __( 'Background', 'masjidos' ) ),
					color( 'text', __( 'Text', 'masjidos' ) ),
					color( 'heading', __( 'Title', 'masjidos' ) ),
					color( 'borderColor', __( 'Border', 'masjidos' ) )
				]
			}, warnings.length ? warnings : null ),
			panel( 'type', __( 'Text', 'masjidos' ), [
				choice( 'font', __( 'Font', 'masjidos' ), [
					{ label: __( 'MasjidOS font', 'masjidos' ), value: '' },
					{ label: __( 'Same as my website', 'masjidos' ), value: 'site' }
				] ),
				range( 'zoom', __( 'Overall size (%)', 'masjidos' ), 80, 150, 100, __( 'Makes everything in this block larger or smaller.', 'masjidos' ) ),
				range( 'titleSize', __( 'Title size (px)', 'masjidos' ), 14, 64, 26 )
			] ),
			panel( 'space', __( 'Spacing and width', 'masjidos' ), [
				range( 'padding', __( 'Inside spacing (px)', 'masjidos' ), 0, 80, 0 ),
				range( 'marginTop', __( 'Space above (px)', 'masjidos' ), 0, 160, 24 ),
				range( 'marginBottom', __( 'Space below (px)', 'masjidos' ), 0, 160, 24 ),
				range( 'width', __( 'Maximum width (px)', 'masjidos' ), 280, 1600, WIDTHS[ props.name ] || 900 )
			] ),
			panel( 'border', __( 'Border and shadow', 'masjidos' ), [
				range( 'borderWidth', __( 'Border width (px)', 'masjidos' ), 0, 12, 0 ),
				range( 'radius', __( 'Rounded corners (px)', 'masjidos' ), 0, 48, 8 ),
				choice( 'shadow', __( 'Shadow', 'masjidos' ), [
					{ label: __( 'Default', 'masjidos' ), value: '' },
					{ label: __( 'None', 'masjidos' ), value: 'none' },
					{ label: __( 'Soft', 'masjidos' ), value: 'soft' },
					{ label: __( 'Medium', 'masjidos' ), value: 'medium' },
					{ label: __( 'Strong', 'masjidos' ), value: 'strong' }
				] )
			] ),
			panel( 'visibility', __( 'Show or hide', 'masjidos' ), [
				choice( 'top', __( 'Top section', 'masjidos' ), [
					{ label: __( 'Show', 'masjidos' ), value: '' },
					{ label: __( 'Hide the title', 'masjidos' ), value: 'title' },
					{ label: __( 'Hide the whole top section', 'masjidos' ), value: 'header' }
				] ),
				choice( 'hide', __( 'Show this block on', 'masjidos' ), [
					{ label: __( 'All devices', 'masjidos' ), value: '' },
					{ label: __( 'Computers and tablets only', 'masjidos' ), value: 'phone' },
					{ label: __( 'Phones only', 'masjidos' ), value: 'computer' }
				] )
			] )
		];
	}

	wp.hooks.addFilter( 'blocks.registerBlockType', 'masjidos/look', function ( settings, name ) {
		if ( ! isMasjidBlock( name ) ) {
			return settings;
		}
		return Object.assign( {}, settings, {
			attributes: Object.assign( {}, settings.attributes, { look: { type: 'object' } } )
		} );
	} );

	wp.hooks.addFilter( 'editor.BlockEdit', 'masjidos/look', wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			if ( ! isMasjidBlock( props.name ) || ! props.isSelected ) {
				return el( BlockEdit, props );
			}
			return el( wp.element.Fragment, null,
				el( BlockEdit, props ),
				el( blockEditor.InspectorControls, { group: 'styles' },
					el( LookPanels, {
						clientId: props.clientId,
						name: props.name,
						look: props.attributes.look,
						onChange: function ( look ) {
							props.setAttributes( { look: look } );
						}
					} )
				)
			);
		};
	}, 'withMasjidLook' ) );
} )( window.wp );
