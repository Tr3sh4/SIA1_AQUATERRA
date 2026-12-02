<?php
/**
 * Mail configuration for sending 2FA codes.
 * Set these values as environment variables on your server.
 * MAIL_PASSWORD should be a Google App Password (without spaces).
 */

define('MAIL_HOST', getenv('MAIL_HOST') ?: 'smtp.gmail.com');
define('MAIL_PORT', 587); // 587 for TLS, or 465 for SSL
define('MAIL_USERNAME', getenv('MAIL_USERNAME') ?: '');
define('MAIL_PASSWORD', getenv('MAIL_PASSWORD') ?: '');
define('MAIL_FROM', getenv('MAIL_FROM') ?: '');
define('MAIL_FROM_NAME', 'Aquaterra Security');
define('MAIL_RESEND_COOLDOWN', 60); // seconds before a new code can be requested
define('MAIL_OTP_TTL', 300);        // 5 minutes validity for codes
