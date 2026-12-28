<?php
/**
 * SP Woo bridge (29 Dec 2026)
 *
 * The owner moved every payment to WooCommerce with the plugin "UPI QR Code Payment Gateway for
 * WooCommerce" (gateway id wc-upi). The site's own pages still collect what they need (webinar
 * registration, the 1:1 slot), then send the buyer here:
 *
 *   /?sp_buy=<sku>[&ref=<id>&k=<webinar key>&n=<name>&e=<email>&p=<phone>&cc=<code>&slot=<text>]
 *
 * which empties the cart, puts that one product in it with the reference, and opens the checkout.
 * The UPI plugin shows the QR and takes the 12-digit UTR; the order goes On hold.
 *
 * Webinar seats are tied back to the registration:
 *   - UTR sent (order on hold)          -> registration "payment_sent", with the UTR
 *   - Shashi marks the order Processing or Completed -> registration "paid": the confirmation,
 *     Zoom link and reminders go out exactly as when she marks it paid in the Admin portal.
 * The 1:1 booking and memberships keep their reference on the order; Shashi confirms them as before.
 *
 * Meta pixel (spPx from the SP SEO snippet): InitiateCheckout on the checkout, Purchase on the
 * thank-you page once the UTR is in (eventID wc-<order>, once per order).
 */

defined( 'ABSPATH' ) || exit;

defined( 'SP_WOO_SKUS' ) || define( 'SP_WOO_SKUS', array( 'webinar-seat', 'one-to-one', 'unlocking-power', 'revive-rise-relive' ) );

/** ---- 1. the buy link: one product in the cart, then the checkout ---- */
add_action( 'template_redirect', function () {
	if ( empty( $_GET['sp_buy'] ) || ! function_exists( 'WC' ) ) {
		return;
	}
	$g   = wp_unslash( $_GET );
	$sku = sanitize_key( $g['sp_buy'] );
	$pid = in_array( $sku, SP_WOO_SKUS, true ) ? wc_get_product_id_by_sku( $sku ) : 0;
	if ( ! $pid ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	$ref  = isset( $g['ref'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', (string) $g['ref'] ) ) : '';
	$data = array( 'sp_kind' => $sku, 'sp_ref' => substr( $ref, 0, 40 ) );
	if ( ! empty( $g['slot'] ) ) {
		$data['sp_slot'] = substr( sanitize_text_field( (string) $g['slot'] ), 0, 120 );
	}
	$back = home_url( '/' );
	if ( 'webinar-seat' === $sku ) {
		$back = home_url( '/webinar/#register' );
		$r    = function_exists( 'sp_g_pp_reg' ) ? sp_g_pp_reg( $ref, isset( $g['k'] ) ? (string) $g['k'] : '' ) : null;
		if ( ! is_array( $r ) ) {
			wp_safe_redirect( $back ); // no registration, or not hers: register first
			exit;
		}
		if ( 'paid' === $r['status'] ) {
			wp_safe_redirect( home_url( '/webinar/my/' ) );
			exit;
		}
		$data['sp_fee'] = (int) $r['fee'];
		if ( empty( $g['n'] ) ) {
			$g['n'] = trim( $r['first'] . ' ' . $r['last'] );
		}
	}
	WC()->session || WC()->initialize_session();
	WC()->session->set_customer_session_cookie( true );
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $pid, 1, 0, array(), $data );
	$name = isset( $g['n'] ) ? sanitize_text_field( (string) $g['n'] ) : '';
	$parts = preg_split( '/\s+/', $name, 2 );
	WC()->session->set( 'sp_prefill', array(
		'billing_first_name' => isset( $parts[0] ) ? $parts[0] : '',
		'billing_last_name'  => isset( $parts[1] ) ? $parts[1] : '',
		'billing_email'      => isset( $g['e'] ) ? sanitize_email( (string) $g['e'] ) : '',
		'billing_phone'      => isset( $g['p'] ) ? preg_replace( '/[^0-9+ ]/', '', ( ! empty( $g['cc'] ) && '91' !== $g['cc'] ? '+' . preg_replace( '/\D/', '', $g['cc'] ) . ' ' : '' ) . $g['p'] ) : '',
	) );
	WC()->session->set( 'sp_back', $back );
	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}, 1 );

/* the webinar fee comes from the registration (it can change between webinars) */
add_action( 'woocommerce_before_calculate_totals', function ( $cart ) {
	foreach ( $cart->get_cart() as $item ) {
		if ( ! empty( $item['sp_fee'] ) ) {
			$item['data']->set_price( (int) $item['sp_fee'] );
		}
	}
} );

/* keep the reference in the session copy of the cart */
add_filter( 'woocommerce_get_cart_item_from_session', function ( $item, $values ) {
	foreach ( array( 'sp_kind', 'sp_ref', 'sp_fee', 'sp_slot' ) as $k ) {
		if ( isset( $values[ $k ] ) ) {
			$item[ $k ] = $values[ $k ];
		}
	}
	return $item;
}, 10, 2 );

/* what she already typed on our page */
add_filter( 'woocommerce_checkout_get_value', function ( $value, $input ) {
	if ( '' !== (string) $value || ! function_exists( 'WC' ) || ! WC()->session ) {
		return $value;
	}
	$p = (array) WC()->session->get( 'sp_prefill', array() );
	return isset( $p[ $input ] ) && '' !== $p[ $input ] ? $p[ $input ] : $value;
}, 10, 2 );

/** ---- 2. a short checkout: name, email, WhatsApp. Nothing is shipped. ---- */
add_filter( 'woocommerce_billing_fields', function ( $f ) {
	foreach ( array( 'billing_company', 'billing_address_1', 'billing_address_2', 'billing_city', 'billing_postcode', 'billing_state', 'billing_country' ) as $k ) {
		unset( $f[ $k ] );
	}
	if ( isset( $f['billing_phone'] ) ) {
		$f['billing_phone']['label']    = 'WhatsApp number';
		$f['billing_phone']['required'] = true;
	}
	return $f;
}, 99 );
add_filter( 'woocommerce_enable_order_notes_field', '__return_false' );
add_filter( 'woocommerce_cart_needs_shipping_address', '__return_false' );
add_filter( 'woocommerce_checkout_registration_enabled', '__return_false' );

/* the cart page is never needed: straight to the checkout, or back where she came from */
add_action( 'template_redirect', function () {
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		wp_safe_redirect( WC()->cart && ! WC()->cart->is_empty() ? wc_get_checkout_url() : home_url( '/' ) );
		exit;
	}
	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product() || is_product_category() ) ) {
		wp_safe_redirect( home_url( '/programme/' ) );
		exit;
	}
	if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url() && WC()->cart && WC()->cart->is_empty() ) {
		wp_safe_redirect( home_url( '/programme/' ) );
		exit;
	}
}, 20 );

