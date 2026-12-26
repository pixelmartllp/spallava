<?php
// Offline tests of the PhonePe webinar payment in sp-game.php. PhonePe is answered here;
// nothing leaves this machine. Run: php website/game/test_phonepe.php   (expects ALL PASS)
$GLOBALS['pp_calls'] = array();
$GLOBALS['pp_state'] = 'PENDING';
$GLOBALS['pp_amount'] = 49900;
function wp_remote_post( $u, $a ) {
	if ( false !== strpos( $u, 'oauth/token' ) ) {
		$GLOBALS['pp_calls'][] = array( 'token', $u, $a['body'] );
		return ! empty( $GLOBALS['pp_badkey'] ) ? array( 'code' => 400, 'body' => '{"code":"BAD"}' )
			: array( 'code' => 200, 'body' => json_encode( array( 'access_token' => 'TOK', 'expires_at' => time() + 3600, 'token_type' => 'O-Bearer' ) ) );
	}
	$GLOBALS['wa'][] = array( $u, $a );
	$b = json_decode( $a['body'], true );
	return array( 'code' => 200, 'body' => json_encode( array( 'ok' => true, 'rows' => array_map( function () { return array( 'ok' => true ); }, isset( $b['rows'] ) ? $b['rows'] : array() ) ) ) );
}
function wp_remote_request( $u, $a ) {
	$GLOBALS['pp_calls'][] = array( $a['method'], $u, isset( $a['body'] ) ? json_decode( $a['body'], true ) : null, $a['headers'] );
	if ( false !== strpos( $u, '/pay' ) ) {
		return array( 'code' => 200, 'body' => json_encode( array( 'orderId' => 'OMO1', 'state' => 'PENDING', 'redirectUrl' => ! empty( $GLOBALS['pp_evil'] ) ? 'https://evil.example/x' : 'https://mercury-t2.phonepe.com/transact/pg?token=abc' ) ) );
	}
	if ( false !== strpos( $u, '/status' ) ) {
		return array( 'code' => 200, 'body' => json_encode( array( 'orderId' => 'OMO1', 'state' => $GLOBALS['pp_state'], 'amount' => $GLOBALS['pp_amount'],
			'paymentDetails' => array( array( 'transactionId' => 'TX123', 'paymentMode' => 'UPI_QR', 'state' => $GLOBALS['pp_state'] ) ) ) ) );
	}
	return array( 'code' => 404, 'body' => '{}' );
}
function wp_remote_retrieve_body( $r ) { return $r['body']; }
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_cache_delete() {}
function delete_option( $k ) { unset( $GLOBALS['opts'][ $k ] ); }
function add_option( $k, $v ) { if ( isset( $GLOBALS['opts'][ $k ] ) ) { return false; } $GLOBALS['opts'][ $k ] = $v; return true; }
function rest_url( $p ) { return 'https://shashipallava.com/wp-json/' . $p; }
class WP_REST_Response { public $data; public $status; function __construct( $d, $s ) { $this->data = $d; $this->status = $s; } }

// the stubs of test_backend.php, without its tests
$src = file_get_contents( __DIR__ . '/test_backend.php' );
$src = substr( $src, 0, strpos( $src, '$code = file_get_contents' ) );
eval( '?>' . $src );
eval( '?>' . file_get_contents( __DIR__ . '/sp-game.php' ) );

class PReq extends Req { public $h; public $body; public $m;
	function __construct( $p, $h = array(), $body = '', $m = 'POST' ) { parent::__construct( $p ); $this->h = $h; $this->body = $body; $this->m = $m; }
	function get_header( $k ) { return isset( $this->h[ $k ] ) ? $this->h[ $k ] : ''; } function get_body() { return $this->body; } function get_method() { return $this->m; } }
function call( $r, $p = array(), $h = array(), $body = '', $m = 'POST' ) { return $GLOBALS['routes'][ $r ]( new PReq( $p, $h, $body, $m ) ); }
function ok( $label, $cond ) { echo ( $cond ? 'PASS ' : 'FAIL ' ) . $label . "\n"; if ( ! $cond ) { $GLOBALS['fail'] = 1; } }
function reg( $id ) { foreach ( $GLOBALS['opts']['sp_g_webinar_regs'] as $r ) { if ( $r['id'] === $id ) { return $r; } } return null; }

