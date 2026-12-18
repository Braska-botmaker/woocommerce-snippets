<?php
/**
 * Snippet: Unit Price to Package Price
 *
 * Displays and charges WooCommerce product prices per PACKAGE instead of
 * per single unit, based on a "units per package" product attribute.
 * Individual products can be excluded from the recalculation (e.g. products
 * that are already priced per package) via a configurable SKU suffix rule.
 *
 * What it does:
 *   1. Multiplies the displayed price (shop & product page) by the number
 *      of units in a package.
 *   2. Recalculates the real cart/checkout line price using the same
 *      multiplier, so totals, taxes and order data stay correct.
 *   3. Lets you exclude individual products from the recalculation
 *      (by default: any product whose SKU ends with "Q").
 *   4. Cart page and mini cart show the package price per line (not the
 *      unit price), plus an optional "Pack of 6 · 87 Kč/pc" line under the
 *      item name on the cart page.
 *   5. Multi-currency (WooCommerce Multilingual / WCML): the unit price is
 *      re-read from the database and converted to the current currency on
 *      every cart calculation, so switching currency mid-visit can't turn
 *      19.08 EUR into 19.08 CZK (or the other way round).
 *   6. Safeguard (WCML only): refuses to create an order whose package price
 *      is far off the expected one (e.g. a currency mix-up), logs it, and
 *      asks the customer to reload the checkout.
 *
 * Requirements:
 *   - WooCommerce
 *   - A product attribute that stores the number of units per package
 *     (default expected taxonomy: `pa_units-per-package`). Create it under
 *     Products > Attributes and assign a numeric value (e.g. "6") to each
 *     product/variation that is sold by package.
 *   - Optional: WooCommerce Multilingual & Multicurrency, for points 5 and 6.
 *
 * Configuration:
 *   Edit the constants below, or override the filters from your theme/
 *   plugin instead of editing this file directly.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Global attribute (taxonomy) slug that stores the number of units per
 * package. Change this constant, or use the `wcsnip_package_attribute`
 * filter below.
 */
if ( ! defined( 'WCSNIP_PACKAGE_ATTRIBUTE' ) ) {
	define( 'WCSNIP_PACKAGE_ATTRIBUTE', 'pa_units-per-package' );
}

/**
 * SKU suffix used to exclude a product from package pricing
 * (case-insensitive). Set to '' (empty string) to disable this rule
 * entirely. Change this constant, or use the
 * `wcsnip_package_excluded_product` filter below.
 */
if ( ! defined( 'WCSNIP_PACKAGE_EXCLUDE_SKU_SUFFIX' ) ) {
	define( 'WCSNIP_PACKAGE_EXCLUDE_SKU_SUFFIX', 'Q' );
}

/**
 * Line shown under the item name on the cart page, for products sold by
 * package. %1$d = units per package, %2$s = formatted price per unit.
 * A plain string, or a `locale => format` array for several languages
 * (exact locale, then language only, then a `default` key), e.g.
 *   array(
 *       'cs_CZ'   => 'Balení %1$d&nbsp;ks &middot; %2$s/ks',
 *       'default' => 'Pack of %1$d &middot; %2$s/pc',
 *   )
 * Set to '' to turn the line off.
 */
if ( ! defined( 'WCSNIP_PACKAGE_CART_LINE' ) ) {
	define( 'WCSNIP_PACKAGE_CART_LINE', 'Pack of %1$d &middot; %2$s/pc' );
}

/**
 * Safeguard against wrong package prices in new orders (point 6). Only runs
 * when WooCommerce Multilingual multi-currency is active, which is where
 * currency mix-ups can happen. Set to false to turn it off.
 */
if ( ! defined( 'WCSNIP_PACKAGE_PRICE_GUARD' ) ) {
	define( 'WCSNIP_PACKAGE_PRICE_GUARD', true );
}

/**
 * Message shown at checkout when the safeguard blocks an order. A plain
 * string, or a `locale => text` array like WCSNIP_PACKAGE_CART_LINE.
 */
if ( ! defined( 'WCSNIP_PACKAGE_PRICE_GUARD_MESSAGE' ) ) {
	define( 'WCSNIP_PACKAGE_PRICE_GUARD_MESSAGE', 'The prices in your cart have changed. Please reload the checkout page and check the order summary before placing your order.' );
}

/**
 * Helper: is this product excluded from package pricing?
 * Override via the `wcsnip_package_excluded_product` filter for custom
 * logic (e.g. a dedicated checkbox/attribute instead of an SKU suffix).
 */
