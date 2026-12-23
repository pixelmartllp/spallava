<?php
// Offline tests of the money logic in sp-game.php, with WordPress stubbed out.
// Run: php website/game/test_backend.php   (expects ALL PASS)
// Minimal WordPress stand-ins to exercise sp-game.php's money logic offline.
define( 'ABSPATH', '/' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 ); define( 'YEAR_IN_SECONDS', 31536000 );
define( 'MINUTE_IN_SECONDS', 60 );
$GLOBALS['routes'] = array();
$GLOBALS['meta']   = array();
$GLOBALS['opts']   = array( 'sp_g_bank' => json_decode( file_get_contents( __DIR__ . '/bank.json' ), true ) );
$GLOBALS['uid']    = 0;
$GLOBALS['today']  = '2026-10-13';
function add_action( $h, $cb, $p = 10, $n = 1 ) { if ( 'rest_api_init' === $h ) { $cb(); } }
function add_filter() {}
function register_rest_route( $ns, $r, $a ) { $GLOBALS['routes'][ $r ] = $a['callback']; }
function get_option( $k, $d = false ) { return isset( $GLOBALS['opts'][ $k ] ) ? $GLOBALS['opts'][ $k ] : $d; }
function update_option( $k, $v ) { $GLOBALS['opts'][ $k ] = $v; }
function get_user_meta( $u, $k, $s ) { return isset( $GLOBALS['meta'][ $u ][ $k ] ) ? $GLOBALS['meta'][ $u ][ $k ] : ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['meta'][ $u ][ $k ] = $v; }
function get_current_user_id() { return $GLOBALS['uid']; }
function is_user_logged_in() { return (bool) $GLOBALS['uid']; }
function current_user_can() { return false; }
function wp_date( $f ) { return 'j' === $f ? '13' : $GLOBALS['today']; }
function wp_get_current_user() { return (object) array( 'display_name' => 'T', 'user_email' => 't@x', 'user_registered' => '2026-10-13 10:00:00' ); }
function wp_generate_password( $n ) { return substr( md5( mt_rand() ) . md5( mt_rand() ), 0, $n ); }
function delete_user_meta( $u, $k ) { unset( $GLOBALS['meta'][ $u ][ $k ] ); }
function get_page_by_path( $p ) { return isset( $GLOBALS['page'] ) ? $GLOBALS['page'] : null; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function sanitize_title( $s ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $s ) ), '-' ); }
function sanitize_textarea_field( $s ) { return trim( $s ); }
function sanitize_text_field( $s ) { return trim( $s ); }
function is_wp_error( $x ) { return $x instanceof WP_Error; }
$GLOBALS['tr'] = array();
function wp_slash( $s ) { return $s; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function wp_update_post( $a ) { $GLOBALS['page']->post_content = $a['post_content']; return $a['ID']; }
function get_transient( $k ) { return isset( $GLOBALS['tr'][ $k ] ) ? $GLOBALS['tr'][ $k ] : false; }
function set_transient( $k, $v ) { $GLOBALS['tr'][ $k ] = $v; }
class WP_Error { public $c; public $m; public $d; function __construct( $c, $m, $d = null ) { $this->c = $c; $this->m = $m; $this->d = $d; } function get_error_data() { return $this->d; } function get_error_code() { return $this->c; } function get_error_message() { return $this->m; } }
class Req { public $p; function __construct( $p ) { $this->p = $p; } function get_param( $k ) { return isset( $this->p[ $k ] ) ? $this->p[ $k ] : null; } }
if ( ! function_exists( 'sanitize_email' ) ) { function sanitize_email( $e ) { return trim( (string) $e ); } }
if ( ! function_exists( 'is_email' ) ) { function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); } }
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $u ) { return (string) $u; } }
if ( ! function_exists( 'home_url' ) ) { function home_url( $p = '' ) { return 'https://shashipallava.com' . $p; } }
if ( ! function_exists( 'wp_mail' ) ) { function wp_mail( $to, $s, $b, $h = array() ) { $GLOBALS['mails'][] = array( $to, $s, $b ); return true; } }
if ( ! function_exists( 'user_can' ) ) { function user_can( $u ) { return is_object( $u ) && in_array( $u->ID, isset( $GLOBALS['staff'] ) ? $GLOBALS['staff'] : array(), true ); }
	function get_users( $a ) { $ids = array(); foreach ( (array) $a['meta_value'] as $v ) { $ids = array_merge( $ids, isset( $GLOBALS['users'][ $v ] ) ? $GLOBALS['users'][ $v ] : array() ); } return array_map( 'get_userdata', $ids ); }
	function get_user_by() { return false; }
	function email_exists() { return isset( $GLOBALS['taken'] ) ? $GLOBALS['taken'] : 0; }
	function username_exists() { return false; }
	function sanitize_user( $u ) { return $u; }
	function wp_insert_user( $a ) { $GLOBALS['meta'][600] = array( 'first_name' => $a['first_name'] ); return 600; }
	function delete_transient( $k ) { unset( $GLOBALS['tr'][ $k ] ); }
	function wp_salt() { return 's'; }
	function wp_rand( $a, $b ) { return mt_rand( $a, $b ); }
	function wp_set_current_user( $u ) { $GLOBALS['uid'] = $u; }
	function wp_set_auth_cookie() {}
	function is_ssl() { return true; }
 }
if ( ! function_exists( 'get_userdata' ) ) { function get_userdata( $id ) { return (object) array( 'ID' => $id, 'display_name' => 'Asha Rani', 'user_email' => 'asha@example.com' ); } }
if ( ! function_exists( 'wp_json_encode' ) ) { function wp_json_encode( $v ) { return json_encode( $v ); } }
if ( ! function_exists( 'wp_remote_post' ) ) {
	// piXelmart, answering as WaApi does; $GLOBALS['wa_down'] = number of calls that get no answer
	function wp_remote_post( $u, $a ) {
		$b = json_decode( $a['body'], true );
		$GLOBALS['wa'][] = array( $u, $b, $a['headers'] );
		if ( ! empty( $GLOBALS['wa_down'] ) ) {
			$GLOBALS['wa_down']--;
			return new WP_Error( 'http_request_failed', 'timed out' );
		}
		if ( ! empty( $GLOBALS['wa_refuse'] ) ) {
			return array( 'body' => json_encode( array( 'code' => 'pm_wa_tpl', 'message' => 'Choose a template Meta has approved.' ) ) );
		}
		if ( false !== strpos( $u, '/status' ) ) {
			return array( 'body' => json_encode( array( 'ok' => true, 'phone' => '+91 90000 00000', 'left' => 250, 'triggers' => array( 'webinar_24h' => '', 'webinar_1h' => 'switched off in piXelmart' ) ) ) );
		}
		return array( 'body' => json_encode( array( 'ok' => true, 'rows' => array_map( function ( $r ) { return false !== strpos( $r['to'], '0000000' ) ? array( 'ok' => false, 'error' => 'Not on WhatsApp' ) : array( 'ok' => true ); }, $b['rows'] ) ) ) );
	}
	function wp_remote_retrieve_body( $r ) { return $r['body']; }
	function wp_cache_delete() {}
	function delete_option( $k ) { unset( $GLOBALS['opts'][ $k ] ); }
}
$code = file_get_contents( __DIR__ . '/sp-game.php' );
eval( '?>' . $code );

function call( $r, $p = array() ) { return $GLOBALS['routes'][ $r ]( new Req( $p ) ); }
function ok( $label, $cond ) { echo ( $cond ? 'PASS ' : 'FAIL ' ) . $label . "\n"; if ( ! $cond ) { $GLOBALS['fail'] = 1; } }
$bank = $GLOBALS['opts']['sp_g_bank'];

// guest
$q = call( '/quiz', array( 'level' => 1, 'track' => 'mind' ) );
ok( 'guest gets 10 mindset L1 questions, all track mind', 10 === count( $q['questions'] ) && 0 === strpos( $q['questions'][0]['id'], 'M01' ) );
ok( 'guest blocked from mindset L2', call( '/quiz', array( 'level' => 2, 'track' => 'mind' ) ) instanceof WP_Error );
ok( 'guest IQ L2 allowed', ! ( call( '/quiz', array( 'level' => 2 ) ) instanceof WP_Error ) );
ok( 'answers never in quiz payload', ! isset( $q['questions'][0]['a'] ) );

