<?php
// Copy to config.php and fill in. Keep config.php private: it holds passwords.
// Treatments, provinces and age ranges come from the landing page (src/content.mjs) through landing.json.

return [
    // Login for the results panel (/panel.php). The password may be plain text,
    // or a hash made with: php -r "echo password_hash('your password', PASSWORD_DEFAULT);"
    'admin' => [
        'username' => 'admin',
        'password' => '',
    ],

    // SQLite file. Created automatically. The folder must be writable by PHP.
    'database' => __DIR__ . '/data/leads.sqlite',

    // Melipayamak, pattern send (ارسال با الگو / خط خدماتی).
    // The approved pattern needs exactly one variable: the code.
    'melipayamak' => [
        'username' => '',
        'password' => '', // your panel password, or the API key if your account requires it
        'body_id' => '',  // کد متن (bodyId) of the approved pattern
        'url' => 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber',
    ],

    // Stops sending after this many SMS in one hour, to protect your credit.
    'max_sms_per_hour' => 500,

    // Only behind a CDN or proxy that sets it: the header with the visitor's real IP,
    // for example 'HTTP_X_REAL_IP' or 'HTTP_CF_CONNECTING_IP'. Otherwise leave it empty.
    'ip_header' => '',
];
