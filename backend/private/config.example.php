<?php
declare(strict_types=1);
// Copy OUTSIDE public_html to smartdock-private-test/config.php.
// No real addresses, credentials or TOTP secrets belong in GitHub.
return [
    'origin' => 'https://test.smartdock.de',
    'dsn' => 'mysql:host=DATABASE_HOST;dbname=TEST_DATABASE;charset=utf8mb4',
    'database_user' => 'READ_WRITE_USER',
    'database_password' => '',
    'database_ssl_ca' => __DIR__ . '/sqlca.pem', // official Hetzner database CA
    'state_directory' => __DIR__ . '/state',
    'session_directory' => __DIR__ . '/sessions',
    'mfa_directory' => __DIR__ . '/mfa', // encrypted enrollment records, 0700
    'rate_key' => '', // at least 32 random bytes, stored as hex
    'dummy_password_hash' => '', // bcrypt/Argon2 hash for uniform login failure
    'geocoding_enabled' => true, // Nominatim: single address per staff action, cached, at most 1 request/second
    'geocoding_spelling_enabled' => true, // occasional Photon fallback for typos; suggestions require admin confirmation
    'geocoding_spelling_endpoint' => 'https://photon.komoot.io/api/', // replace/disable independently
    'geocoding_endpoint' => 'https://nominatim.openstreetmap.org/search', // configurable without a software update
    'geocoding_state_directory' => dirname(__DIR__).'/smartdock-geocoding-state', // use SAME private path for live + test
    'staff_allowlist' => [], // exact normalized addresses, never domain wildcard
    'staff_email_domain' => 'thitronik.de', // domain AND individual approval required
    'mail_from' => '', // existing Hetzner mailbox @smartdock.de; empty disables setup
    'newsletter_send_enabled' => false, // enable only after sender/delivery verification
    'newsletter_test_enabled' => false,
    'newsletter_test_recipient' => '', // fixed authorized test mailbox; never client input
    'newsletter_footer' => '', // approved company/contact/legal footer, plain text
    'dealer_approval_email' => '', // private management recipient for verified requests
    'inquiry_email' => '', // private recipient for contact/configuration notifications
    'staff_totp_secrets' => [], // normalized email => private Base32 secret
    // Optional first-account setup only: token_hash (SHA-256), email, expires_at.
    // After the first role is created, this setup endpoint stays closed.
    'bootstrap' => [],
];