// member
$GLOBALS['uid'] = 7; $GLOBALS['meta'][7]['sp_plan'] = 'starter';
$mindL1 = array_keys( array_filter( $bank, function ( $x ) { return isset( $x['tr'] ) && 'mind' === $x['tr'] && 1 === $x['l']; } ) );
$r = call( '/answer', array( 'id' => $mindL1[0], 'choice' => $bank[ $mindL1[0] ]['a'] ) );
ok( 'mindset right answer pays mind_points (2)', 2 === $r['awarded'] && 2 === $r['points'] );
$r = call( '/answer', array( 'id' => $mindL1[0], 'choice' => $bank[ $mindL1[0] ]['a'] ) );
ok( 'same question again pays 0', 0 === $r['awarded'] );
$wrongFirst = $mindL1[1];
call( '/answer', array( 'id' => $wrongFirst, 'choice' => ( $bank[ $wrongFirst ]['a'] + 1 ) % 4 ) );
$r = call( '/answer', array( 'id' => $wrongFirst, 'choice' => $bank[ $wrongFirst ]['a'] ) );
ok( 'wrong first try, then right, pays 0', 0 === $r['awarded'] );
ok( 'mindset L2 still locked', call( '/quiz', array( 'level' => 2, 'track' => 'mind' ) ) instanceof WP_Error );
foreach ( array_slice( $mindL1, 2, 7 ) as $id ) { call( '/answer', array( 'id' => $id, 'choice' => $bank[ $id ]['a'] ) ); }
$p = sp_g_progress( 7, 'mind' );
ok( 'after 8 right, mindset L2 opens (correct=' . $p['correct'][1] . ', open=' . $p['open'] . ')', 2 === $p['open'] );
ok( 'IQ progress unaffected by mindset', 1 === sp_g_progress( 7 )['open'] );
// daily cap: points so far 2*8 = 16; play IQ L1 (1 each) up to cap 30
$iqL1 = array_keys( array_filter( $bank, function ( $x ) { return 'iq' === $x['tr'] && 1 === $x['l']; } ) );
foreach ( array_slice( $iqL1, 0, 40 ) as $id ) { $r = call( '/answer', array( 'id' => $id, 'choice' => $bank[ $id ]['a'] ) ); }
ok( 'daily cap holds at 30 (day_left=' . $r['day_left'] . ', points=' . $r['points'] . ')', 0 === $r['day_left'] && 30 === $r['points'] );
$GLOBALS['today'] = '2026-10-14';
$r = call( '/answer', array( 'id' => $iqL1[45], 'choice' => $bank[ $iqL1[45] ]['a'] ) );
ok( 'next day pays again', 1 === $r['awarded'] );
// redeem minimum
ok( 'redeem below 100 refused', call( '/redeem', array( 'item' => 'The Rise Circle (Gold)', 'points' => 60 ) ) instanceof WP_Error );
ok( 'unknown item refused', call( '/redeem', array( 'item' => 'Diamond', 'points' => 100 ) ) instanceof WP_Error );
$GLOBALS['meta'][7]['sp_points'] = 150;
$r = call( '/redeem', array( 'item' => 'Unlocking Power (Starter)', 'points' => 100 ) );
ok( 'redeem 100 of 150 leaves 50', is_array( $r ) && 50 === $r['points'] );
ok( 'redeem more than balance refused', call( '/redeem', array( 'item' => 'Unlocking Power (Starter)', 'points' => 100 ) ) instanceof WP_Error );
$me = sp_g_me();
ok( 'me has both tracks and joined date', isset( $me['progress_mind']['levels'] ) && 5 === $me['progress_mind']['levels'] && $me['joined'] );

// phone numbers carry a country code
ok( 'India number gets +91', '+91 9876543210' === sp_g_phone( '91', '98765 43210' ) );
ok( 'India number typed with 91 in front', '+91 9876543210' === sp_g_phone( '+91', '919876543210' ) );
ok( 'India number must be 10 digits from 6-9', sp_g_phone( '91', '5876543210' ) instanceof WP_Error );
ok( 'UK number accepted, trunk zero dropped', '+44 7911123456' === sp_g_phone( '44', '07911 123456' ) );
ok( 'India number with a leading 0', '+91 9876543210' === sp_g_phone( '91', '09876543210' ) );
ok( 'too short refused', sp_g_phone( '1', '123' ) instanceof WP_Error );

