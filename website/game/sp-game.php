<?php
/**
 * SP Game - Brain Game, Missions and Wallet for shashipallava.com.
 *
 * Runs as a Code Snippets snippet (scope: global). Published by
 * website/tools/push_game.py, which strips the opening tag. Everything that
 * decides points lives here, on the server: the browser only ever sees
 * questions without answers, and every award is checked against the bank,
 * the player's history and a daily cap. 1 point = Rs 1, so treat every
 * number below as money.
 *
 * Storage
 *   options    sp_g_bank (questions with answers), sp_g_js, sp_g_css,
 *              sp_g_requests (redeem requests), sp_g_reflections,
 *              sp_g_leads (call-back and 1:1 booking requests from the assistant)
 *   user meta  sp_points, sp_ledger, sp_phone, sp_tried, sp_correct,
 *              sp_day, sp_day_pts, sp_missions,
 *              sp_plan, sp_plan_until (paid membership, set by Shashi in Admin)
 *
 * Sign-in is passwordless: a 6-digit code sent to the member's email
 * (transients sp_otp_*). Staff accounts never sign in this way.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

/* ---------------------------------------------------------------- settings */

function sp_g_conf() {
	return array(
		'per_level'    => array( 1 => 1, 2 => 1, 3 => 1, 4 => 2, 5 => 2, 6 => 2, 7 => 3, 8 => 3, 9 => 4, 10 => 4 ),
		'daily_cap'    => 30,   // most points the Brain Game can award in one day
		'unlock'       => 15,   // distinct correct answers in a level to open the next
		'guest_levels' => 2,    // levels a visitor can play without an account
		'round'        => 10,
		'signup_bonus' => 10,
		'mission_max'  => 100,  // cap on any single mission's points, whatever the page says
		'min_redeem'   => 100,
		'mind_points'  => 2,    // every first right answer in the Mindset Challenge
		'mind_unlock'  => 8,    // of 12 per Mindset level
		'mind_levels'  => 5,
		'mind_guest'   => 1,
		'items'        => array( 'Personal Breakthrough with Shashi (1:1)', 'Unlocking Power (Starter)', 'The Rise Circle (Gold)', 'The Elite Inner Circle (Diamond)' ),
		// paid plans that open the missions; set per member in the Admin tab
		'plans'        => array(
			'rrr'     => 'Revive, Rise & Relive',
			'starter' => 'Unlocking Power (Starter)',
			'gold'    => 'The Rise Circle (Gold)',
			'diamond' => 'The Elite Inner Circle (Diamond)',
			'mentor'  => 'Personal Breakthrough with Shashi (1:1)',
		),
		// rupees; Gold follows the price of 10g of 24K gold, so it is an option the Admin tab can change
		'prices'       => array(
			'rrr'     => 999,
			'starter' => 9999,
			'gold'    => (int) get_option( 'sp_g_gold_price', 126150 ),
			'diamond' => 499999,
			'mentor'  => 14999,
		),
		'notify'       => 'shashipallava@gmail.com', // where call-back and booking requests go
		'otp_ttl'      => 10 * MINUTE_IN_SECONDS,
		'otp_tries'    => 5,
	);
}

/* ---------------------------------------------------------------- helpers */

function sp_g_bank() {
	static $bank = null;
	if ( null === $bank ) {
		$bank = get_option( 'sp_g_bank', array() );
		if ( ! is_array( $bank ) ) {
			$bank = array();
		}
	}
	return $bank;
}

function sp_g_meta( $uid, $key, $default ) {
	$v = get_user_meta( $uid, $key, true );
	return ( '' === $v || null === $v ) ? $default : $v;
}

function sp_g_today() {
	return wp_date( 'Y-m-d' );
}

/** add (or, negative, take) points and write the ledger line */
function sp_g_award( $uid, $delta, $note ) {
	$points = (int) sp_g_meta( $uid, 'sp_points', 0 ) + (int) $delta;
	update_user_meta( $uid, 'sp_points', $points );
	$ledger = sp_g_meta( $uid, 'sp_ledger', array() );
	array_unshift( $ledger, array( 't' => time(), 'd' => (int) $delta, 'n' => $note ) );
	update_user_meta( $uid, 'sp_ledger', array_slice( $ledger, 0, 150 ) );
	return $points;
}

/** the track a question belongs to: "iq" (Brain Game) or "mind" (Mindset Challenge) */
function sp_g_track( $q ) {
	return ( isset( $q['tr'] ) && 'mind' === $q['tr'] ) ? 'mind' : 'iq';
}

/** distinct correct answers per level of one track, and the highest level open */
function sp_g_progress( $uid, $track = 'iq' ) {
	$conf    = sp_g_conf();
	$mind    = ( 'mind' === $track );
	$levels  = $mind ? $conf['mind_levels'] : 10;
	$unlock  = $mind ? $conf['mind_unlock'] : $conf['unlock'];
	$bank    = sp_g_bank();
	$correct = $uid ? sp_g_meta( $uid, 'sp_correct', array() ) : array();
	$per     = array_fill( 1, $levels, 0 );
	$size    = array_fill( 1, $levels, 0 );
	foreach ( $bank as $qid => $q ) {
		if ( sp_g_track( $q ) !== $track ) {
			continue;
		}
		$lvl = (int) $q['l'];
		if ( $lvl < 1 || $lvl > $levels ) {
			continue;
		}
		$size[ $lvl ]++;
		if ( isset( $correct[ $qid ] ) ) {
			$per[ $lvl ]++;
		}
	}
	$open = $uid ? 1 : ( $mind ? $conf['mind_guest'] : $conf['guest_levels'] );
	if ( $uid ) {
		for ( $l = 1; $l < $levels; $l++ ) {
			if ( $per[ $l ] >= $unlock ) {
				$open = $l + 1;
			} else {
				break;
			}
		}
	}
	return array( 'correct' => $per, 'size' => $size, 'open' => $open, 'levels' => $levels, 'unlock' => $unlock );
}

function sp_g_day_left( $uid ) {
	$conf = sp_g_conf();
	if ( sp_g_meta( $uid, 'sp_day', '' ) !== sp_g_today() ) {
		return $conf['daily_cap'];
	}
	return max( 0, $conf['daily_cap'] - (int) sp_g_meta( $uid, 'sp_day_pts', 0 ) );
}

function sp_g_is_admin() {
	return current_user_can( 'manage_options' );
}

/** the member's paid plan; an end date in the past means it has lapsed */
function sp_g_plan( $uid ) {
	$plans = sp_g_conf()['plans'];
	$key   = $uid ? (string) sp_g_meta( $uid, 'sp_plan', '' ) : '';
	$until = $uid ? (string) sp_g_meta( $uid, 'sp_plan_until', '' ) : '';
	$live  = isset( $plans[ $key ] ) && ( '' === $until || $until >= sp_g_today() );
	return array( 'key' => $key, 'label' => isset( $plans[ $key ] ) ? $plans[ $key ] : '', 'until' => $until, 'active' => $live );
}

/** account approval (owner, 16 Dec 2026): a new account is "pending" - she pays,
    Shashi checks the payment - then "approved", or declined ("rejected").
    There is no free membership: approved without a live plan opens nothing.
    Accounts from before carry no flag: approved. */
function sp_g_status( $uid ) {
	if ( ! $uid ) {
		return '';
	}
	if ( user_can( $uid, 'edit_posts' ) ) {
		return 'approved';
	}
	$s = (string) sp_g_meta( $uid, 'sp_status', '' );
	return '' === $s ? 'approved' : $s;
}

/** the signed-in member, or 0: not confirmed by Shashi yet, or no live membership */
function sp_g_uid() {
	$uid = get_current_user_id();
	return $uid && 'approved' === sp_g_status( $uid ) && sp_g_is_member( $uid ) ? $uid : 0;
}

/** a new account: details saved, payment next. $row is the membership she chose. */
function sp_g_new_account( $uid, $row ) {
	update_user_meta( $uid, 'sp_status', 'pending' );
	update_user_meta( $uid, 'sp_applied', time() );
	$u    = get_userdata( $uid );
	$conc = sp_g_meta( $uid, 'sp_concern', array( 'text' => '' ) );
	wp_mail( sp_g_conf()['notify'], 'New membership application: ' . $u->display_name . ' - ' . $row['label'] . ' (not paid yet)',
		implode( "\n", array( $u->display_name . ' wants to join: ' . $row['label'] . ' (Rs ' . number_format( $row['amount'] ) . ').', '',
			'Email: ' . $u->user_email, 'WhatsApp: ' . sp_g_meta( $uid, 'sp_phone', '' ),
			'Occupation: ' . ( sp_g_meta( $uid, 'sp_occupation', '' ) ? sp_g_meta( $uid, 'sp_occupation', '' ) : '-' ),
			! empty( $conc['text'] ) ? "\nWhat she is going through (confidential):\n" . $conc['text'] : '', '',
			'bank' === $row['mode'] ? 'This is above the UPI limit: please send her the bank transfer details on WhatsApp.'
				: 'She has been shown the UPI payment step. You get another email when she sends the transaction ID.', '',
			'See it in Admin: ' . 'https://members.shashipallava.com/#/admin' ) ),
		array( 'Content-Type: text/plain; charset=UTF-8' ) );
	sp_g_mail( $u->user_email, 'One step left: your payment for ' . $row['label'],
		'Hi ' . get_user_meta( $uid, 'first_name', true ) . ",\n\nThank you for choosing " . $row['label'] . '. Your details are saved (request ' . $row['id'] . ").\n\n"
		. 'To complete it, pay Rs ' . number_format( $row['amount'] ) . ( 'bank' === $row['mode'] ? ' by bank transfer - Shashi sends you the details on WhatsApp' : ' by UPI' )
		. " and enter the transaction ID here: https://members.shashipallava.com/\n\n"
		. 'Shashi checks every payment herself. Your Member Portal opens once she has confirmed yours.' );
}

/** she has sent her payment reference: Shashi checks it, and she hears what happens next */
function sp_g_payment_sent( $uid, $r ) {
	$new = 'pending' === sp_g_status( $uid );
	wp_mail( sp_g_conf()['notify'], ( $new ? 'New member paid - please confirm: ' : 'Membership payment to check ' . $r['id'] . ': ' ) . $r['name'] . ' - ' . $r['label'],
		implode( "\n", array( $r['name'] . ' says they paid Rs ' . number_format( $r['amount'] ) . ' for ' . $r['label'] . '.', '',
			'Transaction ID: ' . $r['utr'], 'WhatsApp: ' . $r['phone'], 'Email: ' . $r['email'], '',
			( $new ? 'Check the money has arrived, then confirm the account: ' : 'Check it, then mark it paid: ' ) . 'https://members.shashipallava.com/#/admin-members' ) ),
		array( 'Content-Type: text/plain; charset=UTF-8' ) );
	if ( ! $new || sp_g_meta( $uid, 'sp_told', 0 ) ) {
		return;
	}
	update_user_meta( $uid, 'sp_told', 1 );
	$first = get_user_meta( $uid, 'first_name', true );
	sp_g_mail( $r['email'], 'We have your payment details - Shashi confirms your account next',
		'Hi ' . $first . ",\n\nThank you. We have your transaction ID " . $r['utr'] . ' for ' . $r['label'] . ".\n\n"
		. "Shashi checks the payment herself and then opens your account. You will get an email as soon as you can sign in to the Member Portal.\n\n"
		. 'If you would like to say hello in the meantime, message her on WhatsApp: https://wa.me/919876732099' );
	sp_g_whatsapp( 'account_created', array( $uid => array( 'to' => $r['phone'], 'values' => array( $first ), 'ref' => 'account-' . $uid ) ) );
}

/** one membership request, from sign-up or from inside the portal: U-XXXXX */
function sp_g_upgrade_open( $uid, $plan ) {
	$conf = sp_g_conf();
	$all  = get_option( 'sp_g_upgrades', array() );
	$live = sp_g_is_member( $uid );
	$hit  = null;
	foreach ( $all as &$r ) {
		if ( (int) $r['uid'] !== $uid || ! in_array( $r['status'], array( 'unpaid', 'payment_sent' ), true ) ) {
			continue;
		}
		if ( $r['plan'] === $plan ) {
			$hit = $hit ? $hit : $r; // the open one, again
		} elseif ( ! $live && 'unpaid' === $r['status'] ) {
			$r['status'] = 'rejected'; // somebody still joining changed her mind: one open request at a time
			$r['closed'] = time();
		}
	}
	unset( $r );
	if ( ! $hit ) {
		$u      = get_userdata( $uid );
		$amount = (int) $conf['prices'][ $plan ];
		$hit    = array( 'id' => 'U-' . strtoupper( wp_generate_password( 5, false ) ), 'uid' => $uid, 'name' => $u->display_name, 'email' => $u->user_email,
			'phone' => sp_g_meta( $uid, 'sp_phone', '' ), 'plan' => $plan, 'label' => $conf['plans'][ $plan ], 'amount' => $amount,
			'mode' => $amount > SP_G_UPI_MAX ? 'bank' : 'upi', 'status' => 'unpaid', 'utr' => '', 'at' => time(), 'fresh' => true );
		array_unshift( $all, array_diff_key( $hit, array( 'fresh' => 1 ) ) );
	}
	update_option( 'sp_g_upgrades', array_slice( $all, 0, 2000 ), false );
	return $hit;
}

/** her open request, newest first: the one Shashi confirms */
function sp_g_open_request( $uid ) {
	$hit = null;
	foreach ( get_option( 'sp_g_upgrades', array() ) as $r ) {
		if ( (int) $r['uid'] !== (int) $uid ) {
			continue;
		}
		if ( 'payment_sent' === $r['status'] ) {
			return $r;
		}
		if ( 'unpaid' === $r['status'] && ! $hit ) {
			$hit = $r;
		}
	}
	return $hit;
}

/** what she may see of her own requests */
function sp_g_my_requests( $uid ) {
	$ups = array();
	foreach ( get_option( 'sp_g_upgrades', array() ) as $r ) {
		if ( (int) $r['uid'] === (int) $uid ) {
			$ups[] = array_intersect_key( $r, array_flip( array( 'id', 'plan', 'label', 'amount', 'mode', 'status', 'at' ) ) );
		}
	}
	return array_slice( $ups, 0, 10 );
}

/** switch a membership on; a waiting account is confirmed with it. True when this opened the account. */
function sp_g_activate( $uid, $plan, $until ) {
	update_user_meta( $uid, 'sp_plan', $plan );
	update_user_meta( $uid, 'sp_plan_until', $until );
	$new = 'approved' !== sp_g_status( $uid );
	if ( $new ) {
		update_user_meta( $uid, 'sp_status', 'approved' );
		update_user_meta( $uid, 'sp_approved', time() );
	}
	$bonus = sp_g_conf()['signup_bonus'];
	if ( $new && $bonus && ! sp_g_meta( $uid, 'sp_bonus_given', 0 ) ) {
		sp_g_award( $uid, $bonus, 'Welcome bonus' );
		update_user_meta( $uid, 'sp_bonus_given', 1 );
	}
	$u     = get_userdata( $uid );
	$label = sp_g_conf()['plans'][ $plan ];
	$till  = $until ? ' until ' . $until : '';
	if ( $new ) {
		sp_g_mail( $u->user_email, 'Welcome - your account is confirmed',
			'Hi ' . get_user_meta( $uid, 'first_name', true ) . ",\n\nShashi has confirmed your payment and your account. Your " . $label . ' membership is active' . $till . ".\n\n"
			. "Sign in to your Member Portal: https://members.shashipallava.com/\n\n"
			. 'Use your WhatsApp number (' . sp_g_meta( $uid, 'sp_phone', '' ) . ') or this email address. We send you a one-time code, so there is no password to remember.' );
	}
	return $new;
}

/** missions are for paid members; staff can always see them */
function sp_g_is_member( $uid ) {
	return $uid && ( sp_g_is_admin() || sp_g_plan( $uid )['active'] );
}

/** "+91 9876543210" from a country code and a number, or a WP_Error */
function sp_g_phone( $cc, $num ) {
	$cc  = preg_replace( '/\D/', '', (string) $cc );
	$num = preg_replace( '/\D/', '', (string) $num );
	if ( '' === $cc ) {
		$cc = '91';
	}
	if ( '91' === $cc && 12 === strlen( $num ) && 0 === strpos( $num, '91' ) ) {
		$num = substr( $num, 2 );
	}
	// a trunk zero (098..., 07911...) is not dialled after the country code
	if ( 0 === strpos( $num, '0' ) ) {
		$num = substr( $num, 1 );
	}
	$ok = ( '91' === $cc ) ? preg_match( '/^[6-9]\d{9}$/', $num ) : preg_match( '/^\d{6,14}$/', $num );
	if ( strlen( $cc ) > 4 || ! $ok ) {
		return sp_g_err( 'sp_phone', '91' === $cc ? 'Please enter a valid 10-digit mobile number.' : 'Please enter a valid mobile number.' );
	}
	return '+' . $cc . ' ' . $num;
}

function sp_g_mail( $to, $subject, $body ) {
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	return wp_mail( $to, $subject, $body, $headers );
}

/* the last mail failure, shown in the Admin overview - mail is the one part
   the host can break without any error on the page */
add_action( 'wp_mail_failed', function ( $err ) {
	update_option( 'sp_g_mail_err', array( 'at' => time(), 'msg' => $err->get_error_message() ), false );
} );

/* Hostinger has PHP mail() switched off, so mail goes out over SMTP. The
   settings live in the option sp_g_smtp (host, port, secure, user, pass,
   from), set from the Admin tab - never in this file, which is in git. */
add_action( 'phpmailer_init', function ( $m ) {
	$c = get_option( 'sp_g_smtp', array() );
	if ( empty( $c['host'] ) ) {
		return;
	}
	$m->isSMTP();
	$m->Host       = $c['host'];
	$m->Port       = (int) $c['port'];
	$m->SMTPSecure = $c['secure'];
	$m->SMTPAuth   = true;
	$m->Username   = $c['user'];
	$m->Password   = $c['pass'];
	$m->setFrom( ! empty( $c['from'] ) ? $c['from'] : $c['user'], 'Shashi Pallava', false );
} );

/* Every email the site sends - sign-in codes, booking alerts, WordPress's own
   password mails - goes out in the Shashi Pallava look: a branded HTML body
   with the original text kept as the plain-text part, which spam filters
   expect to find. Mails that are already HTML are left alone. */
add_action( 'phpmailer_init', function ( $m ) {
	if ( 'text/plain' !== $m->ContentType || '' === trim( (string) $m->Body ) ) {
		return;
	}
	$text      = (string) $m->Body;
	$m->AltBody = $text;
	$m->Body    = sp_g_mail_html( (string) $m->Subject, $text );
	$m->isHTML( true );
	$m->CharSet = 'UTF-8';
}, 20 );

function sp_g_mail_html( $subject, $text ) {
	$home  = home_url( '/' );
	$logo  = 'https://shashipallava.com/wp-content/uploads/2026/09/sp-logo-full.png';
	$paras = array_filter( array_map( 'trim', preg_split( '/\R\s*\R/', $text ) ) );
	$body  = '';
	foreach ( $paras as $p ) {
		$body .= '<p style="margin:0 0 16px;font-size:16px;line-height:1.6;color:#2b2b2b">' . make_clickable( nl2br( esc_html( $p ) ) ) . '</p>';
	}
	$body = preg_replace( '/<a /', '<a style="color:#9a6b06;font-weight:600" ', $body );
	return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( $subject ) . '</title></head>'
		. '<body style="margin:0;padding:0;background:#f4f1ea;font-family:Arial,Helvetica,sans-serif">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ea;padding:24px 12px"><tr><td align="center">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:14px;overflow:hidden">'
		. '<tr><td align="center" style="background:#0a0a0b;padding:24px 20px"><a href="' . esc_url( $home ) . '"><img src="' . esc_url( $logo ) . '" width="96" alt="Shashi Pallava" style="display:block;border:0;width:96px;height:auto"></a>'
		. '</td></tr>'
		. '<tr><td style="padding:30px 30px 14px"><h1 style="margin:0 0 18px;font-size:21px;line-height:1.3;color:#0a0a0b">' . esc_html( $subject ) . '</h1>' . $body . '</td></tr>'
		. '<tr><td style="padding:0 30px 28px"><p style="margin:0;font-size:15px;color:#2b2b2b">Warmly,<br><b>Shashi Pallava</b><br><span style="color:#777">Life &amp; Relationship Coach</span></p></td></tr>'
		. '<tr><td style="background:#faf7f2;padding:18px 30px;border-top:1px solid #eee5d6"><p style="margin:0;font-size:12px;line-height:1.6;color:#777">'
		. '<a href="' . esc_url( $home ) . '" style="color:#9a6b06">shashipallava.com</a> &middot; <a href="https://www.instagram.com/ShashiPallava" style="color:#9a6b06">Instagram</a> &middot; <a href="https://wa.me/919876732099" style="color:#9a6b06">WhatsApp</a><br>'
		. 'Chandigarh, Punjab, India. You are getting this email because of your account or a request on shashipallava.com. '
		. 'To stop these emails, or to see, correct or delete your data, <a href="' . esc_url( home_url( '/policy/#your-rights' ) ) . '" style="color:#9a6b06">use the form on our privacy page</a> or simply reply to this email.</p></td></tr>'
		. '</table></td></tr></table></body></html>';
}

/** OTP sign-in only once the site has proved it can send mail */
function sp_g_otp_ready() {
	$c = get_option( 'sp_g_smtp', array() );
	return ! empty( $c['host'] ) && ! empty( $c['ok'] );
}

function sp_g_otp_key( $email ) {
	return 'sp_otp_' . md5( strtolower( trim( $email ) ) );
}

/* ---- the same code on WhatsApp: how members sign in, and how a new member
   starts (owner, 16 Dec 2026) - her number is proved before she fills anything in ---- */

/** on once piXelmart holds a Meta-approved template for login_otp; the answer is kept for an hour */
function sp_g_otp_wa_ready() {
	if ( ! sp_g_otp_ready() || ! sp_g_whatsapp_on() ) {
		return false;
	}
	$s = get_option( 'sp_g_wa_otp', array() );
	return ! empty( $s['ok'] );
}

/** ask piXelmart once an hour (from the five-minute run) whether login_otp can be sent */
function sp_g_otp_wa_check() {
	$s = get_option( 'sp_g_wa_otp', array() );
	if ( ! sp_g_whatsapp_on() || ( ! empty( $s['at'] ) && time() - $s['at'] < HOUR_IN_SECONDS ) ) {
		return;
	}
	$b = sp_g_whatsapp_call( 'status', array( 'triggers' => sp_g_whatsapp_triggers() ), '', 12 );
	if ( ! is_wp_error( $b ) ) {
		sp_g_otp_wa_note( $b );
	}
}
function sp_g_otp_wa_note( $b ) {
	$ready = array();
	foreach ( ( isset( $b['triggers'] ) && is_array( $b['triggers'] ) ? $b['triggers'] : array() ) as $k => $v ) {
		if ( '' === (string) $v ) {
			$ready[] = $k;
		}
	}
	update_option( 'sp_g_wa_otp', array( 'ok' => in_array( 'login_otp', $ready, true ), 'ready' => $ready, 'at' => time() ), true );
}
/** piXelmart said, within the hour, that this trigger has an approved template */
function sp_g_wa_ready( $trigger ) {
	$s = get_option( 'sp_g_wa_otp', array() );
	return sp_g_whatsapp_on() && ! empty( $s['ready'] ) && in_array( $trigger, $s['ready'], true );
}

/** every account with this number */
function sp_g_phone_owners( $phone ) {
	// the first accounts (October 2026) kept an Indian number as ten bare digits
	$as = 0 === strpos( $phone, '+91 ' ) ? array( $phone, substr( $phone, 4 ) ) : array( $phone );
	return get_users( array( 'meta_key' => 'sp_phone', 'meta_value' => $as, 'meta_compare' => 'IN', 'number' => 10 ) );
}

/** the one member who owns this number, or null: approved first, never staff, never a guess between two */
function sp_g_user_by_phone( $phone ) {
	$ok = $all = array();
	foreach ( sp_g_phone_owners( $phone ) as $u ) {
		if ( user_can( $u, 'edit_posts' ) ) {
			continue;
		}
		$all[] = $u;
		if ( 'approved' === sp_g_status( $u->ID ) ) {
			$ok[] = $u;
		}
	}
	return 1 === count( $ok ) ? $ok[0] : ( ! $ok && 1 === count( $all ) ? $all[0] : null );
}

/**
 * Send a sign-in code to a WhatsApp number. The answer is the same whether or not
 * the number is a member's, so nobody can use the form to find out who is one.
 * If WhatsApp does not take it, a member gets the same code by email.
 */