if ( ! function_exists( 'wcsnip_package_product_excluded' ) ) {
	function wcsnip_package_product_excluded( $product ) {
		$excluded = false;

		if ( $product && WCSNIP_PACKAGE_EXCLUDE_SKU_SUFFIX !== '' ) {
			$sku    = $product->get_sku();
			$suffix = WCSNIP_PACKAGE_EXCLUDE_SKU_SUFFIX;

			if ( $sku && strtoupper( substr( $sku, - strlen( $suffix ) ) ) === strtoupper( $suffix ) ) {
				$excluded = true;
			}
		}

		return (bool) apply_filters( 'wcsnip_package_excluded_product', $excluded, $product );
	}
}

/**
 * Helper: number of units in one package for a given product (minimum 1).
 * Override via the `wcsnip_package_units` filter, or the
 * `wcsnip_package_attribute` filter to change which attribute is read.
 */
if ( ! function_exists( 'wcsnip_package_get_units' ) ) {
	function wcsnip_package_get_units( $product ) {
		if ( ! $product || wcsnip_package_product_excluded( $product ) ) {
			return 1;
		}

		$attribute = apply_filters( 'wcsnip_package_attribute', WCSNIP_PACKAGE_ATTRIBUTE, $product );
		$value     = $product->get_attribute( $attribute );

		$units = 0;
		if ( is_string( $value ) && $value !== '' ) {
			// Be forgiving of values like "6 pcs" and just pull the number out.
			if ( preg_match( '/\d+/', $value, $matches ) ) {
				$units = (int) $matches[0];
			}
		} else {
			$units = (int) $value;
		}

		$units = $units > 1 ? $units : 1;

		return (int) apply_filters( 'wcsnip_package_units', $units, $product );
	}
}

/**
 * Helper: pick the entry for the current locale from a `locale => text`
 * map (exact locale, then language only, then `default` / ''). A plain
 * string is returned as it is.
 */
if ( ! function_exists( 'wcsnip_package_pick_locale' ) ) {
	function wcsnip_package_pick_locale( $value ) {
		if ( ! is_array( $value ) ) {
			return (string) $value;
		}

		$locale = get_locale();
		foreach ( array( $locale, substr( $locale, 0, 2 ), 'default', '' ) as $key ) {
			if ( isset( $value[ $key ] ) && '' !== trim( (string) $value[ $key ] ) ) {
				return (string) $value[ $key ];
			}
		}

		return '';
	}
}

/**
 * Helper: is WooCommerce Multilingual multi-currency available?
 */
if ( ! function_exists( 'wcsnip_package_multicurrency_active' ) ) {
	function wcsnip_package_multicurrency_active() {
		return (bool) apply_filters( 'wcsnip_package_multicurrency_active', has_filter( 'wcml_raw_price_amount' ) );
	}
}

/**
 * Helper: the product's unit price straight from the database, in the
 * store's default currency, or null if none is found.
 *
 * Reads the `_price` meta with a direct query on purpose: WCML can filter
 * product prices and post meta into the current currency, which is exactly
 * what must be avoided here. With WPML, the original (default-language)
 * product is tried first.
 */
if ( ! function_exists( 'wcsnip_package_db_unit_price' ) ) {
	function wcsnip_package_db_unit_price( $product_id ) {
		global $wpdb;

		$product_id = (int) $product_id;
		if ( $product_id <= 0 ) {
			return null;
		}

		$ids              = array( $product_id );
		$default_language = apply_filters( 'wpml_default_language', null );
		if ( $default_language ) {
			$original = (int) apply_filters( 'wpml_object_id', $product_id, get_post_type( $product_id ), true, $default_language );
			if ( $original && $original !== $product_id ) {
				array_unshift( $ids, $original );
			}
		}

		foreach ( $ids as $id ) {
			$value = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = '_price' LIMIT 1",
					$id
				)
			);
			if ( null !== $value && '' !== $value && is_numeric( $value ) ) {
				return (float) $value;
			}
		}

		return null;
	}
}

/**
 * Helper: convert an amount from the store's default currency into
 * `$currency` with WCML's exchange rates. Null if it can't be converted.
 */
if ( ! function_exists( 'wcsnip_package_convert_from_default' ) ) {
	function wcsnip_package_convert_from_default( $amount, $currency ) {
		$default = function_exists( 'wcml_get_woocommerce_currency_option' )
			? wcml_get_woocommerce_currency_option()
			: get_option( 'woocommerce_currency' );

		if ( ! $currency || $currency === $default ) {
			return (float) $amount;
		}
		if ( ! has_filter( 'wcml_raw_price_amount' ) ) {
			return null;
		}

		$converted = apply_filters( 'wcml_raw_price_amount', $amount, $currency );

		return is_numeric( $converted ) ? (float) $converted : null;
	}
}