delete_user_meta( 7, 'sp_plan' );
// missions: buttons for everyone, the inside only for paid members
$GLOBALS['page'] = (object) array( 'post_status' => 'publish', 'post_content' => '<p>' . str_replace( "\n", '</p><p>', trim( file_get_contents( __DIR__ . '/missions.txt' ) ) ) . '</p>' );
$m = call( '/missions' );
ok( 'non-member sees Mission 1..4 buttons', 4 === count( $m['weeks'] ) && 'Mission 1' === $m['weeks'][0]['label'] && ! $m['member'] );
ok( 'non-member gets no mission text', ! isset( $m['weeks'][0]['title'] ) && ! isset( $m['weeks'][0]['desc'] ) && $m['weeks'][0]['locked'] );
ok( 'non-member cannot complete a mission', call( '/mission', array( 'id' => $m['weeks'][0]['id'], 'reflection' => str_repeat( 'x', 30 ) ) ) instanceof WP_Error );
$GLOBALS['meta'][7]['sp_plan'] = 'gold';
$GLOBALS['meta'][7]['sp_plan_until'] = '2026-10-13';
ok( 'plan that ended yesterday is not active', ! sp_g_plan( 7 )['active'] );
$GLOBALS['meta'][7]['sp_plan_until'] = '';
$m = call( '/missions' );
ok( 'member sees the mission text', $m['member'] && isset( $m['weeks'][0]['title'] ) && ! $m['weeks'][0]['locked'] );
$before = (int) $GLOBALS['meta'][7]['sp_points'];
$r = call( '/mission', array( 'id' => $m['weeks'][0]['id'], 'reflection' => 'I said no to one request and felt calm after.' ) );
ok( 'member completes mission 1 and is paid', is_array( $r ) && $r['awarded'] === $m['weeks'][0]['points'] && $r['points'] === $before + $r['awarded'] );
ok( 'same mission twice refused', call( '/mission', array( 'id' => $m['weeks'][0]['id'], 'reflection' => 'Again, trying for points twice.' ) ) instanceof WP_Error );
ok( 'me says member with plan Gold', sp_g_me()['member'] && 'The Rise Circle (Gold)' === sp_g_me()['plan'] );
// website visitor leads
$GLOBALS['mails'] = array();
$v = array( 'name' => 'Asha', 'city' => 'Ludhiana', 'cc' => '91', 'phone' => '98140 12345', 'email' => 'asha@example.com', 'consent' => 1, 'page' => '/blog/x/' );
ok( 'lead without city refused', call( '/lead', array_merge( $v, array( 'city' => '' ) ) ) instanceof WP_Error );
ok( 'lead without consent refused', call( '/lead', array_merge( $v, array( 'consent' => 0 ) ) ) instanceof WP_Error );
ok( 'lead with a bad email refused', call( '/lead', array_merge( $v, array( 'email' => 'asha@' ) ) ) instanceof WP_Error );
$r = call( '/lead', $v );
ok( 'lead saved', is_array( $r ) && 1 === count( $GLOBALS['opts']['sp_g_visitors'] ) && '+91 9814012345' === $GLOBALS['opts']['sp_g_visitors'][0]['phone'] );
ok( 'lead mails Shashi and the visitor', 2 === count( $GLOBALS['mails'] ) );
$r2 = call( '/lead', array_merge( $v, array( 'city' => 'Chandigarh' ) ) );
ok( 'same person again updates the row', 1 === count( $GLOBALS['opts']['sp_g_visitors'] ) && 2 === $GLOBALS['opts']['sp_g_visitors'][0]['visits'] && 'Chandigarh' === $GLOBALS['opts']['sp_g_visitors'][0]['city'] && $r2['id'] === $r['id'] );
ok( 'no second round of emails for a repeat', 2 === count( $GLOBALS['mails'] ) );
// DPDP consent records and data requests
ok( 'lead keeps a consent record with the notice version', SP_G_NOTICE === $GLOBALS['opts']['sp_g_visitors'][0]['consent']['notice'] && false === $GLOBALS['opts']['sp_g_visitors'][0]['consent']['updates'] );
ok( 'call back without consent refused', call( '/contact', array( 'kind' => 'call', 'name' => 'Asha', 'cc' => '91', 'phone' => '9814012345' ) ) instanceof WP_Error );
$c = call( '/contact', array( 'kind' => 'call', 'name' => 'Asha', 'cc' => '91', 'phone' => '9814012345', 'consent' => 1 ) );
ok( 'call back with consent saved with its record', is_array( $c ) && 'contact' === $GLOBALS['opts']['sp_g_leads'][0]['consent']['purpose'] );
ok( 'data request needs a kind', call( '/privacy', array( 'kind' => 'x', 'name' => 'Asha', 'email' => 'asha@example.com' ) ) instanceof WP_Error );
$pr = call( '/privacy', array( 'kind' => 'erase', 'name' => 'Asha', 'email' => 'asha@example.com', 'details' => 'Please delete me.' ) );
ok( 'data request saved with a reference', is_array( $pr ) && 0 === strpos( $pr['id'], 'P-' ) && 'erase' === $GLOBALS['opts']['sp_g_privacy'][0]['kind'] );
// webinar landing: registration, payment reference, admin
$keep_page = $GLOBALS['page'];
$GLOBALS['page'] = (object) array( 'post_status' => 'publish', 'post_content' => '<p>Title: From Overwhelm to Clarity</p><p>Date: Sunday, 14 December 2026</p><p>Fee: 0</p>' );
$wr = array( 'first_name' => 'Asha', 'last_name' => 'Rani', 'cc' => '91', 'phone' => '9814012345', 'consent' => 1, 'email' => 'w@example.com' );
ok( 'webinar needs a name', call( '/webinar/register', array_merge( $wr, array( 'first_name' => '', 'last_name' => '', 'name' => ' ' ) ) ) instanceof WP_Error );
ok( 'the hidden field stops a bot', call( '/webinar/register', array_merge( $wr, array( 'hp_x7' => 'x' ) ) ) instanceof WP_Error );
ok( 'webinar needs consent', call( '/webinar/register', array_merge( $wr, array( 'consent' => 0 ) ) ) instanceof WP_Error );
$r = call( '/webinar/register', array_merge( $wr, array( 'first_name' => '', 'last_name' => '', 'name' => 'Asha', 'website' => 'shashipallava.com' ) ) );
ok( 'one name is enough, and a browser that fills "website" is not a bot', is_array( $r ) && 'Asha' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['first'] );
ok( 'free webinar: registered straight away', is_array( $r ) && 'registered' === $r['status'] && 0 === $r['fee'] );
ok( 'a registration from an older page has no age group or challenge', '' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['age'] && '' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['challenge'] );
ok( 'registration: an age group from the list only', call( '/webinar/register', array_merge( $wr, array( 'phone' => '9814012399', 'email' => 'z@example.com', 'age' => '50-60' ) ) ) instanceof WP_Error );
$keep_regs = $GLOBALS['opts']['sp_g_webinar_regs'];
$rc = call( '/webinar/register', array_merge( $wr, array( 'phone' => '9814012398', 'email' => 'y@example.com', 'age' => '31-35', 'challenge' => 'Setting boundaries' ) ) );
ok( 'registration keeps the age group and the biggest challenge, and tells Shashi', is_array( $rc ) && '31-35' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['age'] && 'Setting boundaries' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['challenge'] && false !== strpos( implode( ' ', array_column( $GLOBALS['mails'], 2 ) ), 'Biggest challenge: Setting boundaries' ) );
$rc2 = call( '/webinar/register', array_merge( $wr, array( 'phone' => '9814012397', 'email' => 'x@example.com', 'challenge' => 'made up' ) ) );
ok( 'an unknown challenge is dropped', is_array( $rc2 ) && '' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['challenge'] );
$GLOBALS['opts']['sp_g_webinar_regs'] = $keep_regs;
$again = call( '/webinar/register', $wr );
ok( 'the same number and email again: one registration', $again['id'] === $r['id'] && 1 === count( $GLOBALS['opts']['sp_g_webinar_regs'] ) );
$ab = array( 'id' => $r['id'], 'key' => $r['key'], 'age' => '34', 'gender' => 'Woman', 'marital' => 'Married', 'city' => 'Mohali', 'occupation' => 'Teacher', 'topics' => array( 'Overthinking', 'made up' ), 'children' => 'nine', 'about' => 'Two kids.', 'consent' => 1 );
ok( 'second form needs the right key', call( '/webinar/about', array_merge( $ab, array( 'key' => 'x' ) ) ) instanceof WP_Error );
ok( 'second form: not under 18', call( '/webinar/about', array_merge( $ab, array( 'age' => '17' ) ) ) instanceof WP_Error );
ok( 'second form: an age group from the list', call( '/webinar/about', array_merge( $ab, array( 'age' => '50-60' ) ) ) instanceof WP_Error && call( '/webinar/about', array_merge( $ab, array( 'age' => '' ) ) ) instanceof WP_Error );
ok( 'second form needs a marital status from the list', call( '/webinar/about', array_merge( $ab, array( 'marital' => 'x' ) ) ) instanceof WP_Error );
ok( 'second form needs consent', call( '/webinar/about', array_merge( $ab, array( 'consent' => 0 ) ) ) instanceof WP_Error );
$n_mail = count( $GLOBALS['mails'] );
$x = call( '/webinar/about', $ab ); $g = $GLOBALS['opts']['sp_g_webinar_regs'][0];
ok( 'second form saved on her registration, unknown choices dropped', is_array( $x ) && '31-35' === $g['about']['age'] && array( 'Overthinking' ) === $g['about']['topics'] && '' === $g['about']['children'] && 'Mohali' === $g['city'] );
ok( 'the email to Shashi does not carry the answers', $n_mail + 1 === count( $GLOBALS['mails'] ) && false === strpos( end( $GLOBALS['mails'] )[2], 'Married' ) );
// already registered (owner, 21 Dec 2026): her details, never an error - and the about key only for number and email together
$a1 = call( '/webinar/register', array_merge( $wr, array( 'email' => 'other@example.com' ) ) );
ok( 'same number, other email: already registered, without her name, reference or key', is_array( $a1 ) && ! empty( $a1['again'] ) && ! isset( $a1['id'] ) && ! isset( $a1['first'] ) && ! isset( $a1['key'] ) && 'phone' === $a1['by'] && 1 === count( $GLOBALS['opts']['sp_g_webinar_regs'] ) );
$a2 = call( '/webinar/register', array_merge( $wr, array( 'phone' => '9888877777' ) ) );
ok( 'same email, other number: already registered, no key', is_array( $a2 ) && ! empty( $a2['again'] ) && ! isset( $a2['key'] ) && 'email' === $a2['by'] );
$a3 = call( '/webinar/register', $wr );
ok( '... both: the key, her name, the webinar and that About You is done', isset( $a3['key'] ) && true === $a3['about'] && 'Asha' === $a3['first'] && 'From Overwhelm to Clarity' === $a3['title'] );
$keep_tr = $GLOBALS['tr']; foreach ( $GLOBALS['tr'] as $k => $v ) { if ( 0 === strpos( $k, 'sp_g_webreg_' ) ) { $GLOBALS['tr'][ $k ] = 99; } }
$a4 = call( '/webinar/register', $wr );
ok( '... and it is answered even when the registration limit is full', is_array( $a4 ) && ! empty( $a4['again'] ) );
$GLOBALS['tr'][ 'sp_g_webagain_' . md5( 'x' ) ] = 30;
ok( '... but not to someone running through numbers', call( '/webinar/register', array_merge( $wr, array( 'email' => 'other@example.com' ) ) ) instanceof WP_Error );
$GLOBALS['tr'] = $keep_tr;
// her picture; removing or restoring a rejected registration (owner, 21 Dec 2026)
$jpg = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAAIAAgDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwD5/ooooA//2Q==';
$pk = array( 'id' => $r['id'], 'key' => $a3['key'] ); $opt = 'sp_wpic_' . $r['id'];
ok( 'picture needs the key, and a real avatar or JPEG', call( '/webinar/picture', array( 'id' => $r['id'], 'key' => 'x', 'avatar' => 'w1' ) ) instanceof WP_Error && call( '/webinar/picture', $pk + array( 'avatar' => 'zz' ) ) instanceof WP_Error
	&& call( '/webinar/picture', $pk + array( 'photo' => 'data:image/jpeg;base64,' . base64_encode( '<script>' ) ) ) instanceof WP_Error && call( '/webinar/picture', $pk + array( 'photo' => 'data:image/svg+xml;base64,AAAA' ) ) instanceof WP_Error );
