<?php
/**
 * Mailer — wraps wp_mail with school email settings.
 *
 * @package IndoSchoolERP\Core
 */

namespace IndoSchoolERP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Helper;

/**
 * Class ERP_Mailer
 */
class ERP_Mailer {

	/**
	 * Send an email.
	 *
	 * @param string $to       Recipient email.
	 * @param string $subject  Email subject.
	 * @param string $body     HTML email body.
	 * @param array<string, string> $headers Additional headers.
	 * @param array<string>  $attachments File paths to attach.
	 * @return bool
	 */
	public static function send( string $to, string $subject, string $body, array $headers = [], array $attachments = [] ): bool {
		$from_name  = ERP_Helper::get_setting( 'school_name', 'Indo American Play School' );
		$from_email = ERP_Helper::get_setting( 'school_email', get_bloginfo( 'admin_email' ) );

		$default_headers = [
			'Content-Type: text/html; charset=UTF-8',
			"From: {$from_name} <{$from_email}>",
		];

		$all_headers = array_merge( $default_headers, $headers );

		$full_body = self::wrap_in_template( $body, $subject );

		return wp_mail( $to, $subject, $full_body, $all_headers, $attachments );
	}

	/**
	 * Send a fee reminder email.
	 *
	 * @param string $to           Recipient email.
	 * @param string $student_name Student's name.
	 * @param float  $amount       Pending amount.
	 * @param string $due_date     Due date string.
	 * @return bool
	 */
	public static function send_fee_reminder( string $to, string $student_name, float $amount, string $due_date ): bool {
		$school = ERP_Helper::get_setting( 'school_name', 'Indo American Play School' );
		$sym    = ERP_Helper::get_setting( 'currency_symbol', '₹' );

		$subject = "Fee Reminder — {$school}";
		$body    = "
			<p>Dear Parent/Guardian,</p>
			<p>This is a gentle reminder that the fee for <strong>{$student_name}</strong> of amount
			<strong>{$sym}" . number_format( $amount, 2 ) . "</strong> is due on <strong>{$due_date}</strong>.</p>
			<p>Please make the payment at the earliest to avoid late charges.</p>
			<p>Regards,<br>{$school} Accounts Team</p>
		";

		return self::send( $to, $subject, $body );
	}

	/**
	 * Send a welcome email to a newly admitted student's parent.
	 *
	 * @param string $to           Parent email.
	 * @param string $student_name Student name.
	 * @param string $student_id   ERP Student ID.
	 * @param string $username     WP username.
	 * @param string $password     Temporary password.
	 * @return bool
	 */
	public static function send_welcome_email( string $to, string $student_name, string $student_id, string $username, string $password ): bool {
		$school   = ERP_Helper::get_setting( 'school_name', 'Indo American Play School' );
		$site_url = home_url();

		$subject = "Welcome to {$school} — Login Details";
		$body    = "
			<p>Dear Parent/Guardian,</p>
			<p>Welcome to <strong>{$school}</strong>! We are delighted to have <strong>{$student_name}</strong>
			(ID: <strong>{$student_id}</strong>) as part of our school family.</p>
			<p>You can access the Parent Portal at: <a href='{$site_url}/parent-portal/'>{$site_url}/parent-portal/</a></p>
			<p><strong>Username:</strong> {$username}<br>
			<strong>Password:</strong> {$password}</p>
			<p>Please change your password after first login.</p>
			<p>Regards,<br>{$school}</p>
		";

		return self::send( $to, $subject, $body );
	}

	/**
	 * Wrap body in a branded email template.
	 *
	 * @param string $body    Email body HTML.
	 * @param string $subject Email subject.
	 * @return string
	 */
	private static function wrap_in_template( string $body, string $subject ): string {
		$school = esc_html( ERP_Helper::get_setting( 'school_name', 'Indo American Play School' ) );
		$color  = '#4f46e5';

		return "<!DOCTYPE html>
<html>
<head>
<meta charset='UTF-8'>
<style>
  body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
  .container { max-width: 600px; margin: 30px auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.1); }
  .header { background: {$color}; color: #fff; padding: 24px 32px; }
  .header h1 { margin: 0; font-size: 20px; }
  .body { padding: 32px; color: #333; line-height: 1.7; }
  .footer { background: #f9f9f9; padding: 16px 32px; font-size: 12px; color: #888; text-align: center; border-top: 1px solid #eee; }
  p { margin: 0 0 16px; }
  a { color: {$color}; }
</style>
</head>
<body>
<div class='container'>
  <div class='header'><h1>{$school}</h1></div>
  <div class='body'>{$body}</div>
  <div class='footer'>&copy; " . gmdate( 'Y' ) . " {$school}. All rights reserved.</div>
</div>
</body>
</html>";
	}
}
