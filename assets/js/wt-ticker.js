/**
 * Keeps the ticker loop wide enough to fill its container.
 *
 * @package SimbeWeatherTicker
 * @license GPL-2.0-or-later GPLv2 or later
 */
( function () {
	'use strict';

	var tickers = document.querySelectorAll( '.simbe-weather-ticker' );

	if ( ! tickers.length ) {
		return;
	}

	function cloneList( list ) {
		var clone = list.cloneNode( true );

		clone.classList.add( 'simbe-weather-ticker__list--clone' );
		clone.setAttribute( 'aria-hidden', 'true' );
		clone.removeAttribute( 'role' );

		return clone;
	}

	function fill( ticker ) {
		var track = ticker.querySelector( '.simbe-weather-ticker__track' );
		var list = track ? track.querySelector( '.simbe-weather-ticker__list' ) : null;

		if ( ! list ) {
			return;
		}

		Array.prototype.slice
			.call( track.querySelectorAll( '.simbe-weather-ticker__list' ) )
			.forEach( function ( node, index ) {
				if ( index > 0 ) {
					node.parentNode.removeChild( node );
				}
			} );

		var width = list.getBoundingClientRect().width;

		if ( ! width ) {
			return;
		}

		var needed = Math.ceil( ( ticker.clientWidth * 2 ) / width );

		if ( needed % 2 !== 0 ) {
			needed += 1;
		}

		needed = Math.max( 2, Math.min( needed, 20 ) );

		for ( var index = 1; index < needed; index++ ) {
			track.appendChild( cloneList( list ) );
		}
	}

	var pending = null;

	function fillAll() {
		Array.prototype.slice.call( tickers ).forEach( fill );
	}

	function schedule() {
		window.clearTimeout( pending );
		pending = window.setTimeout( fillAll, 200 );
	}

	fillAll();

	if ( window.ResizeObserver ) {
		var observer = new window.ResizeObserver( schedule );

		Array.prototype.slice.call( tickers ).forEach( function ( ticker ) {
			observer.observe( ticker );
		} );
	} else {
		window.addEventListener( 'resize', schedule );
	}
} )();