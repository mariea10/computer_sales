<?php
declare(strict_types=1);

$defaults = [
    'base_url' => '',
    'turnstile_site_key' => '',
    'turnstile_secret_key' => '',
    'mail_from' => '',
    'mail_from_name' => 'Computer Sales Management System',
];

$localConfigFile = __DIR__ . '/app.local.php';
$localConfig = is_file($localConfigFile) ? require $localConfigFile : [];

if (!is_array($localConfig)) {
    throw new RuntimeException('The local application configuration must return an array.');
}

$config = array_merge($defaults, $localConfig);

foreach ($defaults as $key => $default) {
    if (!is_string($config[$key])) {
        throw new RuntimeException('The local application configuration contains an invalid setting.');
    }
}

return $config;