function sp_g_otp_send_phone( $phone ) {
	$key = sp_g_otp_key( 'tel:' . $phone );
	if ( get_transient( $key . '_cd' ) ) {
		return sp_g_err( 'sp_wait', 'A code was just sent. Please wait a minute before asking for another.', 429 );
	}
	// per visitor, and per number from everywhere: each message costs money and buzzes somebody's phone
	$n = (int) get_transient( $key . '_n' );
	if ( $n >= 5 || ! sp_g_throttle( 'otp', 8, HOUR_IN_SECONDS ) ) {
		return sp_g_err( 'sp_slow', 'Too many codes requested. Please try again in an hour.', 429 );
	}
	set_transient( $key . '_n', $n + 1, HOUR_IN_SECONDS );
	set_transient( $key . '_cd', 1, 50 );
	$user = sp_g_user_by_phone( $phone );
	// a number nobody has is a new member starting; two owners or a staff number get nothing
	if ( $user || ! sp_g_phone_owners( $phone ) ) {
		$conf = sp_g_conf();
		$code = (string) random_int( 100000, 999999 );
		set_transient( $key, array( 'h' => hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ), 'n' => 0, 'uid' => $user ? $user->ID : 0 ), $conf['otp_ttl'] );
		$sent = sp_g_otp_wa_code( $phone, $code, $user ? 100 : 60 );
		if ( ! $sent && $user ) {
			sp_g_otp_mail( $user->user_email, $code );
		}
	}
	return array( 'ok' => true, 'sent' => true );
}

/** the code itself on WhatsApp. Codes may use 100 of the day's 250 messages; the rest stay
    free for webinar reminders. The last 40 are for people we know (members, webinar
    registrations), so strangers' numbers can never lock them out. */
function sp_g_otp_wa_code( $phone, $code, $cap ) {
	$day  = 'sp_g_otp_wa_' . wp_date( 'Ymd' );
	$used = (int) get_transient( $day );
	if ( $used >= $cap ) {
		return false;
	}
	set_transient( $day, $used + 1, DAY_IN_SECONDS );
	$b    = sp_g_whatsapp_call( 'send', array( 'trigger' => 'login_otp', 'optin' => true, 'rows' => array( array( 'to' => $phone, 'values' => array( $code ), 'ref' => 'otp-' . wp_generate_password( 16, false ) ) ) ), '', 12 );
	$sent = ! is_wp_error( $b ) && ! empty( $b['rows'][0]['ok'] );
	if ( ! $sent ) {
		$why = is_wp_error( $b ) ? $b->get_error_message() : ( ! empty( $b['rows'][0]['error'] ) ? (string) $b['rows'][0]['error'] : 'not sent' );
		update_option( 'sp_g_whatsapp_err', array( 'at' => time(), 'msg' => 'login_otp: ' . $why ), false );
	}
	return $sent;
}

function sp_g_otp_mail( $email, $code ) {
	return sp_g_mail( $email, 'Your Shashi Pallava sign-in code: ' . $code,
		"Your sign-in code is: " . $code . "\n\nIt works for 10 minutes. If you did not ask for it, you can ignore this email.\n\nShashi Pallava\n" . home_url( '/' ) );
}

/** check a code sent to a number: one answer for every failure, for the same reason */
function sp_g_otp_verify_phone( $phone, $code ) {
	$key  = sp_g_otp_key( 'tel:' . $phone );
	$conf = sp_g_conf();
	$rec  = get_transient( $key );
	$no   = sp_g_err( 'sp_otp_bad', 'That code is not right, or it has expired. Try again, ask for a new one, or use your email.', 403 );
	if ( ! is_array( $rec ) || ! isset( $rec['uid'] ) ) {
		return $no;
	}
	if ( ! hash_equals( $rec['h'], hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ) ) ) {
		$rec['n']++;
		if ( $rec['n'] >= $conf['otp_tries'] ) {
			delete_transient( $key );
		} else {
			set_transient( $key, $rec, $conf['otp_ttl'] );
		}
		return $no;
	}
	delete_transient( $key );
	if ( ! $rec['uid'] ) {
		// her number is proved and she has no account: this ticket lets her fill in her details once
		$ticket = wp_generate_password( 40, false );
		set_transient( 'sp_join_' . md5( $ticket ), $phone, HOUR_IN_SECONDS );
		return array( 'need_profile' => true, 'ticket' => $ticket );
	}
	$user = get_userdata( $rec['uid'] );
	if ( ! $user || user_can( $user, 'edit_posts' ) ) {
		return $no;
	}
	return sp_g_sign_in( $user->ID );
}

/** log a member in and return the fresh state */
function sp_g_sign_in( $uid ) {
	wp_set_current_user( $uid );
	wp_set_auth_cookie( $uid, true, is_ssl() );
	return sp_g_me();
}

function sp_g_me() {
	$uid    = get_current_user_id();
	$status = sp_g_status( $uid );
	if ( $uid && 'approved' !== $status ) {
		$u = wp_get_current_user();
		return array( 'logged_in' => true, 'status' => $status, 'is_admin' => false, 'otp' => sp_g_otp_ready(), 'otp_wa' => sp_g_otp_wa_ready(),
			'upgrades' => sp_g_my_requests( $uid ), 'pay' => array( 'upi' => sp_g_webinar()['upi'], 'payee' => sp_g_webinar()['payee'], 'upi_max' => SP_G_UPI_MAX ),
			'name' => $u->display_name, 'email' => $u->user_email, 'phone' => sp_g_meta( $uid, 'sp_phone', '' ),
			'applied' => (int) sp_g_meta( $uid, 'sp_applied', 0 ), 'member' => false, 'points' => 0, 'plan' => '',
			'conf' => array_intersect_key( sp_g_conf(), array_flip( array( 'per_level', 'daily_cap', 'unlock', 'guest_levels', 'min_redeem', 'items', 'prices', 'mind_points', 'mind_unlock', 'mind_levels' ) ) ),
			'progress' => sp_g_progress( 0 ), 'progress_mind' => sp_g_progress( 0, 'mind' ) );
	}
	$out = array(
		'logged_in' => (bool) $uid,
		'status'    => $status,
		'is_admin'  => sp_g_is_admin(),
		'conf'      => array_intersect_key( sp_g_conf(), array_flip( array( 'per_level', 'daily_cap', 'unlock', 'guest_levels', 'min_redeem', 'items', 'prices', 'signup_bonus', 'mind_points', 'mind_unlock', 'mind_levels' ) ) ),
		'otp'       => sp_g_otp_ready(),
		'otp_wa'    => sp_g_otp_wa_ready(),
		'progress'  => sp_g_progress( $uid ),
		'progress_mind' => sp_g_progress( $uid, 'mind' ),
	);
	if ( $uid ) {
		$u                = wp_get_current_user();
		$out['name']      = $u->display_name;
		$out['email']     = $u->user_email;
		$out['joined']    = strtotime( $u->user_registered );
		$out['phone']     = sp_g_meta( $uid, 'sp_phone', '' );
		$out['occupation'] = sp_g_meta( $uid, 'sp_occupation', '' );
		$plan             = sp_g_plan( $uid );
		$out['member']    = sp_g_is_member( $uid );
		$out['plan']      = $plan['active'] ? $plan['label'] : '';
		$out['plan_until'] = $plan['active'] ? $plan['until'] : '';
		$out['missions_done'] = count( sp_g_meta( $uid, 'sp_missions', array() ) );
		$out['points']    = (int) sp_g_meta( $uid, 'sp_points', 0 );
		$out['day_left']  = sp_g_day_left( $uid );
		$out['ledger']    = array_slice( sp_g_meta( $uid, 'sp_ledger', array() ), 0, 40 );
		$mine             = array();
		foreach ( get_option( 'sp_g_requests', array() ) as $r ) {
			if ( (int) $r['uid'] === $uid ) {
				$mine[] = array_intersect_key( $r, array_flip( array( 'id', 'item', 'points', 'status', 'at' ) ) );
			}
		}
		$out['requests'] = array_slice( $mine, 0, 20 );
		$out['upgrades'] = sp_g_my_requests( $uid );
		$out['pay']      = array( 'upi' => sp_g_webinar()['upi'], 'payee' => sp_g_webinar()['payee'], 'upi_max' => SP_G_UPI_MAX );
	}
	return $out;
}

/** small per-IP throttle for the open endpoints */
function sp_g_throttle( $what, $limit, $seconds ) {
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'x';
	$key = 'sp_g_' . $what . '_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= $limit ) {
		return false;
	}
	set_transient( $key, $n + 1, $seconds );
	return true;
}

function sp_g_err( $code, $msg, $status = 400 ) {
	return new WP_Error( $code, $msg, array( 'status' => $status ) );
}

/* ---------------------------------------------------------------- missions page */

/**
 * The page with slug "missions" holds the month, written by hand:
 *   Month: October 2026
 *   Theme: ...
 *   Week 1 | 20 | Title | What to do
 * Points come from the page but are capped by mission_max.
 */
function sp_g_missions() {
	$page = get_page_by_path( 'missions' );
	if ( ! $page || 'publish' !== $page->post_status ) {
		return array( 'month' => '', 'theme' => '', 'weeks' => array() );
	}
	$text  = wp_strip_all_tags( str_replace( array( '</p>', '<br>', '<br />', '<br/>' ), "\n", $page->post_content ) );
	$month = '';
	$theme = '';
	$weeks = array();
	foreach ( preg_split( '/\r?\n/', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) as $line ) {
		$line = trim( $line );
		if ( 0 === stripos( $line, 'month:' ) ) {
			$month = trim( substr( $line, 6 ) );
		} elseif ( 0 === stripos( $line, 'theme:' ) ) {
			$theme = trim( substr( $line, 6 ) );
		} elseif ( preg_match( '/^week\s*(\d)\s*\|\s*(\d+)\s*\|\s*([^|]+)\|\s*(.+)$/i', $line, $m ) ) {
			$n       = (int) $m[1];
			$weeks[] = array(
				'week'   => $n,
				'id'     => sanitize_title( $month ) . '-w' . $n,
				'points' => min( (int) $m[2], sp_g_conf()['mission_max'] ),
				'title'  => trim( $m[3] ),
				'desc'   => trim( $m[4] ),
				'opens'  => 1 + 7 * ( $n - 1 ),
			);
		}
	}
	$day    = (int) wp_date( 'j' );
	$uid    = sp_g_uid();
	$member = sp_g_is_member( $uid );
	$done   = $uid ? sp_g_meta( $uid, 'sp_missions', array() ) : array();
	foreach ( $weeks as &$w ) {
		$w['label']  = 'Mission ' . $w['week'];
		$w['open']   = $day >= $w['opens'];
		$w['done']   = isset( $done[ $w['id'] ] );
		$w['locked'] = ! $member;
	}
	unset( $w );
	return array( 'month' => $month, 'theme' => $theme, 'weeks' => $weeks, 'member' => $member );
}

/** what the browser may see: the buttons for everyone, what is inside only for members */
function sp_g_missions_public() {
	$m = sp_g_missions();
	if ( ! $m['member'] ) {
		foreach ( $m['weeks'] as &$w ) {
			unset( $w['title'], $w['desc'] );
		}
		unset( $w );
	}
	return $m;
}

/* ---------------------------------------------------------------- REST */

/* The Member Portal on members.shashipallava.com calls this API from another
   subdomain. REST already answers any origin with credentials; admin-ajax
   (where the portal fetches its REST nonce) only answers allowed origins. */
add_filter( 'allowed_http_origins', function ( $origins ) {
	$origins[] = 'https://members.shashipallava.com';
	return $origins;
} );

/* The Member Space page (405) now sends everyone to the Member Portal
   (owner, 2 Dec 2026). Old links carried ?tab=...; each lands on the
   matching portal section. 302, so it can be undone by deleting this block;
   an administrator can still open the old page with ?stay=1. */
add_action( 'template_redirect', function () {
	if ( ! is_page( 'member-space' ) ) {
		return;
	}
	if ( isset( $_GET['stay'] ) && current_user_can( 'manage_options' ) ) {
		return;
	}
	$map = array(
		'pulse' => 'dashboard', 'brain' => 'learning', 'membership' => 'membership', 'levelup' => 'membership',
		'feed' => 'community', 'sessions' => 'live', 'programs' => 'membership', 'wins' => 'rewards',
		'ask' => 'help', 'challenges' => 'assignments', 'missions' => 'assignments',
	);
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	wp_redirect( 'https://members.shashipallava.com/' . ( isset( $map[ $tab ] ) ? '#/' . $map[ $tab ] : '' ), 302, 'Shashi Pallava' );
	exit;
} );

/* COOKIE_DOMAIN became .shashipallava.com on 2 Dec 2026 so one sign-in covers
   the portal too. Cookies set before that were host-only, and WordPress only
   clears the domain ones on logout - so clear the old kind as well, or a
   member could not log out until the old cookie expired. */
add_action( 'clear_auth_cookie', function () {
	if ( ! defined( 'COOKIE_DOMAIN' ) || ! COOKIE_DOMAIN || headers_sent() ) {
		return;
	}
	$past = time() - YEAR_IN_SECONDS;
	foreach ( array( AUTH_COOKIE, SECURE_AUTH_COOKIE, LOGGED_IN_COOKIE ) as $c ) {
		foreach ( array_unique( array( COOKIEPATH, SITECOOKIEPATH, ADMIN_COOKIE_PATH, PLUGINS_COOKIE_PATH ) ) as $path ) {
			setcookie( $c, ' ', $past, $path );
		}
	}
} );

/* ---- DPDP Act 2023: consent records ----
   Every form that collects personal data needs a clear, specific tick, and
   the website must be able to show later what the person agreed to, when,
   and under which version of the privacy notice (Section 6(10)). Bump
   SP_G_NOTICE whenever the policy page changes what we collect or why. */
if ( ! defined( 'SP_G_NOTICE' ) ) {
	define( 'SP_G_NOTICE', '2026-12-30b' );
}
/* above this a membership is paid by bank transfer: most UPI apps stop at Rs 1 lakh a day */
if ( ! defined( 'SP_G_UPI_MAX' ) ) {
	define( 'SP_G_UPI_MAX', 100000 );
}


/** the sign-up profile (owner, 2 Dec 2026): first and last name and mobile are
    required; occupation and "what you are going through" are optional, and the
    second is confidential to Shashi - stored on the user, shown only in Admin. */
/** the hidden field people never see. It was called "website" until 16 Dec 2026, and
    browsers fill a field of that name from the saved address, so real people were
    refused with "Please try again." Old pages still send it: it is ignored. */
function sp_g_bot( $req ) {
	return '' !== (string) $req->get_param( 'hp_x7' );
}

function sp_g_profile_fields( $req, $last_needed = true ) {
	$first = sanitize_text_field( (string) $req->get_param( 'first_name' ) );
	$last  = sanitize_text_field( (string) $req->get_param( 'last_name' ) );
	if ( '' === $first && '' === $last ) {
		// older forms send one name
		$parts = preg_split( '/\s+/', trim( sanitize_text_field( (string) $req->get_param( 'name' ) ) ), 2 );
		$first = isset( $parts[0] ) ? $parts[0] : '';
		$last  = isset( $parts[1] ) ? $parts[1] : '';
	}
	if ( strlen( $first ) < 2 ) {
		return sp_g_err( 'sp_first', $last_needed ? 'Please enter your first name.' : 'Please enter your name.' );
	}
	if ( $last_needed && strlen( $last ) < 1 ) {
		return sp_g_err( 'sp_last', 'Please enter your last name.' );
	}
	return array(
		'first'      => substr( $first, 0, 40 ),
		'last'       => substr( $last, 0, 40 ),
		'occupation' => substr( sanitize_text_field( (string) $req->get_param( 'occupation' ) ), 0, 80 ),
		'concern'    => substr( sanitize_textarea_field( (string) $req->get_param( 'concern' ) ), 0, 2000 ),
	);
}

function sp_g_save_profile( $uid, $f ) {
	update_user_meta( $uid, 'first_name', $f['first'] );
	update_user_meta( $uid, 'last_name', $f['last'] );
	if ( '' !== $f['occupation'] ) {
		update_user_meta( $uid, 'sp_occupation', $f['occupation'] );
	}
	if ( '' !== $f['concern'] ) {
		update_user_meta( $uid, 'sp_concern', array( 'text' => $f['concern'], 'at' => time() ) );
	}
}

/** the consent a form sent, or an error if the required tick is missing */
function sp_g_consent( $req, $purpose ) {
	if ( ! $req->get_param( 'consent' ) ) {
		return sp_g_err( 'sp_consent', 'Please tick the box to agree - we need your consent to use these details.' );
	}
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return array(
		'purpose' => $purpose,
		'updates' => (bool) $req->get_param( 'updates' ), // the optional tick: news about programs and offers
		'adult'   => true,                                // the required tick includes "I am 18 or older"
		'notice'  => SP_G_NOTICE,
		'at'      => time(),
		'ip'      => $ip ? substr( hash( 'sha256', $ip . wp_salt( 'nonce' ) ), 0, 16 ) : '',
	);
}

