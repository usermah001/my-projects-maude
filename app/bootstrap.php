<?php
declare(strict_types=1);

$root = dirname(__DIR__);
if (is_file($root.'/.env')) {
    foreach (file($root.'/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $value = trim($value);
        if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) $value = substr($value, 1, -1);
        $_ENV[trim($key)] = $value;
    }
}
function envv(string $key, mixed $default=null): mixed { return $_ENV[$key] ?? $default; }
date_default_timezone_set((string)envv('APP_TIMEZONE','Africa/Lagos'));
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('MAUDESESSID');
    session_set_cookie_params(['httponly'=>true,'secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'samesite'=>'Lax']);
    session_start();
}
$debug = filter_var(envv('APP_DEBUG','false'), FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);
try {
    $dsn = 'mysql:host='.envv('DB_HOST','127.0.0.1').';port='.envv('DB_PORT','3306').';dbname='.envv('DB_NAME','maude_school').';charset=utf8mb4';
    $pdo = new PDO($dsn, (string)envv('DB_USER','root'), (string)envv('DB_PASS',''), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
} catch (Throwable $e) { http_response_code(500); exit($debug ? 'Database connection failed: '.htmlspecialchars($e->getMessage()) : 'Database connection failed. Check configuration.'); }
require_once __DIR__.'/helpers.php';
require_once __DIR__.'/auth.php';
