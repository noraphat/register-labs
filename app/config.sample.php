<?php
// Copy to config.php and fill in the database of your host.
return [
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'register_lab',
        'user' => 'register_lab',
        'pass' => 'change-me',
    ],
    // a started registration expires after this many seconds of no activity
    'flow_ttl' => 7200,
    // instructor mode on register/data/ (sees every row); at least 12 characters, keep it secret
    'admin_key' => '',
    // SELECT queries per minute per browser on register/data/
    'query_limit_per_minute' => 60,
];