$GLOBALS['page'] = (object) array( 'post_status' => 'publish', 'post_content' => '<p>Title: Did WE Become Just YOU?</p><p>Date: Saturday, 9 January 2027</p><p>Time: 8:00 PM IST</p><p>Duration: 2 hours</p><p>Fee: 499</p>' );
$wr = array( 'name' => 'Asha Rani', 'cc' => '91', 'phone' => '9814012345', 'consent' => 1, 'email' => 'asha@example.com', 'age' => '31-35' );
$r  = call( '/webinar/register', $wr );
ok( 'a paid webinar: the registration waits for payment', 'unpaid' === $r['status'] && 499 === $r['fee'] );

$x = call( '/webinar/phonepe', array( 'id' => $r['id'], 'key' => $r['key'] ) );
ok( 'no keys yet: PhonePe is refused with a pointer to the QR', $x instanceof WP_Error && false !== strpos( $x->get_error_message(), 'UPI QR' ) && array() === $GLOBALS['pp_calls'] );
ok( '... and /webinar says phonepe is off', false === call( '/webinar' )['phonepe'] );

$GLOBALS['pp_badkey'] = 1;
$a = call( '/admin/phonepe', array( 'client_id' => 'CID', 'client_secret' => 'SEC', 'client_version' => '1', 'env' => 'uat' ) );
ok( 'wrong keys: saved, but the admin is told PhonePe refused them', false === $a['ok'] && false !== strpos( $a['error'], 'did not accept' ) );
unset( $GLOBALS['pp_badkey'] );
$a = call( '/admin/phonepe', array( 'client_id' => 'CID', 'client_secret' => '', 'client_version' => '1', 'env' => 'uat', 'wh_user' => 'hook', 'wh_pass' => 'pw' ) );
ok( 'keys saved; an empty secret keeps the saved one; the secret never comes back', $a['ok'] && $a['ready'] && $a['has_secret'] && ! isset( $a['client_secret'] ) && false === strpos( json_encode( $a ), 'SEC' ) && ! isset( $a['wh_pass'] ) );
$t = end( $GLOBALS['pp_calls'] );
ok( '... sandbox token URL with the form fields PhonePe asks for', false !== strpos( $t[1], 'api-preprod.phonepe.com/apis/pg-sandbox/v1/oauth/token' ) && 'client_credentials' === $t[2]['grant_type'] && 'SEC' === $t[2]['client_secret'] );
ok( '/webinar says phonepe is on', true === call( '/webinar' )['phonepe'] );

ok( 'a wrong key cannot start a payment', call( '/webinar/phonepe', array( 'id' => $r['id'], 'key' => 'nope' ) ) instanceof WP_Error );
$GLOBALS['pp_evil'] = 1;
ok( 'a payment page outside phonepe.com is not followed', call( '/webinar/phonepe', array( 'id' => $r['id'], 'key' => $r['key'] ) ) instanceof WP_Error );
unset( $GLOBALS['pp_evil'] );
$x   = call( '/webinar/phonepe', array( 'id' => $r['id'], 'key' => $r['key'] ) );
$pay = end( $GLOBALS['pp_calls'] );
ok( 'start: PhonePe page URL comes back', true === $x['ok'] && 0 === strpos( $x['url'], 'https://mercury-t2.phonepe.com/' ) );
ok( '... 49900 paise, PG_CHECKOUT, redirect back to /webinar/?pp=id, O-Bearer token', 49900 === $pay[2]['amount'] && 'PG_CHECKOUT' === $pay[2]['paymentFlow']['type']
	&& 'https://shashipallava.com/webinar/?pp=' . $r['id'] . '#register' === $pay[2]['paymentFlow']['merchantUrls']['redirectUrl'] && 'O-Bearer TOK' === $pay[3]['Authorization'] );
ok( '... order id is allowed by PhonePe and stored', 1 === preg_match( '/^[A-Za-z0-9_-]{1,63}$/', $pay[2]['merchantOrderId'] ) && reg( $r['id'] )['pp'] === $pay[2]['merchantOrderId'] );
$order = $pay[2]['merchantOrderId'];

