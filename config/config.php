<?php
/**
 * SIFARTI - default configuration.
 * DO NOT put real credentials here. Copy config.local.example.php to
 * config.local.php (ignored by Git) and override values there.
 */
$config = [
    'db_host'  => '127.0.0.1',
    'db_port'  => 3306,
    'db_name'  => 'sifarti_db',
    'db_user'  => 'root',   // XAMPP default
    'db_pass'  => '',       // XAMPP default (empty)
    'base_url' => '/SIFARTI', // URL path of the project under htdocs
    'debug'    => false,    // true = show PHP errors (development only)
    'demo_hints' => true,   // show demo-login hint on the login page. Set to false for any real use.
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_merge($config, (array) require $local);
}

return $config;