call( '/webinar/picture', $pk + array( 'photo' => $jpg ) );
ok( 'her photo is kept apart from the registration', 'photo' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['avatar'] && $jpg === $GLOBALS['opts'][ $opt ] );
call( '/webinar/picture', $pk + array( 'avatar' => 'w2' ) );
ok( '... and choosing an avatar deletes it', 'w2' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['avatar'] && ! isset( $GLOBALS['opts'][ $opt ] ) );
$keep_r = $GLOBALS['opts']['sp_g_webinar_regs']; $rid = array( 'id' => $r['id'] );
ok( 'a registration that changed meanwhile is not removed', call( '/admin/webinar', $rid + array( 'action' => 'remove', 'from' => 'unpaid' ) ) instanceof WP_Error && 1 === count( $GLOBALS['opts']['sp_g_webinar_regs'] ) );
$GLOBALS['opts'][ $opt ] = $jpg;
ok( 'a registered person can be removed, photo and all', is_array( call( '/admin/webinar', $rid + array( 'action' => 'remove', 'from' => 'registered' ) ) ) && ! $GLOBALS['opts']['sp_g_webinar_regs'] && ! isset( $GLOBALS['opts'][ $opt ] ) );
$GLOBALS['opts']['sp_g_webinar_regs'] = $keep_r;
ok( 'one that is not rejected cannot be "let in again"', call( '/admin/webinar', $rid + array( 'action' => 'restore' ) ) instanceof WP_Error );
call( '/admin/webinar', $rid + array( 'action' => 'reject' ) );
$x = call( '/admin/webinar', $rid + array( 'action' => 'restore' ) );
ok( 'a rejected one can be let in again', is_array( $x ) && 'registered' === $x['status'] && 1 === count( sp_g_webinar_regs_of( array( 'email', 'w@example.com' ) ) ) );
call( '/admin/webinar', $rid + array( 'action' => 'reject' ) );
$GLOBALS['opts']['sp_g_webinar_regs'][] = array_merge( $keep_r[0], array( 'id' => 'W-OTHER' ) );
ok( '... not when she is registered already', call( '/admin/webinar', $rid + array( 'action' => 'restore' ) ) instanceof WP_Error );
call( '/admin/webinar', $rid + array( 'action' => 'remove' ) );
ok( '... and removed: gone, the other one stays', 1 === count( $GLOBALS['opts']['sp_g_webinar_regs'] ) && 'W-OTHER' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['id'] );
$GLOBALS['opts']['sp_g_webinar_regs'] = array();
$x = call( '/webinar/register', $wr );
ok( '... and the same person can register again', is_array( $x ) && empty( $x['again'] ) && ! empty( $x['token'] ) );
$GLOBALS['opts']['sp_g_webinar_regs'] = $keep_r;
// Admin -> Webinar -> Webinar details (owner, 21 Dec 2026)
$keep_page2 = $GLOBALS['page']; $keep_regs = $GLOBALS['opts']['sp_g_webinar_regs'];
$fut = ( new DateTime( '+20 days', new DateTimeZone( 'Asia/Kolkata' ) ) )->format( 'Y-m-d' );
$soon = ( new DateTime( '+10 days', new DateTimeZone( 'Asia/Kolkata' ) ) )->format( 'l, j F Y' );
$GLOBALS['page'] = (object) array( 'ID' => 76, 'post_status' => 'publish', 'post_content' => "<p>Title: From Overwhelm to Clarity</p>\n<p>Date: " . $soon . "</p>\n<p>Time: 11:00 AM IST</p>\n<p>Duration: 2 hours</p>\n<p>Where: Online</p>\n<p>Fee: Free for a limited time (usually 499)</p>" );
$GLOBALS['opts']['sp_g_webinar_regs'][0]['webinar'] = sp_g_webinar_key();
$wd = array( 'mode' => 'update', 'title' => 'Stop Seeking Validation', 'date' => $fut, 'time' => '19:00', 'minutes' => 90, 'where' => '' );
ok( 'webinar details need a title and a future date', call( '/admin/webinar-details', array_merge( $wd, array( 'title' => '' ) ) ) instanceof WP_Error && call( '/admin/webinar-details', array_merge( $wd, array( 'date' => '2020-01-01' ) ) ) instanceof WP_Error );
ok( 'a new webinar waits while the current one still has people registered', call( '/admin/webinar-details', array_merge( $wd, array( 'mode' => 'new' ) ) ) instanceof WP_Error );
$u = call( '/admin/webinar-details', $wd ); $w2 = sp_g_webinar();
ok( 'saving moves the webinar and its registrations', is_array( $u ) && 1 === $u['moved'] && 'Stop Seeking Validation' === $w2['title'] && '7:00 PM IST' === $w2['time'] && '1 hour 30 minutes' === $w2['duration'] && sp_g_webinar_key() === $GLOBALS['opts']['sp_g_webinar_regs'][0]['webinar'] );
ok( '... the fee line and Where are kept', 499 === $w2['usual'] && 'Online' === $w2['where'] );
ok( '... its start is read as India time', $fut . ' 19:00' === ( new DateTime( '@' . sp_g_webinar_start() ) )->setTimezone( new DateTimeZone( 'Asia/Kolkata' ) )->format( 'Y-m-d H:i' ) );
$GLOBALS['opts']['sp_g_webinar_regs'][0]['webinar'] = 'Older webinar';
$u = call( '/admin/webinar-details', array_merge( $wd, array( 'mode' => 'new', 'title' => 'The Next One' ) ) );
ok( 'a new webinar once nobody waits for the current one: registrations start empty', is_array( $u ) && 'new' === $u['mode'] && 0 === $u['moved'] && 'Older webinar' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['webinar'] );
$GLOBALS['page'] = $keep_page2; $GLOBALS['opts']['sp_g_webinar_regs'] = $keep_regs;
$GLOBALS['page'] = (object) array( 'post_status' => 'publish', 'post_content' => '<p>Title: T</p><p>Fee: Free for a limited time (usually 499)</p>' );
ok( 'free for now: no fee, the usual one is kept to show', 0 === sp_g_webinar()['fee'] && 499 === sp_g_webinar()['usual'] );
$GLOBALS['page'] = (object) array( 'post_status' => 'publish', 'post_content' => '<p>Title: From Overwhelm to Clarity</p><p>Fee: Rs 99</p>' );
ok( 'fee read from the details page', 99 === sp_g_webinar()['fee'] );
$r = call( '/webinar/register', array_merge( $wr, array( 'email' => 'asha@example.com', 'occupation' => 'Teacher', 'concern' => 'Overthinking at night.' ) ) );
ok( 'paid webinar: waits for payment', is_array( $r ) && 'unpaid' === $r['status'] && 99 === $r['fee'] );
ok( 'occupation and concern kept on the registration', 'Teacher' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['occupation'] && 'Overthinking at night.' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['concern'] );
ok( 'a too-short UPI reference is refused', call( '/webinar/paid', array( 'id' => $r['id'], 'utr' => '12' ) ) instanceof WP_Error );
$p2 = call( '/webinar/paid', array( 'id' => $r['id'], 'utr' => '412345678901' ) );
ok( 'UPI reference saved for Shashi to check', is_array( $p2 ) && 'payment_sent' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['status'] && '412345678901' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['utr'] );
$GLOBALS['page'] = (object) array( 'post_status' => 'publish', 'post_content' => '<p>Title: From Overwhelm to Clarity</p><p>Fee: Free (usually 99)</p>' );
$x = call( '/webinar/register', array_merge( $wr, array( 'email' => 'asha@example.com' ) ) );
ok( 'had not paid, now it is free: her seat is confirmed, no second registration', $x['id'] === $r['id'] && 0 === $x['fee'] && 'registered' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['status'] && ! empty( $GLOBALS['opts']['sp_g_webinar_regs'][0]['sent']['confirmed'] ) );
$GLOBALS['page'] = $keep_page;
// webinar reminders
$GLOBALS['page'] = (object) array( 'post_status' => 'publish', 'post_content' => '<p>Title: Test Webinar</p><p>Date: Sunday, 14 December 2026</p><p>Time: 7:00 PM IST</p><p>Fee: 0</p>' );
$st = sp_g_webinar_start();
ok( 'start read as India time', $st === ( new DateTime( '2026-12-14 19:00', new DateTimeZone( 'Asia/Kolkata' ) ) )->getTimestamp() );
$GLOBALS['opts']['sp_g_webinar_regs'] = array();
$GLOBALS['mails'] = array();
call( '/webinar/register', array( 'first_name' => 'Asha', 'last_name' => 'Rani', 'cc' => '91', 'phone' => '9814012345', 'email' => 'asha@example.com', 'consent' => 1 ) );
ok( 'free registration emails the confirmation', 2 === count( $GLOBALS['mails'] ) && ! empty( $GLOBALS['opts']['sp_g_webinar_regs'][0]['sent']['confirmed'] ) );
$GLOBALS['opts']['sp_g_webinar_regs'][] = array( 'id' => 'W-UNPAID', 'webinar' => sp_g_webinar_key(), 'first' => 'Neha', 'last' => 'K', 'phone' => '+91 9876500000', 'email' => 'neha@example.com', 'fee' => 99, 'status' => 'unpaid', 'at' => 0 );
$GLOBALS['mails'] = array();
ok( 'two days before: nothing yet', 0 === sp_g_webinar_tick( $st - 2 * 86400 ) );
ok( '23 hours before: the 24-hour reminder', 1 === sp_g_webinar_tick( $st - 23 * 3600 ) );
ok( '3 hours before: nothing new', 0 === sp_g_webinar_tick( $st - 3 * 3600 ) );
ok( '100 minutes before: nothing new', 0 === sp_g_webinar_tick( $st - 100 * 60 ) );
ok( '55 minutes before: the 1-hour reminder', 1 === sp_g_webinar_tick( $st - 55 * 60 ) && false !== strpos( end( $GLOBALS['mails'] )[1], '1 hour' ) );
ok( '30 minutes before: nothing new', 0 === sp_g_webinar_tick( $st - 30 * 60 ) );
ok( '... and only once', 0 === sp_g_webinar_tick( $st - 22 * 3600 ) );
ok( '10 minutes before: the 10-minute reminder', 1 === sp_g_webinar_tick( $st - 10 * 60 ) && false !== strpos( end( $GLOBALS['mails'] )[1], '10 minutes' ) );
ok( 'webinar needs an email for the joining link', call( '/webinar/register', array_merge( $wr, array( 'email' => '' ) ) ) instanceof WP_Error );
ok( 'unpaid registrations get no reminders', empty( $GLOBALS['opts']['sp_g_webinar_regs'][1]['sent'] ) );
ok( 'after it ended: nothing', 0 === sp_g_webinar_tick( $st + 3 * 3600 ) );
// personal joining links and Zoom
ok( 'duration: 90 minutes', 90 === sp_g_webinar_minutes( array( 'duration' => '90 minutes' ) ) );
ok( 'duration: 1 hour 30 minutes', 90 === sp_g_webinar_minutes( array( 'duration' => '1 hour 30 minutes' ) ) );
ok( 'duration: 1.5 hours', 90 === sp_g_webinar_minutes( array( 'duration' => '1.5 hours' ) ) );
ok( 'duration: empty means 90', 90 === sp_g_webinar_minutes( array( 'duration' => '' ) ) );
// the Zoom workspace: Zoom is answered here, nothing leaves this machine
if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) { function wp_remote_retrieve_response_code( $r ) { return isset( $r['code'] ) ? $r['code'] : 200; } }
if ( ! function_exists( 'wp_remote_request' ) ) {
	function wp_remote_request( $u, $a ) {
		$GLOBALS['zm'][] = array( $a['method'], $u, isset( $a['body'] ) ? json_decode( $a['body'], true ) : null );
		$c = 200;
		$b = array( 'id' => 81234567890 + count( $GLOBALS['zm'] ), 'join_url' => 'https://zoom.us/j/1', 'start_url' => 'https://zoom.us/s/1?zak=SECRETZAK', 'type' => 1 );
		if ( 'DELETE' === $a['method'] || ( 'GET' === $a['method'] && ! empty( $GLOBALS['zm_gone'] ) ) ) {
			$c = 'DELETE' === $a['method'] ? 400 : 404;
			$b = array( 'message' => 'does not contain scopes' );
		}
		return array( 'code' => $c, 'body' => json_encode( $b ) );
	}
}
$zk = $GLOBALS['opts'];
$GLOBALS['opts'] = array_merge( $GLOBALS['opts'], array( 'vczapi_oauth_account_id' => 'a', 'vczapi_oauth_client_id' => 'b', 'vczapi_oauth_client_secret' => 'c' ) );
set_transient( 'sp_g_zoom_token', 'T', 600 );
$ist  = function ( $s ) { return ( new DateTime( '@' . $s ) )->setTimezone( new DateTimeZone( 'Asia/Kolkata' ) )->format( 'Y-m-d\TH:i' ); };
$zd   = function ( $p ) { return call( '/admin/zoom/do', $p ); };
$soon = 60 * (int) ceil( ( time() + 86400 ) / 60 );
ok( 'zoom: a past time is refused', is_wp_error( $zd( array( 'action' => 'schedule', 'topic' => 'X', 'start' => $ist( time() - 3600 ) ) ) ) );
ok( 'zoom: a nonsense time is refused', is_wp_error( $zd( array( 'action' => 'schedule', 'topic' => 'X', 'start' => 'tomorrow' ) ) ) );
$r = $zd( array( 'action' => 'schedule', 'topic' => 'Group class', 'start' => $ist( $soon ), 'minutes' => 45 ) );
$l = end( $GLOBALS['zm'] );
ok( 'zoom: scheduled at the Indian time given, with a waiting room', ! is_wp_error( $r ) && gmdate( 'Y-m-d\TH:i:s\Z', $soon ) === $l[2]['start_time'] && 45 === $l[2]['duration'] && true === $l[2]['settings']['waiting_room'] );
$n = $zd( array( 'action' => 'now' ) );
ok( 'zoom: an instant meeting gives the host link', ! empty( $n['start_url'] ) );
$g = call( '/admin/zoom' );
ok( 'zoom: both are listed, plan known; no host link in the list or stored', 2 === count( $g['meetings'] ) && 'free' === $g['plan'] && false === strpos( json_encode( array( $g, $GLOBALS['opts'] ) ), 'SECRETZAK' ) );
$s = $zd( array( 'action' => 'start', 'id' => $r['id'] ) );
ok( 'zoom: start works for a listed meeting only', ! empty( $s['start_url'] ) && is_wp_error( $zd( array( 'action' => 'start', 'id' => '5' ) ) ) );
ok( 'zoom: cancel says to delete it in Zoom, and it stays listed', is_wp_error( $zd( array( 'action' => 'cancel', 'id' => $r['id'] ) ) ) && 2 === count( sp_g_zoom_meets() ) );
$GLOBALS['zm_gone'] = 1;
$zd( array( 'action' => 'cancel', 'id' => $r['id'] ) );
ok( 'zoom: once deleted in Zoom, cancel takes it off the list', 1 === count( sp_g_zoom_meets() ) );
unset( $GLOBALS['zm_gone'] );
$GLOBALS['opts'] = $zk;
// WhatsApp through piXelmart
$keep = array( $GLOBALS['opts'], isset( $GLOBALS['page'] ) ? $GLOBALS['page'] : null );
$GLOBALS['wa'] = array();
$at = function ( $secs ) { $d = new DateTime( '@' . ( time() + $secs ) ); $d->setTimezone( new DateTimeZone( 'Asia/Kolkata' ) );
	$GLOBALS['page'] = (object) array( 'post_status' => 'publish', 'post_content' => "Title: Clarity\nDate: " . $d->format( 'j F Y' ) . "\nTime: " . $d->format( 'g:i A' ) . " IST\nFee: 499" ); };
