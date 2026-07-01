/* global nimData, jQuery */
( function ( $ ) {
	'use strict';

	/**
	 * Quick-toggle noindex from the post list column.
	 */
	$( document ).on( 'click', '.nim-toggle-btn', function () {
		var $btn    = $( this );
		var postId  = $btn.data( 'post-id' );

		if ( $btn.hasClass( 'is-loading' ) ) {
			return;
		}

		$btn.addClass( 'is-loading' );

		$.ajax( {
			url    : nimData.ajaxUrl,
			type   : 'POST',
			data   : {
				action  : 'nim_quick_toggle',
				nonce   : nimData.nonce,
				post_id : postId,
			},
			success: function ( response ) {
				if ( ! response.success ) {
					alert( nimData.i18n.toggleError );
					$btn.removeClass( 'is-loading' );
					return;
				}

				var isNoindexed = response.data.noindexed;

				// Swap button classes and content.
				$btn
					.removeClass( 'is-loading nim-toggle-btn--noindexed nim-toggle-btn--indexed' )
					.addClass( isNoindexed ? 'nim-toggle-btn--noindexed' : 'nim-toggle-btn--indexed' )
					.attr( 'data-noindexed', isNoindexed ? 'true' : 'false' )
					.attr( 'aria-pressed', isNoindexed ? 'true' : 'false' );

				$btn.find( '.dashicons' )
					.removeClass( 'dashicons-hidden dashicons-visibility' )
					.addClass( isNoindexed ? 'dashicons-hidden' : 'dashicons-visibility' );

				$btn.find( '.nim-toggle-label' )
					.text( isNoindexed ? nimData.i18n.noindexed : nimData.i18n.indexed );

				$btn.attr(
					'title',
					isNoindexed
						? 'Click to make visible to search engines'
						: 'Click to hide from search engines'
				);
			},
			error: function () {
				alert( nimData.i18n.toggleError );
				$btn.removeClass( 'is-loading' );
			},
		} );
	} );

	/**
	 * Meta box: update the status badge instantly when checkbox is toggled.
	 */
	$( '#nim_noindex_checkbox' ).on( 'change', function () {
		var $statusWrap = $( '.nim-status' );
		var isChecked   = $( this ).is( ':checked' );

		if ( ! $statusWrap.length ) {
			return;
		}

		$statusWrap
			.removeClass( 'nim-status--noindexed nim-status--indexed' )
			.addClass( isChecked ? 'nim-status--noindexed' : 'nim-status--indexed' );

		$statusWrap.find( '.dashicons' )
			.removeClass( 'dashicons-hidden dashicons-visibility' )
			.addClass( isChecked ? 'dashicons-hidden' : 'dashicons-visibility' );

		$statusWrap.find( 'text' );

		$statusWrap
			.contents()
			.filter( function () { return this.nodeType === 3; } )
			.last()
			.replaceWith(
				isChecked
					? nimData.i18n.noindexed
					: nimData.i18n.indexed
			);
	} );

} )( jQuery );