add_action( 'rest_api_init', function () {
	$ns     = 'sp/v1';
	$open   = '__return_true';
	$member = function () {
		return (bool) sp_g_uid(); // signed in and approved
	};
	$signed = function () {
		return is_user_logged_in();
	};
	$admin  = function () {
		return sp_g_is_admin();
	};

	register_rest_route( $ns, '/me', array( 'methods' => 'GET', 'permission_callback' => $open, 'callback' => function () {
		return sp_g_me();
	} ) );

	/* passwordless sign-in: 1) send a code to the email, 2) check it,
	   3) a new member adds a name and number once */
	register_rest_route( $ns, '/otp/send', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		if ( sp_g_bot( $req ) ) {
			return sp_g_err( 'sp_spam', 'Please try again.' );
		}
		if ( ! sp_g_otp_ready() ) {
			return sp_g_err( 'sp_otp_off', 'Code sign-in is not switched on yet. Please log in with your password.', 503 );
		}
		if ( $req->get_param( 'phone' ) ) {
			if ( ! sp_g_otp_wa_ready() ) {
				return sp_g_err( 'sp_otp_wa_off', 'WhatsApp codes are not available just now. Please use your email.', 503 );
			}
			$phone = sp_g_phone( $req->get_param( 'cc' ), $req->get_param( 'phone' ) );
			return is_wp_error( $phone ) ? $phone : sp_g_otp_send_phone( $phone );
		}
		$email = sanitize_email( (string) $req->get_param( 'email' ) );
		if ( ! is_email( $email ) ) {
			return sp_g_err( 'sp_email', 'Please enter a valid email address.' );
		}
		$key = sp_g_otp_key( $email );
		if ( get_transient( $key . '_cd' ) ) {
			return sp_g_err( 'sp_wait', 'A code was just sent. Please wait a minute before asking for another.', 429 );
		}
		if ( ! sp_g_throttle( 'otp', 8, HOUR_IN_SECONDS ) || ! sp_g_throttle( 'otp_' . $key, 5, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many codes requested. Please try again in an hour.', 429 );
		}
		$user = get_user_by( 'email', $email );
		if ( $user && user_can( $user, 'edit_posts' ) ) {
			return sp_g_err( 'sp_staff', 'This is a staff account - please sign in from wp-admin.', 403 );
		}
		$conf = sp_g_conf();
		$code = (string) wp_rand( 100000, 999999 );
		set_transient( $key, array( 'h' => hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ), 'n' => 0 ), $conf['otp_ttl'] );
		set_transient( $key . '_cd', 1, 50 );
		$sent = sp_g_otp_mail( $email, $code );
		if ( ! $sent ) {
			delete_transient( $key );
			delete_transient( $key . '_cd' );
			return sp_g_err( 'sp_mail', 'We could not send the email just now. Please try again in a minute.', 500 );
		}
		return array( 'ok' => true, 'sent' => true );
	} ) );

	register_rest_route( $ns, '/otp/verify', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$email = sanitize_email( (string) $req->get_param( 'email' ) );
		$code  = preg_replace( '/\D/', '', (string) $req->get_param( 'code' ) );
		if ( $req->get_param( 'phone' ) ) {
			$phone = sp_g_phone( $req->get_param( 'cc' ), $req->get_param( 'phone' ) );
			return is_wp_error( $phone ) ? $phone : sp_g_otp_verify_phone( $phone, $code );
		}
		$key   = sp_g_otp_key( $email );
		$conf  = sp_g_conf();
		$rec   = get_transient( $key );
		if ( ! is_array( $rec ) ) {
			return sp_g_err( 'sp_otp_gone', 'This code has expired. Please ask for a new one.', 403 );
		}
		if ( ! hash_equals( $rec['h'], hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ) ) ) {
			$rec['n']++;
			if ( $rec['n'] >= $conf['otp_tries'] ) {
				delete_transient( $key );
				return sp_g_err( 'sp_otp_many', 'Too many wrong tries. Please ask for a new code.', 403 );
			}
			set_transient( $key, $rec, $conf['otp_ttl'] );
			return sp_g_err( 'sp_otp_bad', 'That code is not right. Please check the email and try again.', 403 );
		}
		delete_transient( $key );
		$user = get_user_by( 'email', $email );
		if ( $user ) {
			if ( user_can( $user, 'edit_posts' ) ) {
				return sp_g_err( 'sp_staff', 'This is a staff account - please sign in from wp-admin.', 403 );
			}
			return sp_g_sign_in( $user->ID );
		}
		if ( sp_g_otp_wa_ready() ) {
			return sp_g_err( 'sp_start_wa', 'There is no account with this email yet. New here? Go back and start with your WhatsApp number.', 404 );
		}
		// WhatsApp codes are off: a verified email with no account yet - hold it while they add their name
		set_transient( $key . '_ok', 1, 20 * MINUTE_IN_SECONDS );
		return array( 'need_profile' => true );
	} ) );

	/* her details and the membership she chooses: the account is made, unpaid and
	   closed, and the answer carries the payment step. With WhatsApp codes on, the
	   number is the proved one (ticket); without them, the email is. */
	register_rest_route( $ns, '/otp/profile', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$email  = sanitize_email( (string) $req->get_param( 'email' ) );
		$ticket = (string) $req->get_param( 'ticket' );
		$tkey   = 'sp_join_' . md5( $ticket );
		$ekey   = sp_g_otp_key( $email ) . '_ok';
		if ( '' !== $ticket ) {
			$phone = get_transient( $tkey );
			if ( ! $phone ) {
				return sp_g_err( 'sp_otp_gone', 'That took a little long. Please verify your WhatsApp number again.', 403 );
			}
		} elseif ( sp_g_otp_wa_ready() || ! get_transient( $ekey ) ) {
			return sp_g_err( 'sp_otp_gone', 'Please start again with your WhatsApp number.', 403 );
		}
		$prof = sp_g_profile_fields( $req );
		if ( is_wp_error( $prof ) ) {
			return $prof;
		}
		if ( '' === $ticket ) {
			$phone = sp_g_phone( $req->get_param( 'cc' ), $req->get_param( 'phone' ) );
			if ( is_wp_error( $phone ) ) {
				return $phone;
			}
		}
		if ( ! is_email( $email ) ) {
			return sp_g_err( 'sp_email', 'Please enter a valid email address.' );
		}
		$conf = sp_g_conf();
		$plan = (string) $req->get_param( 'plan' );
		if ( ! isset( $conf['plans'][ $plan ] ) || empty( $conf['prices'][ $plan ] ) ) {
			return sp_g_err( 'sp_plan', 'Please choose a program or membership.' );
		}
		if ( ! sp_g_throttle( 'reg', 10, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many tries from here. Please try again in an hour.', 429 );
		}
		if ( email_exists( $email ) ) {
			// with a ticket only the number is proved, so this never signs her in to that account
			return sp_g_err( 'sp_exists', 'This email already has an account. Go back and choose "Log in with email".' );
		}
		if ( sp_g_phone_owners( $phone ) ) {
			return sp_g_err( 'sp_exists', 'This WhatsApp number already has an account. Please go back and log in.' );
		}
		$consent = sp_g_consent( $req, 'account' );
		if ( is_wp_error( $consent ) ) {
			return $consent;
		}
		delete_transient( '' !== $ticket ? $tkey : $ekey ); // once
		$login = sanitize_user( strstr( $email, '@', true ), true );
		$base  = $login ? $login : 'member';
		$login = $base;
		while ( username_exists( $login ) ) {
			$login = $base . wp_rand( 100, 9999 );
		}
		$uid = wp_insert_user( array(
			'user_login'   => $login,
			'user_email'   => $email,
			'user_pass'    => wp_generate_password( 32, true, true ), // never used: sign-in is by code
			'display_name' => $prof['first'] . ' ' . $prof['last'],
			'first_name'   => $prof['first'],
			'last_name'    => $prof['last'],
			'role'         => 'subscriber',
		) );
		if ( is_wp_error( $uid ) ) {
			return sp_g_err( 'sp_fail', $uid->get_error_message() );
		}
		update_user_meta( $uid, 'sp_status', 'pending' );
		update_user_meta( $uid, 'sp_phone', $phone );
		update_user_meta( $uid, 'sp_consent', $consent );
		sp_g_save_profile( $uid, $prof );
		update_user_meta( $uid, 'sp_points', 0 );
		sp_g_new_account( $uid, sp_g_upgrade_open( $uid, $plan ) );
		return sp_g_sign_in( $uid );
	} ) );

	/* email + password, for accounts that have one, while the site cannot send
	   codes. Signing up this way ended on 16 Dec 2026: no account without a payment. */
	register_rest_route( $ns, '/login', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		if ( ! sp_g_throttle( 'login', 12, 15 * MINUTE_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many attempts. Please wait 15 minutes.', 429 );
		}
		$user = wp_signon( array(
			'user_login'    => sanitize_text_field( (string) $req->get_param( 'email' ) ),
			'user_password' => (string) $req->get_param( 'password' ),
			'remember'      => true,
		), is_ssl() );
		if ( is_wp_error( $user ) ) {
			return sp_g_err( 'sp_login', 'Email or password is not right.', 403 );
		}
		wp_set_current_user( $user->ID );
		return sp_g_me();
	} ) );

	register_rest_route( $ns, '/logout', array( 'methods' => 'POST', 'permission_callback' => $signed, 'callback' => function () {
		wp_logout();
		return array( 'ok' => true );
	} ) );

	/* ten questions of a level, without answers */
	register_rest_route( $ns, '/quiz', array( 'methods' => 'GET', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$conf  = sp_g_conf();
		$track = ( 'mind' === $req->get_param( 'track' ) ) ? 'mind' : 'iq';
		$level = max( 1, min( 'mind' === $track ? $conf['mind_levels'] : 10, (int) $req->get_param( 'level' ) ) );
		$uid   = sp_g_uid();
		$prog  = sp_g_progress( $uid, $track );
		if ( $level > $prog['open'] ) {
			return sp_g_err( 'sp_locked', $uid ? 'This level is still locked.' : 'This level is for members.', 403 );
		}
		$tried = $uid ? sp_g_meta( $uid, 'sp_tried', array() ) : array();
		$fresh = array();
		$old   = array();
		foreach ( sp_g_bank() as $qid => $q ) {
			if ( (int) $q['l'] !== $level || sp_g_track( $q ) !== $track ) {
				continue;
			}
			if ( isset( $tried[ $qid ] ) ) {
				$old[] = $qid;
			} else {
				$fresh[] = $qid;
			}
		}
		shuffle( $fresh );
		shuffle( $old );
		$pick = array_slice( array_merge( $fresh, $old ), 0, $conf['round'] );
		$bank = sp_g_bank();
		$out  = array();
		foreach ( $pick as $qid ) {
			$q     = $bank[ $qid ];
			$out[] = array(
				'id'    => $qid,
				'q'     => $q['q'],
				'svg'   => isset( $q['svg'] ) ? $q['svg'] : '',
				'o'     => $q['o'],
				'kind'  => $q['k'],
				'fresh' => ! isset( $tried[ $qid ] ),
			);
		}
		return array( 'level' => $level, 'track' => $track, 'questions' => $out,
			'points_each' => 'mind' === $track ? $conf['mind_points'] : $conf['per_level'][ $level ] );
	} ) );

	/* check one answer; points only for a first attempt that is right */
	register_rest_route( $ns, '/answer', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$bank   = sp_g_bank();
		$qid    = (string) $req->get_param( 'id' );
		$choice = (int) $req->get_param( 'choice' );
		if ( ! isset( $bank[ $qid ] ) ) {
			return sp_g_err( 'sp_q', 'Unknown question.' );
		}
		$q     = $bank[ $qid ];
		$right = ( (int) $q['a'] === $choice );
		$out   = array( 'correct' => $right, 'answer' => (int) $q['a'], 'explain' => $q['e'], 'awarded' => 0 );
		$uid   = sp_g_uid();
		if ( ! $uid ) {
			return $out;
		}
		$conf  = sp_g_conf();
		$level = (int) $q['l'];
		$track = sp_g_track( $q );
		if ( $level > sp_g_progress( $uid, $track )['open'] ) {
			return sp_g_err( 'sp_locked', 'This level is still locked.', 403 );
		}
		$tried = sp_g_meta( $uid, 'sp_tried', array() );
		$first = ! isset( $tried[ $qid ] );
		if ( $first ) {
			$tried[ $qid ] = 1;
			update_user_meta( $uid, 'sp_tried', $tried );
		}
		if ( $right && $first ) {
			$correct         = sp_g_meta( $uid, 'sp_correct', array() );
			$correct[ $qid ] = 1;
			update_user_meta( $uid, 'sp_correct', $correct );
			$left = sp_g_day_left( $uid );
			$give = min( $left, 'mind' === $track ? $conf['mind_points'] : $conf['per_level'][ $level ] );
			if ( $give > 0 ) {
				$today = sp_g_today();
				$used  = ( sp_g_meta( $uid, 'sp_day', '' ) === $today ) ? (int) sp_g_meta( $uid, 'sp_day_pts', 0 ) : 0;
				update_user_meta( $uid, 'sp_day', $today );
				update_user_meta( $uid, 'sp_day_pts', $used + $give );
				sp_g_award( $uid, $give, ( 'mind' === $track ? 'Mindset Challenge' : 'Brain Game' ) . ' - level ' . $level );
				$out['awarded'] = $give;
			}
		}
		$out['first']    = $first;
		$out['points']   = (int) sp_g_meta( $uid, 'sp_points', 0 );
		$out['day_left'] = sp_g_day_left( $uid );
		$out['progress'] = sp_g_progress( $uid );
		$out['progress_mind'] = sp_g_progress( $uid, 'mind' );
		return $out;
	} ) );

	register_rest_route( $ns, '/missions', array( 'methods' => 'GET', 'permission_callback' => $open, 'callback' => function () {
		return sp_g_missions_public();
	} ) );

	/* "Talk to Shashi": a call-back or a 1:1 booking request, kept for the
	   Admin tab and emailed to Shashi */
	register_rest_route( $ns, '/contact', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		if ( sp_g_bot( $req ) ) {
			return sp_g_err( 'sp_spam', 'Please try again.' );
		}
		$kind  = ( 'book' === $req->get_param( 'kind' ) ) ? 'book' : 'call';
		$name  = sanitize_text_field( (string) $req->get_param( 'name' ) );
		$email = sanitize_email( (string) $req->get_param( 'email' ) );
		$topic = sanitize_text_field( (string) $req->get_param( 'topic' ) );
		$date  = sanitize_text_field( (string) $req->get_param( 'date' ) );
		$slot  = sanitize_text_field( (string) $req->get_param( 'slot' ) );
		$msg   = sanitize_textarea_field( (string) $req->get_param( 'message' ) );
		$phone = sp_g_phone( $req->get_param( 'cc' ), $req->get_param( 'phone' ) );
		if ( strlen( $name ) < 2 ) {
			return sp_g_err( 'sp_name', 'Please enter your name.' );
		}
		if ( is_wp_error( $phone ) ) {
			return $phone;
		}
		if ( '' !== $email && ! is_email( $email ) ) {
			return sp_g_err( 'sp_email', 'Please enter a valid email address, or leave it empty.' );
		}
		if ( 'book' === $kind ) {
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || $date < sp_g_today() ) {
				return sp_g_err( 'sp_date', 'Please choose a date from today onwards.' );
			}
		} else {
			$date = '';
		}
		$consent = sp_g_consent( $req, 'contact' );
		if ( is_wp_error( $consent ) ) {
			return $consent;
		}
		if ( ! sp_g_throttle( 'lead', 6, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many requests from here. Please try again later.', 429 );
		}
		$lead = array(
			'id' => 'R-' . strtoupper( wp_generate_password( 5, false ) ), 'kind' => $kind, 'uid' => get_current_user_id(),
			'name' => $name, 'phone' => $phone, 'email' => $email, 'topic' => substr( $topic, 0, 80 ),
			'date' => $date, 'slot' => substr( $slot, 0, 40 ), 'message' => substr( $msg, 0, 1500 ),
			'status' => 'new', 'at' => time(), 'consent' => $consent,
		);
		$all = get_option( 'sp_g_leads', array() );
		array_unshift( $all, $lead );
		update_option( 'sp_g_leads', array_slice( $all, 0, 1000 ), false );
		// staff can test the form without filling her inbox
		if ( ! ( sp_g_is_admin() && $req->get_param( 'dry' ) ) ) {
			$what  = 'book' === $kind ? '1:1 session booking request' : 'Call-back request';
			$lines = array( $what . ' from the website (' . $lead['id'] . ')', '', 'Name: ' . $name, 'Phone: ' . $phone );
			if ( $email ) {
				$lines[] = 'Email: ' . $email;
			}
			if ( $topic ) {
				$lines[] = 'About: ' . $topic;
			}
			if ( $date ) {
				$lines[] = 'Preferred date: ' . $date . ( $slot ? ', ' . $slot : '' );
			}
			if ( $msg ) {
				$lines[] = '';
				$lines[] = $msg;
			}
			$lines[] = '';
			$lines[] = 'WhatsApp: https://wa.me/' . preg_replace( '/\D/', '', $phone );
			$lines[] = 'All requests: ' . home_url( '/#play' ) . ' (Admin tab)';
			$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
			if ( $email ) {
				$headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
			}
			wp_mail( sp_g_conf()['notify'], $what . ': ' . $name, implode( "\n", $lines ), $headers );
		}
		return array( 'ok' => true, 'id' => $lead['id'] );
	} ) );

	register_rest_route( $ns, '/mission', array( 'methods' => 'POST', 'permission_callback' => $member, 'callback' => function ( $req ) {
		$id   = sanitize_title( (string) $req->get_param( 'id' ) );
		$note = sanitize_textarea_field( (string) $req->get_param( 'reflection' ) );
		$hit  = null;
		foreach ( sp_g_missions()['weeks'] as $w ) {
			if ( $w['id'] === $id ) {
				$hit = $w;
			}
		}
		if ( ! $hit ) {
			return sp_g_err( 'sp_m', 'This mission is not running.' );
		}
		if ( ! sp_g_is_member( sp_g_uid() ) ) {
			return sp_g_err( 'sp_m_member', 'Missions are for paid members. Join a program or membership to take part.', 403 );
		}
		if ( ! $hit['open'] ) {
			return sp_g_err( 'sp_m_wait', 'This mission opens on day ' . $hit['opens'] . ' of the month.' );
		}
		if ( $hit['done'] ) {
			return sp_g_err( 'sp_m_done', 'You have already completed this mission.' );
		}
		if ( mb_strlen( $note ) < 20 ) {
			return sp_g_err( 'sp_m_note', 'Write at least a line or two about how it went.' );
		}
		$uid          = get_current_user_id();
		$done         = sp_g_meta( $uid, 'sp_missions', array() );
		$done[ $id ]  = time();
		update_user_meta( $uid, 'sp_missions', $done );
		$all = get_option( 'sp_g_reflections', array() );
		array_unshift( $all, array( 'uid' => $uid, 'name' => wp_get_current_user()->display_name, 'mission' => $hit['title'], 'id' => $id, 'note' => $note, 'at' => time() ) );
		update_option( 'sp_g_reflections', array_slice( $all, 0, 1000 ), false );
		$points = sp_g_award( $uid, $hit['points'], 'Mission - ' . $hit['title'] );
		return array( 'ok' => true, 'awarded' => $hit['points'], 'points' => $points );
	} ) );

	register_rest_route( $ns, '/redeem', array( 'methods' => 'POST', 'permission_callback' => $member, 'callback' => function ( $req ) {
		$conf   = sp_g_conf();
		$uid    = get_current_user_id();
		$item   = (string) $req->get_param( 'item' );
		$points = (int) $req->get_param( 'points' );
		$have   = (int) sp_g_meta( $uid, 'sp_points', 0 );
		if ( ! in_array( $item, $conf['items'], true ) ) {
			return sp_g_err( 'sp_item', 'Please choose what to use the points for.' );
		}
		if ( $points < $conf['min_redeem'] ) {
			return sp_g_err( 'sp_min', 'You can redeem from ' . $conf['min_redeem'] . ' points.' );
		}
		if ( $points > $have ) {
			return sp_g_err( 'sp_more', 'You have ' . $have . ' points.' );
		}
		$u    = wp_get_current_user();
		$code = 'SP-' . strtoupper( wp_generate_password( 6, false ) );
		$reqs = get_option( 'sp_g_requests', array() );
		array_unshift( $reqs, array(
			'id' => $code, 'uid' => $uid, 'name' => $u->display_name, 'email' => $u->user_email,
			'phone' => sp_g_meta( $uid, 'sp_phone', '' ), 'item' => $item, 'points' => $points,
			'status' => 'pending', 'at' => time(),
		) );
		update_option( 'sp_g_requests', array_slice( $reqs, 0, 2000 ), false );
		$left = sp_g_award( $uid, -$points, 'Redeem ' . $code . ' - ' . $item . ' (on hold)' );
		return array( 'ok' => true, 'code' => $code, 'points' => $left );
	} ) );

	/* ---- admin ---- */
	register_rest_route( $ns, '/admin/overview', array( 'methods' => 'GET', 'permission_callback' => $admin, 'callback' => function () {
		$members = count_users();
		return array(
			'requests'    => array_slice( get_option( 'sp_g_requests', array() ), 0, 100 ),
			'reflections' => array_slice( get_option( 'sp_g_reflections', array() ), 0, 60 ),
			'leads'       => array_slice( get_option( 'sp_g_leads', array() ), 0, 100 ),
			'visitors'    => array_slice( get_option( 'sp_g_visitors', array() ), 0, 50 ),
			'visitors_n'  => count( get_option( 'sp_g_visitors', array() ) ),
			'privacy'     => array_slice( get_option( 'sp_g_privacy', array() ), 0, 50 ),
			'webinar_regs' => array_slice( get_option( 'sp_g_webinar_regs', array() ), 0, 500 ),
			'webinar_n'   => count( get_option( 'sp_g_webinar_regs', array() ) ),
			'webinar'     => sp_g_webinar(),
			'webinar_link' => get_option( 'sp_g_webinar_link', '' ),
			// never the key: only which number, and the last refusal
			'whatsapp'    => array_intersect_key( (array) get_option( 'sp_g_whatsapp_api', array() ), array_flip( array( 'tail', 'phone' ) ) ) + array( 'err' => get_option( 'sp_g_whatsapp_err', null ) ),
			'webinar_start' => sp_g_webinar_start(),
			'webinar_key' => sp_g_webinar_key(),
			'webinar_minutes' => sp_g_webinar_minutes( sp_g_webinar() ),
			'webinar_zoom' => sp_g_webinar_zoom_public(),
			'mail_err'    => get_option( 'sp_g_mail_err', null ),
			// never the password: only who the site sends as, and whether the test mail went
			'smtp'        => array_intersect_key( (array) get_option( 'sp_g_smtp', array() ), array_flip( array( 'host', 'port', 'secure', 'user', 'from', 'ok' ) ) ),
			'plans'       => sp_g_conf()['plans'],
			'prices'      => sp_g_conf()['prices'],
			'paid'        => count( get_users( array( 'meta_key' => 'sp_plan', 'meta_compare' => 'EXISTS', 'fields' => 'ID' ) ) ),
			'members'     => isset( $members['avail_roles']['subscriber'] ) ? $members['avail_roles']['subscriber'] : 0,
			'bank'        => count( sp_g_bank() ),
			'pending'     => array_map( function ( $u ) {
				$c = sp_g_meta( $u->ID, 'sp_concern', array( 'text' => '' ) );
				$q = sp_g_open_request( $u->ID );
				return array( 'request' => $q ? array_intersect_key( $q, array_flip( array( 'id', 'label', 'amount', 'mode', 'status', 'utr' ) ) ) : null, 'uid' => $u->ID, 'name' => $u->display_name, 'email' => $u->user_email, 'phone' => sp_g_meta( $u->ID, 'sp_phone', '' ),
					'occupation' => sp_g_meta( $u->ID, 'sp_occupation', '' ), 'concern' => $c['text'], 'status' => sp_g_status( $u->ID ),
					'at' => (int) sp_g_meta( $u->ID, 'sp_applied', strtotime( $u->user_registered ) ) );
			}, get_users( array( 'meta_key' => 'sp_status', 'meta_value' => 'pending', 'number' => 100, 'orderby' => 'registered', 'order' => 'DESC' ) ) ),
			'upgrades'    => array_slice( get_option( 'sp_g_upgrades', array() ), 0, 100 ),
		);
	} ) );

	register_rest_route( $ns, '/admin/request', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$id     = (string) $req->get_param( 'id' );
		$action = (string) $req->get_param( 'action' );
		$reqs   = get_option( 'sp_g_requests', array() );
		foreach ( $reqs as &$r ) {
			if ( $r['id'] !== $id ) {
				continue;
			}
			if ( 'pending' !== $r['status'] ) {
				return sp_g_err( 'sp_done', 'Already ' . $r['status'] . '.' );
			}
			if ( 'done' === $action ) {
				$r['status'] = 'done';
			} elseif ( 'reject' === $action ) {
				$r['status'] = 'rejected';
				sp_g_award( (int) $r['uid'], (int) $r['points'], 'Refund ' . $r['id'] );
			} else {
				return sp_g_err( 'sp_action', 'Unknown action.' );
			}
			$r['closed'] = time();
			update_option( 'sp_g_requests', $reqs, false );
			return array( 'ok' => true, 'status' => $r['status'] );
		}
		return sp_g_err( 'sp_none', 'No such request.', 404 );
	} ) );

	register_rest_route( $ns, '/admin/lead', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$id  = (string) $req->get_param( 'id' );
		$all = get_option( 'sp_g_leads', array() );
		foreach ( $all as &$l ) {
			if ( $l['id'] === $id ) {
				$l['status'] = 'done';
				$l['closed'] = time();
				update_option( 'sp_g_leads', $all, false );
				return array( 'ok' => true );
			}
		}
		return sp_g_err( 'sp_none', 'No such request.', 404 );
	} ) );

	/* mail: save the SMTP settings and prove them with a test email */
	register_rest_route( $ns, '/admin/smtp', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$c = array(
			'host'   => sanitize_text_field( (string) $req->get_param( 'host' ) ),
			'port'   => (int) $req->get_param( 'port' ),
			'secure' => in_array( $req->get_param( 'secure' ), array( 'ssl', 'tls' ), true ) ? $req->get_param( 'secure' ) : 'ssl',
			'user'   => sanitize_text_field( (string) $req->get_param( 'user' ) ),
			'pass'   => (string) $req->get_param( 'pass' ),
			'from'   => sanitize_email( (string) $req->get_param( 'from' ) ),
			'ok'     => false,
		);
		if ( '' === $c['host'] || ! $c['port'] || '' === $c['user'] || '' === $c['pass'] ) {
			return sp_g_err( 'sp_smtp', 'Host, port, user and password are all needed.' );
		}
		update_option( 'sp_g_smtp', $c, false );
		delete_option( 'sp_g_mail_err' );
		$to   = (string) $req->get_param( 'test_to' );
		$sent = sp_g_mail( is_email( $to ) ? $to : sp_g_conf()['notify'], 'Shashi Pallava website: email is working',
			"This test email means the website can send sign-in codes and booking alerts.\n" . home_url( '/' ) );
		$c['ok'] = (bool) $sent;
		update_option( 'sp_g_smtp', $c, false );
		$err = get_option( 'sp_g_mail_err', null );
		return array( 'ok' => $c['ok'], 'otp' => sp_g_otp_ready(), 'error' => $err ? $err['msg'] : '' );
	} ) );

	/* members: find someone, then set or clear their paid plan */
	register_rest_route( $ns, '/admin/users', array( 'methods' => 'GET', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$q    = trim( sanitize_text_field( (string) $req->get_param( 'q' ) ) );
		$args = array( 'number' => 25, 'role__in' => array( 'subscriber' ), 'orderby' => 'registered', 'order' => 'DESC' );
		$digits = preg_replace( '/\D/', '', $q );
		if ( '' === $q ) {
			$args['meta_key'] = 'sp_plan';
		} elseif ( strlen( $digits ) >= 5 && strlen( $digits ) >= strlen( $q ) - 3 ) {
			$args['meta_query'] = array( array( 'key' => 'sp_phone', 'value' => $digits, 'compare' => 'LIKE' ) );
		} else {
			$args['search']         = '*' . $q . '*';
			$args['search_columns'] = array( 'user_email', 'display_name', 'user_login' );
		}
		$out = array();
		foreach ( get_users( $args ) as $u ) {
			$plan  = sp_g_plan( $u->ID );
			$out[] = array( 'uid' => $u->ID, 'name' => $u->display_name, 'email' => $u->user_email,
				'phone' => sp_g_meta( $u->ID, 'sp_phone', '' ), 'plan' => $plan['key'], 'until' => $plan['until'],
				'active' => $plan['active'], 'points' => (int) sp_g_meta( $u->ID, 'sp_points', 0 ),
				'occupation' => sp_g_meta( $u->ID, 'sp_occupation', '' ), 'status' => sp_g_status( $u->ID ),
				'concern' => sp_g_meta( $u->ID, 'sp_concern', array( 'text' => '' ) )['text'] );
		}
		return $out;
	} ) );

	register_rest_route( $ns, '/admin/plan', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$uid   = (int) $req->get_param( 'uid' );
		$plan  = (string) $req->get_param( 'plan' );
		$until = (string) $req->get_param( 'until' );
		$user  = get_userdata( $uid );
		if ( ! $user || user_can( $user, 'edit_posts' ) ) {
			return sp_g_err( 'sp_none', 'No such member.', 404 );
		}
		if ( '' === $plan ) {
			delete_user_meta( $uid, 'sp_plan' );
			delete_user_meta( $uid, 'sp_plan_until' );
			return array( 'ok' => true, 'plan' => '' );
		}
		if ( ! isset( sp_g_conf()['plans'][ $plan ] ) ) {
			return sp_g_err( 'sp_plan', 'Unknown plan.' );
		}
		if ( '' !== $until && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) ) {
			return sp_g_err( 'sp_until', 'End date must look like 2027-04-30, or be empty.' );
		}
		sp_g_activate( $uid, $plan, $until ); // a waiting account is confirmed with it, and told
		return array( 'ok' => true, 'plan' => $plan, 'until' => $until );
	} ) );

	/* a sample of what members receive, to check the look and the spam score */
	/* confirm a new account - her payment is marked paid, her membership and the
	   portal open, she gets the welcome bonus and an email - or decline it */
	register_rest_route( $ns, '/admin/approve', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$uid   = (int) $req->get_param( 'uid' );
		$act   = (string) $req->get_param( 'action' );
		$until = (string) $req->get_param( 'until' );
		$u     = $uid ? get_userdata( $uid ) : null;
		if ( ! $u || 'pending' !== sp_g_status( $uid ) && 'rejected' !== sp_g_status( $uid ) ) {
			return sp_g_err( 'sp_none', 'This account is not waiting for you.', 404 );
		}
		if ( '' !== $until && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) ) {
			return sp_g_err( 'sp_until', 'End date must look like 2027-12-31, or be empty.' );
		}
		$first = get_user_meta( $uid, 'first_name', true );
		$q     = sp_g_open_request( $uid );
		$close = function ( $to ) use ( $uid ) {
			$all = get_option( 'sp_g_upgrades', array() );
			foreach ( $all as &$r ) {
				if ( (int) $r['uid'] === $uid && in_array( $r['status'], array( 'unpaid', 'payment_sent' ), true ) ) {
					$r['status'] = $to === $r['id'] ? 'paid' : 'rejected';
					$r['closed'] = time();
				}
			}
			unset( $r );
			update_option( 'sp_g_upgrades', $all, false );
		};
		if ( 'approve' === $act ) {
			if ( ! $q ) {
				return sp_g_err( 'sp_noplan', 'She has not chosen a membership. Find her under Paid members and set one - that confirms the account.' );
			}
			$close( $q['id'] );
			sp_g_activate( $uid, $q['plan'], $until );
			return array( 'ok' => true, 'status' => 'approved' );
		}
		if ( 'reject' === $act ) {
			update_user_meta( $uid, 'sp_status', 'rejected' );
			$close( '' );
			sp_g_mail( $u->user_email, 'About your membership request',
				'Hi ' . $first . ",\n\nThank you for your interest. Shashi was not able to approve this request for now.\n\n"
				. "If you have already paid, think this is a mistake, or would like to talk, simply reply to this email or message her on WhatsApp: https://wa.me/919876732099" );
			return array( 'ok' => true, 'status' => 'rejected' );
		}
		return sp_g_err( 'sp_action', 'Unknown action.' );
	} ) );

	/* choose a membership and pay - while joining, after one has ended, or to
	   change it: UPI up to Rs 1 lakh, bank transfer above (Shashi shares the
	   details); Shashi confirms it */
	$joining = function () {
		return is_user_logged_in() && 'rejected' !== sp_g_status( get_current_user_id() );
	};
	register_rest_route( $ns, '/upgrade', array( 'methods' => 'POST', 'permission_callback' => $joining, 'callback' => function ( $req ) {
		$plan = (string) $req->get_param( 'plan' );
		$conf = sp_g_conf();
		if ( ! isset( $conf['plans'][ $plan ] ) || empty( $conf['prices'][ $plan ] ) ) {
			return sp_g_err( 'sp_plan', 'Please choose a program or membership.' );
		}
		if ( ! sp_g_throttle( 'upgrade', 10, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many requests. Please try again later.', 429 );
		}
		$row = sp_g_upgrade_open( get_current_user_id(), $plan );
		if ( ! empty( $row['fresh'] ) ) {
			wp_mail( $conf['notify'], 'Membership request ' . $row['id'] . ': ' . $row['name'] . ' - ' . $row['label'],
				implode( "\n", array( $row['name'] . ' wants ' . $row['label'] . ' (Rs ' . number_format( $row['amount'] ) . ').', '',
					'WhatsApp: ' . $row['phone'] . ' - https://wa.me/' . preg_replace( '/\D/', '', $row['phone'] ), 'Email: ' . $row['email'], '',
					'bank' === $row['mode'] ? 'This is above the UPI limit: please send her the bank transfer details on WhatsApp.' : 'She has been shown the UPI payment step. You will get another email when she sends the transaction ID.',
					'', 'See it in Admin: ' . 'https://members.shashipallava.com/#/admin' ) ),
				array( 'Content-Type: text/plain; charset=UTF-8' ) );
		}
		unset( $row['fresh'] );
		return $row + array( 'upi' => sp_g_webinar()['upi'], 'payee' => sp_g_webinar()['payee'] );
	} ) );

	register_rest_route( $ns, '/upgrade/paid', array( 'methods' => 'POST', 'permission_callback' => $joining, 'callback' => function ( $req ) {
		$id  = strtoupper( sanitize_text_field( (string) $req->get_param( 'id' ) ) );
		$utr = preg_replace( '/[^A-Za-z0-9]/', '', (string) $req->get_param( 'utr' ) );
		if ( strlen( $utr ) < 6 || strlen( $utr ) > 30 ) {
			return sp_g_err( 'sp_utr', 'Please enter the transaction ID (UTR) shown in your payment app.' );
		}
		$all = get_option( 'sp_g_upgrades', array() );
		foreach ( $all as &$r ) {
			if ( $r['id'] === $id && (int) $r['uid'] === get_current_user_id() ) {
				if ( 'rejected' === $r['status'] ) {
					return sp_g_err( 'sp_closed', 'This request was closed. Please choose your membership again.', 409 );
				}
				if ( 'paid' === $r['status'] ) {
					return array( 'ok' => true, 'status' => 'paid' );
				}
				$r['utr']     = $utr;
				$r['status']  = 'payment_sent';
				$r['paid_at'] = time();
				update_option( 'sp_g_upgrades', $all, false );
				sp_g_payment_sent( (int) $r['uid'], $r );
				return array( 'ok' => true, 'status' => 'payment_sent' );
			}
		}
		return sp_g_err( 'sp_none', 'We could not find that request.', 404 );
	} ) );

	/* Shashi: paid -> the plan is switched on (with an optional end date); or reject */
	register_rest_route( $ns, '/admin/upgrade', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$id    = (string) $req->get_param( 'id' );
		$act   = (string) $req->get_param( 'action' );
		$until = (string) $req->get_param( 'until' );
		if ( '' !== $until && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) ) {
			return sp_g_err( 'sp_until', 'End date must look like 2027-12-31, or be empty.' );
		}
		$all = get_option( 'sp_g_upgrades', array() );
		foreach ( $all as &$r ) {
			if ( $r['id'] !== $id ) {
				continue;
			}
			if ( 'paid' === $act ) {
				$r['status'] = 'paid';
				$r['closed'] = time();
				update_option( 'sp_g_upgrades', $all, false );
				if ( ! sp_g_activate( (int) $r['uid'], $r['plan'], $until ) ) {
					sp_g_mail( $r['email'], 'Your ' . $r['label'] . ' membership is active',
						'Hi ' . strtok( $r['name'], ' ' ) . ",\n\nThank you - your payment is confirmed and your " . $r['label'] . ' membership is now active' . ( $until ? ' until ' . $until : '' ) . ".\n\n"
						. 'Open your Member Portal: https://members.shashipallava.com/' );
				}
				return array( 'ok' => true, 'status' => 'paid' );
			}
			if ( 'reject' === $act ) {
				$r['status'] = 'rejected';
				$r['closed'] = time();
				update_option( 'sp_g_upgrades', $all, false );
				return array( 'ok' => true, 'status' => 'rejected' );
			}
			return sp_g_err( 'sp_action', 'Unknown action.' );
		}
		return sp_g_err( 'sp_none', 'No such request.', 404 );
	} ) );

	register_rest_route( $ns, '/admin/mailtest', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$to = (string) $req->get_param( 'to' );
		if ( ! is_email( $to ) ) {
			return sp_g_err( 'sp_to', 'Give an email address to send the sample to.' );
		}
		delete_option( 'sp_g_mail_err' );
		$sent = sp_g_mail( $to, 'Your sign-in code for Shashi Pallava',
			"Hi,

Your sign-in code is 482913. It works for the next 10 minutes.

If you did not ask for this code, you can ignore this email - nobody can sign in without it.

See you inside: " . home_url( '/member-space/' ) );
		$err = get_option( 'sp_g_mail_err', null );
		return array( 'ok' => (bool) $sent, 'error' => $err ? $err['msg'] : '' );
	} ) );

	/* DPDP rights: access, correction, erasure, withdrawing consent,
	   nominating someone, and grievances. Answered by a person, within 30 days
	   (the Rules allow up to 90); the requester gets a reference at once. */
	register_rest_route( $ns, '/privacy', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		if ( sp_g_bot( $req ) ) {
			return sp_g_err( 'sp_spam', 'Please try again.' );
		}
		$kinds = array(
			'access'   => 'See the data you hold about me',
			'correct'  => 'Correct or update my data',
			'erase'    => 'Delete my data',
			'withdraw' => 'Withdraw my consent / stop messages',
			'nominate' => 'Nominate someone to act for me',
			'grievance' => 'A complaint about how my data was handled',
		);
		$kind    = (string) $req->get_param( 'kind' );
		$name    = sanitize_text_field( (string) $req->get_param( 'name' ) );
		$email   = sanitize_email( (string) $req->get_param( 'email' ) );
		$phone   = sanitize_text_field( (string) $req->get_param( 'phone' ) );
		$details = sanitize_textarea_field( (string) $req->get_param( 'details' ) );
		if ( ! isset( $kinds[ $kind ] ) ) {
			return sp_g_err( 'sp_kind', 'Please choose what you would like us to do.' );
		}
		if ( strlen( $name ) < 2 ) {
			return sp_g_err( 'sp_name', 'Please enter your name.' );
		}
		if ( ! is_email( $email ) ) {
			return sp_g_err( 'sp_email', 'Please enter the email address you used with us.' );
		}
		if ( ! sp_g_throttle( 'privacy', 5, DAY_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many requests from here. Please write to shashipallava@gmail.com instead.', 429 );
		}
		$row = array(
			'id' => 'P-' . strtoupper( wp_generate_password( 6, false ) ), 'kind' => $kind, 'name' => substr( $name, 0, 80 ),
			'email' => $email, 'phone' => substr( $phone, 0, 30 ), 'details' => substr( $details, 0, 2000 ),
			'uid' => get_current_user_id(), 'status' => 'new', 'at' => time(),
		);
		$all = get_option( 'sp_g_privacy', array() );
		array_unshift( $all, $row );
		update_option( 'sp_g_privacy', array_slice( $all, 0, 2000 ), false );
		if ( ! ( sp_g_is_admin() && $req->get_param( 'dry' ) ) ) {
			wp_mail( sp_g_conf()['notify'], 'Data request ' . $row['id'] . ': ' . $kinds[ $kind ],
				implode( "\n", array( 'A data request came in through the privacy page. Under the DPDP Act it must be answered within 30 days.', '',
					'Request: ' . $kinds[ $kind ], 'Name: ' . $name, 'Email: ' . $email, 'Phone: ' . ( $phone ? $phone : '-' ), '', $details, '',
					'All requests: ' . 'https://members.shashipallava.com/#/admin' ) ),
				array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $name . ' <' . $email . '>' ) );
			sp_g_mail( $email, 'We have your data request (' . $row['id'] . ')',
				'Hi ' . $name . ",\n\nThank you. We have received your request: " . $kinds[ $kind ] . ".\n\n"
				. 'Your reference is ' . $row['id'] . ". We will reply to this email address within 30 days, and sooner where we can. To protect your data we may first confirm that the request really comes from you.\n\n"
				. 'If you are not satisfied with our answer, you can complain to the Data Protection Board of India. Our privacy notice: ' . home_url( '/policy/' ) );
		}
		return array( 'ok' => true, 'id' => $row['id'] );
	} ) );

	register_rest_route( $ns, '/admin/privacy', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$id  = (string) $req->get_param( 'id' );
		$all = get_option( 'sp_g_privacy', array() );
		foreach ( $all as &$r ) {
			if ( $r['id'] === $id ) {
				$r['status'] = 'done';
				$r['closed'] = time();
				update_option( 'sp_g_privacy', $all, false );
				return array( 'ok' => true );
			}
		}
		return sp_g_err( 'sp_none', 'No such request.', 404 );
	} ) );

	/* ---- Webinar landing (/webinar/, for Meta click-to-WhatsApp ads) ----
	   Details come from the page "webinar-details" (Title:, Date:, Time:,
	   Duration:, Where:, Fee:). An empty or 0 Fee means a free webinar. A
	   registration is saved, Shashi is emailed, and for a paid webinar the
	   person pays by UPI and sends the transaction reference; Shashi marks it
	   paid in Admin, which emails the confirmation. */
	register_rest_route( $ns, '/webinar', array( 'methods' => 'GET', 'permission_callback' => $open, 'callback' => function () {
		$w = sp_g_webinar();
		return $w + array( 'start' => sp_g_webinar_start( $w ), 'phonepe' => sp_g_pp_ready() );
	} ) );

	/* My Webinar (/webinar/my/): people who registered see their joining link and their
	   answers. This is not a member account - the code goes to the number or the email of
	   a registration, and the answer never says whether there is one. */
	register_rest_route( $ns, '/webinar/login', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		if ( sp_g_bot( $req ) ) {
			return sp_g_err( 'sp_spam', 'Please try again.' );
		}
		$who = sp_g_webinar_who( $req );
		return is_wp_error( $who ) ? $who : sp_g_webinar_login( $who );
	} ) );
	register_rest_route( $ns, '/webinar/login/verify', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$who = sp_g_webinar_who( $req );
		return is_wp_error( $who ) ? $who : sp_g_webinar_login_verify( $who, preg_replace( '/\D/', '', (string) $req->get_param( 'code' ) ) );
	} ) );
	/* the link in the "complete your profile" message: it opens My Webinar for that registration
	   without a code (owner, 23 Dec 2026). The link is personal, like the joining link. */
	register_rest_route( $ns, '/webinar/login/link', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$p  = explode( '.', (string) $req->get_param( 'p' ) );
		$id = strtoupper( sanitize_text_field( $p[0] ) );
		if ( ! sp_g_throttle( 'weblink', 30, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many tries from here. Please try again later.', 429 );
		}
		if ( 2 !== count( $p ) || '' === $id || ! hash_equals( sp_g_webinar_my_key( $id ), (string) $p[1] ) ) {
			return sp_g_err( 'sp_login', 'This link did not work. Please log in with your WhatsApp number.', 401 );
		}
		foreach ( get_option( 'sp_g_webinar_regs', array() ) as $r ) {
			if ( $r['id'] === $id ) {
				$who = array( 'id', $id );
				return array( 'token' => sp_g_webinar_session( $who ) ) + sp_g_webinar_mine( $who );
			}
		}
		return sp_g_err( 'sp_login', 'This link did not work. Please log in with your WhatsApp number.', 401 );
	} ) );
	register_rest_route( $ns, '/webinar/mine', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$key = 'sp_wses_' . hash( 'sha256', (string) $req->get_param( 'token' ) );
		$who = strlen( (string) $req->get_param( 'token' ) ) === 40 ? get_transient( $key ) : false;
		if ( ! is_array( $who ) ) {
			return sp_g_err( 'sp_login', 'Please log in again.', 401 );
		}
		if ( $req->get_param( 'logout' ) ) {
			delete_transient( $key );
			return array( 'ok' => true );
		}
		return sp_g_webinar_mine( $who );
	} ) );

	register_rest_route( $ns, '/webinar/register', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		if ( sp_g_bot( $req ) ) {
			return sp_g_err( 'sp_spam', 'Please try again.' );
		}
		$prof = sp_g_profile_fields( $req, false ) /* one name field */;
		if ( is_wp_error( $prof ) ) {
			return $prof;
		}
		$phone = sp_g_phone( $req->get_param( 'cc' ), $req->get_param( 'phone' ) );
		if ( is_wp_error( $phone ) ) {
			return $phone;
		}
		$email = sanitize_email( (string) $req->get_param( 'email' ) );
		if ( ! is_email( $email ) ) {
			return sp_g_err( 'sp_email', 'Please enter your email address - your joining link and reminders come there.' );
		}
		$consent = sp_g_consent( $req, 'webinar_registration' );
		if ( is_wp_error( $consent ) ) {
			return $consent;
		}
		// age group and the biggest challenge, asked on the form since 22 Dec 2026 (a page opened before sends neither)
		$choices   = sp_g_webinar_choices();
		$age       = (string) $req->get_param( 'age' );
		if ( '' !== $age && ! in_array( $age, $choices['age'], true ) ) {
			return sp_g_err( 'sp_age', 'Please choose your age group.' );
		}
		$challenge = (string) $req->get_param( 'challenge' );
		$challenge = in_array( $challenge, $choices['topics'], true ) ? $challenge : '';
		// someone already registered gets her details back, never an error - checked before the rate limit
		// (it has its own, wider limit, so nobody can run through a list of numbers)
		if ( ! sp_g_throttle( 'webagain', 30, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many tries from here. Please try again later.', 429 );
		}
		$w   = sp_g_webinar();
		$again = sp_g_webinar_again( $phone, $email, $w );
		if ( $again ) {
			return $again;
		}
		if ( ! sp_g_throttle( 'webreg', 6, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many registrations from here. Please try again later.', 429 );
		}
		$row = array(
			'id' => 'W-' . strtoupper( wp_generate_password( 5, false ) ), 'webinar' => $w['title'] . ( $w['date'] ? ' - ' . $w['date'] : '' ),
			'first' => $prof['first'], 'last' => $prof['last'], 'phone' => $phone, 'email' => $email,
			'city' => substr( sanitize_text_field( (string) $req->get_param( 'city' ) ), 0, 60 ),
			'occupation' => $prof['occupation'], 'concern' => $prof['concern'], 'age' => $age, 'challenge' => $challenge,
			'fee' => $w['fee'], 'status' => $w['fee'] > 0 ? 'unpaid' : 'registered', 'utr' => '',
			'source' => substr( sanitize_text_field( (string) $req->get_param( 'source' ) ), 0, 120 ),
			'uid' => get_current_user_id(), 'at' => time(), 'consent' => $consent,
			'tok' => wp_generate_password( 24, false ), // her personal joining link
		);
		$all = get_option( 'sp_g_webinar_regs', array() );
		array_unshift( $all, $row );
		update_option( 'sp_g_webinar_regs', array_slice( $all, 0, 5000 ), false );
		if ( ! ( sp_g_is_admin() && $req->get_param( 'dry' ) ) ) {
			wp_mail( sp_g_conf()['notify'], 'Webinar registration ' . $row['id'] . ': ' . $prof['first'] . ' ' . $prof['last'],
				implode( "\n", array( 'New registration from the webinar page.', '', 'Webinar: ' . $row['webinar'],
					'Name: ' . $prof['first'] . ' ' . $prof['last'], 'WhatsApp: ' . $phone . ' - https://wa.me/' . preg_replace( '/\D/', '', $phone ),
					'Email: ' . ( $email ? $email : '-' ), 'City: ' . ( $row['city'] ? $row['city'] : '-' ), 'Occupation: ' . ( $row['occupation'] ? $row['occupation'] : '-' ),
					'Age group: ' . ( $age ? $age : '-' ), 'Biggest challenge: ' . ( $challenge ? $challenge : '-' ),
					'Fee: ' . ( $row['fee'] > 0 ? 'Rs ' . $row['fee'] . ' - waiting for payment' : 'free' ), 'Came from: ' . ( $row['source'] ? $row['source'] : '-' ),
					$row['concern'] ? "\nWhat she is going through (confidential):\n" . $row['concern'] : '', '', 'All registrations: ' . 'https://members.shashipallava.com/#/admin-webinar' ) ),
				array( 'Content-Type: text/plain; charset=UTF-8' ) );
			sp_g_webinar_send( $row['fee'] > 0 ? 'unpaid' : 'confirmed', $row, $w );
			sp_g_webinar_mark( array( $row['id'] => array( 'sent' => $row['sent'], 'tok' => $row['tok'] ) ) );
		}
		// a new registration is logged in to My Webinar at once, for this registration only.
		// The "again" answer above gives no token: that needs the code.
		return array( 'ok' => true, 'id' => $row['id'], 'fee' => $row['fee'], 'status' => $row['status'], 'key' => sp_g_webinar_about_key( $row['id'] ),
			'token' => sp_g_webinar_session( array( 'id', $row['id'] ) ) );
	} ) );

	/* the second form: who she is, so Shashi can prepare. The key comes back from
	   /webinar/register, so nobody can write on somebody else's registration. */
	register_rest_route( $ns, '/webinar/about', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$id = strtoupper( sanitize_text_field( (string) $req->get_param( 'id' ) ) );
		if ( '' === $id || ! hash_equals( sp_g_webinar_about_key( $id ), (string) $req->get_param( 'key' ) ) ) {
			return sp_g_err( 'sp_none', 'We could not find that registration. Please register again.', 404 );
		}
		$a = sp_g_webinar_about( $req );
		if ( is_wp_error( $a ) ) {
			return $a;
		}
		$consent = sp_g_consent( $req, 'webinar_about' );
		if ( is_wp_error( $consent ) ) {
			return $consent;
		}
		if ( ! sp_g_throttle( 'webabout', 20, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many tries from here. Please try again later.', 429 );
		}
		$all = get_option( 'sp_g_webinar_regs', array() );
		foreach ( $all as &$r ) {
			if ( $r['id'] === $id ) {
				$first = empty( $r['about'] );
				$r['about']      = $a + array( 'at' => time(), 'consent' => $consent );
				$r['city']       = $a['city'];
				$r['occupation'] = $a['occupation'];
				if ( '' !== $a['concern'] || ! $first ) {
					$r['concern'] = $a['concern']; // an edit may also empty it
				}
				update_option( 'sp_g_webinar_regs', $all, false );
				if ( $first ) {
					// the answers are personal: they stay in Admin, the email only says they are there
					wp_mail( sp_g_conf()['notify'], 'Webinar ' . $id . ': ' . $r['first'] . ' ' . $r['last'] . ' filled in the second form',
						$r['first'] . ' ' . $r['last'] . "'s answers are ready.\n\nRead them in Admin, Webinar: " . 'https://members.shashipallava.com/#/admin-webinar',
						array( 'Content-Type: text/plain; charset=UTF-8' ) );
				}
				return array( 'ok' => true );
			}
		}
		return sp_g_err( 'sp_none', 'We could not find that registration. Please register again.', 404 );
	} ) );

	/* her picture: one of the ready-made avatars, or her own photo (made small in the browser).
	   A photo is never a public file: it is kept as text and shown only to her and to an administrator. */
	register_rest_route( $ns, '/webinar/picture', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$id = strtoupper( sanitize_text_field( (string) $req->get_param( 'id' ) ) );
		if ( '' === $id || ! hash_equals( sp_g_webinar_about_key( $id ), (string) $req->get_param( 'key' ) ) ) {
			return sp_g_err( 'sp_none', 'We could not find that registration. Please register again.', 404 );
		}
		if ( ! sp_g_throttle( 'webpic', 40, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many tries from here. Please try again later.', 429 );
		}
		$avatar = (string) $req->get_param( 'avatar' );
		$photo  = (string) $req->get_param( 'photo' );
		if ( '' !== $photo ) {
			$raw  = 0 === strpos( $photo, 'data:image/jpeg;base64,' ) && strlen( $photo ) < 160000 ? base64_decode( substr( $photo, 23 ), true ) : false;
			$size = $raw ? @getimagesizefromstring( $raw ) : false;
			if ( ! $size || IMAGETYPE_JPEG !== $size[2] || $size[0] > 640 || $size[1] > 640 ) {
				return sp_g_err( 'sp_photo', 'We could not use that photo. Please try another one, or choose an avatar.' );
			}
			$avatar = 'photo';
		} elseif ( ! in_array( $avatar, array( 'w1', 'w2', 'w3', 'm1', 'm2', 'm3' ), true ) ) {
			return sp_g_err( 'sp_photo', 'Please choose a picture.' );
		}
		$all = get_option( 'sp_g_webinar_regs', array() );
		foreach ( $all as &$r ) {
			if ( $r['id'] === $id ) {
				if ( 'photo' === $avatar ) {
					update_option( 'sp_wpic_' . $id, 'data:image/jpeg;base64,' . base64_encode( $raw ), false );
				} else {
					delete_option( 'sp_wpic_' . $id );
				}
				$r['avatar'] = $avatar;
				update_option( 'sp_g_webinar_regs', $all, false );
				return array( 'ok' => true, 'avatar' => $avatar );
			}
		}
		return sp_g_err( 'sp_none', 'We could not find that registration. Please register again.', 404 );
	} ) );
	register_rest_route( $ns, '/admin/webinar-picture', array( 'methods' => 'GET', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		return array( 'photo' => (string) get_option( 'sp_wpic_' . strtoupper( sanitize_text_field( (string) $req->get_param( 'id' ) ) ), '' ) );
	} ) );

	register_rest_route( $ns, '/webinar/paid', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$id  = strtoupper( sanitize_text_field( (string) $req->get_param( 'id' ) ) );
		$utr = preg_replace( '/[^A-Za-z0-9]/', '', (string) $req->get_param( 'utr' ) );
		if ( strlen( $utr ) < 6 || strlen( $utr ) > 30 ) {
			return sp_g_err( 'sp_utr', 'Please enter the UPI transaction ID (UTR) shown in your payment app.' );
		}
		if ( ! sp_g_throttle( 'webpaid', 10, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many tries from here. Please send the payment screenshot on WhatsApp.', 429 );
		}
		$all = get_option( 'sp_g_webinar_regs', array() );
		foreach ( $all as &$r ) {
			if ( $r['id'] === $id ) {
				if ( 'paid' === $r['status'] ) {
					return array( 'ok' => true, 'status' => 'paid' );
				}
				$r['utr']    = substr( $utr, 0, 30 );
				$r['status'] = 'payment_sent';
				$r['paid_at'] = time();
				update_option( 'sp_g_webinar_regs', $all, false );
				wp_mail( sp_g_conf()['notify'], 'Webinar payment to check ' . $id . ': ' . $r['first'] . ' ' . $r['last'],
					implode( "\n", array( $r['first'] . ' ' . $r['last'] . ' says they paid Rs ' . $r['fee'] . ' for ' . $r['webinar'] . '.', '',
						'UPI transaction ID: ' . $r['utr'], 'WhatsApp: ' . $r['phone'], '', 'Check it in your UPI app, then mark it paid: ' . 'https://members.shashipallava.com/#/admin-webinar' ) ),
					array( 'Content-Type: text/plain; charset=UTF-8' ) );
				return array( 'ok' => true, 'status' => 'payment_sent' );
			}
		}
		return sp_g_err( 'sp_none', 'We could not find that registration. Please send the screenshot on WhatsApp.', 404 );
	} ) );

	register_rest_route( $ns, '/admin/webinar', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$id  = (string) $req->get_param( 'id' );
		$act = (string) $req->get_param( 'action' );
		$all = get_option( 'sp_g_webinar_regs', array() );
		/* "remove" deletes a registration for good, whatever its status; "restore" lets a rejected one in
		   again - registered while the webinar is free, else back to waiting for the payment */
		if ( 'remove' === $act || 'restore' === $act ) {
			foreach ( $all as $i => $r ) {
				if ( $r['id'] !== $id ) {
					continue;
				}
				// "remove" works on anyone (owner, 21 Dec 2026); "from" is the status she saw when she pressed it
				$from = (string) $req->get_param( 'from' );
				if ( 'remove' === $act ? ( '' !== $from && $from !== $r['status'] ) : 'rejected' !== $r['status'] ) {
					return sp_g_err( 'sp_state', 'remove' === $act ? 'This registration has changed since you opened the page. Refresh and look again.' : 'Only a rejected registration can be let in again.', 409 );
				}
				if ( 'remove' === $act ) {
					array_splice( $all, $i, 1 );
					update_option( 'sp_g_webinar_regs', $all, false );
					delete_option( 'sp_wpic_' . $id );
					return array( 'ok' => true, 'status' => 'removed' );
				}
				$w = sp_g_webinar();
				if ( $r['webinar'] !== sp_g_webinar_key( $w ) ) {
					return sp_g_err( 'sp_old', 'This was for an earlier webinar. She can register for the next one herself.', 409 );
				}
				foreach ( $all as $o ) {
					if ( $o['id'] !== $id && 'rejected' !== $o['status'] && $o['webinar'] === $r['webinar']
						&& ( $o['phone'] === $r['phone'] || strtolower( $o['email'] ) === strtolower( $r['email'] ) ) ) {
						return sp_g_err( 'sp_twice', 'She already has a registration for this webinar (' . $o['id'] . '), so she can log in with it. You can remove this one.', 409 );
					}
				}
				$r['status'] = $w['fee'] > 0 ? 'unpaid' : 'registered';
				$r['fee']    = $w['fee'];
				$r['utr']    = '';
				unset( $r['closed'] );
				$all[ $i ] = $r;
				update_option( 'sp_g_webinar_regs', $all, false );
				sp_g_webinar_send( $w['fee'] > 0 ? 'unpaid' : 'confirmed', $r, $w );
				sp_g_webinar_mark( array( $r['id'] => array( 'sent' => $r['sent'], 'tok' => $r['tok'] ) ) );
				return array( 'ok' => true, 'status' => $r['status'] );
			}
			return sp_g_err( 'sp_none', 'No such registration.', 404 );
		}
		foreach ( $all as &$r ) {
			if ( $r['id'] === $id ) {
				$r['status'] = 'paid' === $act ? 'paid' : ( 'reject' === $act ? 'rejected' : $r['status'] );
				$r['closed'] = time();
				update_option( 'sp_g_webinar_regs', $all, false );
				if ( 'paid' === $act ) {
					sp_g_webinar_send( 'confirmed', $r, sp_g_webinar() );
					sp_g_webinar_mark( array( $r['id'] => array( 'sent' => $r['sent'], 'tok' => $r['tok'] ) ) );
					// paid inside the last day: the reminder that is already due goes now
					sp_g_webinar_tick();
				}
				return array( 'ok' => true, 'status' => $r['status'] );
			}
		}
		return sp_g_err( 'sp_none', 'No such registration.', 404 );
	} ) );

	register_rest_route( $ns, '/admin/webinar-link', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$link = esc_url_raw( trim( (string) $req->get_param( 'link' ) ) );
		if ( '' !== $link && ! preg_match( '#^https://#', $link ) ) {
			return sp_g_err( 'sp_link', 'Paste the full https:// joining link from Zoom.' );
		}
		update_option( 'sp_g_webinar_link', $link, false );
		return array( 'ok' => true, 'link' => $link );
	} ) );

	/* Admin -> Webinar -> "Webinar details" (owner, 21 Dec 2026: "Webinar Tab me option ho Webinar
	   Add or update karne ka"). It writes the lines of the page "webinar-details" (76), which
	   everything else reads, so the landing page, the emails and the Zoom meeting follow.
	   mode "update": the same webinar with corrected details - its registrations move with it,
	   so they keep their reminders. mode "new": the next webinar - registrations start empty;
	   refused while the current one is still ahead and has people registered. The fee line
	   is left as it is (webinar_fee.py changes it, with the sentences on the other pages). */
	register_rest_route( $ns, '/admin/webinar-details', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$mode  = 'new' === $req->get_param( 'mode' ) ? 'new' : 'update';
		$title = trim( sanitize_text_field( (string) $req->get_param( 'title' ) ) );
		$day   = (string) $req->get_param( 'date' );  // 2026-12-24
		$at    = (string) $req->get_param( 'time' );  // 11:00
		$mins  = (int) $req->get_param( 'minutes' );
		$where = trim( sanitize_text_field( (string) $req->get_param( 'where' ) ) );
		if ( strlen( $title ) < 3 ) {
			return sp_g_err( 'sp_title', 'Please write the webinar title.' );
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) || ! preg_match( '/^\d{2}:\d{2}$/', $at ) ) {
			return sp_g_err( 'sp_when', 'Please choose the date and the time.' );
		}
		if ( $mins < 15 || $mins > 600 ) {
			return sp_g_err( 'sp_mins', 'Please choose how long it runs.' );
		}
		try {
			$d = new DateTime( $day . ' ' . $at, new DateTimeZone( 'Asia/Kolkata' ) );
		} catch ( Exception $e ) {
			return sp_g_err( 'sp_when', 'Please choose the date and the time.' );
		}
		if ( $d->getTimestamp() < time() ) {
			return sp_g_err( 'sp_when', 'That time has already passed. Please choose a date ahead.' );
		}
		$page = get_page_by_path( 'webinar-details' );
		if ( ! $page ) {
			return sp_g_err( 'sp_page', 'The page Webinar Details is missing.', 500 );
		}
		$old     = sp_g_webinar();
		$old_key = sp_g_webinar_key( $old );
		$regs    = get_option( 'sp_g_webinar_regs', array() );
		$n_old   = 0;
		foreach ( $regs as $r ) {
			if ( $r['webinar'] === $old_key ) {
				$n_old++;
			}
		}
		$old_start = sp_g_webinar_start( $old );
		if ( 'new' === $mode && $n_old && $old_start && $old_start + sp_g_webinar_minutes( $old ) * 60 > time() ) {
			return sp_g_err( 'sp_busy', '"' . $old['title'] . '" has not happened yet and ' . $n_old . ( 1 === $n_old ? ' person is' : ' people are' )
				. ' registered. Change its details instead, or start the new webinar once it is over.', 409 );
		}
		$dur  = 0 === $mins % 60 ? ( $mins / 60 ) . ( 60 === $mins ? ' hour' : ' hours' ) : ( $mins > 60 ? floor( $mins / 60 ) . ' hour ' . ( $mins % 60 ) . ' minutes' : $mins . ' minutes' );
		$vals = array( 'Title' => $title, 'Date' => $d->format( 'l, j F Y' ), 'Time' => $d->format( 'g:i A' ) . ' IST', 'Duration' => $dur,
			'Where' => '' !== $where ? $where : $old['where'] );
		$c = $page->post_content;
		foreach ( $vals as $k => $v ) {
			$line = '<p>' . $k . ': ' . esc_html( $v ) . '</p>';
			$c    = preg_match( '#<p>' . $k . ':[^<]*</p>#', $c ) ? preg_replace( '#<p>' . $k . ':[^<]*</p>#', str_replace( '$', '\\$', $line ), $c, 1 )
				: $c . "\n\n<!-- wp:paragraph -->\n" . $line . "\n<!-- /wp:paragraph -->";
		}
		if ( 'new' === $mode ) {
			delete_option( 'sp_g_webinar_zoom' ); // a meeting of its own, not the last one moved
		}
		$ok = wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( $c ) ), true ); // save_post_page moves or makes the Zoom meeting
		if ( is_wp_error( $ok ) ) {
			return $ok;
		}
		$new_key = sp_g_webinar_key();
		$moved   = 0;
		if ( 'update' === $mode && $new_key !== $old_key ) {
			$regs = get_option( 'sp_g_webinar_regs', array() );
			foreach ( $regs as $i => $r ) {
				if ( $r['webinar'] === $old_key ) {
					$regs[ $i ]['webinar'] = $new_key;
					$moved++;
				}
			}
			update_option( 'sp_g_webinar_regs', $regs, false );
		}
		return array( 'ok' => true, 'mode' => $mode, 'webinar' => sp_g_webinar(), 'moved' => $moved );
	} ) );

	/* the piXelmart WhatsApp key: checked with piXelmart before it is kept; an empty one disconnects */
	register_rest_route( $ns, '/admin/whatsapp', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$key = trim( (string) $req->get_param( 'key' ) );
		if ( '' === $key ) {
			delete_option( 'sp_g_whatsapp_api' );
			delete_option( 'sp_g_whatsapp_err' );
			delete_option( 'sp_g_wa_otp' );
			return array( 'ok' => true, 'on' => false );
		}
		if ( 'check' === $key ) {
			$key = ''; // the key already held
		} elseif ( ! preg_match( '/^pmwa_[A-Za-z0-9]{40}$/', $key ) ) {
			return sp_g_err( 'sp_wa_key', 'That is not a piXelmart WhatsApp key - it starts with pmwa_.' );
		}
		$b = sp_g_whatsapp_call( 'status', array( 'triggers' => sp_g_whatsapp_triggers() ), $key );
		if ( is_wp_error( $b ) ) {
			return sp_g_err( 'sp_wa', $b->get_error_message() );
		}
		if ( $key ) {
			update_option( 'sp_g_whatsapp_api', array( 'provider' => 'pixelmart', 'key' => $key, 'tail' => substr( $key, -4 ), 'phone' => (string) $b['phone'], 'at' => time() ), false );
		}
		sp_g_otp_wa_note( $b );
		$missing = array();
		foreach ( array_keys( sp_g_whatsapp_triggers() ) as $name ) {
			$why = isset( $b['triggers'][ $name ] ) ? (string) $b['triggers'][ $name ] : 'not known to piXelmart';
			if ( '' !== $why ) {
				$missing[] = $name . ' (' . $why . ')';
			}
		}
		return array( 'ok' => true, 'on' => true, 'phone' => (string) $b['phone'], 'left' => (int) $b['left'], 'missing' => $missing );
	} ) );

	/* the Zoom workspace on the Member Portal's Live Classes page (owner, 21 Dec 2026), admins only.
	   The list never carries a host link; that is fetched from Zoom when Start is pressed. */
	register_rest_route( $ns, '/admin/zoom', array( 'methods' => 'GET', 'permission_callback' => $admin, 'callback' => 'sp_g_zoom_workspace' ) );
	register_rest_route( $ns, '/admin/zoom/do', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => 'sp_g_zoom_workspace_do' ) );

	/* create the Zoom meeting for the webinar now, or bring it in line with the page */
	register_rest_route( $ns, '/admin/webinar-zoom', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function () {
		$z = sp_g_webinar_zoom_sync( true );
		if ( is_wp_error( $z ) ) {
			return sp_g_err( 'sp_zoom', $z->get_error_message() );
		}
		if ( ! $z ) {
			return sp_g_err( 'sp_zoom_date', sp_g_zoom_ready() ? 'Add a future Date: and Time: on the page Webinar Details first.' : 'Zoom is not connected - add the keys in wp-admin > Zoom Events > Settings.' );
		}
		return array( 'ok' => true, 'zoom' => sp_g_webinar_zoom_public() );
	} ) );

	/* /webinar/join/?t=...: the registered person's own way into the meeting */
	register_rest_route( $ns, '/webinar/join', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$t = preg_replace( '/[^A-Za-z0-9]/', '', (string) $req->get_param( 't' ) );
		if ( strlen( $t ) < 16 ) {
			return sp_g_err( 'sp_join', 'This joining link is not complete. Please open it again from your email.', 404 );
		}
		if ( ! sp_g_throttle( 'webjoin', 60, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many tries from here. Please wait a few minutes.', 429 );
		}
		$w   = sp_g_webinar();
		$all = get_option( 'sp_g_webinar_regs', array() );
		foreach ( $all as &$r ) {
			if ( empty( $r['tok'] ) || ! hash_equals( $r['tok'], $t ) ) {
				continue;
			}
			if ( $r['webinar'] !== sp_g_webinar_key( $w ) ) {
				return sp_g_err( 'sp_join_old', 'This link was for an earlier webinar (' . $r['webinar'] . '). To join the next one, register at ' . home_url( '/webinar/' ), 410 );
			}
			if ( ! in_array( $r['status'], array( 'registered', 'paid' ), true ) ) {
				return sp_g_err( 'sp_join_pay', 'Your seat is confirmed once the payment is checked. If you have paid, message Shashi on WhatsApp with your registration number ' . $r['id'] . '.', 403 );
			}
			$start = sp_g_webinar_start( $w );
			$now   = time();
			$out   = array( 'title' => $w['title'], 'date' => $w['date'], 'time' => $w['time'], 'duration' => $w['duration'], 'first' => $r['first'], 'id' => $r['id'],
				'whatsapp' => $w['whatsapp'], 'now' => $now, 'start' => $start, 'opens' => $start - 30 * MINUTE_IN_SECONDS,
				'ends' => $start + ( sp_g_webinar_minutes( $w ) + 60 ) * MINUTE_IN_SECONDS, 'gcal' => sp_g_gcal_url( $r, $w ) );
			if ( ! $start ) {
				return $out + array( 'state' => 'nolink' );
			}
			if ( $now < $out['opens'] ) {
				return $out + array( 'state' => 'early' );
			}
			if ( $now > $out['ends'] ) {
				return $out + array( 'state' => 'over' );
			}
			$z = sp_g_webinar_zoom_current();
			if ( ! $z ) {
				$link = get_option( 'sp_g_webinar_link', '' );
				return $out + ( $link ? array( 'state' => 'open', 'app' => $link ) : array( 'state' => 'nolink' ) );
			}
			$out['state'] = 'open';
			$out['app']   = $z['join_url'];
			$key = trim( (string) get_option( 'vczapi_sdk_key', '' ) );
			$sec = trim( (string) get_option( 'vczapi_sdk_secret_key', '' ) );
			if ( $key && $sec ) {
				$out['sdk'] = array( 'mn' => $z['id'], 'pwd' => $z['pwd'], 'sig' => sp_g_zoom_sdk_sig( $key, $sec, $z['id'] ),
					'name' => trim( $r['first'] . ' ' . $r['last'] ), 'email' => (string) $r['email'] );
			}
			// a simple attendance mark: she opened her link while the meeting was open
			if ( empty( $r['opened'] ) ) {
				$r['opened'] = $now;
				update_option( 'sp_g_webinar_regs', $all, false );
			}
			return $out;
		}
		return sp_g_err( 'sp_join', 'We could not find this joining link. Please open it again from your email, or message Shashi on WhatsApp.', 404 );
	} ) );

	register_rest_route( $ns, '/admin/webinar.csv', array( 'methods' => 'GET', 'permission_callback' => $admin, 'callback' => function () {
		$rows = array( array( 'ID', 'Webinar', 'First name', 'Last name', 'WhatsApp', 'Email', 'City', 'Occupation', 'Fee', 'Status', 'UPI ref', 'Came from', 'Registered',
			'Age group', 'Gender', 'Marital status', 'Children', 'Wants to work on', 'Since', 'Coached before', 'About her', 'What feels heaviest', 'What she wants to change', 'Question for Shashi' ) );
		foreach ( get_option( 'sp_g_webinar_regs', array() ) as $r ) {
			$a = isset( $r['about'] ) ? $r['about'] : array();
			$g = function ( $k ) use ( $a, $r ) {
				if ( empty( $a[ $k ] ) ) { // before the profile: what the registration form asked
					$k = array( 'age' => 'age', 'topics' => 'challenge' )[ $k ] ?? '';
					return $k && ! empty( $r[ $k ] ) ? $r[ $k ] : '';
				}
				return is_array( $a[ $k ] ) ? implode( ', ', $a[ $k ] ) : $a[ $k ];
			};
			$rows[] = array( $r['id'], $r['webinar'], $r['first'], $r['last'], ltrim( $r['phone'], '+' ), $r['email'], $r['city'], $r['occupation'],
				$r['fee'], $r['status'], $r['utr'], $r['source'], wp_date( 'Y-m-d H:i', $r['at'] ),
				$g( 'age' ), $g( 'gender' ), $g( 'marital' ), $g( 'children' ), $g( 'topics' ), $g( 'since' ), $g( 'coached' ), $g( 'about' ), isset( $r['concern'] ) ? $r['concern'] : '', $g( 'change' ), $g( 'question' ) );
		}
		$csv = '';
		foreach ( $rows as $row ) {
			$csv .= implode( ',', array_map( function ( $c ) {
				$c = (string) $c;
				if ( preg_match( '/^[=+\-@]/', $c ) ) {
					$c = "'" . $c;
				}
				return '"' . str_replace( '"', '""', $c ) . '"';
			}, $row ) ) . "\r\n";
		}
		return array( 'csv' => $csv, 'count' => count( $rows ) - 1 );
	} ) );

	/* Website visitors: the popup on every page asks name, city, WhatsApp and
	   email in return for the free webinar invite. One row per person - a
	   second visit with the same phone or email updates the row. */
	register_rest_route( $ns, '/lead', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		if ( sp_g_bot( $req ) ) {
			return sp_g_err( 'sp_spam', 'Please try again.' );
		}
		$name  = sanitize_text_field( (string) $req->get_param( 'name' ) );
		$city  = sanitize_text_field( (string) $req->get_param( 'city' ) );
		$email = sanitize_email( (string) $req->get_param( 'email' ) );
		$phone = sp_g_phone( $req->get_param( 'cc' ), $req->get_param( 'phone' ) );
		if ( strlen( $name ) < 2 ) {
			return sp_g_err( 'sp_name', 'Please enter your name.' );
		}
		if ( strlen( $city ) < 2 ) {
			return sp_g_err( 'sp_city', 'Please enter your city.' );
		}
		if ( is_wp_error( $phone ) ) {
			return $phone;
		}
		if ( ! is_email( $email ) ) {
			return sp_g_err( 'sp_email', 'Please enter a valid email address.' );
		}
		$consent = sp_g_consent( $req, 'webinar_invite' );
		if ( is_wp_error( $consent ) ) {
			return $consent;
		}
		if ( ! sp_g_throttle( 'visit', 5, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many requests from here. Please try again later.', 429 );
		}
		$page = esc_url_raw( (string) $req->get_param( 'page' ) );
		$src  = sanitize_text_field( (string) $req->get_param( 'source' ) );
		$all  = get_option( 'sp_g_visitors', array() );
		$seen = null;
		foreach ( $all as $i => $v ) {
			if ( $v['phone'] === $phone || strtolower( $v['email'] ) === strtolower( $email ) ) {
				$seen = $i;
				break;
			}
		}
		$row = array(
			'id' => null === $seen ? 'V-' . strtoupper( wp_generate_password( 6, false ) ) : $all[ $seen ]['id'],
			'name' => substr( $name, 0, 80 ), 'city' => substr( $city, 0, 60 ), 'phone' => $phone, 'email' => $email,
			'page' => substr( $page, 0, 200 ), 'source' => substr( $src, 0, 80 ), 'uid' => get_current_user_id(),
			'visits' => null === $seen ? 1 : (int) $all[ $seen ]['visits'] + 1,
			'first' => null === $seen ? time() : $all[ $seen ]['first'], 'at' => time(),
			'consent' => $consent,
		);
		if ( null !== $seen ) {
			array_splice( $all, $seen, 1 );
		}
		array_unshift( $all, $row );
		update_option( 'sp_g_visitors', array_slice( $all, 0, 5000 ), false );
		if ( null === $seen && ! ( sp_g_is_admin() && $req->get_param( 'dry' ) ) ) {
			$wa = 'https://wa.me/' . preg_replace( '/\D/', '', $phone );
			wp_mail( sp_g_conf()['notify'], 'New website lead: ' . $name . ', ' . $city,
				implode( "\n", array( 'Someone asked for the webinar invite on the website (' . $row['id'] . ').', '',
					'Name: ' . $name, 'City: ' . $city, 'WhatsApp: ' . $phone . ' - ' . $wa, 'Email: ' . $email,
					'Page: ' . ( $page ? $page : home_url( '/' ) ) . ( $src ? ' (' . $src . ')' : '' ), '',
					'All leads: ' . 'https://members.shashipallava.com/#/admin-leads' ) ),
				array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $name . ' <' . $email . '>' ) );
			sp_g_mail( $email, 'Your webinar invite',
				'Hi ' . $name . ",\n\nThank you for reaching out. I am glad you are here.\n\n"
				. "My live webinar is where most women begin - a session to understand what is really going on inside, and what you can start changing this week.\n\n"
				. 'See the next date and save your seat here: ' . home_url( '/webinar/' ) . "\n\n"
				. "I will also send you the next date on WhatsApp. If you would like to talk before that, just reply to this email or message me: https://wa.me/919876732099\n\n"
				. 'While you wait, the Member Space has free Brain Games and reflections: ' . home_url( '/member-space/' ) );
		}
		return array( 'ok' => true, 'id' => $row['id'] );
	} ) );

	/* every visitor lead as a spreadsheet */
	register_rest_route( $ns, '/admin/visitors', array( 'methods' => 'GET', 'permission_callback' => $admin, 'callback' => function () {
		$rows = array( array( 'ID', 'Name', 'City', 'WhatsApp', 'Email', 'Page', 'Source', 'Visits', 'First seen', 'Last seen', 'Consent given', 'Program updates', 'Notice version' ) );
		foreach ( get_option( 'sp_g_visitors', array() ) as $v ) {
			// the number without its plus sign, which Excel would read as a formula
			$rows[] = array( $v['id'], $v['name'], $v['city'], ltrim( $v['phone'], '+' ), $v['email'], $v['page'], $v['source'], $v['visits'],
				wp_date( 'Y-m-d H:i', $v['first'] ), wp_date( 'Y-m-d H:i', $v['at'] ),
				isset( $v['consent']['at'] ) ? wp_date( 'Y-m-d H:i', $v['consent']['at'] ) : '',
				! empty( $v['consent']['updates'] ) ? 'yes' : 'no',
				isset( $v['consent']['notice'] ) ? $v['consent']['notice'] : '' );
		}
		$csv = '';
		foreach ( $rows as $r ) {
			$csv .= implode( ',', array_map( function ( $c ) {
				$c = (string) $c;
				// a cell starting with = + - @ would run as a formula in Excel
				if ( preg_match( '/^[=+\-@]/', $c ) ) {
					$c = "'" . $c;
				}
				return '"' . str_replace( '"', '""', $c ) . '"';
			}, $r ) ) . "\r\n";
		}
		return array( 'csv' => $csv, 'count' => count( $rows ) - 1 );
	} ) );

	/* The Rise Circle (Gold) is priced at 10g of 24K gold, so its price moves */
	register_rest_route( $ns, '/admin/price', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$price = (int) $req->get_param( 'gold' );
		if ( $price < 1000 || $price > 10000000 ) {
			return sp_g_err( 'sp_price', 'Enter the Gold price in rupees, for example 126150.' );
		}
		update_option( 'sp_g_gold_price', $price, false );
		return array( 'ok' => true, 'prices' => sp_g_conf()['prices'] );
	} ) );

	/* assets: the bank, the game script and its stylesheet (push_game.py) */
	register_rest_route( $ns, '/admin/assets', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$done = array();
		$bank = $req->get_param( 'bank' );
		if ( is_array( $bank ) && count( $bank ) > 0 ) {
			update_option( 'sp_g_bank', $bank, false );
			$done[] = 'bank:' . count( $bank );
		}
		foreach ( array( 'js', 'css' ) as $k ) {
			$v = $req->get_param( $k );
			if ( is_string( $v ) && '' !== $v ) {
				update_option( 'sp_g_' . $k, $v, false );
				$done[] = $k . ':' . strlen( $v );
			}
		}
		return array( 'ok' => true, 'saved' => $done );
	} ) );
} );

