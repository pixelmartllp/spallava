<?php
/**
 * SP CAPI - the server half of the Meta Pixel (Conversions API), 30 Dec 2026.
 *
 * Runs as the Code Snippets snippet "SP CAPI" (published by website/tools/push_seo.py;
 * edit here, not in wp-admin). The browser pixel is in sp-seo.php and webinar.js. A phone
 * that closes the page early, or a slow network, loses the browser's event; the server
 * sends the same one and Meta counts the pair once, because both carry one event id:
 *
 *   Lead      webinar registration       lead-<registration id>
 *   Lead      invite popup (/lead)       the "px" this file adds to the answer
 *   Purchase  WooCommerce order          sp-px-wc-<order id>    (UTR sent, or order confirmed)
 *   Purchase  webinar paid without Woo   webinar-<registration id>
 *
 * The privacy notice (page 171) says what goes to Meta: this server sends no name, number or email
 * (only the browser pixel may, hashed), nothing for anyone logged in, and tracking protection in the
 * browser limits it. So: only Meta's own cookies, the IP address, the browser and the sale;
 * and nothing at all when Meta's cookies are not there. Change the notice before this.
 *
 * The same forms, and the call-back / 1:1 requests, also go to piXelmart Leads (section CRM below),
 * where marking one Qualified or Lost tells this pixel.
 *
 * Token: wp-admin -> Settings -> Meta Conversions API (option sp_capi). No token, nothing sent.
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'sp_capi_who' ) ) {

/** What may be told about this visitor, or null when nothing may. */
function sp_capi_who() {
	if ( is_user_logged_in() || wp_validate_auth_cookie( '', 'logged_in' ) ) { // a REST call without a nonce looks logged out
		return null;
	}
	$who = array();
	foreach ( array( 'fbp' => '_fbp', 'fbc' => '_fbc' ) as $k => $c ) {
		$v = isset( $_COOKIE[ $c ] ) ? (string) wp_unslash( $_COOKIE[ $c ] ) : '';
		if ( preg_match( '/^fb\.\d\.\d+\.[A-Za-z0-9_.-]{1,400}$/', $v ) ) {
			$who[ $k ] = $v;
		}
	}
	if ( ! $who ) {
		return null;
	}
	$ip = class_exists( 'WC_Geolocation' ) ? WC_Geolocation::get_ip_address() : (string) ( $_SERVER['REMOTE_ADDR'] ?? '' );
	if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		$who['client_ip_address'] = $ip;
	}
	$who['client_user_agent'] = substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ), 0, 400 );
	return array_filter( $who );
}

/** Queue one event; it leaves in the background, never while somebody waits. */
function sp_capi_queue( $name, $id, $who, $path, $data ) {
	$conf = (array) get_option( 'sp_capi', array() );
	$once = 'sp_capi_' . md5( $id );
	if ( empty( $conf['token'] ) || ! $who || get_transient( $once ) ) {
		return false;
	}
	set_transient( $once, 1, 8 * DAY_IN_SECONDS );
	$event = array(
		'event_name'       => $name,
		'event_time'       => time(),
		'event_id'         => $id,
		'action_source'    => 'website',
		'event_source_url' => 'https://' . wp_parse_url( home_url(), PHP_URL_HOST ) . $path, // never the visitor's own URL: the checkout link carries her details
		'user_data'        => $who,
		'custom_data'      => $data + array( 'currency' => 'INR' ),
	);
	wp_schedule_single_event( time(), 'sp_capi_send', array( $event, 1 ) );
	return true;
}

/** Ask Meta. Returns array( ok, message, true when the token works but the event was refused ). */
function sp_capi_post( $token, $events ) {
	$pixel = defined( 'SP_META_PIXEL' ) ? SP_META_PIXEL : '855731983067648';
	$res   = wp_remote_post( 'https://graph.facebook.com/v23.0/' . $pixel . '/events', array(
		'timeout' => 20,
		'body'    => array( 'access_token' => $token, 'data' => wp_json_encode( $events ) ),
	) );
	if ( is_wp_error( $res ) ) {
		return array( false, $res->get_error_message(), false );
	}
	$j = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( ! empty( $j['events_received'] ) ) {
		return array( true, '', false );
	}
	$e = isset( $j['error'] ) ? $j['error'] : array();
	return array( false, substr( (string) ( $e['error_user_msg'] ?? $e['message'] ?? 'Meta gave no answer.' ), 0, 300 ), 100 === (int) ( $e['code'] ?? 0 ) && 33 !== (int) ( $e['error_subcode'] ?? 0 ) && ! empty( $e['error_user_msg'] ) );
}

function sp_capi_note( $set ) {
	wp_cache_delete( 'sp_capi', 'options' );
	update_option( 'sp_capi', array_merge( (array) get_option( 'sp_capi', array() ), $set ), false );
}
}

