<?php
/**
 * Snippet: Stock Quantity per Package Display
 *
 * Shows WooCommerce stock quantity as a number of PACKAGES instead of
 * single units on the frontend, while keeping WooCommerce's original stock
 * text and translations intact. Also converts ordered quantities (entered
 * as packages) back into units when WooCommerce reduces stock on an order.
 *
 * How it works:
 *   - Stock is stored in the database in UNITS.
 *   - The frontend displays floor(units_in_stock / units_per_package).
 *   - When an order is placed, the ordered quantity (in packages) is
 *     converted back to units before WooCommerce reduces stock.
 *   - Saving an order in wp-admin / the REST API (Update, status change,
 *     editing items) adjusts stock in units too, instead of WooCommerce
 *     comparing packages with units and putting stock back by mistake.
 *   - Refunds with "Restock refunded items" put units back in stock
 *     (packages x units per package), not the number of packages.
 *   - Products excluded from package pricing (see the shared helpers below)
 *     are shown/handled in plain units.
 *
 * Requirements:
 *   - WooCommerce
 *   - A product attribute storing units per package, see
 *     `WCSNIP_PACKAGE_ATTRIBUTE` below (same convention as the companion
 *     "Unit price to package price" snippet — install both together if you
 *     sell by package, or just this one if you only need the stock display).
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
 * SKU suffix used to exclude a product from package handling
 * (case-insensitive). Set to '' (empty string) to disable this rule
 * entirely. Change this constant, or use the
 * `wcsnip_package_excluded_product` filter below.
 */
if ( ! defined( 'WCSNIP_PACKAGE_EXCLUDE_SKU_SUFFIX' ) ) {
	define( 'WCSNIP_PACKAGE_EXCLUDE_SKU_SUFFIX', 'Q' );
}

/*
 * --- Shared helpers ---------------------------------------------------
 * Identical to the ones in the "Unit price to package price" snippet, and
 * guarded with function_exists() so this snippet also works completely on
 * its own, or side by side with that one, without a redeclaration error.
 * ------------------------------------------------------------------------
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
 * Stock quantity to display for a product, converted to packages.
 * Returns null when there is nothing to override (e.g. unmanaged stock).
 */
if ( ! function_exists( 'wcsnip_sqpd_get_display_qty' ) ) {
	function wcsnip_sqpd_get_display_qty( $product ) {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->managing_stock() ) {
			return null;
		}

		$qty = $product->get_stock_quantity();
		if ( $qty === null ) {
			return null;
		}

		$units = wcsnip_package_get_units( $product );
		if ( $units <= 1 ) {
			return (int) $qty;
		}

		return (int) floor( (int) $qty / $units );
	}
}

/**
 * 1) Frontend stock text: swap the first number in WooCommerce's stock HTML
 * for the package count, keeping the original wording and translations.
 */
add_filter( 'woocommerce_get_stock_html', function ( $html, $product ) {
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return $html;
	}

	// Leave backorder messaging untouched.
	if ( $product->managing_stock() && $product->backorders_allowed() && $product->is_on_backorder( 1 ) ) {
		return $html;
	}

	$qty = wcsnip_sqpd_get_display_qty( $product );
	if ( $qty === null ) {
		return $html;
	}

	$new_html = preg_replace( '/\d+/', (string) $qty, $html, 1 );

	return is_string( $new_html ) && $new_html !== '' ? $new_html : $html;
}, 20, 2 );

/**
 * 2) Stock reduction: convert the ordered quantity (entered as packages)
 * back to units before WooCommerce reduces stock on the product.
 */
add_filter( 'woocommerce_order_item_quantity', function ( $qty, $order, $item ) {
	$qty = (int) $qty;
	if ( $qty <= 0 ) {
		return $qty;
	}

	$product = $item->get_product(); // Also resolves variations.
	if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->managing_stock() ) {
		return $qty;
	}

	$units = wcsnip_package_get_units( $product );
	if ( $units <= 1 ) {
		return $qty;
	}

	return $qty * $units;
}, 20, 3 );

/**
 * Units per package for stock purposes: 1 for products without managed
 * stock, excluded products and products not sold by package.
 */
if ( ! function_exists( 'wcsnip_sqpd_stock_units' ) ) {
	function wcsnip_sqpd_stock_units( $product ) {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->managing_stock() ) {
			return 1;
		}

		return max( 1, (int) wcsnip_package_get_units( $product ) );
	}
}

/**
 * 3) Saving an order in wp-admin (Update, status change, editing items) and
 * the REST API: WooCommerce compares the item quantity (packages) with the
 * item's `_reduced_stock` meta (units) and "corrects" the difference, which
 * puts (packages - 1) units back in stock with an "Adjusted stock" note.
 * For products sold by package, the adjustment is done here in units, and
 * WooCommerce's own one is skipped. Other products are left to WooCommerce.
 */