/* game answers must never come out of a page cache */
add_filter( 'rest_pre_serve_request', function ( $served, $result, $request ) {
	if ( 0 === strpos( $request->get_route(), '/sp/v1' ) ) {
		do_action( 'litespeed_control_set_nocache', 'sp game' );
		nocache_headers();
	}
	return $served;
}, 10, 3 );

/* ---------------------------------------------------------------- front end */

/* the game ships in the footer of every public page, outside post content,
   so it is free of the &, <, > restrictions page 4 lives under */
add_action( 'wp_footer', function () {
	$js  = get_option( 'sp_g_js', '' );
	$css = get_option( 'sp_g_css', '' );
	if ( '' === $js ) {
		return;
	}
	echo "\n<style id=\"spg-css\">" . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<script id="spg-js">window.SPG_API=' . wp_json_encode( esc_url_raw( rest_url( 'sp/v1/' ) ) ) . ';' . $js . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 50 );

/* a deleted member takes their reflections and requests with them */
add_action( 'deleted_user', function ( $uid ) {
	foreach ( array( 'sp_g_reflections', 'sp_g_requests', 'sp_g_leads', 'sp_g_visitors', 'sp_g_webinar_regs' ) as $opt ) {
		$list = get_option( $opt, array() );
		$keep = array_values( array_filter( $list, function ( $r ) use ( $uid ) {
			return (int) $r['uid'] !== (int) $uid;
		} ) );
		if ( count( $keep ) !== count( $list ) ) {
			update_option( $opt, $keep, false );
		}
	}
} );



/** the webinar as Shashi wrote it on the page "webinar-details" */
function sp_g_webinar() {
	$out  = array( 'title' => 'Live webinar with Shashi Pallava', 'date' => '', 'time' => '', 'duration' => '', 'where' => 'Online', 'fee' => 0, 'usual' => 0,
		'upi' => 'shashipallav@ybl', 'payee' => 'Shashi Pallava', 'whatsapp' => '919876732099' );
	$page = get_page_by_path( 'webinar-details' );
	if ( ! $page || 'publish' !== $page->post_status ) {
		return $out;
	}
	$text = wp_strip_all_tags( str_replace( array( '</p>', '<br>', '<br />' ), "\n", $page->post_content ) );
	foreach ( preg_split( '/\r?\n/', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) as $line ) {
		if ( ! preg_match( '/^\s*(Title|Date|Time|Duration|Where|Fee)\s*:\s*(.*)$/i', $line, $m ) ) {
			continue;
		}
		$k = strtolower( $m[1] );
		$v = trim( $m[2] );
		if ( 'fee' === $k ) {
			// "Fee: 499", or while it is given free: "Fee: Free for a limited time (usually 499)"
			$n = (int) preg_replace( '/[^0-9]/', '', $v );
			$free = 0 === stripos( $v, 'free' );
			$out['fee']   = $free ? 0 : $n;
			$out['usual'] = $free ? $n : 0;
		} elseif ( '' !== $v ) {
			$out[ $k ] = $v;
		}
	}
	return $out;
}


/* ---- the webinar's second form ---- */

function sp_g_webinar_about_key( $id ) {
	return substr( hash_hmac( 'sha256', 'webinar-about-' . $id, wp_salt( 'auth' ) ), 0, 24 );
}

/** her own link to My Webinar's profile, no code needed (/webinar/login/link) */
function sp_g_webinar_my_key( $id ) {
	return substr( hash_hmac( 'sha256', 'webinar-my-' . $id, wp_salt( 'auth' ) ), 0, 24 );
}
function sp_g_webinar_profile_url( $r ) {
	return home_url( '/webinar/my/?p=' . $r['id'] . '.' . sp_g_webinar_my_key( $r['id'] ) . '#about' );
}

/** the choices; webinar/index.html shows the same words */
function sp_g_webinar_choices() {
	return array(
		'age'      => array( '18-24', '25-30', '31-35', '36-40', '40+' ),
		'gender'   => array( 'Woman', 'Man', 'Other', 'Prefer not to say' ),
		'marital'  => array( 'Single', 'In a relationship', 'Engaged', 'Married', 'Separated', 'Divorced', 'Widowed', 'Prefer not to say' ),
		'children' => array( 'None', '1', '2', '3 or more' ),
		'since'    => array( 'A few weeks', 'A few months', 'About a year', 'Many years' ),
		'coached'  => array( 'No, this is my first time', 'Yes, a coach', 'Yes, a counsellor or therapist' ),
		'topics'   => array( 'Overthinking', 'Confidence and self-worth', 'Stress and worry', 'Emotions and anger', 'Relationship with my partner', 'Family and in-laws',
			'Setting boundaries', 'Loneliness', 'Healing from the past', 'Career and money', 'Finding my direction' ),
	);
}

function sp_g_webinar_about( $req ) {
	$c   = sp_g_webinar_choices();
	$age = trim( (string) $req->get_param( 'age' ) );
	if ( ctype_digit( $age ) && (int) $age <= 100 ) { // years, from a page opened before 21 Dec 2026
		if ( (int) $age < 18 ) {
			return sp_g_err( 'sp_age', 'This webinar is for people who are 18 or older.' );
		}
		$age = (int) $age <= 24 ? '18-24' : ( (int) $age <= 30 ? '25-30' : ( (int) $age <= 35 ? '31-35' : ( (int) $age <= 40 ? '36-40' : '40+' ) ) );
	}
	if ( ! in_array( $age, $c['age'], true ) ) {
		return sp_g_err( 'sp_age', 'Please choose your age group.' );
	}
	$out = array( 'age' => $age );
	foreach ( array( 'gender' => 'Please choose your gender.', 'marital' => 'Please choose your marital status.', 'children' => '', 'since' => '', 'coached' => '' ) as $k => $need ) {
		$v = (string) $req->get_param( $k );
		$out[ $k ] = in_array( $v, $c[ $k ], true ) ? $v : '';
		if ( '' === $out[ $k ] && $need ) {
			return sp_g_err( 'sp_' . $k, $need );
		}
	}
	$out['city']       = substr( sanitize_text_field( (string) $req->get_param( 'city' ) ), 0, 60 );
	$out['occupation'] = substr( sanitize_text_field( (string) $req->get_param( 'occupation' ) ), 0, 80 );
	if ( '' === $out['city'] ) {
		return sp_g_err( 'sp_city', 'Please enter your city.' );
	}
	if ( '' === $out['occupation'] ) {
		return sp_g_err( 'sp_occupation', 'Please tell us what you do - homemaker, student, teacher...' );
	}
	$out['topics'] = array_values( array_intersect( $c['topics'], (array) $req->get_param( 'topics' ) ) );
	foreach ( array( 'about', 'concern', 'change', 'question' ) as $k ) {
		$out[ $k ] = mb_substr( sanitize_textarea_field( (string) $req->get_param( $k ) ), 0, 1500 );
	}
	return $out;
}

/* ---- My Webinar: logging in as somebody who registered ---- */

/** array( 'phone' or 'email', value ) from the request */
function sp_g_webinar_who( $req ) {
	if ( $req->get_param( 'phone' ) ) {
		$phone = sp_g_phone( $req->get_param( 'cc' ), $req->get_param( 'phone' ) );
		return is_wp_error( $phone ) ? $phone : array( 'phone', $phone );
	}
	$email = strtolower( sanitize_email( (string) $req->get_param( 'email' ) ) );
	return is_email( $email ) ? array( 'email', $email ) : sp_g_err( 'sp_email', 'Please enter a valid email address.' );
}

/** her registrations, newest first */
function sp_g_webinar_regs_of( $who ) {
	return array_values( array_filter( get_option( 'sp_g_webinar_regs', array() ), function ( $r ) use ( $who ) {
		return 'rejected' !== $r['status'] && strtolower( (string) $r[ $who[0] ] ) === strtolower( $who[1] );
	} ) );
}

function sp_g_webinar_login( $who ) {
	if ( ! sp_g_otp_ready() ) {
		return sp_g_err( 'sp_otp_off', 'Login is not available just now. Your joining link is in your WhatsApp and email.', 503 );
	}
	$key = sp_g_otp_key( 'web:' . $who[1] );
	if ( get_transient( $key . '_cd' ) ) {
		return sp_g_err( 'sp_wait', 'A code was just sent. Please wait a minute before asking for another.', 429 );
	}
	$n = (int) get_transient( $key . '_n' );
	if ( $n >= 5 || ! sp_g_throttle( 'otp', 8, HOUR_IN_SECONDS ) ) {
		return sp_g_err( 'sp_slow', 'Too many codes requested. Please try again in an hour.', 429 );
	}
	set_transient( $key . '_n', $n + 1, HOUR_IN_SECONDS );
	set_transient( $key . '_cd', 1, 50 );
	$regs = sp_g_webinar_regs_of( $who );
	if ( $regs ) {
		$code = (string) random_int( 100000, 999999 );
		set_transient( $key, array( 'h' => hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ), 'n' => 0 ), sp_g_conf()['otp_ttl'] );
		$sent = 'phone' === $who[0] && sp_g_otp_wa_ready() && sp_g_otp_wa_code( $who[1], $code, 100 );
		if ( ! $sent ) {
			sp_g_otp_mail( $regs[0]['email'], $code ); // the registration's own email
		}
	}
	return array( 'ok' => true, 'sent' => true );
}

function sp_g_webinar_login_verify( $who, $code ) {
	$key = sp_g_otp_key( 'web:' . $who[1] );
	$rec = get_transient( $key );
	$no  = sp_g_err( 'sp_otp_bad', 'That code is not right, or it has expired. Please check it, or ask for a new one.', 403 );
	if ( ! is_array( $rec ) ) {
		return $no;
	}
	if ( ! hash_equals( $rec['h'], hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ) ) ) {
		$rec['n']++;
		if ( $rec['n'] >= sp_g_conf()['otp_tries'] ) {
			delete_transient( $key );
		} else {
			set_transient( $key, $rec, sp_g_conf()['otp_ttl'] );
		}
		return $no;
	}
	delete_transient( $key );
	return array( 'token' => sp_g_webinar_session( $who ) ) + sp_g_webinar_mine( $who );
}

