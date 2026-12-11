/**
 * Simbe Weather Ticker and Weather Table blocks (server rendered).
 *
 * @package SimbeWeatherTicker
 * @license GPL-2.0-or-later GPLv2 or later
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var CheckboxControl = wp.components.CheckboxControl;
	var SelectControl = wp.components.SelectControl;
	var RangeControl = wp.components.RangeControl;
	var Spinner = wp.components.Spinner;
	var __ = wp.i18n.__;

	var UNIT_OPTIONS = [
		{ label: __( 'Site default', 'simbe-weather-ticker' ), value: '' },
		{ label: __( 'Celsius (°C)', 'simbe-weather-ticker' ), value: 'celsius' },
		{ label: __( 'Fahrenheit (°F)', 'simbe-weather-ticker' ), value: 'fahrenheit' }
	];

	var TOWN_HINT = __( 'Leave empty for all configured towns, or a comma separated list, e.g. london,paris', 'simbe-weather-ticker' );

	function serverRender( name, attributes ) {
		var postId = 0;

		if ( wp.data && wp.data.select( 'core/editor' ) ) {
			postId = wp.data.select( 'core/editor' ).getCurrentPostId();
		}

		return wp.apiFetch( {
			path: '/wp/v2/block-renderer/' + name,
			method: 'POST',
			data: {
				attributes: attributes,
				post_id: postId
			}
		} ).then( function ( html ) {
			return typeof html === 'string' ? html : '';
		} );
	}

	function Preview( { name, attributes, children } ) {
		var state = useState( { html: '', loading: true } );
		var view = state[ 0 ];
		var setView = state[ 1 ];

		useEffect( function () {
			var active = true;

			setView( { html: '', loading: true } );

			serverRender( name, attributes ).then(
				function ( html ) {
					if ( active ) {
						setView( { html: html, loading: false } );
					}
				},
				function () {
					if ( active ) {
						setView( { html: '', loading: false } );
					}
				}
			);

			return function () {
				active = false;
			};
		}, [ JSON.stringify( attributes ) ] );

		return el(
			'div',
			useBlockProps( { className: 'simbe-weather-block' } ),
			children,
			view.loading
				? el( Spinner, null )
				: el( 'div', {
					className: 'simbe-weather-block__output',
					dangerouslySetInnerHTML: { __html: view.html }
				} )
		);
	}

	registerBlockType( 'simbe-weather-ticker/ticker', {
		apiVersion: 2,
		title: __( 'Weather Ticker', 'simbe-weather-ticker' ),
		description: __( 'Scrolling strip with icon, town and temperature.', 'simbe-weather-ticker' ),
		icon: 'chart-line',
		category: 'widgets',
		keywords: [ __( 'weather', 'simbe-weather-ticker' ), __( 'ticker', 'simbe-weather-ticker' ), __( 'forecast', 'simbe-weather-ticker' ) ],
		attributes: {
			towns: { type: 'string', default: '' },
			units: { type: 'string', default: '' },
			theme: { type: 'string', default: 'dark' },
			duration: { type: 'number', default: 0 },
			pause: { type: 'boolean', default: true },
			condition: { type: 'boolean', default: false },
			separator: { type: 'string', default: '' },
			iconSize: { type: 'number', default: 28 }
		},
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Ticker', 'simbe-weather-ticker' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Towns', 'simbe-weather-ticker' ),
							help: TOWN_HINT,
							value: attributes.towns,
							onChange: function ( value ) {
								setAttributes( { towns: value } );
							}
						} ),
						el( SelectControl, {
							label: __( 'Theme', 'simbe-weather-ticker' ),
							value: attributes.theme,
							options: [
								{ label: __( 'Dark', 'simbe-weather-ticker' ), value: 'dark' },
								{ label: __( 'Light', 'simbe-weather-ticker' ), value: 'light' },
								{ label: __( 'Transparent', 'simbe-weather-ticker' ), value: 'plain' }
							],
							onChange: function ( value ) {
								setAttributes( { theme: value } );
							}
						} ),
						el( RangeControl, {
							label: __( 'Speed (seconds per loop, 0 = site default)', 'simbe-weather-ticker' ),
							value: attributes.duration,
							min: 0,
							max: 120,
							step: 5,
							onChange: function ( value ) {
								setAttributes( { duration: value || 0 } );
							}
						} ),
						el( RangeControl, {
							label: __( 'Icon size', 'simbe-weather-ticker' ),
							value: attributes.iconSize,
							min: 16,
							max: 64,
							step: 2,
							onChange: function ( value ) {
								setAttributes( { iconSize: value } );
							}
						} ),
						el( ToggleControl, {
							label: __( 'Pause on hover', 'simbe-weather-ticker' ),
							checked: attributes.pause,
							onChange: function ( value ) {
								setAttributes( { pause: value } );
							}
						} ),
						el( ToggleControl, {
							label: __( 'Show condition text', 'simbe-weather-ticker' ),
							checked: attributes.condition,
							onChange: function ( value ) {
								setAttributes( { condition: value } );
							}
						} ),
						el( TextControl, {
							label: __( 'Separator', 'simbe-weather-ticker' ),
							help: __( 'Leave empty for a bullet. HTML is allowed.', 'simbe-weather-ticker' ),
							value: attributes.separator,
							onChange: function ( value ) {
								setAttributes( { separator: value } );
							}
						} ),
						el( SelectControl, {
							label: __( 'Units', 'simbe-weather-ticker' ),
							value: attributes.units,
							options: UNIT_OPTIONS,
							onChange: function ( value ) {
								setAttributes( { units: value } );
							}
						} )
					)
				),
				el( Preview, {
					name: 'simbe-weather-ticker/ticker',
					attributes: attributes
				} )
			);
		},
		save: function () {
			return null;
		}
	} );

	registerBlockType( 'simbe-weather-ticker/table', {
		apiVersion: 2,
		title: __( 'Weather Table', 'simbe-weather-ticker' ),
		description: __( 'Table of current conditions for the configured towns.', 'simbe-weather-ticker' ),
		icon: 'editor-table',
		category: 'widgets',
		keywords: [ __( 'weather', 'simbe-weather-ticker' ), __( 'table', 'simbe-weather-ticker' ), __( 'forecast', 'simbe-weather-ticker' ) ],
		attributes: {
			towns: { type: 'string', default: '' },
			units: { type: 'string', default: '' },
			theme: { type: 'string', default: 'light' },
			columns: { type: 'array', default: [] },
			limit: { type: 'number', default: 0 },
			orderBy: { type: 'string', default: '' },
			order: { type: 'string', default: 'asc' },
			caption: { type: 'string', default: '' }
		},
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var columns = attributes.columns || [];

			function toggleColumn( column, checked ) {
				var next = checked
					? columns.concat( [ column ] )
					: columns.filter( function ( item ) {
						return item !== column;
					} );

				setAttributes( { columns: next } );
			}

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Table', 'simbe-weather-ticker' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Towns', 'simbe-weather-ticker' ),
							help: TOWN_HINT,
							value: attributes.towns,
							onChange: function ( value ) {
								setAttributes( { towns: value } );
							}
						} ),
						el( TextControl, {
							label: __( 'Caption', 'simbe-weather-ticker' ),
							value: attributes.caption,
							onChange: function ( value ) {
								setAttributes( { caption: value } );
							}
						} ),
						el( SelectControl, {
							label: __( 'Theme', 'simbe-weather-ticker' ),
							value: attributes.theme,
							options: [
								{ label: __( 'Light', 'simbe-weather-ticker' ), value: 'light' },
								{ label: __( 'Dark', 'simbe-weather-ticker' ), value: 'dark' },
								{ label: __( 'Transparent', 'simbe-weather-ticker' ), value: 'plain' }
							],
							onChange: function ( value ) {
								setAttributes( { theme: value } );
							}
						} ),
						el( RangeControl, {
							label: __( 'Row limit (0 = all)', 'simbe-weather-ticker' ),
							value: attributes.limit,
							min: 0,
							max: 50,
							step: 1,
							onChange: function ( value ) {
								setAttributes( { limit: value || 0 } );
							}
						} ),
						el( SelectControl, {
							label: __( 'Sort by', 'simbe-weather-ticker' ),
							value: attributes.orderBy,
							options: [
								{ label: __( 'Configured order', 'simbe-weather-ticker' ), value: '' },
								{ label: __( 'Town name', 'simbe-weather-ticker' ), value: 'town' },
								{ label: __( 'Temperature', 'simbe-weather-ticker' ), value: 'temp' },
								{ label: __( 'Feels like', 'simbe-weather-ticker' ), value: 'feels' },
								{ label: __( 'Humidity', 'simbe-weather-ticker' ), value: 'humidity' },
								{ label: __( 'Wind', 'simbe-weather-ticker' ), value: 'wind' }
							],
							onChange: function ( value ) {
								setAttributes( { orderBy: value } );
							}
						} ),
						el( SelectControl, {
							label: __( 'Sort direction', 'simbe-weather-ticker' ),
							value: attributes.order,
							options: [
								{ label: __( 'Ascending', 'simbe-weather-ticker' ), value: 'asc' },
								{ label: __( 'Descending', 'simbe-weather-ticker' ), value: 'desc' }
							],
							onChange: function ( value ) {
								setAttributes( { order: value } );
							}
						} ),
						el( SelectControl, {
							label: __( 'Units', 'simbe-weather-ticker' ),
							value: attributes.units,
							options: UNIT_OPTIONS,
							onChange: function ( value ) {
								setAttributes( { units: value } );
							}
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Columns', 'simbe-weather-ticker' ), initialOpen: false },
						el( CheckboxControl, {
							label: __( 'Icon', 'simbe-weather-ticker' ),
							checked: columns.indexOf( 'icon' ) !== -1,
							onChange: function ( value ) {
								toggleColumn( 'icon', value );
							}
						} ),
						el( CheckboxControl, {
							label: __( 'Condition', 'simbe-weather-ticker' ),
							checked: columns.indexOf( 'condition' ) !== -1,
							onChange: function ( value ) {
								toggleColumn( 'condition', value );
							}
						} ),
						el( CheckboxControl, {
							label: __( 'Feels like', 'simbe-weather-ticker' ),
							checked: columns.indexOf( 'feels' ) !== -1,
							onChange: function ( value ) {
								toggleColumn( 'feels', value );
							}
						} ),
						el( CheckboxControl, {
							label: __( 'Humidity', 'simbe-weather-ticker' ),
							checked: columns.indexOf( 'humidity' ) !== -1,
							onChange: function ( value ) {
								toggleColumn( 'humidity', value );
							}
						} ),
						el( CheckboxControl, {
							label: __( 'Wind', 'simbe-weather-ticker' ),
							checked: columns.indexOf( 'wind' ) !== -1,
							onChange: function ( value ) {
								toggleColumn( 'wind', value );
							}
						} )
					)
				),
				el( Preview, {
					name: 'simbe-weather-ticker/table',
					attributes: attributes
				} )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );