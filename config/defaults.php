<?php
declare(strict_types=1);

return [
    // Migration 017 and isolated acceptance required before enabling creation.
    // Disable: stops new intents; suspension: also stops pending confirmations.
    'simulated_banking' => ['enabled' => false, 'suspended' => false, 'intents_per_minute' => 5, 'password_throttle_directory' => ''],
    // Activate only after Migration 015 deployment and acceptance.
    'progressive_payments' => ['enabled' => false],
    'avatar_storage' => 'C:/MariaDB_Recovery/GigHub_Clean_Test/private/profile-photos',
    'submission_attachment_directory' => '',
    'app' => ['environment' => 'local'],
    // Public, explicit URL only. Never infer verification links from HTTP Host.
    'verification' => ['base_url' => 'http://localhost/GigHub/public/'],
    'mail' => [
        'enabled' => false,
        'transport' => 'smtp', // Explicit local/test 'memory' mode is also available.
        'host' => '',
        'port' => 587,
        'encryption' => 'starttls', // starttls or smtps; never plaintext.
        'username' => '',
        'password' => '',
        'from_email' => '',
        'from_name' => 'GigHub',
        'timeout' => 10, // Integer seconds, 1–30; per operation, not a total deadline.
    ],
    'session' => ['name' => 'GIGHUBSESSID', 'path' => '/GigHub/public/'],
    'database' => [
        'enabled' => false,
        'host' => '',
        'port' => 3306,
        'name' => '',
        'username' => '',
        'password' => '',
    ],
];