$reg = function ( $id, $phone, $status, $sent ) { return array( 'id' => $id, 'webinar' => sp_g_webinar_key(), 'first' => 'P' . $id, 'last' => 'K', 'phone' => $phone, 'email' => strtolower( $id ) . '@example.com', 'fee' => 499, 'status' => $status, 'at' => 0, 'tok' => str_repeat( 'a', 24 ), 'sent' => $sent ); };
$sends = function () { return array_values( array_filter( $GLOBALS['wa'], function ( $c ) { return false !== strpos( $c[0], '/send' ); } ) ); };
unset( $GLOBALS['opts']['sp_g_whatsapp_api'] );
$at( 50 * 60 );
$GLOBALS['opts']['sp_g_webinar_regs'] = array( $reg( 'W-0', '+91 9800000001', 'paid', array() ) );
$GLOBALS['mails'] = array();
sp_g_webinar_tick();
ok( 'no key: emails go, nothing is asked of piXelmart', 1 === count( $GLOBALS['mails'] ) && array() === $GLOBALS['wa'] );

ok( 'a wrong-looking key is refused', call( '/admin/whatsapp', array( 'key' => 'abc' ) ) instanceof WP_Error && array() === $GLOBALS['wa'] );
$key = 'pmwa_' . str_repeat( 'k', 40 );
$r = call( '/admin/whatsapp', array( 'key' => $key ) );
ok( 'the key is checked, kept, the triggers announced and the missing ones named', 9 === count( $GLOBALS['wa'][0][1]['triggers'] ) && is_array( $r ) && sp_g_whatsapp_on() && 8 === count( $r['missing'] ) && ! isset( $r['key'] ) );

$GLOBALS['wa'] = array(); $GLOBALS['mails'] = array();
$all = array();
for ( $i = 1; $i <= 23; $i++ ) { $all[] = $reg( 'W-' . $i, '+91 98' . str_pad( (string) $i, 8, '1', STR_PAD_LEFT ), 'paid', array( 'confirmed' => array( 'at' => 1 ) ) ); }
$all[] = $reg( 'W-BAD', '+91 9000000000', 'paid', array() );
$all[] = $reg( 'W-NOPAY', '+91 9811111111', 'unpaid', array() );
$GLOBALS['opts']['sp_g_webinar_regs'] = $all;
sp_g_webinar_tick();
$s = $sends();
ok( '1 hour before: 24 people in batches of 10, 10, 4; the unpaid one is not asked', 3 === count( $s ) && array( 10, 10, 4 ) === array_map( function ( $c ) { return count( $c[1]['rows'] ); }, $s ) );
ok( '... right template, opt-in, key in the header, four blanks, a ref', 'webinar_1h' === $s[0][1]['trigger'] && true === $s[0][1]['optin'] && $key === $s[0][2]['X-PM-Key'] && 4 === count( $s[0][1]['rows'][0]['values'] ) && 'webinar-W-1-1h' === $s[0][1]['rows'][0]['ref'] );
$regs = $GLOBALS['opts']['sp_g_webinar_regs'];
ok( '... each registration marked: WhatsApp and email', true === $regs[0]['sent']['1h']['wa'] && true === $regs[0]['sent']['1h']['email'] && ! empty( $regs[0]['sent']['confirmed'] ) );
ok( '... a refused number still got the email, and Admin is told why', false === $regs[23]['sent']['1h']['wa'] && true === $regs[23]['sent']['1h']['email'] && empty( $regs[24]['sent']['1h'] ) && 24 === count( $GLOBALS['mails'] ) && false !== strpos( $GLOBALS['opts']['sp_g_whatsapp_err']['msg'], 'Not on WhatsApp' ) );
$GLOBALS['wa'] = array(); $GLOBALS['mails'] = array();
sp_g_webinar_tick();
ok( '... the next run sends nothing again', array() === $GLOBALS['wa'] && array() === $GLOBALS['mails'] );

$at( 3 * DAY_IN_SECONDS );
$GLOBALS['opts']['sp_g_webinar_regs'] = array_map( function ( $r ) { return $r + array( 'about' => array( 'age' => '25-30' ) ); }, array( $reg( 'W-A', '+91 9812345678', 'paid', array( 'confirmed' => array( 'at' => 1 ) ) ), $reg( 'W-B', '+91 9812345678', 'paid', array( 'confirmed' => array( 'at' => 1 ) ) ), $reg( 'W-C', '+91 9812345679', 'unpaid', array( 'unpaid' => array( 'at' => 1 ) ) ) ) );
$GLOBALS['wa'] = array(); $GLOBALS['mails'] = array();
sp_g_webinar_tick();
$s = $sends();
ok( 'community: one invitation for a number, confirmed people only, no email', 1 === count( $s ) && 'webinar_community' === $s[0][1]['trigger'] && 1 === count( $s[0][1]['rows'] ) && 2 === count( $s[0][1]['rows'][0]['values'] ) && array() === $GLOBALS['mails'] );
sp_g_webinar_tick();
ok( '... and never again', 1 === count( $sends() ) );

// "complete your profile" (23 Dec 2026)
$fresh = $reg( 'W-R', '+91 9812300003', 'paid', array() ); $fresh['at'] = time() - 600;
$GLOBALS['opts']['sp_g_webinar_regs'] = array( $reg( 'W-P', '+91 9812300001', 'paid', array() ), $reg( 'W-Q', '+91 9812300002', 'paid', array() ) + array( 'about' => array( 'age' => '25-30' ) ),
	$fresh, $reg( 'W-S', '+91 9812300004', 'unpaid', array() ) );
