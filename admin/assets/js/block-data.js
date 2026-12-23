/**
 * Edit masjid information (Iqamah, Jumuah, notices, khutbahs and more) inside the block editor.
 *
 * Each module is one record in the core data store. That way WordPress itself
 * tracks unsaved changes, undo, the leave-page warning, and the save panel.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var components = wp.components;
	// Only the block editor has these two filled in; elsewhere the media window is opened directly.
	var MediaUpload = wp.blockEditor.MediaUpload;
	var MediaUploadCheck = wp.blockEditor.MediaUploadCheck;
	var isBlockEditor = ! window.itmmsElementor;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;

	var KIND = 'masjidos';
	var NAME = 'editor-data';
	var newItemCount = 0;

	var titles = {
		iqamah: __( 'Iqamah times', 'masjidos' ),
		jumuah: __( 'Jumuah information', 'masjidos' ),
		announcements: __( 'Notices', 'masjidos' ),
		events: __( 'Events', 'masjidos' ),
		khutbahs: __( 'Khutbah archive', 'masjidos' ),
		khutbah_schedule: __( 'Khatib schedule', 'masjidos' ),
		duas: __( 'Your own duas', 'masjidos' ),
		articles: __( 'Articles', 'masjidos' )
	};

	var prayers = [
		[ 'fajr', __( 'Fajr', 'masjidos' ) ],
		[ 'dhuhr', __( 'Dhuhr', 'masjidos' ) ],
		[ 'asr', __( 'Asr', 'masjidos' ) ],
		[ 'maghrib', __( 'Maghrib', 'masjidos' ) ],
		[ 'isha', __( 'Isha', 'masjidos' ) ]
	];

	wp.data.dispatch( 'core' ).addEntities( [ {
		kind: KIND,
		name: NAME,
		label: __( 'Masjid information (whole site)', 'masjidos' ),
		baseURL: '/masjidos/v1/editor-data',
		key: 'id',
		getTitle: function ( record ) {
			return titles[ record && record.id ] || '';
		}
	} ] );

	function canEdit( id ) {
		var permissions = ( window.itmmsBlockData || {} ).canEditData || {};
		return !! permissions[ id ];
	}

	function useSiteData( id ) {
		var state = useSelect( function ( select ) {
			var core = select( 'core' );
			var record = core.getEntityRecord( KIND, NAME, id );
			return {
				record: record ? core.getEditedEntityRecord( KIND, NAME, id ) : null,
				failed: ! record && ( core.hasFinishedResolution( 'getEntityRecord', [ KIND, NAME, id ] ) || core.hasResolutionFailed( 'getEntityRecord', [ KIND, NAME, id ] ) ),
				dirty: core.hasEditsForEntityRecord( KIND, NAME, id ),
				saving: core.isSavingEntityRecord( KIND, NAME, id ),
				error: core.getLastEntitySaveError( KIND, NAME, id )
			};
		}, [ id ] );
		var core = useDispatch( 'core' );

		return Object.assign( {}, state, {
			edit: function ( edits ) {
				core.editEntityRecord( KIND, NAME, id, edits );
			},
			save: function () {
				core.saveEditedEntityRecord( KIND, NAME, id );
			},
			// Saved values as edits leave no edits.
			reset: function () {
				core.editEntityRecord( KIND, NAME, id, wp.data.select( 'core' ).getEntityRecord( KIND, NAME, id ) );
			}
		} );
	}

	/* Time field: hour, minute and AM/PM in one box, the same in every browser. */

	function pad( number ) {
		return ( '0' + number ).slice( -2 );
	}

	function toClock( total ) {
		total = ( total % 1440 + 1440 ) % 1440;
		return pad( Math.floor( total / 60 ) ) + ':' + pad( total % 60 );
	}

	function parseClock( value ) {
		var match = /^(\d{2}):(\d{2})/.exec( value || '' );
		return match ? Number( match[ 1 ] ) * 60 + Number( match[ 2 ] ) : null;
	}

	// Accepts Bengali and Arabic digits as well.
	function toDigits( text ) {
		return String( text ).replace( /[০-৯]/g, function ( digit ) {
			return digit.charCodeAt( 0 ) - 0x09E6;
		} ).replace( /[٠-٩]/g, function ( digit ) {
			return digit.charCodeAt( 0 ) - 0x0660;
		} ).replace( /\D/g, '' ).slice( 0, 2 );
	}

	function TimeField( props ) {
		var total = parseClock( props.value );
		var draftState = useState( null );
		var draft = draftState[ 0 ];
		var setDraft = draftState[ 1 ];
		var periodState = useState( !! props.morning );
		var isMorning = null === total ? periodState[ 0 ] : total < 720;
		var shown = draft || {
			hour: null === total ? '' : pad( Math.floor( total / 60 ) % 12 || 12 ),
			minute: null === total ? '' : pad( total % 60 )
		};

		function commit( next, morning ) {
			var hour = Number( next.hour );
			var minute = Number( next.minute || 0 );
			if ( '' === next.hour || hour > 23 || minute > 59 || ( 0 === hour && 2 > next.hour.length ) ) {
				return;
			}
			// 13–23 and 00 can only be 24-hour input.
			if ( hour >= 1 && hour <= 12 ) {
				hour = hour % 12 + ( morning ? 0 : 12 );
			}
			props.onChange( toClock( hour * 60 + minute ) );
		}

		function part( name, label ) {
			return el( 'input', {
				type: 'text',
				inputMode: 'numeric',
				autoComplete: 'off',
				'aria-label': label,
				placeholder: '--',
				value: shown[ name ],
				onFocus: function ( event ) {
					setDraft( shown );
					event.target.select();
				},
				onChange: function ( event ) {
					var next = Object.assign( {}, shown );
					next[ name ] = toDigits( event.target.value );
					setDraft( next );
					commit( next, isMorning );
				},
				onBlur: function () {
					if ( draft && '' === draft.hour && null !== total ) {
						props.onChange( '' );
					}
					setDraft( null );
				},
				onKeyDown: function ( event ) {
					var direction = 'ArrowUp' === event.key ? 1 : ( 'ArrowDown' === event.key ? -1 : 0 );
					if ( ! direction || null === total ) {
						return;
					}
					event.preventDefault();
					setDraft( null );
					props.onChange( toClock( total + direction * ( 'hour' === name ? 60 : 1 ) ) );
				}
			} );
		}

		function period( morning, label ) {
			return el( 'button', {
				type: 'button',
				'aria-pressed': isMorning === morning,
				onClick: function () {
					periodState[ 1 ]( morning );
					if ( null !== total && isMorning !== morning ) {
						props.onChange( toClock( total + 720 ) );
					}
				}
			}, label );
		}

		return el( 'div', { className: 'itmms-data-field' + ( props.wide ? ' is-wide' : '' ), role: 'group', 'aria-label': props.label },
			el( 'span', { 'aria-hidden': true }, props.label ),
			el( 'div', { className: 'itmms-data-time' },
				el( 'span', { className: 'itmms-data-time__clock', dir: 'ltr' },
					part( 'hour', __( 'Hour', 'masjidos' ) ),
					el( 'span', { 'aria-hidden': true }, ':' ),
					part( 'minute', __( 'Minute', 'masjidos' ) )
				),
				el( 'span', { className: 'itmms-data-time__period' },
					period( true, __( 'AM', 'masjidos' ) ),
					period( false, __( 'PM', 'masjidos' ) )
				)
			)
		);
	}

	/**
	 * Select with a list that can be styled. An option with `pro: true` gets a Pro badge.
	 */
	function Select( props ) {
		var choices = props.options.map( function ( option ) {
			return { key: String( option.value ), name: option.label, hint: option.pro ? 'Pro' : undefined };
		} );
		var value = String( props.value );
		return el( 'div', { className: 'itmms-data-select' },
			el( components.CustomSelectControl, {
				label: props.label,
				options: choices,
				value: choices.filter( function ( choice ) {
					return choice.key === value;
				} )[ 0 ] || choices[ 0 ],
				showSelectedHint: true,
				onChange: function ( change ) {
					props.onChange( change.selectedItem.key );
				},
				__next40pxDefaultSize: true
			} )
		);
	}

	/* Fields: WordPress controls in the sidebar, plain inputs on the canvas. */

	function field( ui, props ) {
		var onCanvas = 'canvas' === ui;
		var type = props.type || 'text';
		var help = props.required && ! String( props.value || '' ).trim() ? ( 'string' === typeof props.required ? props.required : __( 'Title is required.', 'masjidos' ) ) : props.help;

		if ( 'time' === type ) {
			return el( TimeField, Object.assign( {}, props, { key: props.key || props.label } ) );
		}

		if ( ! onCanvas ) {
			var common = {
				key: props.key || props.label,
				label: props.label,
				value: props.value,
				help: help,
				dir: props.rtl ? 'rtl' : undefined,
				onChange: props.onChange,
				__nextHasNoMarginBottom: true
			};
			if ( 'textarea' === type ) {
				return el( components.TextareaControl, Object.assign( common, { rows: props.rows || 3 } ) );
			}
			common.__next40pxDefaultSize = true;
			if ( props.options ) {
				return el( Select, { key: common.key, label: props.label, value: props.value, options: props.options, onChange: props.onChange } );
			}
			return el( components.TextControl, Object.assign( common, { type: type, min: props.min, max: props.max, step: props.step } ) );
		}

		var inputProps = {
			value: props.value,
			dir: props.rtl ? 'rtl' : undefined,
			onChange: function ( event ) {
				props.onChange( event.target.value );
			}
		};
		var input;
		if ( props.options ) {
			input = el( 'select', inputProps, props.options.map( function ( option ) {
				return el( 'option', { key: option.value, value: option.value }, option.label );
			} ) );
		} else if ( 'textarea' === type ) {
			input = el( 'textarea', Object.assign( inputProps, { rows: props.rows || 2 } ) );
		} else {
			input = el( 'input', Object.assign( inputProps, { type: type, min: props.min, max: props.max, step: props.step } ) );
		}
		return el( 'label', { key: props.key || props.label, className: 'itmms-data-field' + ( props.wide ? ' is-wide' : '' ) },
			el( 'span', null, props.label ),
			input,
			help ? el( 'small', null, help ) : null
		);
	}

	function openMedia( onSelect ) {
		var frame = wp.media( { title: __( 'Choose image', 'masjidos' ), library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			onSelect( frame.state().get( 'selection' ).first().toJSON() );
		} );
		frame.open();
	}

	function imageField( label, url, onChange ) {
		if ( isBlockEditor ? ! MediaUpload || ! MediaUploadCheck : ! wp.media ) {
			return null;
		}
		function select( media ) {
			onChange( media.url, media.id );
		}
		function button( open ) {
			return el( components.Button, { variant: 'secondary', onClick: open },
				url ? __( 'Change image', 'masjidos' ) : __( 'Choose image', 'masjidos' )
			);
		}
		return el( 'div', { key: label, className: 'itmms-data-image' },
			el( 'span', { className: 'itmms-data-image__label' }, label ),
			url ? el( 'img', { src: url, alt: '' } ) : null,
			el( 'div', { className: 'itmms-data-actions' },
				isBlockEditor ? el( MediaUploadCheck, null,
					el( MediaUpload, {
						allowedTypes: [ 'image' ],
						onSelect: select,
						render: function ( upload ) {
							return button( upload.open );
						}
					} )
				) : button( function () {
					openMedia( select );
				} ),
				url ? el( components.Button, { variant: 'tertiary', onClick: function () { onChange( '', 0 ); } }, __( 'Remove image', 'masjidos' ) ) : null
			)
		);
	}

	function toggle( label, checked, onChange ) {
		return el( components.ToggleControl, { key: label, label: label, checked: !! checked, __nextHasNoMarginBottom: true, onChange: onChange } );
	}

	/**
	 * Short form of field() for one property of a list item.
	 */
	function fieldsOf( ui, item, set ) {
		return function ( key, label, options ) {
			return field( ui, Object.assign( {
				key: key,
				label: label,
				value: item[ key ],
				onChange: function ( value ) {
					var patch = {};
					// Decimals stay as typed; the server makes a number of them.
					patch[ key ] = 'number' === ( options || {} ).type && ! options.step ? Math.max( 0, parseInt( value, 10 ) || 0 ) : value;
					set( patch );
				}
			}, options ) );
		};
	}

	/* Iqamah */

	function clampMinutes( value ) {
		return Math.max( 0, Math.min( 180, parseInt( value, 10 ) || 0 ) );
	}

	function shiftRule( rule, minutes ) {
		if ( 'fixed' === rule.mode ) {
			var total = parseClock( rule.time );
			return null === total ? rule : Object.assign( {}, rule, { time: toClock( total + minutes ) } );
		}
		if ( 'after_azan' === rule.mode ) {
			return Object.assign( {}, rule, { minutes: clampMinutes( rule.minutes + minutes ) } );
		}
		if ( 'before_sunrise' === rule.mode ) {
			return Object.assign( {}, rule, { minutes: clampMinutes( rule.minutes - minutes ) } );
		}
		return rule;
	}

	function iqamahForm( ui, data ) {
		var record = data.record;

		function setRule( key, patch ) {
			var next = Object.assign( {}, record.prayers );
			next[ key ] = Object.assign( {}, next[ key ], patch );
			data.edit( { prayers: next } );
		}

		function shiftAll( minutes ) {
			var next = {};
			prayers.forEach( function ( prayer ) {
				next[ prayer[ 0 ] ] = shiftRule( record.prayers[ prayer[ 0 ] ], minutes );
			} );
			data.edit( { prayers: next } );
		}

		var rows = prayers.map( function ( prayer ) {
			var key = prayer[ 0 ];
			var rule = record.prayers[ key ];
			var fields = [];

			if ( 'sidebar' === ui ) {
				fields.push( field( ui, {
					key: 'mode',
					label: __( 'How to set Iqamah', 'masjidos' ),
					value: rule.mode,
					options: [
						{ label: __( 'Fixed time', 'masjidos' ), value: 'fixed' },
						{ label: __( 'Minutes after Azan', 'masjidos' ), value: 'after_azan' }
					].concat( 'fajr' === key ? [ { label: __( 'Minutes before sunrise', 'masjidos' ), value: 'before_sunrise' } ] : [] ).concat( [
						{ label: __( 'Do not show', 'masjidos' ), value: 'none' }
					] ),
					onChange: function ( value ) { setRule( key, { mode: value } ); }
				} ) );
			}
			if ( 'fixed' === rule.mode ) {
				fields.push( field( ui, {
					key: 'time',
					label: __( 'Iqamah', 'masjidos' ),
					type: 'time',
					morning: 'fajr' === key,
					value: rule.time,
					onChange: function ( value ) { setRule( key, { time: value } ); }
				} ) );
			} else if ( 'none' !== rule.mode ) {
				fields.push( field( ui, {
					key: 'minutes',
					label: 'before_sunrise' === rule.mode ? __( 'Minutes before sunrise', 'masjidos' ) : __( 'Minutes after Azan', 'masjidos' ),
					type: 'number',
					min: 0,
					max: 180,
					value: rule.minutes,
					onChange: function ( value ) { setRule( key, { minutes: clampMinutes( value ) } ); }
				} ) );
			} else if ( 'canvas' === ui ) {
				fields.push( el( 'small', { key: 'none' }, __( 'Iqamah is not shown', 'masjidos' ) ) );
			}
			if ( 'sidebar' === ui && 'after_azan' === rule.mode ) {
				fields.push( field( ui, {
					key: 'round',
					label: __( 'Round Azan up to', 'masjidos' ),
					value: String( rule.round ),
					options: [
						{ label: __( 'No rounding', 'masjidos' ), value: '0' },
						{ label: __( '5 minutes', 'masjidos' ), value: '5' },
						{ label: __( '10 minutes', 'masjidos' ), value: '10' },
						{ label: __( '15 minutes', 'masjidos' ), value: '15' }
					],
					onChange: function ( value ) { setRule( key, { round: Number( value ) } ); }
				} ) );
			}

			return el( 'div', { key: key, className: 'itmms-data-prayer' },
				el( 'div', { className: 'itmms-data-prayer__head' },
					el( 'strong', null, prayer[ 1 ] ),
					record.azan[ key ] ? el( 'span', { className: 'itmms-data-muted' },
						/* translators: %s: Azan time. */
						sprintf( __( 'Azan %s', 'masjidos' ), record.azan[ key ] )
					) : null
				),
				fields
			);
		} );

		return [
			record.timetable_iqamah.length ? el( 'p', { key: 'timetable', className: 'itmms-data-note is-warning' },
				sprintf(
					/* translators: %s: comma-separated prayer names. */
					__( 'Today these prayers use the imported timetable, not the times below: %s. Change them in the MasjidOS timetable.', 'masjidos' ),
					prayers.filter( function ( prayer ) {
						return record.timetable_iqamah.indexOf( prayer[ 0 ] ) !== -1;
					} ).map( function ( prayer ) { return prayer[ 1 ]; } ).join( ', ' )
				)
			) : null,
			el( 'div', { key: 'rows', className: 'itmms-data-prayers' }, rows ),
			el( 'div', { key: 'shift', className: 'itmms-data-actions' },
				el( components.Button, { variant: 'secondary', onClick: function () { shiftAll( 5 ); } }, __( 'All 5 minutes later', 'masjidos' ) ),
				el( components.Button, { variant: 'secondary', onClick: function () { shiftAll( -5 ); } }, __( 'All 5 minutes earlier', 'masjidos' ) )
			)
		];
	}

	/* Jumuah */

	function jumuahForm( ui, data ) {
		var jumuah = data.record.jumuah;

		function set( patch ) {
			data.edit( { jumuah: Object.assign( {}, jumuah, patch ) } );
		}
		function setKhatib( patch ) {
			set( { khatib: Object.assign( {}, jumuah.khatib, patch ) } );
		}
		function setSession( index, patch ) {
			set( { sessions: jumuah.sessions.map( function ( session, position ) {
				return position === index ? Object.assign( {}, session, patch ) : session;
			} ) } );
		}

		return [
			el( 'div', { key: 'main', className: 'itmms-data-grid' },
				field( ui, { label: __( 'Khutbah topic', 'masjidos' ), value: jumuah.topic, wide: true, onChange: function ( value ) { set( { topic: value } ); } } ),
				field( ui, { label: __( 'Khatib name', 'masjidos' ), value: jumuah.khatib.name, onChange: function ( value ) { setKhatib( { name: value } ); } } ),
				field( ui, { label: __( 'Khutbah language', 'masjidos' ), value: jumuah.language, onChange: function ( value ) { set( { language: value } ); } } )
			),
			jumuah.sessions.map( function ( session, index ) {
				return el( 'fieldset', { key: 'session-' + index, className: 'itmms-data-item' },
					el( 'legend', null, session.label || sprintf(
						/* translators: %d: Jumuah session number. */
						__( 'Jumuah %d', 'masjidos' ), index + 1
					) ),
					el( 'div', { className: 'itmms-data-grid' },
						'sidebar' === ui ? field( ui, { label: __( 'Session name', 'masjidos' ), value: session.label, onChange: function ( value ) { setSession( index, { label: value } ); } } ) : null,
						field( ui, { label: __( 'Khutbah starts', 'masjidos' ), type: 'time', value: session.khutbah_time, onChange: function ( value ) { setSession( index, { khutbah_time: value } ); } } ),
						field( ui, { label: __( 'Jamaat', 'masjidos' ), type: 'time', value: session.jamaat_time, onChange: function ( value ) { setSession( index, { jamaat_time: value } ); } } )
					),
					index > 0 ? el( components.Button, {
						variant: 'tertiary',
						isDestructive: true,
						onClick: function () {
							set( { sessions: jumuah.sessions.filter( function ( unused, position ) { return position !== index; } ) } );
						}
					}, __( 'Remove session', 'masjidos' ) ) : null
				);
			} ),
			jumuah.sessions.length < 3 ? el( components.Button, {
				key: 'add',
				variant: 'secondary',
				onClick: function () {
					set( { sessions: jumuah.sessions.concat( [ {
						/* translators: %d: Jumuah session number. */
						label: sprintf( __( 'Jumuah %d', 'masjidos' ), jumuah.sessions.length + 1 ),
						khutbah_time: '',
						jamaat_time: ''
					} ] ) } );
				}
			}, __( 'Add another Jumuah', 'masjidos' ) ) : null,
			el( 'div', { key: 'more', className: 'itmms-data-grid' },
				field( ui, { label: __( 'Note for visitors', 'masjidos' ), type: 'textarea', wide: true, value: jumuah.notice, onChange: function ( value ) { set( { notice: value } ); } } ),
				'sidebar' === ui ? field( ui, { label: __( 'About the khatib', 'masjidos' ), type: 'textarea', value: jumuah.khatib.bio, onChange: function ( value ) { setKhatib( { bio: value } ); } } ) : null,
				'sidebar' === ui ? imageField( __( 'Khatib photo', 'masjidos' ), jumuah.khatib.image_url, function ( url ) { setKhatib( { image_url: url } ); } ) : null
			)
		];
	}

	/* Lists */

	function toInputDate( value ) {
		return String( value || '' ).slice( 0, 16 ).replace( ' ', 'T' );
	}

	function defaultStart() {
		var date = new Date( Date.now() + 86400000 );
		date.setHours( 18, 0, 0, 0 );
		return new Date( date.getTime() - date.getTimezoneOffset() * 60000 ).toISOString().slice( 0, 16 );
	}

	function nextFriday() {
		var date = new Date();
		date.setDate( date.getDate() + ( 12 - date.getDay() ) % 7 );
		return date.getFullYear() + '-' + pad( date.getMonth() + 1 ) + '-' + pad( date.getDate() );
	}

	function categoryOptions( name ) {
		var categories = ( window.itmmsBlockData || {} )[ name ] || {};
		return [ { label: __( 'No category', 'masjidos' ), value: '' } ].concat( Object.keys( categories ).map( function ( key ) {
			return { label: categories[ key ], value: key };
		} ) );
	}

	/**
	 * What a list shows, by record id:
	 *
	 * - add, empty: button and empty-list texts. note: optional hint above the list.
	 * - create( record ): values of a new item.
	 * - fields( ui, item, set, record ): fields of one item; the canvas ('canvas' === ui) shows the main ones only.
	 * - name( item, record ): optional, when the item has no `title`.
	 * - status( item ): optional badge text.
	 * - keep: optional, true when saved items cannot be deleted.
	 */
	var lists = {
		announcements: {
			add: __( 'Add notice', 'masjidos' ),
			empty: __( 'No notices yet.', 'masjidos' ),
			create: function () {
				return { title: '', content: '', announcement_type: 'general', priority: 0, start_date: '', end_date: '', is_active: true };
			},
			fields: function ( ui, item, set ) {
				return [
					field( ui, { label: __( 'Title', 'masjidos' ), value: item.title, required: true, wide: true, onChange: function ( value ) { set( { title: value } ); } } ),
					field( ui, { label: __( 'Details', 'masjidos' ), type: 'textarea', value: item.content, wide: true, onChange: function ( value ) { set( { content: value } ); } } ),
					field( ui, {
						label: __( 'Type', 'masjidos' ),
						value: item.announcement_type,
						options: [
							{ label: __( 'General', 'masjidos' ), value: 'general' },
							{ label: __( 'Urgent', 'masjidos' ), value: 'urgent' },
							{ label: __( 'Jumuah', 'masjidos' ), value: 'jumuah' }
						],
						onChange: function ( value ) { set( { announcement_type: value } ); }
					} )
				].concat( 'sidebar' !== ui ? [] : [
					field( ui, { label: __( 'Show from', 'masjidos' ), type: 'datetime-local', value: toInputDate( item.start_date ), help: __( 'Leave empty to show it now.', 'masjidos' ), onChange: function ( value ) { set( { start_date: value } ); } } ),
					field( ui, { label: __( 'Show until', 'masjidos' ), type: 'datetime-local', value: toInputDate( item.end_date ), help: __( 'Leave empty for no end date.', 'masjidos' ), onChange: function ( value ) { set( { end_date: value } ); } } ),
					field( ui, { label: __( 'Priority (0–10)', 'masjidos' ), type: 'number', min: 0, max: 10, value: item.priority, onChange: function ( value ) { set( { priority: Math.max( 0, Math.min( 10, parseInt( value, 10 ) || 0 ) ) } ); } } ),
					el( components.ToggleControl, { key: 'active', label: __( 'Show on the website', 'masjidos' ), checked: !! item.is_active, __nextHasNoMarginBottom: true, onChange: function ( value ) { set( { is_active: value } ); } } )
				] );
			}
		},
		events: {
			add: __( 'Add event', 'masjidos' ),
			empty: __( 'No events yet. Islamic days and Jumuah are added automatically.', 'masjidos' ),
			create: function () {
				return { title: '', description: '', start_time: defaultStart(), end_time: '', location: '', image_url: '' };
			},
			fields: function ( ui, item, set ) {
				return [
					field( ui, { label: __( 'Title', 'masjidos' ), value: item.title, required: true, wide: true, onChange: function ( value ) { set( { title: value } ); } } ),
					field( ui, { label: __( 'Starts', 'masjidos' ), type: 'datetime-local', value: toInputDate( item.start_time ), onChange: function ( value ) { set( { start_time: value } ); } } ),
					field( ui, { label: __( 'Ends', 'masjidos' ), type: 'datetime-local', value: toInputDate( item.end_time ), onChange: function ( value ) { set( { end_time: value } ); } } ),
					field( ui, { label: __( 'Location', 'masjidos' ), value: item.location, onChange: function ( value ) { set( { location: value } ); } } )
				].concat( 'sidebar' !== ui ? [] : [
					field( ui, { label: __( 'Details', 'masjidos' ), type: 'textarea', value: item.description, onChange: function ( value ) { set( { description: value } ); } } ),
					imageField( __( 'Image', 'masjidos' ), item.image_url, function ( url ) { set( { image_url: url } ); } )
				] );
			}
		},
		khutbahs: {
			add: __( 'Add khutbah', 'masjidos' ),
			empty: __( 'No khutbahs in the archive yet.', 'masjidos' ),
			create: function () {
				return { topic: '', khatib: '', date: nextFriday(), category: '', language: '', summary: '', duration_minutes: 0, audio_url: '', doc_url: '', is_public: true };
			},
			name: function ( item ) {
				return item.topic;
			},
			status: function ( item ) {
				return item.is_public ? '' : __( 'Hidden', 'masjidos' );
			},
			fields: function ( ui, item, set ) {
				var add = fieldsOf( ui, item, set );
				return [
					add( 'topic', __( 'Khutbah topic', 'masjidos' ), { required: __( 'Khutbah topic is required.', 'masjidos' ), wide: true } ),
					add( 'khatib', __( 'Khatib name', 'masjidos' ), { required: __( 'Khatib name is required.', 'masjidos' ) } ),
					add( 'date', __( 'Date', 'masjidos' ), { type: 'date', required: __( 'Khutbah date is required.', 'masjidos' ) } ),
					add( 'category', __( 'Category', 'masjidos' ), { options: categoryOptions( 'khutbahCategories' ) } ),
					add( 'summary', __( 'Summary', 'masjidos' ), { type: 'textarea', wide: true } )
				].concat( 'sidebar' !== ui ? [] : [
					add( 'language', __( 'Khutbah language', 'masjidos' ) ),
					add( 'duration_minutes', __( 'Length in minutes', 'masjidos' ), { type: 'number', min: 0, max: 180 } ),
					add( 'audio_url', __( 'Audio link', 'masjidos' ), { type: 'url' } ),
					add( 'doc_url', __( 'Document link', 'masjidos' ), { type: 'url' } ),
					toggle( __( 'Show on the website', 'masjidos' ), item.is_public, function ( value ) { set( { is_public: value } ); } )
				] );
			}
		},
		khutbah_schedule: {
			add: __( 'Schedule a khatib', 'masjidos' ),
			empty: __( 'No khatib is scheduled yet.', 'masjidos' ),
			create: function ( record ) {
				return { scheduled_date: nextFriday(), khatib_id: record.khatibs.length ? record.khatibs[ 0 ].id : 0, new_khatib: '', topic: '', status: 'confirmed' };
			},
			name: function ( item, record ) {
				var khatib = record.khatibs.filter( function ( candidate ) {
					return candidate.id === item.khatib_id;
				} )[ 0 ];
				return [ item.scheduled_date, khatib ? khatib.name : item.new_khatib ].filter( Boolean ).join( ' · ' );
			},
			status: function ( item ) {
				return { guest: __( 'Guest', 'masjidos' ), pending: __( 'Pending', 'masjidos' ) }[ item.status ];
			},
			fields: function ( ui, item, set, record ) {
				var add = fieldsOf( ui, item, set );
				return [
					add( 'scheduled_date', __( 'Date', 'masjidos' ), { type: 'date', required: __( 'Valid schedule date is required.', 'masjidos' ) } ),
					record.khatibs.length ? add( 'khatib_id', __( 'Khatib', 'masjidos' ), {
						options: record.khatibs.map( function ( khatib ) {
							return { label: khatib.name, value: khatib.id };
						} ).concat( [ { label: __( 'Another khatib…', 'masjidos' ), value: 0 } ] ),
						onChange: function ( value ) { set( { khatib_id: Number( value ) } ); }
					} ) : null,
					item.khatib_id ? null : add( 'new_khatib', __( 'Name of the new khatib', 'masjidos' ), { value: item.new_khatib || '', required: __( 'Khatib name is required.', 'masjidos' ) } ),
					add( 'topic', __( 'Khutbah topic', 'masjidos' ), { wide: true } ),
					add( 'status', __( 'Status', 'masjidos' ), {
						options: [
							{ label: __( 'Confirmed', 'masjidos' ), value: 'confirmed' },
							{ label: __( 'Guest', 'masjidos' ), value: 'guest' },
							{ label: __( 'Pending', 'masjidos' ), value: 'pending' }
						]
					} )
				];
			}
		},
		duas: {
			add: __( 'Add dua', 'masjidos' ),
			empty: __( 'You have not added a dua yet.', 'masjidos' ),
			note: __( 'These are the duas you added. The built-in duas of MasjidOS cannot be changed here.', 'masjidos' ),
			create: function () {
				return { title: '', title_bn: '', title_ar: '', arabic: '', latin: '', meaning_en: '', meaning_bn: '', meaning_ar: '', source: '', repeat: 1, audio_url: '', categories: '', is_published: true };
			},
			status: publishedStatus,
			fields: function ( ui, item, set ) {
				var add = fieldsOf( ui, item, set );
				var onCanvas = 'canvas' === ui;
				return [
					add( 'title', __( 'Title', 'masjidos' ), { required: true, wide: true } ),
					add( 'arabic', __( 'Arabic text', 'masjidos' ), { type: 'textarea', wide: true, rtl: true } ),
					add( 'meaning_bn', __( 'Meaning in Bangla', 'masjidos' ), { type: 'textarea', wide: true } ),
					add( 'meaning_en', __( 'Meaning in English', 'masjidos' ), { type: 'textarea', wide: true } )
				].concat( onCanvas ? [] : [
					add( 'meaning_ar', __( 'Meaning in Arabic', 'masjidos' ), { type: 'textarea', rtl: true } ),
					add( 'latin', __( 'Pronunciation', 'masjidos' ), { type: 'textarea' } ),
					add( 'title_bn', __( 'Title in Bangla', 'masjidos' ) ),
					add( 'title_ar', __( 'Title in Arabic', 'masjidos' ), { rtl: true } ),
					add( 'categories', __( 'Categories', 'masjidos' ), { help: __( 'Separate several categories with commas.', 'masjidos' ) } ),
					add( 'source', __( 'Source', 'masjidos' ) ),
					add( 'repeat', __( 'How many times to say it', 'masjidos' ), { type: 'number', min: 1, max: 1000 } ),
					add( 'audio_url', __( 'Audio link', 'masjidos' ), { type: 'url' } ),
					publishedToggle( item, set )
				] );
			}
		},
		articles: {
			add: __( 'Add article', 'masjidos' ),
			empty: __( 'No articles yet.', 'masjidos' ),
			create: function () {
				return { title: '', excerpt: '', body: '', category: '', image_id: 0, image_url: '', language: ( window.itmmsBlockData || {} ).defaultLanguage || 'en', author: '', takeaway: '', external: '', audio: '', is_published: true };
			},
			status: publishedStatus,
			fields: function ( ui, item, set ) {
				var add = fieldsOf( ui, item, set );
				return [
					add( 'title', __( 'Title', 'masjidos' ), { required: true, wide: true } ),
					add( 'excerpt', __( 'Short summary', 'masjidos' ), { type: 'textarea', wide: true } ),
					'string' === typeof item.id ? add( 'body', __( 'Article text', 'masjidos' ), { type: 'textarea', wide: true, rows: 6, help: 'sidebar' === ui ? __( 'Leave an empty line between paragraphs. Pictures and headings can be added later in the full editor.', 'masjidos' ) : '' } ) : null,
					add( 'category', __( 'Category', 'masjidos' ), { options: categoryOptions( 'articleCategories' ) } )
				].concat( 'sidebar' !== ui ? [] : [
					add( 'language', __( 'Language', 'masjidos' ), {
						options: [
							{ label: 'বাংলা', value: 'bn' },
							{ label: 'English', value: 'en' },
							{ label: 'العربية', value: 'ar' }
						]
					} ),
					imageField( __( 'Image', 'masjidos' ), item.image_url, function ( url, id ) { set( { image_url: url, image_id: id } ); } ),
					add( 'author', __( 'Author', 'masjidos' ) ),
					add( 'takeaway', __( 'Key takeaway', 'masjidos' ) ),
					add( 'external', __( 'Link to the original', 'masjidos' ), { type: 'url' } ),
					add( 'audio', __( 'Audio link', 'masjidos' ), { type: 'url' } ),
					publishedToggle( item, set )
				] ).concat( [
					item.edit_url ? el( 'div', { key: 'edit', className: 'itmms-data-actions is-wide' },
						el( components.Button, { variant: 'secondary', href: item.edit_url, target: '_blank' }, __( 'Edit the full text ↗', 'masjidos' ) )
					) : null
				] );
			}
		}
	};

	function publishedStatus( item ) {
		return item.is_published ? '' : __( 'Not published', 'masjidos' );
	}

	function publishedToggle( item, set ) {
		return toggle( __( 'Show on the website', 'masjidos' ), item.is_published, function ( value ) { set( { is_published: value } ); } );
	}

	/**
	 * Add a list from another plugin. The server side is the masjidos_editor_data_lists filter.
	 */
	function addList( id, title, list ) {
		titles[ id ] = title;
		lists[ id ] = list;
	}

	/** Items shown on the canvas before "Show more". */
	var CANVAS_ITEMS = 5;

	var statusLabels = {
		inactive: __( 'Hidden', 'masjidos' ),
		scheduled: __( 'Scheduled', 'masjidos' ),
		expired: __( 'Expired', 'masjidos' ),
		upcoming: __( 'Upcoming', 'masjidos' ),
		ongoing: __( 'Ongoing', 'masjidos' ),
		past: __( 'Past', 'masjidos' )
	};

	function sameItem( first, second ) {
		return Object.keys( first ).every( function ( key ) {
			return first[ key ] === second[ key ];
		} );
	}

	function ListForm( props ) {
		var ui = props.ui;
		var data = props.data;
		var list = lists[ props.id ];
		var openState = useState( null );
		var open = openState[ 0 ];
		var setOpen = openState[ 1 ];
		var allState = useState( false );
		var changes = data.record.changes;

		function nameOf( item ) {
			return ( list.name ? list.name( item, data.record ) : item.title ) || __( '(no title)', 'masjidos' );
		}

		// Replaces one entry in the change list, or drops it when nothing differs any more.
		function change( id, next ) {
			var found = false;
			var updated = changes.map( function ( entry ) {
				if ( entry.id !== id ) {
					return entry;
				}
				found = true;
				return next;
			} );
			if ( ! found ) {
				updated.push( next );
			}
			data.edit( { changes: updated.filter( Boolean ) } );
		}

		var rows = changes.filter( function ( entry ) {
			return 'string' === typeof entry.id;
		} ).reverse().map( function ( entry ) {
			return { item: entry, isNew: true };
		} ).concat( data.record.items.map( function ( item ) {
			var entry = changes.filter( function ( candidate ) {
				return candidate.id === item.id;
			} )[ 0 ];
			return { item: entry || item, original: item };
		} ) );
		var hidden = 'canvas' === ui && ! allState[ 0 ] ? Math.max( 0, rows.length - CANVAS_ITEMS ) : 0;

		return el( 'div', { className: 'itmms-data-list' },
			list.note ? el( 'p', { className: 'itmms-data-muted' }, list.note ) : null,
			el( components.Button, {
				variant: 'secondary',
				onClick: function () {
					var id = 'new-' + ( ++newItemCount );
					change( id, Object.assign( { id: id }, list.create( data.record ) ) );
					setOpen( id );
				}
			}, list.add ),
			rows.length ? null : el( 'p', { className: 'itmms-data-muted' }, list.empty ),
			rows.slice( 0, rows.length - hidden ).map( function ( row ) {
				var item = row.item;

				if ( item.deleted ) {
					return el( 'div', { key: item.id, className: 'itmms-data-item is-deleted' },
						el( 'del', null, nameOf( row.original ) ),
						el( components.Button, { variant: 'link', onClick: function () { change( item.id, null ); } }, __( 'Undo delete', 'masjidos' ) )
					);
				}

				function set( patch ) {
					var next = Object.assign( {}, item, patch );
					change( item.id, row.original && sameItem( row.original, next ) ? null : next );
				}

				var isOpen = 'canvas' === ui || open === item.id;
				var status = row.isNew ? __( 'New', 'masjidos' ) : ( list.status ? list.status( item ) : statusLabels[ item.status ] );

				return el( 'div', { key: item.id, className: 'itmms-data-item' },
					el( 'div', { className: 'itmms-data-item__head' },
						'sidebar' === ui ? el( components.Button, {
							variant: 'link',
							'aria-expanded': isOpen,
							onClick: function () { setOpen( isOpen ? null : item.id ); }
						}, nameOf( item ) ) : null,
						status ? el( 'span', { className: 'itmms-data-badge' }, status ) : null
					),
					isOpen ? el( 'div', { className: 'itmms-data-grid' }, list.fields( ui, item, set, data.record ) ) : null,
					isOpen && ( row.isNew || ! list.keep ) ? el( components.Button, {
						variant: 'tertiary',
						isDestructive: true,
						onClick: function () {
							change( item.id, row.isNew ? null : { id: item.id, deleted: true } );
						}
					}, __( 'Delete', 'masjidos' ) ) : null
				);
			} ),
			hidden ? el( components.Button, { variant: 'tertiary', onClick: function () { allState[ 1 ]( true ); } },
				/* translators: %d: number of items that are not shown yet. */
				sprintf( __( 'Show %d more', 'masjidos' ), hidden )
			) : null
		);
	}

	function form( ui, id, data ) {
		if ( 'iqamah' === id ) {
			return iqamahForm( ui, data );
		}
		if ( 'jumuah' === id ) {
			return jumuahForm( ui, data );
		}
		return el( ListForm, { key: 'list', ui: ui, id: id, data: data } );
	}

	function loading( data ) {
		return data.failed
			? el( 'p', { className: 'itmms-data-note is-warning' }, __( 'The information could not be loaded. Reload the editor and try again.', 'masjidos' ) )
			: el( components.Spinner, null );
	}

	function errorNotice( data ) {
		return data.error && data.dirty ? el( components.Notice, { key: 'error', status: 'error', isDismissible: false },
			data.error.message || __( 'Saving failed. Please try again.', 'masjidos' )
		) : null;
	}

	/**
	 * Sidebar panel with every field.
	 */
	function sidebar( id, data ) {
		return el( components.PanelBody, { key: 'site-data', title: titles[ id ], initialOpen: true, className: 'itmms-data-panel' }, sidebarFields( id, data ) );
	}

	function sidebarFields( id, data ) {
		return el( wp.element.Fragment, null,
			el( 'p', { className: 'itmms-data-note' }, __( 'Changes here apply to the whole site, including other pages and the TV display.', 'masjidos' ) ),
			errorNotice( data ),
			data.record ? form( 'sidebar', id, data ) : loading( data ),
			data.dirty ? el( 'div', { className: 'itmms-data-save' }, el( components.Button, {
				variant: 'primary',
				isBusy: data.saving,
				disabled: data.saving,
				onClick: data.save
			}, __( 'Save for the whole site', 'masjidos' ) ) ) : null
		);
	}

	/**
	 * Quick editing on the page itself.
	 */
	function canvas( id, title, data ) {
		return el( 'div', { key: 'data-canvas', className: 'itmms-data-canvas' },
			el( 'div', { className: 'itmms-data-canvas__title' }, title || titles[ id ] ),
			errorNotice( data ),
			data.record ? form( 'canvas', id, data ) : loading( data )
		);
	}

	/**
	 * Whether the canvas shows the quick editor. Opens on the first change and
	 * closes once the change is saved.
	 */
	function useEditing( data ) {
		var state = useState( false );
		var revision = data.record ? data.record.revision : '';
		var previous = useRef( { revision: revision, dirty: data.dirty } );

		useEffect( function () {
			if ( previous.current.revision && previous.current.revision !== revision ) {
				state[ 1 ]( false );
			} else if ( data.dirty && ! previous.current.dirty ) {
				state[ 1 ]( true );
			}
			previous.current = { revision: revision, dirty: data.dirty };
		}, [ revision, data.dirty ] );

		return state;
	}

	/**
	 * Toolbar button that switches between the preview and the quick editor.
	 */
	function toolbar( editing ) {
		return el( components.ToolbarGroup, { key: 'site-data' },
			el( components.ToolbarButton, {
				icon: 'edit',
				text: editing[ 0 ] ? __( 'Show preview', 'masjidos' ) : __( 'Edit information', 'masjidos' ),
				isPressed: editing[ 0 ],
				onClick: function () {
					editing[ 1 ]( ! editing[ 0 ] );
				}
			} )
		);
	}

	function unsavedNote() {
		return el( 'p', { key: 'unsaved', className: 'itmms-data-note is-warning' },
			__( 'Unsaved information is not in this preview yet. It appears after you save.', 'masjidos' )
		);
	}

	window.itmmsSiteData = {
		Select: Select,
		addList: addList,
		fieldsOf: fieldsOf,
		imageField: imageField,
		toggle: toggle,
		toolbar: toolbar,
		unsavedNote: unsavedNote,
		canEdit: canEdit,
		use: useSiteData,
		useEditing: useEditing,
		sidebar: sidebar,
		fields: sidebarFields,
		title: function ( id ) {
			return titles[ id ];
		},
		canvas: canvas
	};
} )( window.wp );
