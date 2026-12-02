<?php
/**
 * PayPal demo configuration.
 * Replace the client ID with your own sandbox client ID when available.
 */

define('PAYPAL_CLIENT_ID', getenv('PAYPAL_CLIENT_ID') ?: '');
define('PAYPAL_CLIENT_SECRET', getenv('PAYPAL_CLIENT_SECRET') ?: '');

