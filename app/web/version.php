<?php
// Login fixed, but an old validator came back with it: only the symbol check on names survived.
return [
    'name' => 'v4',
    'ui' => ['name_chars', 'terms'],
    'api' => ['name_chars', 'terms', 'roster', 'mule'],
    'login_ok' => true,
];