add_action( 'sp_capi_send', function ( $event, $try = 1 ) {
	$conf = (array) get_option( 'sp_capi', array() );
	if ( empty( $conf['token'] ) || $event['event_time'] < time() - 7 * DAY_IN_SECONDS + HOUR_IN_SECONDS ) {
		return;
	}
	list( $ok, $why ) = sp_capi_post( $conf['token'], array( $event ) );
	if ( $ok ) {
		sp_capi_note( array( 'last' => $event['event_name'] . ' ' . $event['event_id'], 'at' => time(), 'sent' => (int) ( $conf['sent'] ?? 0 ) + 1, 'err' => '' ) );
		return;
	}
	sp_capi_note( array( 'err' => $why, 'err_at' => time() ) );
	if ( $try < 6 ) {
		wp_schedule_single_event( time() + $try * HOUR_IN_SECONDS, 'sp_capi_send', array( $event, $try + 1 ) );
	}
}, 10, 2 );

/* ---- the forms: only an answer that really saved something counts ---- */
add_filter( 'rest_request_after_callbacks', function ( $res, $handler, $req ) {
	if ( ! is_array( $res ) || empty( $res['ok'] ) || $req->get_param( 'dry' ) ) {
		return $res;
	}
	$route = $req->get_route();
	if ( '/sp/v1/lead' === $route ) {
		$res['px'] = 'lead-' . wp_generate_uuid4();
		sp_capi_queue( 'Lead', $res['px'], sp_capi_who(), '/', array( 'content_name' => 'Webinar invite (popup)' ) );
	} elseif ( '/sp/v1/webinar/register' === $route && empty( $res['again'] ) && ! empty( $res['id'] ) ) {
		sp_capi_queue( 'Lead', 'lead-' . $res['id'], sp_capi_who(), '/webinar/', array( 'content_name' => sp_g_webinar()['title'], 'value' => (float) $res['fee'] ) );
	} elseif ( ( '/sp/v1/webinar/paid' === $route && 'payment_sent' === ( $res['status'] ?? '' ) )
		|| ( '/sp/v1/webinar/phonepe/check' === $route && 'paid' === ( $res['status'] ?? '' ) ) ) {
		$id = strtoupper( sanitize_text_field( (string) $req->get_param( 'id' ) ) );
		foreach ( (array) get_option( 'sp_g_webinar_regs', array() ) as $r ) {
			if ( $r['id'] === $id && $r['fee'] > 0 ) {
				sp_capi_queue( 'Purchase', 'webinar-' . $id, sp_capi_who(), '/webinar/', array( 'content_name' => sp_g_webinar()['title'],
					'value' => (float) $r['fee'], 'content_type' => 'product', 'content_ids' => array( 'webinar' ), 'num_items' => 1 ) );
				break;
			}
		}
	}
	return $res;
}, 10, 3 );

/* ---- CRM: every new enquiry goes to Shashi's Leads in piXelmart, in the background ----
   Address in option sp_capi 'crm' (it holds her key: never printed). Name, number, email, city and
   which form - never her answers, age, concern or message. 'answered': this site writes to the
   person itself, so piXelmart sends no reply of its own. */
add_filter( 'rest_request_after_callbacks', function ( $res, $handler, $req ) {
	$conf  = (array) get_option( 'sp_capi', array() );
	$route = $req->get_route();
	if ( empty( $conf['crm'] ) || ! is_array( $res ) || empty( $res['ok'] ) || empty( $res['id'] ) || ! empty( $res['again'] ) || $req->get_param( 'dry' ) ) {
		return $res;
	}
	$from = array( '/sp/v1/webinar/register' => 'sp_g_webinar_regs', '/sp/v1/lead' => 'sp_g_visitors', '/sp/v1/contact' => 'sp_g_leads' );
	foreach ( isset( $from[ $route ] ) ? (array) get_option( $from[ $route ], array() ) : array() as $r ) {
		if ( $r['id'] !== $res['id'] ) {
			continue;
		}
		$what = '/sp/v1/lead' === $route ? 'Asked for the webinar invite'
			: ( '/sp/v1/contact' === $route ? ( 'book' === $r['kind'] ? '1:1 session request' . ( $r['date'] ? ' for ' . $r['date'] : '' ) : 'Call-back request' )
			: 'Webinar registration: ' . $r['webinar'] );
		$who  = sp_capi_who();
		wp_schedule_single_event( time(), 'sp_capi_crm', array( array(
			'name' => isset( $r['name'] ) ? $r['name'] : trim( $r['first'] . ' ' . $r['last'] ), 'phone' => $r['phone'], 'email' => $r['email'],
			'city' => isset( $r['city'] ) ? $r['city'] : '', 'message' => $what . ' (' . $r['id'] . ')', 'answered' => 1,
			'fbp'  => isset( $who['fbp'] ) ? $who['fbp'] : '', 'fbc' => isset( $who['fbc'] ) ? $who['fbc'] : '',
		), 1 ) );
		break;
	}
	return $res;
}, 20, 3 );
add_action( 'sp_capi_crm', function ( $lead, $try = 1 ) {
	$conf = (array) get_option( 'sp_capi', array() );
	if ( empty( $conf['crm'] ) ) {
		return;
	}
	$res = wp_remote_post( $conf['crm'], array( 'timeout' => 20, 'redirection' => 0, 'headers' => array( 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( $lead ) ) );
	$j   = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
	if ( empty( $j['ok'] ) && $try < 6 ) {
		wp_schedule_single_event( time() + $try * HOUR_IN_SECONDS, 'sp_capi_crm', array( $lead, $try + 1 ) );
	}
}, 10, 2 );

/* ---- WooCommerce: kept on the order at checkout, told once the UTR is in or the order is confirmed ---- */
add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	$who = sp_capi_who();
	if ( $who ) {
		$order->update_meta_data( '_sp_capi_who', $who );
	}
}, 20 );

