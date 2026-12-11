/**
 * Simbe Weather Ticker admin behaviour: town search, add, remove, reorder, copy.
 *
 * @package SimbeWeatherTicker
 * @license GPL-2.0-or-later GPLv2 or later
 */
( function () {
	'use strict';

	var cfg = window.simbeWeatherTicker || {};
	var strings = cfg.strings || {};

	var form = document.getElementById( 'simbe-weather-form' );
	var body = document.getElementById( 'simbe-weather-towns-body' );
	var search = document.getElementById( 'simbe-weather-search' );
	var results = document.getElementById( 'simbe-weather-search-results' );
	var status = document.getElementById( 'simbe-weather-search-status' );

	if ( ! body ) {
		return;
	}

	var optionName = cfg.option || 'simbe_weather_ticker_settings';
	var timer = null;
	var lastQuery = '';

	function esc( value ) {
		return String( value === undefined || value === null ? '' : value )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#039;' );
	}

	/**
	 * Rewrites the field names of every row so the submitted array is
	 * sequential and free of collisions with the rows rendered by PHP.
	 */
	function reindex() {
		var rows = body.querySelectorAll( '.simbe-weather-town-row' );

		Array.prototype.forEach.call( rows, function ( row, index ) {
			var prefix = optionName + '[towns][' + index + ']';

			Array.prototype.forEach.call( row.querySelectorAll( 'input' ), function ( input ) {
				var start = input.name.lastIndexOf( '[' );

				if ( start === -1 ) {
					return;
				}

				input.name = prefix + input.name.slice( start );
			} );
		} );
	}

	function rowMarkup( town ) {
		var name = optionName + '[towns][0]';
		var lat = town.lat === undefined || town.lat === null ? '' : town.lat;
		var lon = town.lon === undefined || town.lon === null ? '' : town.lon;

		return '<tr class="simbe-weather-town-row">' +
			'<td class="simbe-weather-col-order">' +
				'<input type="hidden" class="simbe-weather-id" name="' + esc( name ) + '[id]" value="' + esc( town.id || '' ) + '" />' +
				'<button type="button" class="button-link simbe-weather-move-up" title="Move up">&#8593;</button>' +
				'<button type="button" class="button-link simbe-weather-move-down" title="Move down">&#8595;</button>' +
			'</td>' +
			'<td><input type="text" class="regular-text simbe-weather-label" name="' + esc( name ) + '[label]" value="' + esc( town.label ) + '" /></td>' +
			'<td><input type="text" class="regular-text simbe-weather-place" name="' + esc( name ) + '[place]" value="' + esc( town.place ) + '" /></td>' +
			'<td><input type="text" class="small-text simbe-weather-lat" name="' + esc( name ) + '[lat]" value="' + esc( lat ) + '" placeholder="0.0000" /></td>' +
			'<td><input type="text" class="small-text simbe-weather-lon" name="' + esc( name ) + '[lon]" value="' + esc( lon ) + '" placeholder="0.0000" /></td>' +
			'<td><button type="button" class="button-link-delete simbe-weather-remove">Remove</button></td>' +
		'</tr>';
	}

	function addRow( town, focus ) {
		// A <template> is used because a table row cannot be parsed through
		// innerHTML on a <tr> element without losing its wrapper.
		var template = document.createElement( 'template' );

		template.innerHTML = '<table><tbody>' + rowMarkup( town || {} ) + '</tbody></table>';

		var node = template.content.querySelector( 'tr' );

		if ( ! node ) {
			return null;
		}

		body.appendChild( node );
		reindex();

		if ( focus ) {
			var input = node.querySelector( '.simbe-weather-label' );

			if ( input ) {
				input.focus();
				input.select();
			}
		}

		return node;
	}

	body.addEventListener( 'click', function ( event ) {
		var target = event.target;
		var row = target.closest ? target.closest( '.simbe-weather-town-row' ) : null;

		if ( ! row ) {
			return;
		}

		if ( target.classList.contains( 'simbe-weather-remove' ) ) {
			event.preventDefault();
			row.parentNode.removeChild( row );
			reindex();
			return;
		}

		if ( target.classList.contains( 'simbe-weather-move-up' ) && row.previousElementSibling ) {
			event.preventDefault();
			body.insertBefore( row, row.previousElementSibling );
			reindex();
			return;
		}

		if ( target.classList.contains( 'simbe-weather-move-down' ) && row.nextElementSibling ) {
			event.preventDefault();
			body.insertBefore( row.nextElementSibling, row );
			reindex();
		}
	} );

	var addManual = document.getElementById( 'simbe-weather-add-manual' );

	if ( addManual ) {
		addManual.addEventListener( 'click', function () {
			addRow( {}, true );
		} );
	}

	function hideResults() {
		results.hidden = true;
		results.innerHTML = '';
	}

	function showMessage( text, isError ) {
		results.hidden = false;
		results.innerHTML = '<li class="simbe-weather-result--empty" style="color:' + ( isError ? '#b32d2e' : '#646970' ) + '">' + esc( text ) + '</li>';
	}

	function addResult( town ) {
		var item = document.createElement( 'li' );
		var button = document.createElement( 'button' );

		button.type = 'button';
		button.innerHTML =
			'<span class="simbe-weather-result__label">' + esc( town.label ) + '</span>' +
			'<span class="simbe-weather-result__place">' + esc( town.place ) + '</span>' +
			'<span class="simbe-weather-result__coords">' + esc( Number( town.lat ).toFixed( 4 ) ) + ', ' + esc( Number( town.lon ).toFixed( 4 ) ) + '</span>';

		button.addEventListener( 'click', function () {
			addRow( town, false );
			hideResults();
			if ( status ) {
				status.textContent = strings.added || 'Town added.';
			}
		} );

		item.appendChild( button );
		results.appendChild( item );
	}

	function renderResults( list ) {
		results.innerHTML = '';

		if ( ! list.length ) {
			showMessage( strings.noResults || 'No matching town found.', false );

			return;
		}

		list.forEach( addResult );
		results.hidden = false;
	}

	function runSearch( query ) {
		if ( status ) {
			status.textContent = strings.searching || '';
		}

		var data = new window.URLSearchParams();

		data.append( 'action', cfg.action || 'simbe_weather_ticker_search_towns' );
		data.append( 'nonce', cfg.nonce || '' );
		data.append( 'query', query );

		window
			.fetch( cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: data.toString()
			} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( payload ) {
				if ( status ) {
					status.textContent = '';
				}

				if ( ! payload || ! payload.success ) {
					showMessage( ( payload && payload.data && payload.data.message ) || strings.error || 'Search failed.', true );

					return;
				}

				renderResults( ( payload.data && payload.data.results ) || [] );
			} )
			.catch( function () {
				if ( status ) {
					status.textContent = '';
				}
				showMessage( strings.error || 'Search failed.', true );
			} );
	}

	if ( search ) {
		search.addEventListener( 'input', function () {
			var query = search.value.trim();

			window.clearTimeout( timer );

			if ( query.length < 2 ) {
				hideResults();

				if ( status ) {
					status.textContent = '';
				}

				return;
			}

			if ( query === lastQuery ) {
				return;
			}

			lastQuery = query;
			timer = window.setTimeout( function () {
				runSearch( query );
			}, 350 );
		} );

		search.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' ) {
				hideResults();
			}
		} );
	}

	document.addEventListener( 'click', function ( event ) {
		var target = event.target;

		if ( ! target.closest ) {
			return;
		}

		if ( ! target.closest( '.simbe-weather-search' ) ) {
			hideResults();
		}

		var copy = target.closest( '.simbe-weather-copy' );

		if ( copy ) {
			event.preventDefault();
			copyText( copy.getAttribute( 'data-copy' ) || '', copy );
		}
	} );

	function copyText( text, button ) {
		var done = function () {
			var original = button.textContent;
			button.textContent = strings.copied || 'Copied';
			window.setTimeout( function () {
				button.textContent = original;
			}, 1500 );
		};

		if ( window.navigator.clipboard && window.navigator.clipboard.writeText ) {
			window.navigator.clipboard.writeText( text ).then( done ).catch( function () {
				fallbackCopy( text );
				done();
			} );

			return;
		}

		fallbackCopy( text );
		done();
	}

	function fallbackCopy( text ) {
		var area = document.createElement( 'textarea' );

		area.value = text;
		area.setAttribute( 'readonly', 'readonly' );
		area.style.position = 'fixed';
		area.style.opacity = '0';
		document.body.appendChild( area );
		area.select();

		try {
			document.execCommand( 'copy' );
		} catch ( error ) {
			return;
		} finally {
			document.body.removeChild( area );
		}
	}

	if ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			var invalid = null;

			// Keep the submitted array in step with the visible order.
			reindex();

			body.querySelectorAll( '.simbe-weather-town-row' ).forEach( function ( row ) {
				var label = row.querySelector( '.simbe-weather-label' );
				var lat = row.querySelector( '.simbe-weather-lat' );
				var lon = row.querySelector( '.simbe-weather-lon' );

				if ( ! label || ! lat || ! lon ) {
					return;
				}

				if ( ! label.value.trim() ) {
					invalid = invalid || label;
				}

				if ( ! isFinite( lat.value ) || ! isFinite( lon.value ) || lat.value === '' || lon.value === '' ) {
					invalid = invalid || lat;
				}
			} );

			if ( invalid ) {
				event.preventDefault();
				window.alert( strings.needCoords || 'Every town needs a name, latitude and longitude.' );
				invalid.focus();
			}
		} );
	}
} )();