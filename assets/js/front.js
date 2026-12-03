/**
 * LiteClip AI Product Video Generator — storefront.
 *
 * Loaded (deferred) only on a page that prints a product video which needs it.
 * 1. Puts a player that could not be printed in its place by PHP where it belongs.
 * 2. Starts self-playing videos once they are on screen, and stops them when they leave.
 */
( function () {
	'use strict';

	// 1. A page-builder product template that fires none of WooCommerce's hooks: the player
	// arrives in a <template> at the end of the page.
	var late = document.getElementById( 'aipvg-late-video' );
	if ( late && late.content ) {
		var player = late.content.cloneNode( true );
		var tabs = '1' === late.getAttribute( 'data-aipvg-below' ) && document.querySelector( '.woocommerce-tabs' );
		if ( tabs ) {
			tabs = tabs.closest( '.elementor-widget' ) || tabs;
			tabs.parentNode.insertBefore( player, tabs );
		} else {
			var title = document.querySelector( '.product_title' );
			if ( title ) {
				var box = title.closest( '.elementor-column,.summary,.entry-summary' ) || title.parentNode;
				var anchor = box.querySelector( '.price' ) || title;
				var widget = anchor.closest( '.elementor-widget' ) || anchor;
				widget.parentNode.insertBefore( player, widget.nextSibling );
			}
		}
	}

	// 2. Self-playing videos.
	var videos = document.querySelectorAll( 'video[data-aipvg-autoplay]' );
	if ( ! videos.length ) {
		return;
	}
	var play = function ( video ) {
		var started = video.play();
		if ( started && started.catch ) {
			started.catch( function () {} );
		}
	};
	if ( ! ( 'IntersectionObserver' in window ) ) {
		videos.forEach( play );
		return;
	}
	var observer = new IntersectionObserver(
		function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					play( entry.target );
				} else {
					entry.target.pause();
				}
			} );
		},
		{ threshold: 0.25 }
	);
	videos.forEach( function ( video ) {
		observer.observe( video );
	} );
} )();