/** 30 days on this device; only the hash is kept here */
function sp_g_webinar_session( $who ) {
	$token = wp_generate_password( 40, false );
	set_transient( 'sp_wses_' . hash( 'sha256', $token ), $who, 30 * DAY_IN_SECONDS );
	return $token;
}

/** what My Webinar shows: the next webinar, her answers, the ones before */
function sp_g_webinar_mine( $who ) {
	$w    = sp_g_webinar();
	$now  = sp_g_webinar_key( $w );
	$next = null;
	$past = array();
	foreach ( sp_g_webinar_regs_of( $who ) as $r ) {
		if ( $r['webinar'] !== $now ) {
			$past[] = array( 'id' => $r['id'], 'webinar' => $r['webinar'], 'joined' => ! empty( $r['opened'] ) );
			continue;
		}
		$in = in_array( $r['status'], array( 'registered', 'paid' ), true );
		// two registrations with one number: the confirmed one counts
		if ( $next && ( $next['in'] || ! $in ) ) {
			continue;
		}
		$start = sp_g_webinar_start( $w );
		$about = isset( $r['about'] ) ? $r['about'] : array();
		unset( $about['consent'], $about['at'] );
		$next  = array( 'id' => $r['id'], 'in' => $in, 'status' => $r['status'], 'fee' => $in ? 0 : $w['fee'], 'first' => $r['first'], 'name' => trim( $r['first'] . ' ' . $r['last'] ),
			'phone' => $r['phone'], 'email' => $r['email'], 'key' => sp_g_webinar_about_key( $r['id'] ), 'about' => $about ? $about : null, 'concern' => isset( $r['concern'] ) ? (string) $r['concern'] : '',
			'avatar' => isset( $r['avatar'] ) ? $r['avatar'] : '', 'photo' => isset( $r['avatar'] ) && 'photo' === $r['avatar'] ? (string) get_option( 'sp_wpic_' . $r['id'], '' ) : '',
			'title' => $w['title'], 'date' => $w['date'], 'time' => $w['time'], 'duration' => $w['duration'], 'start' => $start,
			'opens' => $start ? $start - 30 * MINUTE_IN_SECONDS : 0, 'ends' => $start ? $start + ( sp_g_webinar_minutes( $w ) + 60 ) * MINUTE_IN_SECONDS : 0,
			'join' => $in && ! empty( $r['tok'] ) ? sp_g_webinar_join_url( $r ) : '', 'gcal' => $in ? sp_g_gcal_url( $r, $w ) : '', 'community' => $in ? SP_G_WA_COMMUNITY : '' );
	}
	return array( 'next' => $next, 'past' => $past, 'now' => time(), 'choices' => sp_g_webinar_choices(),
		'webinar' => array( 'title' => $w['title'], 'date' => $w['date'], 'time' => $w['time'] ) );
}