$sp_capi_paid = function ( $order_id ) {
	$o   = wc_get_order( $order_id );
	$who = $o ? $o->get_meta( '_sp_capi_who' ) : null;
	if ( ! is_array( $who ) || $o->get_meta( '_sp_capi_sent' ) || (float) $o->get_total() <= 0 ) {
		return;
	}
	$items = $o->get_items();
	$first = $items ? reset( $items ) : null;
	$kind  = (string) $o->get_meta( '_sp_kind' );
	if ( sp_capi_queue( 'Purchase', 'sp-px-wc-' . $o->get_id(), $who, '/checkout/', array( 'content_name' => $first ? $first->get_name() : '',
		'value' => (float) $o->get_total(), 'content_type' => 'product', 'content_ids' => array( $kind ? $kind : 'order' ), 'num_items' => 1 ) ) ) {
		$o->update_meta_data( '_sp_capi_sent', time() );
		$o->delete_meta_data( '_sp_capi_who' );
		$o->save();
	}
};
foreach ( array( 'upiwc_after_payment_verify', 'woocommerce_order_status_on-hold', 'woocommerce_order_status_processing', 'woocommerce_order_status_completed' ) as $sp_capi_hook ) {
	add_action( $sp_capi_hook, $sp_capi_paid, 30, 1 );
}

/* ---- Settings -> Meta Conversions API: the token, never shown again ---- */
add_action( 'admin_menu', function () {
	add_options_page( 'Meta Conversions API', 'Meta Conversions API', 'manage_options', 'sp-capi', function () {
		$say = '';
		if ( isset( $_POST['sp_capi_token'] ) && check_admin_referer( 'sp_capi' ) ) {
			$t = preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['sp_capi_token'] ) );
			if ( ! empty( $_POST['sp_capi_off'] ) ) {
				sp_capi_note( array( 'token' => '' ) );
				$say = 'Switched off. The token is removed.';
			} elseif ( $t ) {
				// an event over a year old is never recorded: a good token is told it is too old,
				// a wrong one, or one for another pixel, is refused before that
				list( , $why, $works ) = sp_capi_post( $t, array( array( 'event_name' => 'SetupCheck', 'event_time' => time() - 400 * DAY_IN_SECONDS,
					'action_source' => 'website', 'event_source_url' => home_url( '/' ), 'user_data' => array( 'client_user_agent' => 'setup', 'fbp' => 'fb.1.1.1' ) ) ) );
				if ( $works ) {
					sp_capi_note( array( 'token' => $t, 'err' => '' ) );
					$say = 'Saved. Meta accepted the token for this pixel.';
				} else {
					$say = 'Not saved. Meta said: ' . $why;
				}
			}
		}
		$c = (array) get_option( 'sp_capi', array() );
		echo '<div class="wrap"><h1>Meta Conversions API</h1>' . ( $say ? '<div class="notice notice-info"><p>' . esc_html( $say ) . '</p></div>' : '' );
		echo '<p>Status: <strong>' . ( empty( $c['token'] ) ? 'Off - no token yet' : 'On' ) . '</strong>. Events sent: ' . (int) ( $c['sent'] ?? 0 );
		echo empty( $c['at'] ) ? '' : '. Last: ' . esc_html( $c['last'] . ', ' . wp_date( 'j M Y, g:i a', $c['at'] ) );
		echo empty( $c['err'] ) ? '' : '<br>Last refusal: ' . esc_html( $c['err'] );
		echo '</p><form method="post">';
		wp_nonce_field( 'sp_capi' );
		echo '<p><label>Access token<br><input type="password" name="sp_capi_token" class="large-text" autocomplete="off"></label></p>'
			. '<p class="description">Meta Events Manager &rarr; Shashi Pallava &rarr; Settings &rarr; Conversions API &rarr; Generate access token.</p>'
			. '<p><label><input type="checkbox" name="sp_capi_off" value="1"> Switch off and remove the token</label></p>';
		submit_button( 'Save' );
		echo '</form></div>';
	} );
} );
