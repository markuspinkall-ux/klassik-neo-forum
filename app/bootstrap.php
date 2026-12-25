<?php
declare(strict_types=1);

const APP_ROOT = __DIR__ . '/..';
const APP_VERSION = '0.2.2';

$configFile = APP_ROOT . '/config.php';
if (!is_file($configFile)) {
    header('Location: install.php');
    exit;
}
$GLOBALS['config'] = require $configFile;

date_default_timezone_set($GLOBALS['config']['timezone'] ?? 'Europe/Berlin');
mb_internal_encoding('UTF-8');

// Sitzungen: der Standard-Ordner von PHP ist auf manchen Servern für php-fpm nicht beschreibbar
// (dann klappt keine Anmeldung: „CSRF-Prüfung fehlgeschlagen“). Darum ein eigener Ordner im Forum
// (app/ ist von außen gesperrt), notfalls der temporäre Ordner.
$sessDir = __DIR__ . '/storage/sessions';
if (!is_dir($sessDir)) {
    @mkdir($sessDir, 0700, true);
}
if (is_dir($sessDir) && is_writable($sessDir)) {
    session_save_path($sessDir);
    ini_set('session.gc_probability', '1');
} elseif (!is_writable((string)session_save_path())) {
    $tmp = rtrim(sys_get_temp_dir(), '/') . '/kn-sessions';
    @mkdir($tmp, 0700, true);
    if (is_writable($tmp)) {
        session_save_path($tmp);
    }
}
ini_set('session.gc_maxlifetime', '86400');

session_name('kn_session');
// Cookie nur für den Ordner des Forums (z. B. /forum/) – stört keine andere Anwendung derselben Seite
$cookiePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => $cookiePath,
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/bbcode.php';
require __DIR__ . '/views/partials.php';

/* ---------- Datenbank ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = $GLOBALS['config']['db'];
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'] ?? 3306, $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function setting(string $name, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (q('SELECT name, value FROM settings')->fetchAll() as $row) {
            $cache[$row['name']] = $row['value'];
        }
    }
    return $cache[$name] ?? $default;
}

function set_setting(string $name, string $value): void
{
    q('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$name, $value]);
}