/* the booking slot under the product name on the checkout and in the order */
add_filter( 'woocommerce_get_item_data', function ( $out, $item ) {
	if ( ! empty( $item['sp_slot'] ) ) {
		$out[] = array( 'key' => 'Slot', 'value' => esc_html( $item['sp_slot'] ) );
	}
	if ( ! empty( $item['sp_ref'] ) ) {
		$out[] = array( 'key' => 'Reference', 'value' => esc_html( $item['sp_ref'] ) );
	}
	return $out;
}, 10, 2 );
add_action( 'woocommerce_checkout_create_order_line_item', function ( $line, $key, $values, $order ) {
	if ( ! empty( $values['sp_ref'] ) ) {
		$line->add_meta_data( 'Reference', $values['sp_ref'], true );
		$order->update_meta_data( '_sp_ref', $values['sp_ref'] );
	}
	if ( ! empty( $values['sp_slot'] ) ) {
		$line->add_meta_data( 'Slot', $values['sp_slot'], true );
	}
	if ( ! empty( $values['sp_kind'] ) ) {
		$order->update_meta_data( '_sp_kind', $values['sp_kind'] );
	}
}, 10, 4 );

/** ---- 3. webinar registration follows the order ---- */
if ( ! function_exists( 'sp_woo_webinar_set' ) ) {
function sp_woo_webinar_set( $order, $paid ) {
	if ( 'webinar-seat' !== $order->get_meta( '_sp_kind' ) || ! function_exists( 'sp_g_webinar_send' ) ) {
		return;
	}
	$id  = (string) $order->get_meta( '_sp_ref' );
	$utr = (string) $order->get_transaction_id();
	wp_cache_delete( 'sp_g_webinar_regs', 'options' );
	$all = get_option( 'sp_g_webinar_regs', array() );
	foreach ( $all as &$r ) {
		if ( $r['id'] !== $id || 'paid' === $r['status'] ) {
			continue;
		}
		if ( $utr ) {
			$r['utr'] = substr( preg_replace( '/[^A-Za-z0-9]/', '', $utr ), 0, 30 );
		}
		$r['via'] = 'woocommerce #' . $order->get_id();
		if ( ! $paid ) {
			$r['status']  = 'payment_sent';
			$r['paid_at'] = time();
			update_option( 'sp_g_webinar_regs', $all, false );
			$order->add_order_note( 'Webinar registration ' . $id . ' is now "payment being checked".' );
			break;
		}
		$r['status'] = 'paid';
		$r['closed'] = time();
		update_option( 'sp_g_webinar_regs', $all, false );
		sp_g_webinar_send( 'confirmed', $r, sp_g_webinar() );
		sp_g_webinar_mark( array( $r['id'] => array( 'sent' => $r['sent'], 'tok' => $r['tok'] ) ) );
		sp_g_webinar_tick();
		$order->add_order_note( 'Webinar seat ' . $id . ' confirmed: the confirmation and Zoom link went out on email and WhatsApp.' );
		break;
	}
	unset( $r );
}
}
add_action( 'upiwc_after_payment_verify', function ( $order_id, $order ) {
	sp_woo_webinar_set( $order, false );
}, 10, 2 );
add_action( 'woocommerce_order_status_processing', function ( $order_id ) {
	sp_woo_webinar_set( wc_get_order( $order_id ), true );
} );
add_action( 'woocommerce_order_status_completed', function ( $order_id ) {
	sp_woo_webinar_set( wc_get_order( $order_id ), true );
} );

