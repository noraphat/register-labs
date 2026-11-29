<?php
// Server rules in place (terms, roster, mule). Login still broken.
return [
    'name' => 'v3',
    'ui' => ['sid_len', 'sid_digits', 'name_thai', 'name_chars', 'image_type', 'phone_len', 'terms'],
    'api' => ['sid_len', 'sid_digits', 'name_thai', 'name_chars', 'image_type', 'phone_len', 'terms', 'roster', 'mule'],
    'login_ok' => false,
];