/**
 * Helper: the product's unit price from the database, converted into
 * `$currency`. Null if either step fails.
 */
if ( ! function_exists( 'wcsnip_package_unit_price_in' ) ) {
	function wcsnip_package_unit_price_in( $product_id, $currency ) {
		$price = wcsnip_package_db_unit_price( $product_id );
		if ( null === $price ) {
			return null;
		}

		$converted = wcsnip_package_convert_from_default( $price, $currency );

		return null === $converted ? null : round( $converted, wc_get_price_decimals() );
	}
}

/**
 * 1) Displayed price (shop & product page) = unit price * units per package.
 */
add_filter( 'woocommerce_get_price_html', function ( $price_html, $product ) {
	if ( ! $product ) {
		return $price_html;
	}

	$units = wcsnip_package_get_units( $product );
	if ( $units <= 1 ) {
		return $price_html;
	}

	$unit_price    = wc_get_price_to_display( $product );
	$package_price = $unit_price * $units;

	return wc_price( $package_price );
}, 20, 2 );

/**
 * 2a) Store the unit ("base") price on the cart item when it is added, so
 * we always have a stable reference price to multiply from later.
 */
add_filter( 'woocommerce_add_cart_item_data', function ( $cart_item_data, $product_id, $variation_id ) {
	$id      = $variation_id ? $variation_id : $product_id;
	$product = wc_get_product( $id );

	if ( $product ) {
		$cart_item_data['wcsnip_base_price'] = (float) $product->get_price( 'edit' );
	}

	return $cart_item_data;
}, 10, 3 );

/**
 * 2b) Carry the base price over when the cart item is restored from session.
 */
add_filter( 'woocommerce_get_cart_item_from_session', function ( $cart_item, $values ) {
	if ( isset( $values['wcsnip_base_price'] ) ) {
		$cart_item['wcsnip_base_price'] = (float) $values['wcsnip_base_price'];
	}

	return $cart_item;
}, 10, 2 );

/**
 * 2c) Recalculate the real cart/checkout line price from the unit price,
 * so it stays stable across multiple totals recalculations.
 *
 * Without multi-currency, the unit price is the base price stored on the
 * cart item. With WCML multi-currency, it is re-read from the database and
 * converted to the current currency every time instead: a stored price is
 * in whatever currency was active when the item was added, and reusing it
 * after a currency switch charges the same number in the wrong currency.
 */
add_action( 'woocommerce_before_calculate_totals', function ( $cart ) {
	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
		return;
	}
	if ( ! $cart || $cart->is_empty() ) {
		return;
	}

	$multicurrency = wcsnip_package_multicurrency_active();
	$currency      = get_woocommerce_currency();

	foreach ( $cart->get_cart() as $cart_item ) {
		if ( empty( $cart_item['data'] ) || ! is_a( $cart_item['data'], 'WC_Product' ) ) {
			continue;
		}

		$product = $cart_item['data'];
		$units   = wcsnip_package_get_units( $product );

		if ( $units <= 1 ) {
			continue;
		}

		$base_price = null;
		if ( $multicurrency ) {
			$base_price = wcsnip_package_unit_price_in( $product->get_id(), $currency );
		}
		if ( null === $base_price ) {
			$base_price = isset( $cart_item['wcsnip_base_price'] )
				? (float) $cart_item['wcsnip_base_price']
				: (float) $product->get_price( 'edit' ); // Fallback.
		}

		/**
		 * Unit price the package price is computed from.
		 *
		 * @param float      $base_price Unit price in the current currency.
		 * @param array      $cart_item  Cart item.
		 * @param WC_Product $product    Cart item product.
		 */
		$base_price = (float) apply_filters( 'wcsnip_package_cart_unit_price', $base_price, $cart_item, $product );

		$product->set_price( $base_price * $units );
	}
}, 10 );

/**
 * 4a) The cart page and the mini cart print their lines before WooCommerce
 * recalculates the totals, so a line could show the unit price (87 Kč)
 * while the total already counts the package price (522 Kč). Recalculate
 * right before they are printed.
 */
if ( ! function_exists( 'wcsnip_package_recalculate_before_cart' ) ) {
	function wcsnip_package_recalculate_before_cart() {
		if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty() ) {
			WC()->cart->calculate_totals();
		}
	}
}
add_action( 'woocommerce_before_cart_table', 'wcsnip_package_recalculate_before_cart', 5 );
add_action( 'woocommerce_before_mini_cart', 'wcsnip_package_recalculate_before_cart', 5 );