sp_g_otp_wa_note( array( 'triggers' => array( 'login_otp' => '', 'webinar_profile' => 'no template' ) ) );
$GLOBALS['wa'] = array(); $GLOBALS['mails'] = array();
sp_g_webinar_tick();
$m = $GLOBALS['mails'];
ok( 'profile: one email, to the confirmed one with no profile who registered over 30 minutes ago', 1 === count( $m ) && false !== strpos( json_encode( $m ), 'w-p@example.com' ) && false !== strpos( json_encode( $m ), 'webinar\\/my\\/?p=W-P.' ) );
ok( '... no WhatsApp while piXelmart has no template for it', ! array_filter( $sends(), function ( $c ) { return 'webinar_profile' === $c[1]['trigger']; } ) );
sp_g_otp_wa_note( array( 'triggers' => array( 'login_otp' => '', 'webinar_profile' => '' ) ) );
$GLOBALS['wa'] = array(); $GLOBALS['mails'] = array();
sp_g_webinar_tick();
$s = array_values( array_filter( $sends(), function ( $c ) { return 'webinar_profile' === $c[1]['trigger']; } ) );
ok( '... once the template is approved, the WhatsApp follows, without a second email', 1 === count( $s ) && 3 === count( $s[0][1]['rows'][0]['values'] ) && 'webinar-W-P-profile' === $s[0][1]['rows'][0]['ref'] && array() === $GLOBALS['mails'] );
$GLOBALS['wa'] = array(); $GLOBALS['mails'] = array();
sp_g_webinar_tick();
ok( '... and nothing more after that', ! array_filter( $sends(), function ( $c ) { return 'webinar_profile' === $c[1]['trigger']; } ) && array() === $GLOBALS['mails'] );
$p = 'W-P.' . sp_g_webinar_my_key( 'W-P' );
$x = call( '/webinar/login/link', array( 'p' => $p ) );
ok( 'profile link: opens My Webinar for that registration, with a session', is_array( $x ) && 40 === strlen( $x['token'] ) && 'W-P' === $x['next']['id'] );
ok( '... a changed key, or another id with this key, opens nothing', call( '/webinar/login/link', array( 'p' => 'W-P.' . str_repeat( 'a', 24 ) ) ) instanceof WP_Error && call( '/webinar/login/link', array( 'p' => 'W-Q.' . sp_g_webinar_my_key( 'W-P' ) ) ) instanceof WP_Error );

$row = $reg( 'W-D', '+91 9812345670', 'paid', array() );
$GLOBALS['wa'] = array(); $GLOBALS['wa_down'] = 1;
sp_g_webinar_send( 'confirmed', $row, sp_g_webinar() );
ok( 'no answer: tried once more with the same ref', 2 === count( $sends() ) && $sends()[0][1] === $sends()[1][1] && true === $row['sent']['confirmed']['wa'] );
$row = $reg( 'W-E', '+91 9812345671', 'unpaid', array() );
$GLOBALS['wa'] = array(); $GLOBALS['wa_refuse'] = 1;
sp_g_webinar_send( 'unpaid', $row, sp_g_webinar() );
ok( 'a refusal is not repeated, and the email still goes', 1 === count( $sends() ) && false === $row['sent']['unpaid']['wa'] && true === $row['sent']['unpaid']['email'] && 5 === count( $sends()[0][1]['rows'][0]['values'] ) );
unset( $GLOBALS['wa_refuse'] );
$blank = array();
foreach ( array( 'unpaid' => 5, 'confirmed' => 4, '24h' => 4, '1h' => 4, '10m' => 3, 'community' => 2 ) as $k => $n ) {
	$v = sp_g_webinar_wa_row( $k, $row, array( 'title' => 'T', 'date' => '', 'time' => '' ) )['values'];
	if ( $n !== count( $v ) || $n !== count( sp_g_whatsapp_triggers()[ 'webinar_' . $k ] ) || in_array( '', $v, true ) ) { $blank[] = $k; }
}
ok( 'no template gets an empty blank, even with no date on the page', array() === $blank );
$GLOBALS['opts']['sp_g_webinar_regs'] = array( $row );
$late = $reg( 'W-F', '+91 9812345672', 'unpaid', array() );
array_unshift( $GLOBALS['opts']['sp_g_webinar_regs'], $late );
sp_g_webinar_mark( array( 'W-E' => array( 'sent' => array( 'x' => 1 ), 'tok' => 't' ) ) );
ok( 'somebody who registered while messages were going out is kept', 2 === count( $GLOBALS['opts']['sp_g_webinar_regs'] ) && 'W-F' === $GLOBALS['opts']['sp_g_webinar_regs'][0]['id'] );
$m = isset( $GLOBALS['meta'][77] ) ? $GLOBALS['meta'][77] : null;
$GLOBALS['meta'][77] = array( 'sp_phone' => '+91 9812345688', 'first_name' => 'Asha' );
$GLOBALS['wa'] = array(); $GLOBALS['mails'] = array();
$row77 = array( 'id' => 'U-1', 'label' => 'Unlocking Power (Starter)', 'amount' => 9999, 'mode' => 'upi', 'name' => 'Asha Rani', 'email' => 'asha@example.com', 'phone' => '+91 9812345688', 'utr' => '412345678901' );
sp_g_new_account( 77, $row77 );
ok( 'a new account: both are emailed, nothing on WhatsApp before she pays', 2 === count( $GLOBALS['mails'] ) && array() === $sends() && 'pending' === sp_g_status( 77 ) );
$GLOBALS['mails'] = array();
sp_g_payment_sent( 77, $row77 ); sp_g_payment_sent( 77, $row77 );
$s = $sends();
ok( 'payment sent: she is told once by email and WhatsApp, Shashi each time', 3 === count( $GLOBALS['mails'] ) && 1 === count( $s ) && 'account_created' === $s[0][1]['trigger'] && array( 'Asha' ) === $s[0][1]['rows'][0]['values'] && '+91 9812345688' === $s[0][1]['rows'][0]['to'] );
unset( $GLOBALS['meta'][77] ); if ( $m ) { $GLOBALS['meta'][77] = $m; }
$r = call( '/admin/whatsapp', array( 'key' => '' ) );
ok( 'disconnect removes the key', false === $r['on'] && ! sp_g_whatsapp_on() );
list( $GLOBALS['opts'], $GLOBALS['page'] ) = $keep;

$asha = $GLOBALS['opts']['sp_g_webinar_regs'][0];
ok( 'registration gets a personal token', strlen( $asha['tok'] ) >= 20 );
$GLOBALS['mails'] = array();
$GLOBALS['opts']['sp_g_webinar_link'] = 'https://us06web.zoom.us/j/123?pwd=x';
$r2 = $asha; $r2['sent'] = array();
sp_g_webinar_send( '24h', $r2, sp_g_webinar() );
ok( 'reminder carries her own join page, not the Zoom link', false !== strpos( $GLOBALS['mails'][0][2], '/webinar/join/?t=' . $asha['tok'] ) && false === strpos( $GLOBALS['mails'][0][2], 'zoom.us' ) );
$j = call( '/webinar/join', array( 't' => 'short' ) );
ok( 'join: a cut-off link is refused', is_wp_error( $j ) );
$j = call( '/webinar/join', array( 't' => str_repeat( 'a', 24 ) ) );
ok( 'join: an unknown link is refused', is_wp_error( $j ) && 'sp_join' === $j->c );
$j = call( '/webinar/join', array( 't' => $asha['tok'] ) );
ok( 'join: before the start it says when it opens', is_array( $j ) && in_array( $j['state'], array( 'early', 'over', 'open' ), true ) && $j['opens'] === $st - 1800 );
ok( 'join: no meeting details before it opens', 'early' !== $j['state'] || ! isset( $j['sdk'] ) && ! isset( $j['app'] ) );
$GLOBALS['opts']['sp_g_webinar_regs'][1]['tok'] = 'unpaidtokenunpaidtoken12';
$j = call( '/webinar/join', array( 't' => 'unpaidtokenunpaidtoken12' ) );
ok( 'join: unpaid registrations are asked to wait for the payment check', is_wp_error( $j ) && 'sp_join_pay' === $j->c );
$sig = sp_g_zoom_sdk_sig( 'KEY123', 'SECRET456', '987654321' );
$pp  = explode( '.', $sig );
$pl  = json_decode( base64_decode( strtr( $pp[1], '-_', '+/' ) ), true );
ok( 'SDK signature is a valid HS256 token for this meeting', 3 === count( $pp ) && '987654321' === $pl['mn'] && 0 === $pl['role'] && 'KEY123' === $pl['appKey']
	&& rtrim( strtr( base64_encode( hash_hmac( 'sha256', $pp[0] . '.' . $pp[1], 'SECRET456', true ) ), '+/', '-_' ), '=' ) === $pp[2] && $pl['exp'] > time() );