add_filter( 'woocommerce_prevent_adjust_line_item_product_stock', function ( $prevent, $item, $item_quantity ) {
	if ( $prevent || ! ( $item instanceof WC_Order_Item_Product ) ) {
		return $prevent;
	}

	$product = $item->get_product();
	$units   = wcsnip_sqpd_stock_units( $product );
	if ( $units <= 1 ) {
		return $prevent; // Standard WooCommerce handling.
	}

	$packages  = wc_stock_amount( $item_quantity >= 0 ? $item_quantity : $item->get_quantity() );
	$reduced   = wc_stock_amount( $item->get_meta( '_reduced_stock', true ) );
	$restocked = wc_stock_amount( $item->get_meta( '_restock_refunded_items', true ) ); // In units.

	// Units that should be taken from stock for this line; 0 = item removed.
	$target = ( 0 === $packages ) ? 0 : $packages * $units - $restocked;
	$diff   = $target - $reduced;

	if ( 0 === $diff ) {
		return true; // Stock already matches (e.g. switching to Completed).
	}

	$new_stock = wc_update_product_stock( $product, abs( $diff ), $diff < 0 ? 'increase' : 'decrease' );
	if ( is_wp_error( $new_stock ) || null === $new_stock || false === $new_stock ) {
		return true;
	}

	$item->update_meta_data( '_reduced_stock', $target );
	$item->save();

	$order = $item->get_order();
	if ( $order ) {
		if ( $target > 0 ) {
			// Mark the order as stock-reduced so cancelling it restores stock.
			$data_store = WC_Data_Store::load( 'order' );
			if ( ! $data_store->get_stock_reduced( $order->get_id() ) ) {
				$data_store->set_stock_reduced( $order->get_id(), true );
			}
		}

		$order->add_order_note(
			sprintf(
				/* translators: 1: units per package, 2: item name, 3: old stock, 4: new stock */
				'Adjusted stock (packages of %1$d): %2$s (%3$d&rarr;%4$d)',
				$units,
				$item->get_name(),
				(int) $new_stock + $diff,
				(int) $new_stock
			)
		);
	}

	return true;
}, 20, 3 );

/**
 * 4) Refunds with "Restock refunded items": WooCommerce would put the
 * refunded quantity (packages) back in stock as units. If the refund
 * contains a product sold by package, the restock for the whole refund is
 * done here instead — the same as wc_restock_refunded_items(), but in units.
 */
add_filter( 'woocommerce_can_restock_refunded_items', function ( $can, $order, $refunded_line_items ) {
	if ( ! $can || ! ( $order instanceof WC_Order ) || ! is_array( $refunded_line_items ) ) {
		return $can;
	}

	$has_packages = false;
	foreach ( $order->get_items() as $item_id => $item ) {
		if ( isset( $refunded_line_items[ $item_id ]['qty'] ) && wcsnip_sqpd_stock_units( $item->get_product() ) > 1 ) {
			$has_packages = true;
			break;
		}
	}
	if ( ! $has_packages ) {
		return $can; // Standard WooCommerce handling.
	}

	foreach ( $order->get_items() as $item_id => $item ) {
		if ( ! isset( $refunded_line_items[ $item_id ], $refunded_line_items[ $item_id ]['qty'] ) ) {
			continue;
		}

		$product   = $item->get_product();
		$reduced   = $item->get_meta( '_reduced_stock', true );
		$restocked = (int) $item->get_meta( '_restock_refunded_items', true );
		$qty       = wc_stock_amount( $refunded_line_items[ $item_id ]['qty'] );

		if ( ! $reduced || ! $qty || ! $product || ! $product->managing_stock() ) {
			continue;
		}

		$restock_units = $qty * wcsnip_sqpd_stock_units( $product );
		$old_stock     = $product->get_stock_quantity();
		$new_stock     = wc_update_product_stock( $product, $restock_units, 'increase' );

		$item->update_meta_data( '_reduced_stock', (int) $reduced - $restock_units );
		$item->update_meta_data( '_restock_refunded_items', $restocked + $restock_units );
		$item->save();

		$order->add_order_note(
			sprintf(
				/* translators: 1: item name, 2: units restocked, 3: old stock, 4: new stock */
				'Stock increased after refund: %1$s, %2$d units (%3$s&rarr;%4$s)',
				$item->get_name(),
				$restock_units,
				$old_stock,
				$new_stock
			)
		);

		do_action( 'woocommerce_restock_refunded_item', $product->get_id(), $old_stock, $new_stock, $order, $product );
	}

	return false; // Already restocked above — skip WooCommerce's own restock.
}, 20, 3 );