/**
 * 4b) Under the item name on the cart page: "Pack of 6 · 87 Kč/pc". The
 * unit price is the displayed package price divided by the units, so it
 * follows the same tax display setting as the line price.
 */
add_action( 'woocommerce_after_cart_item_name', function ( $cart_item, $cart_item_key ) {
	if ( empty( $cart_item['data'] ) || ! is_a( $cart_item['data'], 'WC_Product' ) ) {
		return;
	}

	$product = $cart_item['data'];
	$units   = wcsnip_package_get_units( $product );
	if ( $units <= 1 ) {
		return;
	}

	$format = wcsnip_package_pick_locale( WCSNIP_PACKAGE_CART_LINE );
	if ( '' === trim( $format ) ) {
		return;
	}

	$unit_price = wc_price( wc_get_price_to_display( $product ) / $units );
	$html       = '<div class="wcsnip-package-line">' . wp_kses_post( sprintf( $format, $units, $unit_price ) ) . '</div>';

	/**
	 * Replace the line's HTML ('' hides it).
	 *
	 * @param string $html       Rendered line.
	 * @param int    $units      Units per package.
	 * @param string $unit_price Formatted unit price.
	 * @param array  $cart_item  Cart item.
	 */
	echo apply_filters( 'wcsnip_package_cart_line_html', $html, $units, $unit_price, $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}, 10, 2 );

/**
 * 6) Safeguard: package prices in a new order that are far off the price
 * from the database (converted to the order currency). Returns a list of
 * problems; empty = all fine. Never reports a product it can't check.
 */
if ( ! function_exists( 'wcsnip_package_price_problems' ) ) {
	function wcsnip_package_price_problems( $order ) {
		$problems = array();
		$currency = $order->get_currency();

		/**
		 * Allowed ratio of actual / expected package price. A CZK/EUR mix-up
		 * is roughly 25x or 1/25x; normal discounts stay well inside.
		 *
		 * @param float[] $range array( min, max ).
		 */
		$range = (array) apply_filters( 'wcsnip_package_price_guard_range', array( 0.5, 2.0 ) );
		$min   = isset( $range[0] ) ? (float) $range[0] : 0.5;
		$max   = isset( $range[1] ) ? (float) $range[1] : 2.0;

		foreach ( $order->get_items() as $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}

			$product = $item->get_product();
			$units   = $product ? wcsnip_package_get_units( $product ) : 1;
			$qty     = (float) $item->get_quantity();
			if ( $units <= 1 || $qty <= 0 ) {
				continue;
			}

			$unit_price = wcsnip_package_unit_price_in( $product->get_id(), $currency );
			if ( null === $unit_price || $unit_price <= 0 ) {
				continue;
			}

			// Compare like with like: the database price includes tax only
			// when prices are entered including tax. Subtotal = before coupons.
			$line     = (float) $item->get_subtotal() + ( wc_prices_include_tax() ? (float) $item->get_subtotal_tax() : 0 );
			$actual   = $line / $qty;
			$expected = $unit_price * $units;
			$ratio    = $actual / $expected;

			if ( $ratio < $min || $ratio > $max ) {
				$problems[] = sprintf(
					'%1$s (ID %2$d): %3$.2f %4$s per package instead of about %5$.2f %4$s (ratio %6$.3f)',
					$item->get_name(),
					$product->get_id(),
					$actual,
					$currency,
					$expected,
					$ratio
				);
			}
		}

		return $problems;
	}
}

add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	if ( ! WCSNIP_PACKAGE_PRICE_GUARD || ! wcsnip_package_multicurrency_active() ) {
		return;
	}

	$problems = wcsnip_package_price_problems( $order );
	if ( ! $problems ) {
		return;
	}

	if ( function_exists( 'wc_get_logger' ) ) {
		wc_get_logger()->error(
			'Order blocked, wrong package price. Currency ' . $order->get_currency() . ': ' . implode( '; ', $problems ),
			array( 'source' => 'wcsnip-package-price' )
		);
	}

	$message = wcsnip_package_pick_locale( WCSNIP_PACKAGE_PRICE_GUARD_MESSAGE );

	/**
	 * Message shown to the customer when the order is blocked.
	 *
	 * @param string   $message  Message.
	 * @param string[] $problems What was wrong (for the log, not the customer).
	 * @param WC_Order $order    The order being created.
	 */
	$message = (string) apply_filters( 'wcsnip_package_price_guard_message', $message, $problems, $order );

	throw new Exception( esc_html( $message ) );
}, 20 );