unset( $GLOBALS['opts']['sp_g_webinar_link'] );
// join, pay, confirm (owner, 16 Dec 2026): no free membership
$GLOBALS['uid'] = 7;
$GLOBALS['meta'][7]['first_name'] = 'Asha';
$GLOBALS['meta'][7]['sp_phone'] = '+91 9814012345';
ok( 'an account from before approval existed counts as approved', 'approved' === sp_g_status( 7 ) );
delete_user_meta( 7, 'sp_plan' );
ok( '... but without a membership it opens nothing', 0 === sp_g_uid() && false === sp_g_me()['member'] );
$GLOBALS['meta'][7]['sp_status'] = 'pending';
$before = (int) sp_g_meta( 7, 'sp_points', 0 );
$GLOBALS['opts']['sp_g_upgrades'] = array();
ok( 'confirming somebody who chose nothing is refused', call( '/admin/approve', array( 'uid' => 7, 'action' => 'approve' ) ) instanceof WP_Error && 'pending' === sp_g_status( 7 ) );
$g = call( '/upgrade', array( 'plan' => 'gold' ) );
ok( 'above Rs 1 lakh goes by bank transfer', is_array( $g ) && 'bank' === $g['mode'] && 'unpaid' === $g['status'] );
$st = call( '/upgrade', array( 'plan' => 'starter' ) );
ok( 'Starter is paid by UPI', is_array( $st ) && 'upi' === $st['mode'] && 9999 === $st['amount'] );
ok( 'changing her mind while joining closes the first request', 'rejected' === $GLOBALS['opts']['sp_g_upgrades'][1]['status'] && call( '/upgrade/paid', array( 'id' => $g['id'], 'utr' => '412345678901' ) ) instanceof WP_Error );
$again = call( '/upgrade', array( 'plan' => 'starter' ) );
ok( 'asking again returns the same open request', $again['id'] === $st['id'] && 2 === count( $GLOBALS['opts']['sp_g_upgrades'] ) );
ok( 'the Rs 999 program can be chosen', 999 === call( '/upgrade', array( 'plan' => 'rrr' ) )['amount'] );
$st = call( '/upgrade', array( 'plan' => 'starter' ) );
ok( 'an unknown plan is refused', call( '/upgrade', array( 'plan' => 'free' ) ) instanceof WP_Error );
ok( 'a short UPI reference is refused', call( '/upgrade/paid', array( 'id' => $st['id'], 'utr' => '12' ) ) instanceof WP_Error );
$p = call( '/upgrade/paid', array( 'id' => $st['id'], 'utr' => '412345678901' ) );
ok( 'UPI reference saved for Shashi to check', is_array( $p ) && 'payment_sent' === $p['status'] );
$me = sp_g_me();
ok( 'paid but not confirmed: the portal stays shut, and she sees her request', 0 === sp_g_uid() && 'pending' === $me['status'] && empty( $me['ledger'] ) && 'payment_sent' === $me['upgrades'][0]['status'] && ! isset( $me['upgrades'][0]['utr'] ) );
ok( 'a bad end date is refused', call( '/admin/approve', array( 'uid' => 7, 'action' => 'approve', 'until' => '31/12/2027' ) ) instanceof WP_Error );
$GLOBALS['mails'] = array();
$r = call( '/admin/approve', array( 'uid' => 7, 'action' => 'approve', 'until' => '2027-12-31' ) );
ok( 'one confirm: payment, membership and account, one email', is_array( $r ) && 'approved' === sp_g_status( 7 ) && 7 === sp_g_uid() && 'starter' === get_user_meta( 7, 'sp_plan', true ) && '2027-12-31' === get_user_meta( 7, 'sp_plan_until', true ) && 'paid' === sp_g_my_requests( 7 )[0]['status'] && 1 === count( $GLOBALS['mails'] ) );
ok( '... with the welcome bonus, once', (int) sp_g_meta( 7, 'sp_points', 0 ) === $before + sp_g_conf()['signup_bonus'] );
ok( 'confirming twice is refused', call( '/admin/approve', array( 'uid' => 7, 'action' => 'approve' ) ) instanceof WP_Error );
$GLOBALS['meta'][7]['sp_plan_until'] = '2020-01-01';
ok( 'an ended membership closes the portal', 0 === sp_g_uid() );
$m = call( '/upgrade', array( 'plan' => 'mentor' ) );
$GLOBALS['mails'] = array();
$p = call( '/admin/upgrade', array( 'id' => $m['id'], 'action' => 'paid', 'until' => '' ) );
ok( 'a renewal marked paid opens it again, no second bonus', is_array( $p ) && 7 === sp_g_uid() && 1 === count( $GLOBALS['mails'] ) && (int) sp_g_meta( 7, 'sp_points', 0 ) === $before + sp_g_conf()['signup_bonus'] );
$GLOBALS['meta'][7]['sp_status'] = 'rejected';
ok( 'a declined account is not a member', 0 === sp_g_uid() && 'rejected' === sp_g_me()['status'] );
ok( 'the password sign-up is gone', ! isset( $GLOBALS['routes']['/register'] ) );
$GLOBALS['meta'][7]['sp_status'] = 'approved';
delete_user_meta( 7, 'sp_plan' );
// calendar invite and Google Calendar link (owner, 3 Dec 2026)
$GLOBALS['page'] = (object) array( 'post_status' => 'publish', 'post_content' => '<p>Title: Test, Webinar; One</p><p>Date: Saturday, 12 December 2026</p><p>Time: 7:00 PM IST</p><p>Duration: 90 minutes</p><p>Fee: 499</p>' );
$cw  = sp_g_webinar();
$cr  = array( 'id' => 'W-CAL01', 'first' => 'Asha', 'last' => 'Rani', 'email' => 'asha@example.com', 'tok' => 'abcdefghijklmnopqrstuvwx' );
$ics = sp_g_webinar_ics( $cr, $cw );
ok( 'invite: 7 PM IST is 13:30 UTC, 90 minutes long', false !== strpos( $ics, "DTSTART:20261212T133000Z\r\n" ) && false !== strpos( $ics, "DTEND:20261212T150000Z\r\n" ) );
ok( 'invite: a request to her own email, with her join page', false !== strpos( $ics, 'METHOD:REQUEST' ) && false !== strpos( str_replace( "\r\n ", '', $ics ), 'mailto:asha@example.com' ) && false !== strpos( str_replace( "\r\n ", '', $ics ), '/webinar/join/?t=abcdefghijklmnopqrstuvwx' ) );
ok( 'invite: commas and semicolons escaped', false !== strpos( $ics, 'SUMMARY:Test\, Webinar\; One' ) );
ok( 'invite: no line longer than 75 octets', max( array_map( 'strlen', explode( "\r\n", $ics ) ) ) <= 75 );
ok( 'invite: the same event every time (same UID)', preg_match( '/UID:(\S+)/', $ics, $u1 ) && preg_match( '/UID:(\S+)/', sp_g_webinar_ics( $cr, $cw ), $u2 ) && $u1[1] === $u2[1] );
$gc = sp_g_gcal_url( $cr, $cw );
ok( 'Google Calendar link has the right times', false !== strpos( $gc, 'calendar.google.com' ) && false !== strpos( $gc, 'dates=20261212T133000Z%2F20261212T150000Z' ) );
ok( 'no date, no invite', '' === sp_g_webinar_ics( $cr, array_merge( $cw, array( 'date' => '' ) ) ) );

