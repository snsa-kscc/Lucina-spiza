<?php
/**
 * Digital-content consent at checkout (ZZP čl. 79/86).
 *
 * The consent checkbox itself is a ThemeHigh block-checkout field
 * (section additional_info, key digital_content_consent, required). Required only
 * holds in the browser: Stripe express payments (Apple Pay / Google Pay) submit
 * the order from the wallet sheet without the form's validation, so an unticked
 * box went through as "" (order #276 on staging). This module:
 *
 * 1. Rejects any Store API checkout whose request does not carry the consent,
 *    before payment is taken.
 * 2. Greys out the express buttons until the box is ticked, with a note pointing
 *    to it, so customers are not sent into a wallet sheet that will fail.
 * 3. Translates ThemeHigh's "Yes"/"No" (no Croatian translation ships) so the
 *    consent and gift lines in order e-mails read "Da"/"Ne".
 *
 * @package LucinaSpiza
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUCINA_SPIZA_CONSENT_SECTION = 'additional_info';
const LUCINA_SPIZA_CONSENT_FIELD   = 'digital_content_consent';

/**
 * Whether the consent field is configured and enabled in the checkout field editor.
 * Switching the field off in the editor switches the server check off with it,
 * instead of making every checkout fail.
 *
 * @return bool
 */
function lucina_spiza_consent_field_enabled() {
	if ( ! class_exists( 'THWCFD_Utils_Block' ) ) {
		return false;
	}

	$section = THWCFD_Utils_Block::get_block_checkout_section( LUCINA_SPIZA_CONSENT_SECTION );
	$field   = $section->fields[ LUCINA_SPIZA_CONSENT_FIELD ] ?? null;

	return $field && $field->get_property( 'enabled' );
}

/**
 * Priority 5 runs before ThemeHigh copies the field to order meta (10), and the
 * Store API processes payment only after this action, so nothing is charged.
 */
add_action(
	'woocommerce_store_api_checkout_update_order_from_request',
	function ( $order, $request ) {
		if ( ! lucina_spiza_consent_field_enabled() ) {
			return;
		}

		$fields  = $request['extensions']['thwcfe-additional-fields'][ LUCINA_SPIZA_CONSENT_SECTION ] ?? array();
		$consent = $fields[ LUCINA_SPIZA_CONSENT_FIELD ] ?? '';

		if ( ! wc_string_to_bool( $consent ) ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
				'lucina_spiza_consent_required',
				'Za dovršetak narudžbe označite pristanak na isporuku digitalnog sadržaja (pri dnu stranice za plaćanje).',
				400
			);
		}
	},
	5,
	2
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || ! lucina_spiza_consent_field_enabled() ) {
			return;
		}

		wp_enqueue_script(
			'lucina-spiza-digital-consent',
			LUCINA_SPIZA_URL . '/assets/digital-consent.js',
			array(),
			LUCINA_SPIZA_VERSION,
			true
		);

		wp_enqueue_style(
			'lucina-spiza-digital-consent',
			LUCINA_SPIZA_URL . '/assets/digital-consent.css',
			array(),
			LUCINA_SPIZA_VERSION
		);
	}
);

add_filter(
	'gettext_woo-checkout-field-editor-pro',
	function ( $translation, $text ) {
		if ( 'Yes' === $text ) {
			return 'Da';
		}
		if ( 'No' === $text ) {
			return 'Ne';
		}
		return $translation;
	},
	10,
	2
);