/** the same number and email register twice for one webinar: keep one registration, so she
    gets each message once. Somebody who had not paid yet gets her seat once it is free. */
/* The same number or the same email, for this webinar: she is already registered.
   (owner, 21 Dec 2026: "already registered h to error ke jagah details / message aana chahiye")
   The answer says so with her webinar's details. Only when both number and email match does
   it carry the key for her "About you" form - a number alone must not let anyone write on it. */
function sp_g_webinar_again( $phone, $email, $w ) {
	$all  = get_option( 'sp_g_webinar_regs', array() );
	$part = null;
	foreach ( $all as $i => $r ) {
		$same_phone = $r['phone'] === $phone;
		$same_mail  = '' !== $email && strtolower( $r['email'] ) === strtolower( $email );
		if ( $r['webinar'] !== sp_g_webinar_key( $w ) || ! ( $same_phone || $same_mail ) || 'rejected' === $r['status'] ) {
			continue;
		}
		$both = $same_phone && $same_mail;
		if ( ! $both ) {
			if ( in_array( $r['status'], array( 'unpaid', 'payment_sent' ), true ) ) {
				continue;
			}
			// only one of the two matches: it may be somebody else typing, so no name, no reference, no key
			$part = array( 'ok' => true, 'again' => true, 'by' => $same_phone ? 'phone' : 'email', 'fee' => 0, 'status' => 'registered',
				'title' => $w['title'], 'date' => $w['date'], 'time' => $w['time'] );
			continue;
		}
		if ( 0 === $w['fee'] && in_array( $r['status'], array( 'unpaid', 'payment_sent' ), true ) ) {
			$r['status'] = 'registered';
			$all[ $i ]   = $r;
			update_option( 'sp_g_webinar_regs', $all, false );
			sp_g_webinar_send( 'confirmed', $r, $w );
			sp_g_webinar_mark( array( $r['id'] => array( 'sent' => $r['sent'], 'tok' => $r['tok'] ) ) );
		}
		$due = in_array( $r['status'], array( 'unpaid', 'payment_sent' ), true );
		$out = array( 'ok' => true, 'again' => true, 'id' => $r['id'], 'fee' => $due ? $w['fee'] : 0, 'status' => $r['status'],
			'first' => $r['first'], 'about' => ! empty( $r['about'] ), 'by' => 'both', 'key' => sp_g_webinar_about_key( $r['id'] ),
			'title' => $w['title'], 'date' => $w['date'], 'time' => $w['time'] );
		return $out;
	}
	return $part;
}


/* ---- webinar messages: registration, payment, 24 hours, 1 hour and 10 minutes before ----
   By email, and on WhatsApp once the piXelmart key is in (sp_g_whatsapp():
   triggers webinar_unpaid, _confirmed, _24h, _1h, _10m and _community).
   A new member gets account_created when she sends her payment reference. */

/** when the webinar starts (Unix time), read as India time, or 0 if unknown */
function sp_g_webinar_start( $w = null ) {
	$w = $w ? $w : sp_g_webinar();
	if ( '' === $w['date'] ) {
		return 0;
	}
	$time = trim( preg_replace( '/\b(IST|India time)\b/i', '', $w['time'] ) );
	try {
		// "Sunday, 14 December" - PHP reads a weekday as "the next Sunday", so the date alone counts
		$date = preg_replace( '/^\s*(mon|tues|wednes|thurs|fri|satur|sun)day,?\s*/i', '', $w['date'] );
		$d    = new DateTime( $date . ' ' . ( '' !== $time ? $time : '7:00 PM' ), new DateTimeZone( 'Asia/Kolkata' ) );
		return $d->getTimestamp();
	} catch ( Exception $e ) {
		return 0;
	}
}

/** a registration belongs to the current webinar when its title and date match */
function sp_g_webinar_key( $w = null ) {
	$w = $w ? $w : sp_g_webinar();
	return $w['title'] . ( $w['date'] ? ' - ' . $w['date'] : '' );
}

/* ---- WhatsApp, through piXelmart (15 Dec 2026) ----
   piXelmart sends an approved template from Shashi's own connected number.
   The key is made by piXelmart's administrator (wp-admin > Settings >
   WhatsApp leads > 8. Client websites), who also chooses the template of each
   trigger there. It is pasted in Admin > Webinar and kept in the option
   sp_g_whatsapp_api, never here. */
const SP_G_WA_API = 'https://pixelmart.in/wp-json/pixelmart/v1/whatsapp/';
const SP_G_WA_COMMUNITY = 'https://chat.whatsapp.com/C2tCs8KDwiYCEmvj9CLXNy';

function sp_g_whatsapp_on() {
	$api = get_option( 'sp_g_whatsapp_api', array() );
	return is_array( $api ) && ! empty( $api['key'] );
}