/** ---- 4. thank-you page: what happens next, and the Purchase event ---- */
add_action( 'woocommerce_thankyou', function ( $order_id ) {
	$o = wc_get_order( $order_id );
	if ( ! $o ) {
		return;
	}
	$kind = (string) $o->get_meta( '_sp_kind' );
	$next = array(
		'webinar-seat'       => 'Shashi checks your payment and confirms your seat. Your Zoom link then comes on WhatsApp and by email. <a href="/webinar/my/">See your registration</a>.',
		'one-to-one'         => 'Shashi checks your payment, then confirms your slot and sends the Zoom link on WhatsApp.',
		'unlocking-power'    => 'Shashi checks your payment, then confirms your membership on WhatsApp. <a href="https://members.shashipallava.com/">Member Portal</a>.',
		'revive-rise-relive' => 'Shashi checks your payment, then adds you and confirms on WhatsApp.',
	);
	if ( isset( $next[ $kind ] ) ) {
		echo '<p class="sp-woo-next" style="margin:18px 0;padding:16px 18px;border-radius:14px;border:1px solid rgba(201,150,42,.45)">' . wp_kses_post( $next[ $kind ] ) . '</p>';
	}
	if ( 'yes' === $o->get_meta( '_upiwc_order_paid' ) || $o->has_status( array( 'on-hold', 'processing', 'completed' ) ) ) {
		$items = $o->get_items();
		$first = $items ? reset( $items ) : null;
		$d     = array( 'name' => $first ? $first->get_name() : '', 'value' => (float) $o->get_total(), 'sku' => $kind ? $kind : 'order' );
		echo '<script>window.spPx&&spPx("Purchase",' . wp_json_encode( $d ) . ',"wc-' . (int) $order_id . '");</script>';
	}
} );

/* InitiateCheckout once the checkout opens */
add_action( 'woocommerce_after_checkout_form', function () {
	if ( ! WC()->cart || WC()->cart->is_empty() ) {
		return;
	}
	$items = WC()->cart->get_cart();
	$it    = reset( $items );
	$d     = array( 'name' => $it['data']->get_name(), 'value' => (float) WC()->cart->get_total( 'edit' ), 'sku' => $it['data']->get_sku() );
	echo '<script>window.spPx&&spPx("InitiateCheckout",' . wp_json_encode( $d ) . ');</script>';
} );

/* a calm look in both themes: the checkout sits on the site's own colours */
add_action( 'wp_head', function () {
	if ( ! function_exists( 'is_woocommerce' ) || ! ( is_checkout() || is_account_page() ) ) {
		return;
	}
	echo '<style id="sp-woo">.woocommerce form .form-row input.input-text,.woocommerce form .form-row textarea{padding:12px 14px;border-radius:12px;border:1px solid rgba(201,150,42,.45);background:transparent;color:inherit}'
		. '.woocommerce #payment,.woocommerce-checkout #payment{background:transparent!important;border:1px solid rgba(201,150,42,.35);border-radius:16px}'
		. '.woocommerce #payment div.payment_box{background:rgba(201,150,42,.12)!important;color:inherit}.woocommerce #payment div.payment_box::before{display:none}'
		. '.woocommerce #place_order,.woocommerce .button.alt{background:linear-gradient(115deg,#D99B43,#F9D278 48%,#E8AD4F)!important;color:#2E0A28!important;border-radius:999px!important;font-weight:800!important;padding:16px 26px!important;border:0!important}'
		. '.woocommerce table.shop_table{border-radius:16px}.woocommerce-checkout h3{margin-top:8px}'
		. 'html:not(.lt) body.woocommerce-page,html:not(.lt) body.woocommerce-page :is(h1,h2,h3,h4,p,li,label,th,td,span,strong,dt,dd,address,legend,.wp-block-site-title a,.wc-block-mini-cart__button){color:#FFF8EE!important}'
		. 'html:not(.lt) body.woocommerce-page a{color:#F4C56C}html:not(.lt) body.woocommerce-page .required{color:#FF9A8F!important}'
		. 'html:not(.lt) .woocommerce form .form-row input.input-text{border-color:rgba(242,196,107,.45);color:#FFF8EE}'
		. 'html:not(.lt) .woocommerce table.shop_table,html:not(.lt) .woocommerce table.shop_table td,html:not(.lt) .woocommerce table.shop_table th{border-color:rgba(242,196,107,.24)!important}'
		. 'html:not(.lt) .woocommerce #payment div.payment_box{background:rgba(242,196,107,.12)!important}html:not(.lt) .woocommerce #place_order{color:#2E0A28!important}</style>';
}, 99 );
