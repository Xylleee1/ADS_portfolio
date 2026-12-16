<?php
declare(strict_types=1);

$defaults = [
    'host' => getenv('PORTFOLIO_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('PORTFOLIO_DB_PORT') ?: '3306',
    'database' => getenv('PORTFOLIO_DB_NAME') ?: 'developer_portfolio',
    'user' => getenv('PORTFOLIO_DB_USER') ?: 'portfolio_app',
    'password' => getenv('PORTFOLIO_DB_PASSWORD') ?: '',
    'ssl' => in_array(strtolower((string)getenv('PORTFOLIO_DB_SSL')), ['1','true','yes'], true),
    'ssl_ca' => getenv('PORTFOLIO_DB_SSL_CA') ?: '',
];
$local = is_file(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];
$environment = [];
foreach ([
    'host'=>'PORTFOLIO_DB_HOST', 'port'=>'PORTFOLIO_DB_PORT',
    'database'=>'PORTFOLIO_DB_NAME', 'user'=>'PORTFOLIO_DB_USER',
    'password'=>'PORTFOLIO_DB_PASSWORD', 'ssl_ca'=>'PORTFOLIO_DB_SSL_CA',
] as $key=>$variable) {
    $value = getenv($variable);
    if ($value !== false && $value !== '') $environment[$key] = $value;
}
$ssl = getenv('PORTFOLIO_DB_SSL');
if ($ssl !== false && $ssl !== '') $environment['ssl'] = in_array(strtolower($ssl), ['1','true','yes'], true);
return array_replace($defaults, $local, $environment);
