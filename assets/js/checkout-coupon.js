/**
 * Campo de código de descuento del checkout de OrderHub.
 *
 * Abre y cierra el campo, y aplica el código con el endpoint oficial de
 * WooCommerce (wc-ajax=apply_coupon), que es el mismo que usa Elementor Pro.
 * Al aplicar bien, se refrescan los totales del pedido.
 */
( function ( $ ) {
	'use strict';

	var $box = $( '#oh-coupon-box' );

	if ( ! $box.length ) {
		return;
	}

	var $anchor = $box.find( '.oh-coupon-anchor' );
	var $link = $box.find( '.oh-show-coupon-form' );
	var $input = $box.find( '#coupon_code' );
	var $button = $box.find( '.oh-apply-coupon' );
	var $form = $( 'form.checkout' );

	$link.on( 'click', function ( e ) {
		e.preventDefault();
		$anchor.slideToggle( 300, function () {
			$link.attr( 'aria-expanded', $anchor.is( ':visible' ) ? 'true' : 'false' );
			if ( $anchor.is( ':visible' ) ) {
				$input.trigger( 'focus' );
			}
		} );
	} );

	function notice( html, isError ) {
		$form.find( '.oh-coupon-notice' ).remove();
		var $tmp = $( '<div>' ).html( html );
		var $notice = $tmp.find( '.woocommerce-message, .woocommerce-error' ).first();

		if ( ! $notice.length ) {
			$notice = $( '<div class="woocommerce-error oh-coupon-notice"></div>' ).text( html );
		}

		$notice.addClass( 'oh-coupon-notice' );
		$form.before( $notice );

		if ( isError ) {
			$( 'html, body' ).animate( { scrollTop: 0 }, 'fast' );
		}
	}

	function apply() {
		var code = $.trim( $input.val() );

		if ( '' === code ) {
			return;
		}

		if ( 'undefined' === typeof wc_checkout_params ) {
			return;
		}

		$box.addClass( 'processing' );
		$button.prop( 'disabled', true );

		$.ajax( {
			type: 'POST',
			url: wc_checkout_params.wc_ajax_url.toString().replace( '%%endpoint%%', 'apply_coupon' ),
			data: {
				security: wc_checkout_params.apply_coupon_nonce,
				coupon_code: code,
				billing_email: $form.find( 'input[name="billing_email"]' ).val()
			},
			success: function ( response ) {
				$box.removeClass( 'processing' );
				$button.prop( 'disabled', false );

				var applied = -1 !== response.indexOf( 'woocommerce-message' );

				notice( response, ! applied );

				if ( applied ) {
					$input.val( '' );
					$anchor.slideUp();
					$link.attr( 'aria-expanded', 'false' );
					$( document.body ).trigger( 'update_checkout', { update_shipping_method: false } );
				}
			},
			error: function () {
				$box.removeClass( 'processing' );
				$button.prop( 'disabled', false );
				notice( 'No se pudo aplicar el código de cupón.', true );
			}
		} );
	}

	$button.on( 'click', function ( e ) {
		e.preventDefault();
		apply();
	} );

	// Enter en el campo aplica el cupón en vez de mandar el pedido.
	$input.on( 'keydown', function ( e ) {
		if ( 13 === e.keyCode || 'Enter' === e.key ) {
			e.preventDefault();
			apply();
		}
	} );
} )( jQuery );
