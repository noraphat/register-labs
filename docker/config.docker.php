<?php
/**
 * config.php ของแอปเวอร์ชันที่รันใน container
 * ค่าจริงไม่อยู่ในไฟล์นี้ — มาจาก environment ของ container (compose.yaml / .env / GitHub Secrets)
 * รูปแบบ array ตัวนี้คือรูปแบบเดียวกับ config.sample.php
 */
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: 'db',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'register_lab',
        'user' => getenv('DB_USER') ?: 'register_lab',
        'pass' => getenv('DB_PASSWORD') ?: '',
    ],
    'flow_ttl' => (int) (getenv('FLOW_TTL') ?: 7200),
    'admin_key' => getenv('ADMIN_KEY') ?: '',
    'query_limit_per_minute' => (int) (getenv('QUERY_LIMIT_PER_MINUTE') ?: 60),
];
