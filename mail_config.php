<?php
/*
 * Email (SMTP) settings used to send order confirmations and invoices.
 *
 * These are DEMO values, so emails are disabled and the site works normally
 * without sending mail.
 *
 * To enable real emails, replace the demo values with your own SMTP details
 * (for Gmail: turn on 2-Step Verification and create an "App password").
 * NEVER commit your real password to GitHub.
 */
if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', 'smtp.example.com');
    define('SMTP_PORT', 587);
    define('SMTP_USERNAME', 'demo@sweetcrumbs.example');
    define('SMTP_PASSWORD', 'your-app-password');
    define('SMTP_FROM_NAME', 'Sweet Crumbs Bakery');
}

// Emails are sent only when real SMTP details have been filled in above
define('SMTP_ENABLED', SMTP_HOST !== 'smtp.example.com' && SMTP_PASSWORD !== 'your-app-password');