$GLOBALS['mails'] = array();
$c = call( '/webinar/phonepe/check', array( 'id' => $r['id'], 'key' => $r['key'] ) );
ok( 'came back but PhonePe says PENDING: still unpaid, nothing sent', 'pending' === $c['status'] && 'unpaid' === reg( $r['id'] )['status'] && array() === $GLOBALS['mails'] );
$GLOBALS['pp_state'] = 'COMPLETED'; $GLOBALS['pp_amount'] = 100;
$c = call( '/webinar/phonepe/check', array( 'id' => $r['id'], 'key' => $r['key'] ) );
ok( 'COMPLETED for less than the fee: not paid', 'pending' === $c['status'] && 'unpaid' === reg( $r['id'] )['status'] );
$GLOBALS['pp_amount'] = 49900;

ok( 'a webhook with the wrong password changes nothing', 401 === call( '/phonepe/webhook', array(), array( 'authorization' => hash( 'sha256', 'hook:wrong' ) ), json_encode( array( 'payload' => array( 'merchantOrderId' => $order ) ) ) )->status
	&& 'unpaid' === reg( $r['id'] )['status'] );
$n = count( $GLOBALS['pp_calls'] );
$h = call( '/phonepe/webhook', array(), array( 'authorization' => hash( 'sha256', 'hook:pw' ) ), json_encode( array( 'event' => 'checkout.order.completed', 'payload' => array( 'merchantOrderId' => $order, 'state' => 'COMPLETED' ) ) ) );
$p = reg( $r['id'] );
ok( 'the webhook is checked against the status API, then she is paid', true === $h['ok'] && false !== strpos( $GLOBALS['pp_calls'][ $n ][1], '/order/' . $order . '/status' ) && 'paid' === $p['status'] && 'TX123' === $p['utr'] && 'phonepe upi_qr' === $p['via'] );
$conf = array_filter( $GLOBALS['mails'], function ( $m ) { return 'asha@example.com' === $m[0]; } );
ok( '... she gets the confirmation, Shashi is told nothing needs doing', 1 === count( $conf ) && 1 === count( array_filter( $GLOBALS['mails'], function ( $m ) { return false !== strpos( $m[1], 'paid online' ); } ) ) );
$before = count( $GLOBALS['mails'] );
$c = call( '/webinar/phonepe/check', array( 'id' => $r['id'], 'key' => $r['key'] ) );
call( '/phonepe/webhook', array(), array( 'authorization' => hash( 'sha256', 'hook:pw' ) ), json_encode( array( 'payload' => array( 'merchantOrderId' => $order ) ) ) );
ok( 'the redirect and a repeated webhook after that: paid, no second confirmation', 'paid' === $c['status'] && $before === count( $GLOBALS['mails'] ) );
ok( 'starting again once paid just says paid', 'paid' === call( '/webinar/phonepe', array( 'id' => $r['id'], 'key' => $r['key'] ) )['status'] );

// the buyer who never comes back: the five-minute sweep finds it
$GLOBALS['pp_state'] = 'PENDING';
$r2 = call( '/webinar/register', array( 'name' => 'Neha', 'phone' => '9814099999', 'email' => 'neha@example.com' ) + $wr );
call( '/webinar/phonepe', array( 'id' => $r2['id'], 'key' => $r2['key'] ) );
sp_g_pp_sweep();
ok( 'sweep while pending: still unpaid', 'unpaid' === reg( $r2['id'] )['status'] );
$GLOBALS['pp_state'] = 'FAILED';
$c = call( '/webinar/phonepe/check', array( 'id' => $r2['id'], 'key' => $r2['key'] ) );
ok( 'FAILED: told so, still unpaid (she can try again or use the QR)', 'failed' === $c['status'] && 'unpaid' === reg( $r2['id'] )['status'] );
$n = count( $GLOBALS['pp_calls'] ); sp_g_pp_sweep();
ok( '... and the sweep stops asking about a failed order', $n === count( $GLOBALS['pp_calls'] ) );
$GLOBALS['pp_state'] = 'COMPLETED';
call( '/webinar/phonepe', array( 'id' => $r2['id'], 'key' => $r2['key'] ) );
sp_g_pp_sweep();
ok( 'a second try that completes is found by the sweep', 'paid' === reg( $r2['id'] )['status'] );
ok( 'a forged webhook for an unknown order does nothing', true === call( '/phonepe/webhook', array(), array( 'authorization' => hash( 'sha256', 'hook:pw' ) ), '{"payload":{"merchantOrderId":"SPW-W-ZZZZZ-1"}}' )['ok'] );
echo empty( $GLOBALS['fail'] ) ? "ALL PASS\n" : "SOME FAILED\n";