/** one call to piXelmart: the answer as an array, or a WP_Error that says why */
function sp_g_whatsapp_call( $path, $body, $key = '', $timeout = 40 ) {
	$api = get_option( 'sp_g_whatsapp_api', array() );
	$key = $key ? $key : ( isset( $api['key'] ) ? (string) $api['key'] : '' );
	$res = wp_remote_post( SP_G_WA_API . $path, array( 'timeout' => $timeout, 'redirection' => 0,
		'headers' => array( 'X-PM-Key' => $key, 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( $body ) ) );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$b = json_decode( (string) wp_remote_retrieve_body( $res ), true );
	// read the body, not the status: an empty 200 is a failure too
	if ( ! is_array( $b ) || empty( $b['ok'] ) ) {
		return new WP_Error( 'sp_wa_refused', is_array( $b ) && ! empty( $b['message'] ) ? (string) $b['message'] : 'piXelmart gave no answer.' );
	}
	return $b;
}

/**
 * One trigger to many people - piXelmart knows which template it sends. $rows: id => array( to, values, ref ).
 * Returns id => true/false. Ten at a time; a call that got no answer is tried
 * once more - piXelmart sends the same ref only once, so nobody gets it twice.
 */
function sp_g_whatsapp( $trigger, $rows ) {
	$out = array_fill_keys( array_keys( $rows ), false );
	if ( ! $rows || ! sp_g_whatsapp_on() ) {
		return $out;
	}
	$err = '';
	foreach ( array_chunk( $rows, 10, true ) as $part ) {
		$body = array( 'trigger' => $trigger, 'optin' => true, 'rows' => array_values( $part ) );
		$b    = sp_g_whatsapp_call( 'send', $body );
		if ( is_wp_error( $b ) && 'sp_wa_refused' !== $b->get_error_code() ) {
			$b = sp_g_whatsapp_call( 'send', $body );
		}
		if ( is_wp_error( $b ) ) {
			$err = $b->get_error_message();
			continue;
		}
		foreach ( array_keys( $part ) as $n => $id ) {
			$out[ $id ] = ! empty( $b['rows'][ $n ]['ok'] );
			if ( ! $out[ $id ] && ! empty( $b['rows'][ $n ]['error'] ) ) {
				$err = (string) $b['rows'][ $n ]['error'];
			}
		}
	}
	if ( '' !== $err ) {
		update_option( 'sp_g_whatsapp_err', array( 'at' => time(), 'msg' => $trigger . ': ' . $err ), false );
	} else {
		delete_option( 'sp_g_whatsapp_err' );
	}
	return $out;
}

/** what the values of each trigger are, in order: shown to piXelmart's administrator */
function sp_g_whatsapp_triggers() {
	return array(
		'login_otp'         => array( 'Code' ),
		'account_created'   => array( 'First name' ),
		'webinar_unpaid'    => array( 'First name', 'Webinar', 'Date and time', 'Fee', 'Registration number' ),
		'webinar_confirmed' => array( 'First name', 'Webinar', 'Date and time', 'Joining link' ),
		'webinar_24h'       => array( 'First name', 'Webinar', 'Date and time', 'Joining link' ),
		'webinar_1h'        => array( 'First name', 'Webinar', 'Time', 'Joining link' ),
		'webinar_10m'       => array( 'First name', 'Webinar', 'Joining link' ),
		'webinar_community' => array( 'First name', 'Community link' ),
		'webinar_profile'   => array( 'First name', 'Webinar', 'Profile link' ),
	);
}

/** the values of each trigger, in that order - tools/wa_templates_webinar.php in the piXelmart repo has the words */
function sp_g_webinar_wa_row( $kind, $r, $w ) {
	$when = trim( $w['date'] . ( $w['time'] ? ', ' . $w['time'] : '' ) );
	$when = $when ? $when : 'the date on our website';
	$link = sp_g_webinar_join_url( $r );
	$vals = array(
		'unpaid'    => array( $r['first'], $w['title'], $when, 'Rs ' . $r['fee'], $r['id'] ),
		'confirmed' => array( $r['first'], $w['title'], $when, $link ),
		'24h'       => array( $r['first'], $w['title'], $when, $link ),
		'1h'        => array( $r['first'], $w['title'], $w['time'] ? $w['time'] : $when, $link ),
		'10m'       => array( $r['first'], $w['title'], $link ),
		'community' => array( $r['first'], SP_G_WA_COMMUNITY ),
		'profile'   => array( $r['first'], $w['title'], sp_g_webinar_profile_url( $r ) ),
	);
	return array( 'to' => $r['phone'], 'values' => $vals[ $kind ], 'ref' => 'webinar-' . $r['id'] . '-' . $kind );
}

/** write what was sent onto the registration as it is now: sending takes seconds, and
    somebody may have registered meanwhile - the list read before must not go back over them */
function sp_g_webinar_mark( $marks ) {
	if ( ! $marks ) {
		return;
	}
	wp_cache_delete( 'sp_g_webinar_regs', 'options' );
	$all = get_option( 'sp_g_webinar_regs', array() );
	foreach ( $all as &$r ) {
		if ( isset( $marks[ $r['id'] ] ) ) {
			$r['sent'] = $marks[ $r['id'] ]['sent'] + ( isset( $r['sent'] ) && is_array( $r['sent'] ) ? $r['sent'] : array() );
			$r['tok']  = $marks[ $r['id'] ]['tok'];
		}
	}
	unset( $r );
	update_option( 'sp_g_webinar_regs', $all, false );
}

/** the four messages, as plain text (the email template brands them) */
function sp_g_webinar_message( $kind, $r, $w ) {
	$when = trim( $w['date'] . ( $w['time'] ? ', ' . $w['time'] : '' ) );
	// her own page, which opens the meeting in the browser or the Zoom app; only once a meeting or a link exists
	$link = ( sp_g_webinar_zoom_current() || get_option( 'sp_g_webinar_link', '' ) ) && ! empty( $r['tok'] ) ? sp_g_webinar_join_url( $r ) : '';
	$hi   = 'Hi ' . $r['first'] . ",\n\n";
	$help = "\n\nIf you have a question, simply reply to this email or message Shashi on WhatsApp: https://wa.me/919876732099";
	switch ( $kind ) {
		case 'unpaid':
			return array( 'Complete your registration: ' . $w['title'], $hi . 'Thank you for registering for ' . $w['title'] . ( $when ? ' on ' . $when : '' ) . ".\n\n"
				. 'To confirm your seat, pay Rs ' . $r['fee'] . ' by UPI to ' . $w['upi'] . ' (' . $w['payee'] . '), with the note ' . $r['id'] . ".\n\n"
				. 'Then open ' . home_url( '/webinar/' ) . ' and enter the UPI transaction ID, or send the payment screenshot to Shashi on WhatsApp with your registration number ' . $r['id'] . '.' . $help );
		case 'confirmed':
			return array( 'You are registered: ' . $w['title'], sp_g_webinar_confirm_text( $r['first'], $w, $r ) );
		case '24h':
			return array( 'Tomorrow: ' . $w['title'], $hi . 'A reminder that ' . $w['title'] . ' is tomorrow' . ( $when ? ' - ' . $when : '' ) . ".\n\n"
				. ( $link ? 'Your personal joining link: ' . $link . "\n\nIt opens 30 minutes before we start - join right in your browser, or in the Zoom app. It is only for you, so please do not share it." : 'Your joining link comes before we start.' )
				. ( sp_g_gcal_url( $r, $w ) ? "\n\nNot in your calendar yet? Add it to Google Calendar: " . sp_g_gcal_url( $r, $w ) : '' )
				. "\n\nFind a quiet corner, keep a notebook nearby, and come with one question you would like answered." . $help );
		case '1h':
			return array( 'Starting in 1 hour: ' . $w['title'], $hi . $w['title'] . ' starts in one hour' . ( $w['time'] ? ' (' . $w['time'] . ')' : '' ) . ".\n\n"
				. ( $link ? 'Your joining link: ' . $link . "\n\nIt opens 30 minutes before the start. On a laptop you can join right in the browser; on a phone, the Zoom app is smoothest - the page has a button for both." : 'Your joining link comes before we start.' ) . $help );
		case 'profile':
			return array( 'One step left: your profile for ' . $w['title'], $hi . 'Thank you for registering for ' . $w['title'] . ( $when ? ' on ' . $when : '' ) . ".\n\n"
				. "Before the session, Shashi would like to know a little about you - what feels heaviest right now, and the one question you want to ask her live. It takes about two minutes, and only Shashi reads it.\n\n"
				. 'Complete your profile: ' . sp_g_webinar_profile_url( $r ) . "\n\nThe link opens your page directly, no code needed. It is only for you, so please do not share it." . $help );
		case '10m':
			return array( 'Starting in 10 minutes: ' . $w['title'], $hi . 'We are about to begin - ' . $w['title'] . " starts in ten minutes.\n\n"
				. ( $link ? 'Join now: ' . $link : 'Message Shashi on WhatsApp for the link: https://wa.me/919876732099' ) . "\n\nSee you inside." );
	}
	return array( '', '' );
}

/** $wa: what WhatsApp already answered for this person (the reminders go out in batches), or null to send it here */
function sp_g_webinar_send( $kind, &$r, $w, $wa = null ) {
	if ( ! empty( $r['sent'][ $kind ] ) ) {
		return false;
	}
	if ( empty( $r['tok'] ) ) {
		$r['tok'] = wp_generate_password( 24, false ); // registrations from before personal links
	}
	list( $subject, $body ) = sp_g_webinar_message( $kind, $r, $w );
	$ok = false;
	if ( $r['email'] ) {
		// the confirmation and the 24-hour reminder carry a calendar invite, so it lands in her Google Calendar
		$GLOBALS['sp_g_ics'] = in_array( $kind, array( 'confirmed', '24h' ), true ) ? sp_g_webinar_ics( $r, $w ) : '';
		$ok = (bool) sp_g_mail( $r['email'], $subject, $body );
		$GLOBALS['sp_g_ics'] = '';
	}
	if ( null === $wa ) {
		$got = sp_g_whatsapp( 'webinar_' . $kind, array( $r['id'] => sp_g_webinar_wa_row( $kind, $r, $w ) ) );
		$wa  = $got[ $r['id'] ];
	}
	if ( ! isset( $r['sent'] ) || ! is_array( $r['sent'] ) ) {
		$r['sent'] = array();
	}
	$r['sent'][ $kind ] = array( 'at' => time(), 'email' => $ok, 'wa' => (bool) $wa );
	return $ok || $wa;
}

/** every 5 minutes: the community invitation after a seat is confirmed (WhatsApp only, once for a
    number), and reminders 24 hours, 1 hour and 10 minutes before the current webinar
    (the 10-minute one goes in the run that falls 12 to 7 minutes before the start) */
function sp_g_webinar_tick( $now = null ) {
	$real  = ! $now; // tests pass a time and stay off the network
	$now   = $now ? $now : time();
	$w     = sp_g_webinar();
	$start = sp_g_webinar_start( $w );
	if ( ! $start || $now > $start + 30 * MINUTE_IN_SECONDS ) {
		return 0;
	}
	if ( $real ) {
		sp_g_webinar_zoom_sync(); // the meeting follows the page; errors wait for the next run
	}
	$key  = sp_g_webinar_key( $w );
	$all  = get_option( 'sp_g_webinar_regs', array() );
	$sent = 0;
	$due  = array();
	$kind = '';
	if ( $now >= $start - 12 * MINUTE_IN_SECONDS ) {
		$kind = '10m';
	} elseif ( $now >= $start - HOUR_IN_SECONDS ) {
		$kind = '1h';
	} elseif ( $now >= $start - DAY_IN_SECONDS ) {
		$kind = '24h';
	}
	$invited = array(); // numbers that already have the community invitation, from any webinar
	foreach ( $all as $r ) {
		if ( ! empty( $r['sent']['community'] ) ) {
			$invited[ $r['phone'] ] = true;
		}
	}
	$invite = array();
	foreach ( $all as $i => $r ) {
		if ( $r['webinar'] !== $key || ! in_array( $r['status'], array( 'registered', 'paid' ), true ) ) {
			continue;
		}
		if ( empty( $r['tok'] ) ) {
			$all[ $i ]['tok'] = wp_generate_password( 24, false ); // registrations from before personal links
		}
		if ( $kind && empty( $r['sent'][ $kind ] ) ) {
			$due[ $i ] = $all[ $i ];
		}
		// not in the last hour: then only the reminders matter
		if ( $real && sp_g_whatsapp_on() && ! in_array( $kind, array( '1h', '10m' ), true ) && ! empty( $r['sent']['confirmed'] ) && empty( $invited[ $r['phone'] ] ) ) {
			$invited[ $r['phone'] ] = true;
			$invite[ $i ] = $all[ $i ];
		}
	}
	// WhatsApp first: ten people a call, so the last person's is not waiting behind everybody's email
	$wa = array();
	if ( $due && $real ) {
		$rows = array();
		foreach ( $due as $i => $r ) {
			$rows[ $i ] = sp_g_webinar_wa_row( $kind, $r, $w );
		}
		$wa = sp_g_whatsapp( 'webinar_' . $kind, $rows );
	}
	foreach ( $due as $i => $r ) {
		$sent += sp_g_webinar_send( $kind, $r, $w, ! empty( $wa[ $i ] ) ) ? 1 : 0;
		// marked one by one: if this run is cut short, the next one carries on from here
		sp_g_webinar_mark( array( $r['id'] => array( 'sent' => array( $kind => $r['sent'][ $kind ] ), 'tok' => $r['tok'] ) ) );
	}
	if ( $real ) {
		sp_g_webinar_profile_nudge( $all, $w, $key, $start, $now );
	}
	if ( $invite ) {
		$rows = array();
		foreach ( $invite as $i => $r ) {
			$rows[ $i ] = sp_g_webinar_wa_row( 'community', $r, $w );
		}
		$marks = array();
		foreach ( sp_g_whatsapp( 'webinar_community', $rows ) as $i => $ok ) {
			$marks[ $invite[ $i ]['id'] ] = array( 'sent' => array( 'community' => array( 'at' => time(), 'email' => false, 'wa' => $ok ) ), 'tok' => $invite[ $i ]['tok'] );
		}
		sp_g_webinar_mark( $marks );
	}
	return $sent;
}
/** "complete your profile" (owner, 23 Dec 2026): once, by email and WhatsApp, to a confirmed
    registration with no profile, 30 minutes after registering, never in the last hour. A WhatsApp
    that could not go (no approved template yet) is sent later, when piXelmart says it is ready. */
function sp_g_webinar_profile_nudge( $all, $w, $key, $start, $now ) {
	if ( $now > $start - HOUR_IN_SECONDS ) {
		return;
	}
	$wa_ok = sp_g_wa_ready( 'webinar_profile' );
	$todo  = array();
	foreach ( $all as $r ) {
		if ( $r['webinar'] !== $key || ! in_array( $r['status'], array( 'registered', 'paid' ), true ) || ! empty( $r['about'] )
			|| ( ! empty( $r['at'] ) && $now - $r['at'] < 30 * MINUTE_IN_SECONDS ) ) {
			continue;
		}
		$s = isset( $r['sent']['profile'] ) ? $r['sent']['profile'] : null;
		if ( ! $s || ( $wa_ok && empty( $s['wa'] ) && ( isset( $s['tries'] ) ? $s['tries'] : 0 ) < 3 ) ) {
			$todo[] = $r;
		}
		if ( count( $todo ) >= 20 ) {
			break; // the rest in the next run
		}
	}
	foreach ( $todo as $r ) {
		if ( empty( $r['tok'] ) ) {
			$r['tok'] = wp_generate_password( 24, false );
		}
		$wa = $wa_ok ? sp_g_whatsapp( 'webinar_profile', array( $r['id'] => sp_g_webinar_wa_row( 'profile', $r, $w ) ) )[ $r['id'] ] : false;
		if ( empty( $r['sent']['profile'] ) ) {
			unset( $r['sent']['profile'] );
			sp_g_webinar_send( 'profile', $r, $w, $wa );
		} else {
			$r['sent']['profile']['wa']    = (bool) $wa;
			$r['sent']['profile']['tries'] = ( isset( $r['sent']['profile']['tries'] ) ? $r['sent']['profile']['tries'] : 0 ) + 1;
		}
		sp_g_webinar_mark( array( $r['id'] => array( 'sent' => array( 'profile' => $r['sent']['profile'] ), 'tok' => $r['tok'] ) ) );
	}
}

add_filter( 'cron_schedules', function ( $s ) {
	$s['sp_five'] = array( 'interval' => 5 * MINUTE_IN_SECONDS, 'display' => 'Every 5 minutes' );
	return $s;
} );
add_action( 'sp_g_webinar_tick', 'sp_g_webinar_tick' );
add_action( 'sp_g_webinar_tick', 'sp_g_otp_wa_check' );
add_action( 'init', function () {
	$next = wp_get_scheduled_event( 'sp_g_webinar_tick' );
	if ( $next && 'sp_five' !== $next->schedule ) {
		wp_clear_scheduled_hook( 'sp_g_webinar_tick' ); // it ran every 15 minutes before
		$next = false;
	}
	if ( ! $next ) {
		wp_schedule_event( time() + 60, 'sp_five', 'sp_g_webinar_tick' );
	}
} );

function sp_g_webinar_confirm_text( $first, $w, $r = null ) {
	$when = trim( $w['date'] . ( $w['time'] ? ', ' . $w['time'] : '' ) );
	$join = $r && ! empty( $r['tok'] ) ? sp_g_webinar_join_url( $r ) : '';
	return 'Hi ' . $first . ",\n\nYou are registered for " . $w['title'] . ( $when ? ' on ' . $when : '' ) . ".\n\n"
		. ( $w['duration'] ? 'It runs for ' . $w['duration'] . ".\n\n" : '' )
		. ( $join ? 'Your personal joining link: ' . $join . "\nIt opens 30 minutes before we start - in your browser or the Zoom app. It is only for you.\n\n" : '' )
		. ( $r && sp_g_gcal_url( $r, $w ) ? 'Add it to your Google Calendar: ' . sp_g_gcal_url( $r, $w ) . "\n(The invite attached to this email does the same in Gmail, Apple and Outlook calendars.)\n\n" : '' )
		. ( $r && ! empty( $r['id'] ) && empty( $r['about'] ) ? 'One more step: tell Shashi a little about yourself, so she can prepare for you (about two minutes, confidential): ' . sp_g_webinar_profile_url( $r ) . "\n\n" : '' )
		. "You will get reminders 24 hours, 1 hour and 10 minutes before, with the joining link. Keep this email - and if you have a question, simply reply to it.\n\n"
		. 'See you there: ' . home_url( '/webinar/' );
}

/* ---- Zoom: the webinar's meeting, and joining it from the website ----
   The keys are the ones saved in wp-admin > Zoom Events > Settings (plugin
   options vczapi_*): Server-to-Server OAuth to create the meeting, Meeting
   SDK to join it inside the browser. The meeting is created for the webinar
   on the page "webinar-details" and follows it when the date or time
   changes. Each registration has its own token; /webinar/join/?t=... opens
   the meeting from 30 minutes before the start. Nothing here is public. */

function sp_g_zoom_ready() {
	return get_option( 'vczapi_oauth_account_id' ) && get_option( 'vczapi_oauth_client_id' ) && get_option( 'vczapi_oauth_client_secret' );
}

function sp_g_zoom_token() {
	$t = get_transient( 'sp_g_zoom_token' );
	if ( $t ) {
		return $t;
	}
	$r = wp_remote_post( 'https://zoom.us/oauth/token', array(
		'timeout' => 20,
		'headers' => array( 'Authorization' => 'Basic ' . base64_encode( trim( get_option( 'vczapi_oauth_client_id' ) ) . ':' . trim( get_option( 'vczapi_oauth_client_secret' ) ) ) ),
		'body'    => array( 'grant_type' => 'account_credentials', 'account_id' => trim( get_option( 'vczapi_oauth_account_id' ) ) ),
	) );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$b = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( empty( $b['access_token'] ) ) {
		return new WP_Error( 'sp_zoom_auth', 'Zoom did not accept the keys (' . ( isset( $b['reason'] ) ? $b['reason'] : wp_remote_retrieve_response_code( $r ) ) . ').' );
	}
	set_transient( 'sp_g_zoom_token', $b['access_token'], max( 60, (int) $b['expires_in'] - 300 ) );
	return $b['access_token'];
}

function sp_g_zoom( $method, $path, $body = null, $retry = true ) {
	if ( ! sp_g_zoom_ready() ) {
		return new WP_Error( 'sp_zoom_keys', 'Zoom is not connected yet.' );
	}
	$tok = sp_g_zoom_token();
	if ( is_wp_error( $tok ) ) {
		return $tok;
	}
	$args = array( 'method' => $method, 'timeout' => 20, 'headers' => array( 'Authorization' => 'Bearer ' . $tok, 'Content-Type' => 'application/json' ) );
	if ( null !== $body ) {
		$args['body'] = wp_json_encode( $body );
	}
	$r = wp_remote_request( 'https://api.zoom.us/v2' . $path, $args );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	$b    = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( 401 === $code && $retry ) {
		delete_transient( 'sp_g_zoom_token' );
		return sp_g_zoom( $method, $path, $body, false );
	}
	if ( $code >= 300 ) {
		return new WP_Error( 'sp_zoom', 'Zoom: ' . ( isset( $b['message'] ) ? $b['message'] : 'error ' . $code ), array( 'status' => $code ) );
	}
	return is_array( $b ) ? $b : array();
}

/** minutes from "90 minutes", "1.5 hours", "1 hour 30 minutes" - 90 when unclear */
function sp_g_webinar_minutes( $w ) {
	$d = strtolower( (string) $w['duration'] );
	if ( preg_match( '/([\d.]+)\s*(h|hr|hrs|hour|hours)\b/', $d, $m ) ) {
		$min = (int) round( 60 * (float) $m[1] );
		if ( preg_match( '/(\d+)\s*(m|min|mins|minutes)\b/', $d, $n ) ) {
			$min += (int) $n[1];
		}
		return max( 15, min( 600, $min ) );
	}
	if ( preg_match( '/(\d+)/', $d, $m ) ) {
		return max( 15, min( 600, (int) $m[1] ) );
	}
	return 90;
}

/** the Zoom meeting of the current webinar, or null */
function sp_g_webinar_zoom_current() {
	$z = get_option( 'sp_g_webinar_zoom', array() );
	return ! empty( $z['id'] ) && $z['key'] === sp_g_webinar_key() ? $z : null;
}

/** what Admin may see (no passcode) */
function sp_g_webinar_zoom_public() {
	$z = sp_g_webinar_zoom_current();
	return array( 'ready' => (bool) sp_g_zoom_ready(), 'sdk' => (bool) get_option( 'vczapi_sdk_key' ),
		'meeting' => $z ? array( 'id' => $z['id'], 'start' => $z['start'], 'minutes' => $z['minutes'], 'at' => $z['at'] ) : null );
}

function sp_g_webinar_join_url( $r ) {
	return home_url( '/webinar/join/?t=' . $r['tok'] );
}

/** create the meeting for the webinar on the page, or move it when the page changed */
function sp_g_webinar_zoom_sync( $force = false ) {
	$w     = sp_g_webinar();
	$start = sp_g_webinar_start( $w );
	if ( ! sp_g_zoom_ready() || ! $start || $start < time() ) {
		return null;
	}
	$key  = sp_g_webinar_key( $w );
	$min  = sp_g_webinar_minutes( $w );
	$want = array( 'topic' => substr( $w['title'], 0, 200 ), 'type' => 2, 'start_time' => gmdate( 'Y-m-d\TH:i:s\Z', $start ), 'duration' => $min,
		'timezone' => 'Asia/Kolkata', 'agenda' => 'Live webinar with Shashi Pallava. Registered participants join from their link at shashipallava.com.',
		'settings' => array( 'join_before_host' => false, 'waiting_room' => false, 'mute_upon_entry' => true, 'host_video' => true,
			'participant_video' => false, 'approval_type' => 2, 'meeting_authentication' => false, 'auto_recording' => 'none' ) );
	$z = get_option( 'sp_g_webinar_zoom', array() );
	// the same webinar, or one whose title/date text was edited before it happened: move that meeting
	if ( ! empty( $z['id'] ) && ( $z['key'] === $key || (int) $z['start'] > time() ) ) {
		if ( ! $force && $z['key'] === $key && (int) $z['start'] === $start && (int) $z['minutes'] === $min ) {
			return $z;
		}
		$r = sp_g_zoom( 'PATCH', '/meetings/' . $z['id'], $want );
		if ( ! is_wp_error( $r ) ) {
			$z['key']     = $key;
			$z['start']   = $start;
			$z['minutes'] = $min;
			update_option( 'sp_g_webinar_zoom', $z, false );
			return $z;
		}
		$d = $r->get_error_data();
		if ( empty( $d['status'] ) || 404 !== (int) $d['status'] ) {
			return $r;
		}
		// deleted in Zoom: make a new one below
	}
	$r = sp_g_zoom( 'POST', '/users/me/meetings', $want );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$z = array( 'key' => $key, 'id' => (string) $r['id'], 'pwd' => isset( $r['password'] ) ? (string) $r['password'] : '',
		'join_url' => (string) $r['join_url'], 'start' => $start, 'minutes' => $min, 'at' => time() );
	update_option( 'sp_g_webinar_zoom', $z, false );
	return $z;
}
// Shashi changes the date on the page: the meeting follows straight away
add_action( 'save_post_page', function ( $id, $post ) {
	if ( 'webinar-details' === $post->post_name && 'publish' === $post->post_status ) {
		sp_g_webinar_zoom_sync();
	}
}, 20, 2 );

/* ---- the Zoom workspace (Member Portal > Live Classes, admins only) ----
   Meetings made there are kept in the option sp_g_zoom_meets, because our Zoom
   app has no list scope. The webinar's own meeting is shown first and is not
   in that option. A start_url lets its holder act as host: it is asked for
   when Start is pressed, given to an admin only, and never stored. */

function sp_g_zoom_meets() {
	$l = array_values( array_filter( (array) get_option( 'sp_g_zoom_meets', array() ), function ( $m ) {
		return ! empty( $m['id'] ) && $m['start'] + ( $m['minutes'] + 120 ) * MINUTE_IN_SECONDS > time();
	} ) );
	usort( $l, function ( $a, $b ) {
		return $a['start'] - $b['start'];
	} );
	return $l;
}

/** 'free', 'paid' or '' when Zoom did not answer */
function sp_g_zoom_plan() {
	$p = get_transient( 'sp_g_zoom_plan' );
	if ( ! $p ) {
		$u = sp_g_zoom( 'GET', '/users/me' );
		$p = is_wp_error( $u ) || empty( $u['type'] ) ? '' : ( 1 === (int) $u['type'] ? 'free' : 'paid' );
		if ( $p ) {
			set_transient( 'sp_g_zoom_plan', $p, 5 * MINUTE_IN_SECONDS );
		}
	}
	return $p;
}

function sp_g_zoom_workspace() {
	$w = sp_g_webinar();
	$z = sp_g_webinar_zoom_current();
	$s = (int) sp_g_webinar_start( $w );
	$m = sp_g_webinar_minutes( $w );
	$n = 0;
	foreach ( (array) get_option( 'sp_g_webinar_regs', array() ) as $r ) {
		$n += $r['webinar'] === sp_g_webinar_key( $w ) && in_array( $r['status'], array( 'registered', 'paid' ), true ) ? 1 : 0;
	}
	return array(
		'ready'    => (bool) sp_g_zoom_ready(),
		'plan'     => sp_g_zoom_ready() ? sp_g_zoom_plan() : '',
		'webinar'  => $s && $s + ( $m + 60 ) * MINUTE_IN_SECONDS > time() ? array( 'title' => $w['title'], 'start' => $s, 'minutes' => $m, 'id' => $z ? $z['id'] : '', 'people' => $n ) : null,
		'meetings' => sp_g_zoom_meets(),
	);
}

function sp_g_zoom_workspace_do( $req ) {
	$do   = (string) $req->get_param( 'action' );
	$id   = preg_replace( '/\D/', '', (string) $req->get_param( 'id' ) );
	$list = sp_g_zoom_meets();
	$mine = in_array( $id, array_column( $list, 'id' ), true );
	if ( 'start' === $do ) {
		$z = sp_g_webinar_zoom_current();
		if ( ! $id || ( ! $mine && ( ! $z || $z['id'] !== $id ) ) ) {
			return sp_g_err( 'sp_none', 'That meeting is not in the list any more.', 404 );
		}
		$r = sp_g_zoom( 'GET', '/meetings/' . $id );
		if ( is_wp_error( $r ) || empty( $r['start_url'] ) ) {
			return sp_g_err( 'sp_zoom', is_wp_error( $r ) ? $r->get_error_message() : 'Zoom did not give a start link. Start it from Upcoming in the Zoom app.' );
		}
		return array( 'ok' => true, 'start_url' => $r['start_url'] );
	}
	if ( 'cancel' === $do ) {
		if ( ! $mine ) {
			return sp_g_err( 'sp_none', 'That meeting is not in the list any more.', 404 );
		}
		$gone = function ( $r ) {
			$d = is_wp_error( $r ) ? $r->get_error_data() : null;
			return ! empty( $d['status'] ) && 404 === (int) $d['status'];
		};
		$r = sp_g_zoom( 'DELETE', '/meetings/' . $id );
		// our Zoom app has no delete scope: then see whether she has deleted it in Zoom herself
		if ( is_wp_error( $r ) && ! $gone( $r ) && ! $gone( sp_g_zoom( 'GET', '/meetings/' . $id ) ) ) {
			return sp_g_err( 'sp_zoom_cancel', 'Zoom does not let the website cancel meetings. Delete it in the Zoom app (Meetings, Upcoming), then press Cancel here again.' );
		}
		update_option( 'sp_g_zoom_meets', array_values( array_filter( $list, function ( $m ) use ( $id ) {
			return $m['id'] !== $id;
		} ) ), false );
		return array( 'ok' => true );
	}
	if ( 'now' !== $do && 'schedule' !== $do ) {
		return sp_g_err( 'sp_do', 'Unknown action.' );
	}
	$topic = trim( sanitize_text_field( (string) $req->get_param( 'topic' ) ) );
	$topic = function_exists( 'mb_substr' ) ? mb_substr( $topic, 0, 150 ) : substr( $topic, 0, 150 );
	$min   = max( 15, min( 300, (int) $req->get_param( 'minutes' ) ?: 60 ) );
	$start = time();
	$body  = array( 'topic' => '' !== $topic ? $topic : 'Session with Shashi Pallava', 'type' => 1, 'timezone' => 'Asia/Kolkata',
		'settings' => array( 'host_video' => true, 'participant_video' => true, 'join_before_host' => false, 'waiting_room' => true, 'mute_upon_entry' => false, 'approval_type' => 2, 'auto_recording' => 'none' ) );
	if ( 'schedule' === $do ) {
		$t = DateTime::createFromFormat( '!Y-m-d\TH:i', (string) $req->get_param( 'start' ), new DateTimeZone( 'Asia/Kolkata' ) );
		if ( ! $t || $t->getTimestamp() < time() ) {
			return sp_g_err( 'sp_when', 'Choose a date and time in the future (Indian time).' );
		}
		if ( '' === $topic ) {
			return sp_g_err( 'sp_topic', 'Give the meeting a name.' );
		}
		$start = $t->getTimestamp();
		$body  = array_merge( $body, array( 'type' => 2, 'start_time' => gmdate( 'Y-m-d\TH:i:s\Z', $start ), 'duration' => $min ) );
	}
	$r = sp_g_zoom( 'POST', '/users/me/meetings', $body );
	if ( is_wp_error( $r ) || empty( $r['id'] ) ) {
		return sp_g_err( 'sp_zoom', is_wp_error( $r ) ? $r->get_error_message() : 'Zoom did not make the meeting. Please try again.' );
	}
	$list[] = array( 'id' => (string) $r['id'], 'topic' => $body['topic'], 'start' => $start, 'minutes' => $min, 'join_url' => (string) $r['join_url'], 'now' => 'now' === $do );
	update_option( 'sp_g_zoom_meets', $list, false );
	return array( 'ok' => true, 'id' => (string) $r['id'], 'start_url' => 'now' === $do ? (string) $r['start_url'] : '' );
}

/* ---- the webinar in her calendar (owner, 3 Dec 2026) ----
   The confirmation and the 24-hour reminder carry an iCalendar invite
   (METHOD:REQUEST, as a text/calendar part and as invite.ics): Gmail shows it
   as an invitation and puts it in Google Calendar; Apple Mail and Outlook offer
   to add it. The same UID with a rising SEQUENCE means a later invite (after a
   date change) updates the event instead of adding a second one. The emails
   and the join page also carry an "Add to Google Calendar" link. */

function sp_g_ics_text( $s ) {
	return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), (string) $s );
}

