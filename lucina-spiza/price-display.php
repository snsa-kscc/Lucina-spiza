<?php
/**
 * Price disclosure styling.
 *
 * The "Lowest price in last 30 days" row (WooCommerce Lowest Price plugin) is
 * sized in em, so it grows and shrinks with its parent price block: ~13px in
 * shop loops, ~17.5px on single product pages. The "Sidrena cijena" row
 * (sidrena-cijena plugin) is a fixed 14px, 12px under 768px. This makes the
 * lowest-price row match it everywhere.
 *
 * @package LucinaSpiza
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style(
			'lucina-spiza-price-display',
			LUCINA_SPIZA_URL . '/assets/price-display.css',
			array(),
			LUCINA_SPIZA_VERSION
		);
	},
	20
);
