/**
 * Template library: a button in the editor that opens the ready-made designs.
 *
 * It works in the block editor; another editor sets `window.itmmsLibraryHost`
 * before this file runs, with the same functions as `blockEditorHost` below.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useMemo = wp.element.useMemo;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var components = wp.components;
	var config = window.itmmsTemplates || {};
	var EVENT = 'itmms-open-library';

	var KINDS = [
		[ '', __( 'Everything', 'masjidos' ) ],
		[ 'website', __( 'Whole website', 'masjidos' ) ],
		[ 'page', __( 'One page', 'masjidos' ) ],
		[ 'section', __( 'One section', 'masjidos' ) ]
	];
	var PLANS = [
		[ '', __( 'Free and Pro', 'masjidos' ) ],
		[ 'free', __( 'Only free', 'masjidos' ) ],
		[ 'pro', __( 'Only Pro', 'masjidos' ) ]
	];
	var COLORS = [
		[ config.siteColor, __( 'Site color', 'masjidos' ) ],
		[ '#0f5a48', __( 'Green', 'masjidos' ) ],
		[ '#1f4fb8', __( 'Blue', 'masjidos' ) ],
		[ '#7a3b10', __( 'Brown', 'masjidos' ) ],
		[ '#4b2e7f', __( 'Purple', 'masjidos' ) ]
	];

	/* Each language in its own name, so nobody has to know the current one. */
	var LANGUAGES = [
		[ 'bn', 'বাংলা' ],
		[ 'en', 'English' ],
		[ 'ar', 'العربية' ]
	];

	/* Small drawings of each design. `c` is the chosen colour. */
	var rows = '<g fill="#fff" stroke="#cfd6d3"><rect x="20" y="150" width="136" height="34" rx="4"/><rect x="164" y="150" width="136" height="34" rx="4"/></g>';
	var tiles = function ( y, c ) {
		return [ 0, 1, 2, 3, 4 ].map( function ( i ) {
			return '<rect x="' + ( 34 + i * 51 ) + '" y="' + y + '" width="46" height="30" rx="4" fill="' + ( 1 === i ? c : '#e8efec' ) + '"/>';
		} ).join( '' );
	};
	var THUMBS = {
		noor: function ( c ) {
			return '<rect width="320" height="112" fill="' + c + '"/><path d="M178 112V84h14V46l5-10 5 10v38h14c0-26 16-36 36-52 20 16 36 26 36 52h14V46l5-10 5 10v38h8v28Z" fill="#fff" fill-opacity=".2"/><path d="M244 112V96c0-6 4-9 8-13 4 4 8 7 8 13v16Z" fill="#e3b23c"/><rect x="24" y="26" width="118" height="12" rx="2" fill="#fff"/><rect x="24" y="46" width="88" height="6" rx="2" fill="#fff" fill-opacity=".7"/><rect x="24" y="62" width="48" height="14" rx="3" fill="#fff"/><rect x="24" y="90" width="272" height="48" rx="6" fill="#fff" stroke="#d6dedb"/>' + tiles( 99, c ) + rows;
		},
		mahalla: function ( c ) {
			return '<rect width="320" height="118" fill="' + c + '"/><path d="M0 118V98h26V88h30v30ZM120 118V92h10V74l4-6 4 6v18h12c0-14 12-20 26-32 14 12 26 18 26 32h12V74l4-6 4 6v18h10v26ZM262 118V90h24v8h34v20Z" fill="#fff" fill-opacity=".22"/><rect x="20" y="24" width="30" height="5" rx="2" fill="#e3b23c"/><rect x="20" y="36" width="112" height="12" rx="2" fill="#fff"/><rect x="20" y="56" width="50" height="14" rx="3" fill="#e3b23c"/><rect x="170" y="18" width="130" height="66" rx="6" fill="#fff"/><g fill="#e8efec"><rect x="180" y="28" width="52" height="20" rx="3"/><rect x="180" y="54" width="52" height="20" rx="3"/><rect x="238" y="54" width="52" height="20" rx="3"/></g><rect x="238" y="28" width="52" height="20" rx="3" fill="' + c + '"/><g fill="#fff" stroke="#cfd6d3"><rect x="20" y="126" width="46" height="12" rx="3"/><rect x="72" y="126" width="46" height="12" rx="3"/><rect x="124" y="126" width="46" height="12" rx="3"/><rect x="20" y="148" width="88" height="36" rx="4"/><rect x="116" y="148" width="88" height="36" rx="4"/><rect x="212" y="148" width="88" height="36" rx="4"/></g>';
		},
		jumuah: function ( c ) {
			return '<rect width="320" height="96" fill="' + c + '"/><path d="M120 96V60c0-24 20-32 40-48 20 16 40 24 40 48v36Z" fill="#fff" fill-opacity=".18"/><rect x="96" y="30" width="128" height="12" rx="2" fill="#fff"/><rect x="112" y="50" width="96" height="6" rx="2" fill="#fff" fill-opacity=".7"/><g fill="#fff" stroke="#d6dedb"><rect x="24" y="72" width="132" height="50" rx="5"/><rect x="164" y="72" width="132" height="50" rx="5"/></g><rect x="34" y="82" width="58" height="8" rx="2" fill="' + c + '"/><rect x="34" y="98" width="90" height="6" rx="2" fill="#c3cdc9"/><circle cx="184" cy="96" r="11" fill="#e3b23c"/><rect x="202" y="88" width="72" height="8" rx="2" fill="' + c + '"/><rect x="202" y="102" width="50" height="6" rx="2" fill="#c3cdc9"/><g fill="#fff" stroke="#9aa8a2"><rect x="24" y="136" width="10" height="10" rx="2"/><rect x="24" y="154" width="10" height="10" rx="2"/><rect x="24" y="172" width="10" height="10" rx="2"/></g><g fill="#c3cdc9"><rect x="42" y="138" width="120" height="6" rx="2"/><rect x="42" y="156" width="150" height="6" rx="2"/><rect x="42" y="174" width="96" height="6" rx="2"/></g>';
		},
		prayer: function ( c ) {
			return '<rect x="84" y="30" width="152" height="12" rx="2" fill="#24352f"/><rect x="18" y="60" width="284" height="96" rx="8" fill="#fff" stroke="#d6dedb"/><rect x="34" y="74" width="92" height="10" rx="2" fill="' + c + '"/><rect x="226" y="76" width="60" height="7" rx="2" fill="#c3cdc9"/>' + tiles( 102, c );
		},
		minar: function ( c ) {
			return '<rect width="320" height="200" fill="#eef0f2"/><rect x="176" width="144" height="122" fill="' + c + '"/><path d="M188 122V84c0-20 16-28 32-40 16 12 32 20 32 40v38Z" fill="#fff" fill-opacity=".25"/><path d="M270 122V36l10-18 10 18v86Z" fill="#fff"/><path d="M266 50h28v5h-28zM266 82h28v5h-28z" fill="#17212b"/><path d="M212 122v-20c0-7 4-10 8-14 4 4 8 7 8 14v20Z" fill="#e3b23c"/><g fill="#17212b"><rect x="18" y="34" width="132" height="13" rx="1"/><rect x="18" y="54" width="96" height="13" rx="1"/></g><rect x="18" y="82" width="56" height="16" fill="' + c + '"/><rect x="80" y="82" width="56" height="16" fill="none" stroke="#17212b"/><rect y="122" width="320" height="46" fill="#17212b"/><g fill="#fff" fill-opacity=".3"><rect x="18" y="142" width="50" height="4"/><rect x="136" y="142" width="50" height="4"/><rect x="194" y="142" width="50" height="4"/><rect x="252" y="142" width="50" height="4"/></g><rect x="76" y="142" width="52" height="4" fill="#e3b23c"/><rect x="18" y="180" width="140" height="8" fill="#cfd5db"/><rect x="18" y="180" width="86" height="8" fill="' + c + '"/>';
		},
		maktab: function ( c ) {
			return '<rect width="320" height="92" fill="' + c + '"/><rect x="20" y="26" width="126" height="13" rx="2" fill="#fff"/><rect x="20" y="48" width="92" height="6" rx="2" fill="#fff" fill-opacity=".7"/><path d="M190 78c22-10 40-8 56 4 16-12 34-14 56-4V34c-22-10-40-8-56 4-16-12-34-14-56-4Z" fill="#fff"/><path d="M246 38v44" stroke="' + c + '" stroke-width="2"/><path d="M200 46c14-4 26-3 36 3M200 58c14-4 26-3 36 3M292 46c-14-4-26-3-36 3M292 58c-14-4-26-3-36 3" fill="none" stroke="#e3b23c" stroke-width="3"/><g fill="#fff" stroke="#cfd6d3"><rect x="20" y="106" width="88" height="16" rx="3"/><rect x="116" y="106" width="88" height="16" rx="3"/><rect x="212" y="106" width="88" height="16" rx="3"/><rect x="20" y="132" width="280" height="54" rx="5"/></g><rect x="20" y="106" width="88" height="16" rx="3" fill="#14251f"/><rect x="36" y="146" width="110" height="9" rx="2" fill="' + c + '"/><rect x="36" y="164" width="170" height="6" rx="2" fill="#c3cdc9"/>';
		},
		ramadan: function ( c ) {
			return '<rect width="320" height="200" fill="' + c + '"/><rect width="320" height="200" fill="#0b0d2a" fill-opacity=".6"/><path d="M262 14a30 30 0 1 0 22 50 25 25 0 1 1-22-50Z" fill="#f2c66d"/><rect x="20" y="32" width="130" height="14" rx="2" fill="#f2c66d"/><rect x="20" y="56" width="96" height="7" rx="2" fill="#c9cbe8"/><g fill="#fff" fill-opacity=".14"><rect x="20" y="86" width="136" height="44" rx="4"/><rect x="164" y="86" width="136" height="44" rx="4"/><rect x="20" y="144" width="280" height="10" rx="2"/><rect x="20" y="162" width="280" height="10" rx="2"/></g>';
		},
		donate: function ( c ) {
			return '<rect x="20" y="22" width="150" height="14" rx="2" fill="' + c + '"/><rect x="20" y="46" width="180" height="7" rx="2" fill="#9aa5a0"/><g fill="#fff" stroke="#cfd6d3"><rect x="20" y="70" width="136" height="108" rx="4"/><rect x="164" y="70" width="136" height="50" rx="4"/><rect x="164" y="128" width="136" height="50" rx="4"/></g><rect x="34" y="90" width="108" height="10" rx="5" fill="#dfe6e3"/><rect x="34" y="90" width="66" height="10" rx="5" fill="' + c + '"/><rect x="34" y="148" width="108" height="18" rx="3" fill="#e3b23c"/>';
		},
		page: function ( c ) {
			return '<rect width="320" height="70" fill="' + c + '"/><rect x="20" y="24" width="140" height="12" rx="2" fill="#fff"/><rect x="20" y="44" width="90" height="6" rx="2" fill="#fff" fill-opacity=".7"/><g fill="#fff" stroke="#cfd6d3"><rect x="20" y="84" width="88" height="50" rx="4"/><rect x="116" y="84" width="88" height="50" rx="4"/><rect x="212" y="84" width="88" height="50" rx="4"/></g>' + rows;
		},
		section: function ( c ) {
			return '<rect x="70" y="40" width="180" height="12" rx="2" fill="' + c + '"/><g fill="#fff" stroke="#cfd6d3"><rect x="20" y="72" width="136" height="88" rx="4"/><rect x="164" y="72" width="136" height="88" rx="4"/></g><g fill="#c3cdc9"><rect x="34" y="88" width="80" height="7" rx="2"/><rect x="34" y="104" width="100" height="6" rx="2"/><rect x="178" y="88" width="80" height="7" rx="2"/><rect x="178" y="104" width="100" height="6" rx="2"/></g>';
		}
	};

	function Thumb( props ) {
		var draw = THUMBS[ props.name ] || THUMBS.page;
		return el( 'svg', {
			viewBox: '0 0 320 200',
			className: 'itmms-library__thumb',
			'aria-hidden': 'true',
			dangerouslySetInnerHTML: { __html: draw( props.color ) }
		} );
	}

	function Badge( props ) {
		return el( 'span', { className: 'itmms-library__badge is-' + props.tier }, 'pro' === props.tier ? __( 'Pro', 'masjidos' ) : __( 'Free', 'masjidos' ) );
	}

	function Choices( props ) {
		return el( 'fieldset', { className: 'itmms-library__choices' + ( props.inRow ? ' is-row' : '' ) },
			el( 'legend', null, props.title ),
			props.options.map( function ( option ) {
				return el( 'button', {
					key: option[ 0 ],
					type: 'button',
					'aria-pressed': option[ 0 ] === props.value,
					onClick: function () {
						props.onChange( option[ 0 ] );
					}
				}, option[ 1 ] );
			} )
		);
	}

	function Colors( props ) {
		var seen = {};
		return el( 'fieldset', { className: 'itmms-library__choices' },
			el( 'legend', null, __( 'Masjid color', 'masjidos' ) ),
			el( 'div', { className: 'itmms-library__colors' },
				COLORS.filter( function ( color ) {
					var isNew = color[ 0 ] && ! seen[ color[ 0 ] ];
					seen[ color[ 0 ] ] = true;
					return isNew;
				} ).map( function ( color ) {
					return el( 'button', {
						key: color[ 0 ],
						type: 'button',
						title: color[ 1 ],
						'aria-label': color[ 1 ],
						'aria-pressed': color[ 0 ] === props.value,
						style: { backgroundColor: color[ 0 ] },
						onClick: function () {
							props.onChange( color[ 0 ] );
						}
					} );
				} )
			)
		);
	}

	function Languages( props ) {
		return el( Choices, { title: __( 'Design language', 'masjidos' ), options: LANGUAGES, value: props.value, onChange: props.onChange, inRow: true } );
	}

	/* The API answers with a block tree, or with block markup. */
	function toBlocks( data ) {
		return 'string' === typeof data ? wp.blocks.parse( data ) : wp.blocks.createBlocksFromInnerBlocksTemplate( data );
	}

	/* Where the post content lives: at the top, or inside the page template when that is shown. */
	function contentRoot() {
		var store = wp.data.select( 'core/block-editor' );
		var holders = store.getBlocksByName ? store.getBlocksByName( 'core/post-content' ) : [];
		return holders[ 0 ] || '';
	}

	function pageBlocks() {
		return wp.data.select( 'core/block-editor' ).getBlocks( contentRoot() ).filter( function ( block ) {
			return ! wp.blocks.isUnmodifiedDefaultBlock( block );
		} );
	}

	function insert( blocks, replaceAll ) {
		var store = wp.data.select( 'core/block-editor' );
		var actions = wp.data.dispatch( 'core/block-editor' );
		var root = contentRoot();
		var isEmpty = ! pageBlocks().length;

		if ( replaceAll || isEmpty ) {
			actions.replaceInnerBlocks( root, blocks, false );
			return;
		}

		// After the selected block's section, otherwise at the end.
		var order = store.getBlockOrder( root );
		var selected = store.getSelectedBlockClientId();
		var top = selected ? store.getBlockParents( selected ).concat( selected ).filter( function ( id ) {
			return -1 !== order.indexOf( id );
		} )[ 0 ] : null;
		actions.insertBlocks( blocks, top ? order.indexOf( top ) + 1 : order.length, root );
	}

	var blockEditorHost = {
		request: {},
		contentOf: function ( response ) {
			return toBlocks( response.blocks );
		},
		preview: function ( blocks ) {
			return el( wp.blockEditor.BlockPreview, { blocks: blocks, viewportWidth: 1200 } );
		},
		hasContent: function () {
			return pageBlocks().length > 0;
		},
		use: function ( blocks, options, template ) {
			insert( blocks, options.replaceAll );
			if ( options.fullWidth ) {
				wp.data.dispatch( 'core/editor' ).editPost( { template: config.pageTemplate } );
			}
			wp.data.dispatch( 'core/notices' ).createSuccessNotice( addedText( template ), {
				type: 'snackbar',
				actions: [ {
					label: __( 'Undo', 'masjidos' ),
					onClick: function () {
						wp.data.dispatch( 'core/editor' ).undo();
					}
				} ]
			} );
		}
	};
	var host = window.itmmsLibraryHost || blockEditorHost;

	function addedText( template ) {
		/* translators: %s: Design name. */
		return sprintf( __( '"%s" added. Click any text, picture or color to change it.', 'masjidos' ), template.title );
	}

	function Detail( props ) {
		var template = props.template;
		var isSection = 'section' === template.kind;
		var hasContent = useMemo( host.hasContent, [] );
		var result = useState( {} );
		var fullWidth = useState( ! isSection && !! config.pageTemplate );
		var replaceAll = useState( false );
		var attempt = useState( 0 );
		var content = result[ 0 ].content;

		useEffect( function () {
			var isCurrent = true;
			result[ 1 ]( {} );
			wp.apiFetch( { path: wp.url.addQueryArgs( '/masjidos/v1/templates/' + template.id, Object.assign( { color: props.color, language: props.language }, host.request ) ) } ).then( function ( response ) {
				if ( isCurrent ) {
					result[ 1 ]( { content: host.contentOf( response ) } );
				}
			} ).catch( function ( error ) {
				if ( isCurrent ) {
					result[ 1 ]( { error: error.message || __( 'The design could not be loaded.', 'masjidos' ) } );
				}
			} );
			return function () {
				isCurrent = false;
			};
		}, [ template.id, props.color, props.language, attempt[ 0 ] ] );

		function use() {
			props.onDone();
			host.use( content, { replaceAll: replaceAll[ 0 ], fullWidth: fullWidth[ 0 ] }, template, addedText( template ) );
		}

		return el( 'div', { className: 'itmms-library__detail' },
			el( 'div', { className: 'itmms-library__side' },
				el( components.Button, { variant: 'tertiary', icon: 'arrow-left-alt2', onClick: props.onBack }, __( 'All designs', 'masjidos' ) ),
				el( 'h2', null, template.title, el( Badge, { tier: template.tier } ) ),
				el( 'p', null, template.description ),
				el( Colors, { value: props.color, onChange: props.onColor } ),
				el( Languages, { value: props.language, onChange: props.onLanguage } ),
				! isSection && config.pageTemplate ? el( components.ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Full width without the page title', 'masjidos' ),
					help: __( 'Your site\'s own menu and footer stay.', 'masjidos' ),
					checked: fullWidth[ 0 ],
					onChange: fullWidth[ 1 ]
				} ) : null,
				hasContent ? el( components.ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Replace what is on this page', 'masjidos' ),
					help: replaceAll[ 0 ] ? __( 'Everything on this page is removed first. You can undo it.', 'masjidos' ) : __( 'The design is added to what you already have.', 'masjidos' ),
					checked: replaceAll[ 0 ],
					onChange: replaceAll[ 1 ]
				} ) : null,
				el( components.Button, { variant: 'primary', className: 'itmms-library__use', disabled: ! content, accessibleWhenDisabled: true, onClick: use }, __( 'Use this design', 'masjidos' ) )
			),
			el( 'div', { className: 'itmms-library__preview' },
				result[ 0 ].error ? el( 'div', { className: 'itmms-library__message', role: 'alert' },
					el( 'p', null, result[ 0 ].error ),
					el( components.Button, {
						variant: 'secondary',
						onClick: function () {
							attempt[ 1 ]( attempt[ 0 ] + 1 );
						}
					}, __( 'Try again', 'masjidos' ) )
				) : null,
				! content && ! result[ 0 ].error ? el( 'div', { className: 'itmms-library__message' }, el( components.Spinner ), el( 'p', null, __( 'Loading the preview…', 'masjidos' ) ) ) : null,
				content ? el( 'div', { className: 'itmms-library__canvas' }, host.preview( content, { design: template.id, color: props.color, language: props.language } ) ) : null
			)
		);
	}

	function Library( props ) {
		var kind = useState( '' );
		var plan = useState( '' );
		var color = useState( config.siteColor );
		var language = useState( config.language );
		var opened = useState( null );

		var list = config.list.filter( function ( template ) {
			return ( ! kind[ 0 ] || template.kind === kind[ 0 ] ) && ( ! plan[ 0 ] || template.tier === plan[ 0 ] );
		} );

		return el( components.Modal, {
			title: __( 'Template library', 'masjidos' ),
			className: 'itmms-library',
			isFullScreen: true,
			onRequestClose: props.onClose
		},
			opened[ 0 ] ? el( Detail, {
				template: opened[ 0 ],
				color: color[ 0 ],
				onColor: color[ 1 ],
				language: language[ 0 ],
				onLanguage: language[ 1 ],
				onBack: function () {
					opened[ 1 ]( null );
				},
				onDone: props.onClose
			} ) : el( 'div', { className: 'itmms-library__home' },
				el( 'div', { className: 'itmms-library__side' },
					el( Choices, { title: __( 'What are you making?', 'masjidos' ), options: KINDS, value: kind[ 0 ], onChange: kind[ 1 ] } ),
					el( Choices, { title: __( 'Plan', 'masjidos' ), options: PLANS, value: plan[ 0 ], onChange: plan[ 1 ] } ),
					el( Colors, { value: color[ 0 ], onChange: color[ 1 ] } ),
					el( Languages, { value: language[ 0 ], onChange: language[ 1 ] } )
				),
				el( 'div', { className: 'itmms-library__main' },
					el( 'h2', null, __( 'Choose a design for your masjid', 'masjidos' ) ),
					el( 'p', { className: 'itmms-library__intro' }, __( 'You can change every text, picture and color later.', 'masjidos' ) ),
					host.notice || null,
					list.length ? el( 'ul', { className: 'itmms-library__grid' }, list.map( function ( template ) {
						return el( 'li', { key: template.id, className: 'itmms-library__card' },
							el( Thumb, { name: template.thumb, color: color[ 0 ] } ),
							el( 'div', { className: 'itmms-library__body' },
								el( 'h3', null, template.title, el( Badge, { tier: template.tier } ) ),
								el( 'p', null, template.description ),
								template.locked ?
									el( components.Button, { variant: 'secondary', icon: 'lock', href: config.unlock.url, target: '_blank', rel: 'noopener noreferrer' }, config.unlock.label ) :
									el( components.Button, {
										variant: 'primary',
										onClick: function () {
											opened[ 1 ]( template );
										}
									}, __( 'View design', 'masjidos' ) )
							)
						);
					} ) ) : el( 'p', { className: 'itmms-library__message' }, __( 'No design matches these choices.', 'masjidos' ) )
				)
			)
		);
	}

	function openLibrary() {
		window.dispatchEvent( new window.CustomEvent( EVENT ) );
	}

	function Plugin() {
		var isOpen = useState( false );
		var MenuItem = ( wp.editor && wp.editor.PluginMoreMenuItem ) || ( wp.editPost && wp.editPost.PluginMoreMenuItem );

		useEffect( function () {
			function open() {
				isOpen[ 1 ]( true );
			}
			window.addEventListener( EVENT, open );
			return function () {
				window.removeEventListener( EVENT, open );
			};
		}, [] );

		return el( wp.element.Fragment, null,
			MenuItem ? el( MenuItem, { icon: 'layout', onClick: openLibrary }, __( 'MasjidOS templates', 'masjidos' ) ) : null,
			isOpen[ 0 ] ? el( Library, {
				onClose: function () {
					isOpen[ 1 ]( false );
				}
			} ) : null
		);
	}

	if ( host.mount ) {
		host.mount( el( Plugin ), openLibrary );
		return;
	}

	/* WordPress has no slot for a button in the top bar, so add it whenever the bar is drawn. */
	function addToolbarButton() {
		var bar = document.querySelector( '.editor-document-tools__left, .edit-post-header-toolbar__left, .edit-post-header-toolbar' );
		if ( ! bar || bar.querySelector( '.itmms-library-button' ) ) {
			return;
		}
		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'components-button is-compact itmms-library-button';
		button.setAttribute( 'aria-label', __( 'MasjidOS templates', 'masjidos' ) );
		button.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M12 2c-1 1.6-4.6 3.3-4.6 6.6V10H5v11h5v-4a2 2 0 0 1 4 0v4h5V10h-2.4V8.6C16.6 5.3 13 3.6 12 2Z"/></svg><span></span>';
		button.lastChild.textContent = __( 'Templates', 'masjidos' );
		button.addEventListener( 'click', openLibrary );
		bar.appendChild( button );
	}

	wp.plugins.registerPlugin( 'masjidos-templates', { render: Plugin } );

	var isWaiting = false;
	wp.data.subscribe( function () {
		if ( ! isWaiting ) {
			isWaiting = true;
			window.setTimeout( function () {
				isWaiting = false;
				addToolbarButton();
			}, 200 );
		}
	} );
}( window.wp ) );