/** fold to 75 octets as RFC 5545 asks; never split a UTF-8 character */
function sp_g_ics_fold( $line ) {
	$out = '';
	$max = 75; // the first line; continuation lines lose one octet to the leading space
	while ( strlen( $line ) > $max ) {
		$cut = $max;
		while ( $cut > 0 && ( ord( $line[ $cut ] ) & 0xC0 ) === 0x80 ) {
			$cut--;
		}
		$out .= substr( $line, 0, $cut ) . "\r\n ";
		$line = substr( $line, $cut );
		$max  = 74;
	}
	return $out . $line;
}

function sp_g_webinar_ics( $r, $w ) {
	$start = sp_g_webinar_start( $w );
	if ( ! $start || empty( $r['email'] ) ) {
		return '';
	}
	$end   = $start + sp_g_webinar_minutes( $w ) * MINUTE_IN_SECONDS;
	$join  = ! empty( $r['tok'] ) ? sp_g_webinar_join_url( $r ) : home_url( '/webinar/' );
	$smtp  = get_option( 'sp_g_smtp', array() );
	$from  = ! empty( $smtp['from'] ) ? $smtp['from'] : ( ! empty( $smtp['user'] ) ? $smtp['user'] : 'rrr@shashipallava.com' );
	$name  = trim( $r['first'] . ' ' . $r['last'] );
	$lines = array(
		'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Shashi Pallava//Webinar//EN', 'CALSCALE:GREGORIAN', 'METHOD:REQUEST',
		'BEGIN:VEVENT',
		'UID:webinar-' . md5( sp_g_webinar_key( $w ) . '|' . $r['id'] ) . '@shashipallava.com',
		'SEQUENCE:' . max( 0, (int) floor( ( time() - 1796000000 ) / 60 ) ), // rises with every invite sent
		'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
		'DTSTART:' . gmdate( 'Ymd\THis\Z', $start ),
		'DTEND:' . gmdate( 'Ymd\THis\Z', $end ),
		'SUMMARY:' . sp_g_ics_text( $w['title'] . ' - live with Shashi Pallava' ),
		'DESCRIPTION:' . sp_g_ics_text( "Your personal joining link (opens 30 minutes before the start):\n" . $join
			. "\n\nJoin in your browser or the Zoom app. This link is only for you - please do not share it.\n\nQuestions: https://wa.me/919876732099" ),
		'LOCATION:' . sp_g_ics_text( $join ),
		'URL:' . $join,
		'ORGANIZER;CN=Shashi Pallava:mailto:' . $from,
		'ATTENDEE;CN=' . sp_g_ics_text( $name ) . ';ROLE=REQ-PARTICIPANT;PARTSTAT=ACCEPTED;RSVP=FALSE:mailto:' . $r['email'],
		'STATUS:CONFIRMED', 'TRANSP:OPAQUE',
		'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' . sp_g_ics_text( $w['title'] . ' starts in 30 minutes' ), 'TRIGGER:-PT30M', 'END:VALARM',
		'END:VEVENT', 'END:VCALENDAR',
	);
	return implode( "\r\n", array_map( 'sp_g_ics_fold', $lines ) ) . "\r\n";
}

/** the "Add to Google Calendar" link for her */
function sp_g_gcal_url( $r, $w ) {
	$start = sp_g_webinar_start( $w );
	if ( ! $start ) {
		return '';
	}
	$end  = $start + sp_g_webinar_minutes( $w ) * MINUTE_IN_SECONDS;
	$join = ! empty( $r['tok'] ) ? sp_g_webinar_join_url( $r ) : home_url( '/webinar/' );
	return 'https://calendar.google.com/calendar/render?' . http_build_query( array(
		'action'   => 'TEMPLATE',
		'text'     => $w['title'] . ' - live with Shashi Pallava',
		'dates'    => gmdate( 'Ymd\THis\Z', $start ) . '/' . gmdate( 'Ymd\THis\Z', $end ),
		'details'  => "Your personal joining link (opens 30 minutes before the start):\n" . $join,
		'location' => $join,
		'ctz'      => 'Asia/Kolkata',
	), '', '&', PHP_QUERY_RFC3986 );
}

/* attach the invite while that one email is being built (after the branded HTML, priority 20) */
add_action( 'phpmailer_init', function ( $m ) {
	if ( empty( $GLOBALS['sp_g_ics'] ) ) {
		return;
	}
	$m->Ical = $GLOBALS['sp_g_ics'];
	$m->addStringAttachment( $GLOBALS['sp_g_ics'], 'invite.ics', 'base64', 'text/calendar; charset=UTF-8; method=REQUEST' );
}, 30 );

/** the Meeting SDK signature (a short JWT) for joining as a participant */
function sp_g_zoom_sdk_sig( $key, $secret, $mn ) {
	$b64 = function ( $s ) {
		return rtrim( strtr( base64_encode( $s ), '+/', '-_' ), '=' );
	};
	$iat = time() - 30;
	$exp = $iat + 2 * HOUR_IN_SECONDS;
	$h   = $b64( wp_json_encode( array( 'alg' => 'HS256', 'typ' => 'JWT' ) ) );
	$p   = $b64( wp_json_encode( array( 'appKey' => $key, 'sdkKey' => $key, 'mn' => (string) $mn, 'role' => 0, 'iat' => $iat, 'exp' => $exp, 'tokenExp' => $exp, 'video_webrtc_mode' => 1 ) ) );
	return $h . '.' . $p . '.' . $b64( hash_hmac( 'sha256', $h . '.' . $p, $secret, true ) );
}

/* ---- retention (privacy notice, "How long we keep it") ----
   Once a day: website leads two years after their last contact, call-back
   and booking requests after one year, closed data requests one year after
   they were closed (the Rules ask us to keep such logs for a year). */
add_action( 'sp_g_retention', function () {
	$now  = time();
	$keep = array(
		'sp_g_visitors' => function ( $r ) use ( $now ) { return $now - (int) $r['at'] < 2 * YEAR_IN_SECONDS; },
		'sp_g_leads'    => function ( $r ) use ( $now ) { return $now - (int) $r['at'] < YEAR_IN_SECONDS; },
		'sp_g_webinar_regs' => function ( $r ) use ( $now ) { return $now - (int) $r['at'] < YEAR_IN_SECONDS; },
		'sp_g_privacy'  => function ( $r ) use ( $now ) { return 'done' !== $r['status'] || $now - (int) ( isset( $r['closed'] ) ? $r['closed'] : $r['at'] ) < YEAR_IN_SECONDS; },
	);
	foreach ( $keep as $opt => $fn ) {
		$list = get_option( $opt, array() );
		$left = array_values( array_filter( $list, $fn ) );
		if ( count( $left ) !== count( $list ) ) {
			update_option( $opt, $left, false );
			if ( 'sp_g_webinar_regs' === $opt ) { // the photos go with their registrations
				foreach ( array_diff( array_column( $list, 'id' ), array_column( $left, 'id' ) ) as $gone ) {
					delete_option( 'sp_wpic_' . $gone );
				}
			}
		}
	}
} );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'sp_g_retention' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'sp_g_retention' );
	}
} );

/* members are not editors: no toolbar, no dashboard */
add_filter( 'show_admin_bar', function ( $show ) {
	return current_user_can( 'edit_posts' ) ? $show : false;
} );
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || current_user_can( 'edit_posts' ) ) {
		return;
	}
	wp_safe_redirect( home_url( '/#play' ) );
	exit;
} );


/* ---- PhonePe online payment for the webinar (owner, 26 Dec 2026) ----
   PhonePe Standard Checkout v2 (OAuth). The keys are typed by the owner in the Member
   Portal admin (Webinar -> PhonePe), never in code. Until they are there, the landing page
   offers only the UPI QR. A payment is trusted only after PhonePe's own order-status API
   says COMPLETED for the full fee: the redirect back and the webhook are just reasons to
   ask. Option sp_g_phonepe {client_id, client_secret, client_version, env, wh_user, wh_pass}. */

function sp_g_pp_conf() {
	$c = get_option( 'sp_g_phonepe', array() );
	return ( is_array( $c ) ? $c : array() ) + array( 'client_id' => '', 'client_secret' => '', 'client_version' => '1', 'env' => 'prod', 'wh_user' => '', 'wh_pass' => '' );
}

function sp_g_pp_ready() {
	$c = sp_g_pp_conf();
	return '' !== $c['client_id'] && '' !== $c['client_secret'];
}

function sp_g_pp_base( $what ) {
	$uat = 'uat' === sp_g_pp_conf()['env'];
	if ( 'token' === $what ) {
		return $uat ? 'https://api-preprod.phonepe.com/apis/pg-sandbox/v1/oauth/token' : 'https://api.phonepe.com/apis/identity-manager/v1/oauth/token';
	}
	return $uat ? 'https://api-preprod.phonepe.com/apis/pg-sandbox/checkout/v2' : 'https://api.phonepe.com/apis/pg/checkout/v2';
}

function sp_g_pp_token( $fresh = false ) {
	$c   = sp_g_pp_conf();
	$key = 'sp_g_pp_token_' . md5( $c['env'] . $c['client_id'] );
	$t   = $fresh ? false : get_transient( $key );
	if ( $t ) {
		return $t;
	}
	$r = wp_remote_post( sp_g_pp_base( 'token' ), array( 'timeout' => 20,
		'headers' => array( 'Content-Type' => 'application/x-www-form-urlencoded' ),
		'body'    => array( 'client_id' => $c['client_id'], 'client_version' => $c['client_version'], 'client_secret' => $c['client_secret'], 'grant_type' => 'client_credentials' ) ) );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$b = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( empty( $b['access_token'] ) ) {
		return new WP_Error( 'sp_pp_auth', 'PhonePe did not accept the keys (HTTP ' . wp_remote_retrieve_response_code( $r ) . ').' );
	}
	$life = ! empty( $b['expires_at'] ) ? (int) $b['expires_at'] - time() - 120 : 600;
	set_transient( $key, $b['access_token'], max( 60, min( $life, DAY_IN_SECONDS ) ) );
	return $b['access_token'];
}

/** one call to PhonePe; a 401 gets one retry with a fresh token */
function sp_g_pp( $method, $path, $body = null, $retry = true ) {
	if ( ! sp_g_pp_ready() ) {
		return new WP_Error( 'sp_pp_keys', 'Online payment is not switched on yet. Please pay with the UPI QR.' );
	}
	$tok = sp_g_pp_token( ! $retry );
	if ( is_wp_error( $tok ) ) {
		return $tok;
	}
	$args = array( 'method' => $method, 'timeout' => 25, 'headers' => array( 'Authorization' => 'O-Bearer ' . $tok, 'Content-Type' => 'application/json' ) );
	if ( null !== $body ) {
		$args['body'] = wp_json_encode( $body );
	}
	$r = wp_remote_request( sp_g_pp_base( 'api' ) . $path, $args );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	$b    = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( 401 === $code && $retry ) {
		return sp_g_pp( $method, $path, $body, false );
	}
	if ( $code >= 300 || ! is_array( $b ) ) {
		return new WP_Error( 'sp_pp', 'PhonePe: ' . ( is_array( $b ) && isset( $b['message'] ) ? $b['message'] : 'error ' . $code ), array( 'status' => 502, 'pp' => is_array( $b ) && isset( $b['code'] ) ? $b['code'] : '' ) );
	}
	return $b;
}

/** the registration with this id and its about-key, or an error */
function sp_g_pp_reg( $id, $key ) {
	$id = strtoupper( sanitize_text_field( (string) $id ) );
	if ( '' === $id || ! hash_equals( sp_g_webinar_about_key( $id ), (string) $key ) ) {
		return sp_g_err( 'sp_none', 'We could not find that registration. Please register again.', 404 );
	}
	wp_cache_delete( 'sp_g_webinar_regs', 'options' );
	foreach ( get_option( 'sp_g_webinar_regs', array() ) as $r ) {
		if ( $r['id'] === $id ) {
			return $r;
		}
	}
	return sp_g_err( 'sp_none', 'We could not find that registration. Please register again.', 404 );
}

/** start a PhonePe payment for an unpaid registration of the current webinar */
function sp_g_pp_start( $r ) {
	$w = sp_g_webinar();
	if ( 'paid' === $r['status'] ) {
		return array( 'ok' => true, 'status' => 'paid' );
	}
	if ( $r['webinar'] !== sp_g_webinar_key( $w ) || ! in_array( $r['status'], array( 'unpaid', 'payment_sent' ), true ) || ! ( $w['fee'] > 0 ) ) {
		return sp_g_err( 'sp_state', 'This registration does not need a payment now. Please refresh the page.', 409 );
	}
	if ( ! sp_g_throttle( 'ppstart', 12, HOUR_IN_SECONDS ) ) {
		return sp_g_err( 'sp_slow', 'Too many tries from here. Please pay with the UPI QR instead.', 429 );
	}
	$order = 'SPW-' . $r['id'] . '-' . strtoupper( base_convert( (string) time(), 10, 36 ) . wp_generate_password( 3, false ) ); // [A-Z0-9-], unique, well under 63
	$res   = sp_g_pp( 'POST', '/pay', array(
		'merchantOrderId' => $order,
		'amount'          => (int) $w['fee'] * 100,
		'expireAfter'     => 1200,
		'metaInfo'        => array( 'udf1' => $r['id'], 'udf2' => substr( $r['webinar'], 0, 200 ) ),
		'paymentFlow'     => array( 'type' => 'PG_CHECKOUT', 'message' => 'Webinar seat ' . $r['id'],
			'merchantUrls' => array( 'redirectUrl' => home_url( '/webinar/?pp=' . rawurlencode( $r['id'] ) . '#register' ) ) ),
	) );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	if ( empty( $res['redirectUrl'] ) || ! preg_match( '#^https://[a-z0-9.-]*phonepe\.com/#i', $res['redirectUrl'] ) ) {
		return sp_g_err( 'sp_pp', 'PhonePe did not open a payment page. Please pay with the UPI QR instead.', 502 );
	}
	sp_g_pp_set( $r['id'], array( 'pp' => $order, 'pp_at' => time(), 'fee' => (int) $w['fee'] ) );
	return array( 'ok' => true, 'url' => $res['redirectUrl'], 'order' => $order );
}

/** write fields onto one registration, from a fresh read */
function sp_g_pp_set( $id, $fields ) {
	wp_cache_delete( 'sp_g_webinar_regs', 'options' );
	$all = get_option( 'sp_g_webinar_regs', array() );
	foreach ( $all as &$x ) {
		if ( $x['id'] === $id ) {
			$x = array_merge( $x, $fields );
			$out = $x;
		}
	}
	unset( $x );
	update_option( 'sp_g_webinar_regs', $all, false );
	return isset( $out ) ? $out : null;
}

/** ask PhonePe about the registration's latest order; marks it paid when PhonePe says COMPLETED
    for the whole fee. Returns {status: paid | pending | failed | none} */
function sp_g_pp_check( $r ) {
	if ( 'paid' === $r['status'] ) {
		return array( 'ok' => true, 'status' => 'paid' );
	}
	if ( empty( $r['pp'] ) ) {
		return array( 'ok' => true, 'status' => 'none' );
	}
	$s = sp_g_pp( 'GET', '/order/' . rawurlencode( $r['pp'] ) . '/status?details=false' );
	if ( is_wp_error( $s ) ) {
		$d = $s->get_error_data();
		return is_array( $d ) && 'INVALID_MERCHANT_ORDER_ID' === $d['pp'] ? array( 'ok' => true, 'status' => 'none' ) : $s;
	}
	$state = isset( $s['state'] ) ? strtoupper( (string) $s['state'] ) : '';
	if ( 'COMPLETED' === $state ) {
		$want = (int) $r['fee'] * 100;
		if ( (int) $s['amount'] < $want ) {
			return array( 'ok' => true, 'status' => 'pending', 'note' => 'amount' );
		}
		$txn = isset( $s['paymentDetails'][0]['transactionId'] ) ? (string) $s['paymentDetails'][0]['transactionId'] : (string) ( isset( $s['orderId'] ) ? $s['orderId'] : '' );
		sp_g_pp_paid( $r['id'], $r['pp'], $txn, isset( $s['paymentDetails'][0]['paymentMode'] ) ? (string) $s['paymentDetails'][0]['paymentMode'] : '' );
		return array( 'ok' => true, 'status' => 'paid' );
	}
	if ( 'FAILED' === $state ) {
		sp_g_pp_set( $r['id'], array( 'pp_failed' => $r['pp'] ) );
		return array( 'ok' => true, 'status' => 'failed' );
	}
	return array( 'ok' => true, 'status' => 'pending' );
}

/** mark paid once (the redirect, the webhook and the tick can all arrive) and send the confirmation */
function sp_g_pp_paid( $id, $order, $txn, $mode ) {
	if ( ! add_option( 'sp_pp_lock_' . $id, time(), '', false ) ) {
		$t = (int) get_option( 'sp_pp_lock_' . $id );
		if ( $t > time() - 120 ) {
			return false; // someone else is marking it right now
		}
		update_option( 'sp_pp_lock_' . $id, time(), false );
	}
	wp_cache_delete( 'sp_g_webinar_regs', 'options' );
	$all  = get_option( 'sp_g_webinar_regs', array() );
	$done = false;
	foreach ( $all as &$r ) {
		if ( $r['id'] !== $id || 'paid' === $r['status'] ) {
			continue;
		}
		$r['status']  = 'paid';
		$r['utr']     = substr( preg_replace( '/[^A-Za-z0-9_-]/', '', $txn ), 0, 40 );
		$r['via']     = 'phonepe' . ( $mode ? ' ' . strtolower( $mode ) : '' );
		$r['pp']      = $order;
		$r['paid_at'] = time();
		$r['closed']  = time();
		update_option( 'sp_g_webinar_regs', $all, false );
		$w = sp_g_webinar();
		sp_g_webinar_send( 'confirmed', $r, $w );
		sp_g_webinar_mark( array( $r['id'] => array( 'sent' => $r['sent'], 'tok' => $r['tok'] ) ) );
		wp_mail( sp_g_conf()['notify'], 'Webinar paid online ' . $id . ': ' . $r['first'] . ' ' . $r['last'],
			implode( "\n", array( $r['first'] . ' ' . $r['last'] . ' paid Rs ' . $r['fee'] . ' by PhonePe for ' . $r['webinar'] . '.', '',
				'PhonePe order: ' . $order, 'Transaction: ' . ( $txn ? $txn : '-' ), 'WhatsApp: ' . $r['phone'], '',
				'Nothing to do - the seat is confirmed and the Zoom link has gone out.', 'All registrations: https://members.shashipallava.com/#/admin-webinar' ) ),
			array( 'Content-Type: text/plain; charset=UTF-8' ) );
		$done = true;
		break;
	}
	unset( $r );
	delete_option( 'sp_pp_lock_' . $id );
	if ( $done ) {
		sp_g_webinar_tick(); // paid inside the last day: the reminder already due goes now
	}
	return $done;
}

/** every five minutes: orders started in the last 2 hours whose buyer never came back */
function sp_g_pp_sweep() {
	if ( ! sp_g_pp_ready() ) {
		return;
	}
	$n = 0;
	foreach ( get_option( 'sp_g_webinar_regs', array() ) as $r ) {
		if ( $n >= 10 || empty( $r['pp'] ) || 'paid' === $r['status'] || ( isset( $r['pp_failed'] ) && $r['pp_failed'] === $r['pp'] )
			|| (int) ( isset( $r['pp_at'] ) ? $r['pp_at'] : 0 ) < time() - 2 * HOUR_IN_SECONDS || ! in_array( $r['status'], array( 'unpaid', 'payment_sent' ), true ) ) {
			continue;
		}
		$n++;
		sp_g_pp_check( $r );
	}
}
add_action( 'sp_g_webinar_tick', 'sp_g_pp_sweep' );

add_action( 'rest_api_init', function () {
	$ns    = 'sp/v1';
	$open  = '__return_true';
	$admin = function () {
		return sp_g_is_admin();
	};
	register_rest_route( $ns, '/webinar/phonepe', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$r = sp_g_pp_reg( $req->get_param( 'id' ), $req->get_param( 'key' ) );
		return is_wp_error( $r ) ? $r : sp_g_pp_start( $r );
	} ) );
	register_rest_route( $ns, '/webinar/phonepe/check', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		if ( ! sp_g_throttle( 'ppcheck', 60, HOUR_IN_SECONDS ) ) {
			return sp_g_err( 'sp_slow', 'Too many tries from here. Please wait a minute.', 429 );
		}
		$r = sp_g_pp_reg( $req->get_param( 'id' ), $req->get_param( 'key' ) );
		return is_wp_error( $r ) ? $r : sp_g_pp_check( $r );
	} ) );
	/* PhonePe's server-to-server callback. Whatever it says, the order is looked up again with
	   the status API before anything changes, so a forged call cannot mark anyone paid. */
	register_rest_route( $ns, '/phonepe/webhook', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => function ( $req ) {
		$c = sp_g_pp_conf();
		if ( '' !== $c['wh_user'] ) {
			$got  = strtolower( trim( preg_replace( '/^(sha256|basic|bearer)\s+/i', '', (string) $req->get_header( 'authorization' ) ) ) );
			$want = hash( 'sha256', $c['wh_user'] . ':' . $c['wh_pass'] );
			if ( ! hash_equals( $want, $got ) ) {
				return new WP_REST_Response( array( 'ok' => false ), 401 );
			}
		}
		$b     = json_decode( $req->get_body(), true );
		$order = is_array( $b ) && isset( $b['payload']['merchantOrderId'] ) ? (string) $b['payload']['merchantOrderId'] : '';
		if ( preg_match( '/^SPW-(W-[A-Z0-9]{5})-[A-Z0-9]+$/', $order, $m ) ) {
			foreach ( get_option( 'sp_g_webinar_regs', array() ) as $r ) {
				if ( $r['id'] === $m[1] && isset( $r['pp'] ) && $r['pp'] === $order ) {
					sp_g_pp_check( $r );
					break;
				}
			}
		}
		return array( 'ok' => true );
	} ) );
	/* admin: the keys. The secret and the webhook password are never sent back. */
	register_rest_route( $ns, '/admin/phonepe', array( 'methods' => array( 'GET', 'POST' ), 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$c = sp_g_pp_conf();
		if ( 'POST' === $req->get_method() ) {
			foreach ( array( 'client_id', 'client_secret', 'client_version', 'wh_user', 'wh_pass' ) as $k ) {
				$v = trim( (string) $req->get_param( $k ) );
				if ( '' !== $v || 'client_id' === $k || 'wh_user' === $k ) { // empty secret = keep the saved one
					$c[ $k ] = substr( sanitize_text_field( $v ), 0, 200 );
				}
			}
			$c['env'] = 'uat' === $req->get_param( 'env' ) ? 'uat' : 'prod';
			if ( '' === $c['client_id'] ) {
				$c['client_secret'] = '';
			}
			update_option( 'sp_g_phonepe', $c, false );
			if ( sp_g_pp_ready() ) {
				$t = sp_g_pp_token( true );
				if ( is_wp_error( $t ) ) {
					return array( 'ok' => false, 'error' => $t->get_error_message() ) + sp_g_pp_public();
				}
			}
		}
		return array( 'ok' => true ) + sp_g_pp_public();
	} ) );
} );

function sp_g_pp_public() {
	$c = sp_g_pp_conf();
	return array( 'ready' => sp_g_pp_ready(), 'env' => $c['env'], 'client_id' => $c['client_id'], 'client_version' => $c['client_version'],
		'has_secret' => '' !== $c['client_secret'], 'wh_user' => $c['wh_user'], 'has_wh_pass' => '' !== $c['wh_pass'],
		'webhook' => rest_url( 'sp/v1/phonepe/webhook' ) );
}