/* sign-in codes on WhatsApp */
$GLOBALS['opts']['sp_g_smtp'] = array( 'host' => 'h', 'ok' => 1 );
$GLOBALS['opts']['sp_g_whatsapp_api'] = array( 'key' => $key );
unset( $GLOBALS['opts']['sp_g_wa_otp'], $GLOBALS['wa_refuse'], $GLOBALS['wa_down'] );
$GLOBALS['tr'] = array(); $GLOBALS['uid'] = 0; $GLOBALS['users'] = array(); $GLOBALS['staff'] = array();
$mob = array( 'cc' => '91', 'phone' => '98123 45600' );
$lastcode = function () use ( $sends ) { $s = $sends(); return $s ? end( $s )[1]['rows'][0]['values'][0] : ''; };
$again = function () { $GLOBALS['tr'] = array(); $GLOBALS['wa'] = array(); $GLOBALS['mails'] = array(); $GLOBALS['uid'] = 0; };
$GLOBALS['wa'] = array();
$r = call( '/otp/send', $mob );
ok( 'WhatsApp code: off until the template is approved', $r instanceof WP_Error && 'sp_otp_wa_off' === $r->get_error_code() && array() === $GLOBALS['wa'] );
sp_g_otp_wa_note( array( 'triggers' => array( 'login_otp' => 'template not approved by Meta yet' ) ) );
ok( '... still off while Meta has not approved it', ! sp_g_otp_wa_ready() );
sp_g_otp_wa_note( array( 'triggers' => array( 'login_otp' => '' ) ) );
ok( '... on by itself after that', sp_g_otp_wa_ready() );
$again();
$unknown = call( '/otp/send', $mob ); $c0 = $lastcode();
ok( 'a new number: gets a code on WhatsApp, no email', array( 'ok' => true, 'sent' => true ) === $unknown && 1 === count( $sends() ) && array() === $GLOBALS['mails'] );
ok( '... a wrong code opens nothing', call( '/otp/verify', $mob + array( 'code' => '000000' ) ) instanceof WP_Error );
$r = call( '/otp/verify', $mob + array( 'code' => $c0 ) );
ok( '... the right one leads to the details form, signed in as nobody', ! empty( $r['need_profile'] ) && strlen( $r['ticket'] ) >= 20 && 0 === $GLOBALS['uid'] );
$form = array( 'ticket' => $r['ticket'], 'first_name' => 'Neha', 'last_name' => 'K', 'email' => 'neha@example.com', 'plan' => 'starter', 'consent' => 1 );
ok( 'details: a made-up ticket is refused', call( '/otp/profile', array( 'ticket' => 'x' ) + $form ) instanceof WP_Error );
ok( 'details: no ticket is refused', call( '/otp/profile', array( 'ticket' => '' ) + $form ) instanceof WP_Error );
ok( 'details: a membership must be chosen', 'sp_plan' === call( '/otp/profile', array( 'plan' => '' ) + $form )->get_error_code() );
$GLOBALS['taken'] = 900;
ok( 'details: an email with an account never signs her in to it', 'sp_exists' === call( '/otp/profile', $form )->get_error_code() && 0 === $GLOBALS['uid'] );
$GLOBALS['taken'] = 0; $GLOBALS['mails'] = array(); $GLOBALS['opts']['sp_g_upgrades'] = array();
$r = call( '/otp/profile', $form );
ok( 'details: the account is made, closed, with her request to pay', is_array( $r ) && 'pending' === $r['status'] && 'unpaid' === $r['upgrades'][0]['status'] && 9999 === $r['upgrades'][0]['amount'] && '+91 9812345600' === get_user_meta( 600, 'sp_phone', true ) && 0 === sp_g_uid() && ! empty( $r['pay']['upi'] ) );
ok( 'details: the ticket works once', call( '/otp/profile', $form ) instanceof WP_Error );
$again(); $GLOBALS['tr'][ 'sp_g_otp_wa_' . wp_date( 'Ymd' ) ] = 60; call( '/otp/send', $mob );
ok( 'after 60 codes a day a new number has to wait - members do not', array() === $GLOBALS['wa'] );
$GLOBALS['users'] = array( '+91 9812345600' => array( 501 ) );
$GLOBALS['meta'][501] = array( 'sp_status' => 'approved', 'sp_points' => 0 );
$again();
$r = call( '/otp/send', $mob ); $c1 = $lastcode();
ok( 'a member: same answer, one WhatsApp with the code, no email', $unknown === $r && 1 === count( $sends() ) && 'login_otp' === $sends()[0][1]['trigger'] && 1 === preg_match( '/^\d{6}$/', $c1 ) && array() === $GLOBALS['mails'] );
ok( '... not twice in a minute', call( '/otp/send', $mob ) instanceof WP_Error && 1 === count( $sends() ) );
$bad = call( '/otp/verify', $mob + array( 'code' => '000000' ) );
ok( '... a wrong code does not sign in', $bad instanceof WP_Error && 0 === $GLOBALS['uid'] );
$r = call( '/otp/verify', $mob + array( 'code' => $c1 ) );
ok( '... the right one does, as her', is_array( $r ) && 501 === $GLOBALS['uid'] );
$GLOBALS['uid'] = 0;
ok( '... and only once', call( '/otp/verify', $mob + array( 'code' => $c1 ) ) instanceof WP_Error && 0 === $GLOBALS['uid'] );
$again(); call( '/otp/send', $mob ); $c1 = $lastcode();
for ( $i = 0; $i < 5; $i++ ) { call( '/otp/verify', $mob + array( 'code' => '000000' ) ); }
ok( 'five wrong tries end the code', call( '/otp/verify', $mob + array( 'code' => $c1 ) ) instanceof WP_Error && 0 === $GLOBALS['uid'] );
$x = call( '/otp/verify', array( 'cc' => '91', 'phone' => '9812345699', 'code' => '123456' ) );
ok( 'an unknown number and a wrong code get the same words', $x->get_error_message() === $bad->get_error_message() );
$again(); $GLOBALS['wa_refuse'] = 1; $r = call( '/otp/send', $mob ); unset( $GLOBALS['wa_refuse'] );
ok( 'WhatsApp refuses: the same code goes by email', $unknown === $r && 1 === count( $GLOBALS['mails'] ) && false !== strpos( $GLOBALS['mails'][0][2], $lastcode() ) );
$again(); $GLOBALS['tr'][ 'sp_g_otp_wa_' . wp_date( 'Ymd' ) ] = 100; call( '/otp/send', $mob );
ok( '100 codes a day on WhatsApp, then email', array() === $GLOBALS['wa'] && 1 === count( $GLOBALS['mails'] ) );
$again(); $GLOBALS['staff'] = array( 501 ); call( '/otp/send', $mob );
ok( 'a staff account never gets one', array() === $GLOBALS['wa'] && array() === $GLOBALS['mails'] );
$GLOBALS['staff'] = array(); $GLOBALS['users'] = array( '9812345600' => array( 501 ) );
$again(); call( '/otp/send', $mob );
ok( 'an old account with ten bare digits gets one too', 1 === count( $sends() ) && array() === $GLOBALS['mails'] );
$GLOBALS['users'] = array(); $GLOBALS['users']['+91 9812345600'] = array( 501, 502 ); $GLOBALS['meta'][502] = array( 'sp_status' => 'approved' );
$again(); call( '/otp/send', $mob );
ok( 'two members with one number: no guessing, they use email', array() === $GLOBALS['wa'] && array() === $GLOBALS['mails'] );
$again(); $r = call( '/otp/send', array( 'email' => 'asha@example.com' ) );
ok( 'the email code works as before', is_array( $r ) && 1 === count( $GLOBALS['mails'] ) && array() === $GLOBALS['wa'] );
// My Webinar: logging in with the number or email of a registration
$GLOBALS['page'] = (object) array( 'post_status' => 'publish', 'post_content' => '<p>Title: From Overwhelm to Clarity</p><p>Date: Sunday, 14 December 2026</p><p>Time: 7:00 PM IST</p><p>Fee: 0</p>' );
$GLOBALS['opts']['sp_g_webinar_regs'] = array();
$again();
$wr = array( 'name' => 'Asha Rani', 'cc' => '91', 'phone' => '9814012345', 'consent' => 1, 'email' => 'asha@example.com' );
$r = call( '/webinar/register', $wr );
call( '/webinar/register', array( 'name' => 'Neha', 'phone' => '9814099999', 'email' => 'neha@example.com' ) + $wr );
$m = call( '/webinar/mine', array( 'token' => $r['token'] ) );
ok( 'a new registration opens My Webinar at once, only her own', $r['id'] === $m['next']['id'] && $m['next']['in'] && '' !== $m['next']['gcal'] && array() === $m['past'] );
$x = call( '/webinar/register', $wr );
ok( '... registering again gives no login', ! empty( $x['again'] ) && ! isset( $x['token'] ) );
$wl = array( 'cc' => '91', 'phone' => '9814012345' );
$again(); $none = call( '/webinar/login', array( 'cc' => '91', 'phone' => '9814000001' ) );
ok( 'webinar login, unknown number: same answer, nothing sent', is_array( $none ) && array() === $GLOBALS['wa'] && array() === $GLOBALS['mails'] );
$again(); $x = call( '/webinar/login', $wl ); $c1 = $lastcode();
ok( 'webinar login: code on WhatsApp, same answer', $none === $x && 1 === count( $sends() ) && 1 === preg_match( '/^\d{6}$/', $c1 ) && array() === $GLOBALS['mails'] );
ok( '... not twice in a minute', call( '/webinar/login', $wl ) instanceof WP_Error );
ok( '... a wrong code does not open it', call( '/webinar/login/verify', $wl + array( 'code' => '000000' ) ) instanceof WP_Error );
ok( '... nor does her code with another number', call( '/webinar/login/verify', array( 'cc' => '91', 'phone' => '9814099999', 'code' => $c1 ) ) instanceof WP_Error );
$x = call( '/webinar/login/verify', $wl + array( 'code' => $c1 ) );
ok( '... the right one does, without a member account', is_array( $x ) && 40 === strlen( $x['token'] ) && $r['id'] === $x['next']['id'] && 0 === $GLOBALS['uid'] );
ok( '... and only once', call( '/webinar/login/verify', $wl + array( 'code' => $c1 ) ) instanceof WP_Error );
call( '/webinar/about', array( 'id' => $x['next']['id'], 'key' => $x['next']['key'], 'age' => '34', 'gender' => 'Woman', 'marital' => 'Married', 'city' => 'Mohali', 'occupation' => 'Teacher', 'concern' => 'Sleep', 'consent' => 1 ) );
$m = call( '/webinar/mine', array( 'token' => $x['token'] ) );
ok( 'her answers come back to her', '31-35' === $m['next']['about']['age'] && 'Sleep' === $m['next']['concern'] && ! isset( $m['next']['about']['consent'] ) );
$again(); call( '/webinar/login', array( 'email' => 'ASHA@example.com' ) );
ok( 'webinar login by email', array() === $GLOBALS['wa'] && 1 === count( $GLOBALS['mails'] ) && 'asha@example.com' === strtolower( $GLOBALS['mails'][0][0] ) );
$again(); $GLOBALS['wa_refuse'] = 1; call( '/webinar/login', $wl ); unset( $GLOBALS['wa_refuse'] );
ok( 'WhatsApp refuses: the code goes to the email of the registration', 1 === count( $GLOBALS['mails'] ) && 'asha@example.com' === $GLOBALS['mails'][0][0] );
$again(); $x = call( '/webinar/register', array( 'name' => 'Ritu', 'phone' => '9814011111', 'email' => 'ritu@example.com' ) + $wr );
call( '/webinar/mine', array( 'token' => $x['token'], 'logout' => 1 ) );
ok( 'logging out ends it; a made-up token opens nothing', call( '/webinar/mine', array( 'token' => $x['token'] ) ) instanceof WP_Error && call( '/webinar/mine', array( 'token' => str_repeat( 'a', 40 ) ) ) instanceof WP_Error );
$GLOBALS['page'] = $keep_page;
echo empty( $GLOBALS['fail'] ) ? "ALL PASS\n" : "SOME FAILED\n";
