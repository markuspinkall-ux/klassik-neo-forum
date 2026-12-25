<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/controllers/forum.php';
require __DIR__ . '/app/controllers/account.php';
require __DIR__ . '/app/controllers/acp.php';

$routes = [
    'home' => 'page_home',
    'forum' => 'page_forum',
    'thread' => 'page_thread',
    'newthread' => 'page_new_thread',
    'reply' => 'action_reply',
    'editpost' => 'page_edit_post',
    'deletepost' => 'action_delete_post',
    'approvepost' => 'action_approve_post',
    'modthread' => 'action_mod_thread',
    'members' => 'page_members',
    'profile' => 'page_profile',
    'newposts' => 'page_new_posts',
    'search' => 'page_search',
    'login' => 'page_login',
    'logout' => 'action_logout',
    'register' => 'page_register',
    'activate' => 'page_activate',
    'settings' => 'page_user_settings',
    'acp' => 'page_acp',
    'sitzungstest' => 'page_session_test',
];

/** Hilfe bei Anmeldeproblemen: zeigt, ob Sitzung und Cookie ankommen (keine Geheimnisse, nur Namen). */
function page_session_test(): void
{
    $_SESSION['test_zaehler'] = (int)($_SESSION['test_zaehler'] ?? 0) + 1;
    $p = session_get_cookie_params();
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo "Klassik Neo Forum " . APP_VERSION . " – Sitzungstest\n\n";
    echo "Sitzung gestartet:        " . (!empty($GLOBALS['session_ok']) ? 'ja' : 'NEIN') . "\n";
    echo "Sitzungsordner:           " . session_save_path() . (is_writable((string)session_save_path()) ? ' (beschreibbar)' : ' (NICHT beschreibbar)') . "\n";
    echo "Aufrufe in dieser Sitzung: " . $_SESSION['test_zaehler'] . "   (nach dem Neuladen muss die Zahl steigen)\n";
    echo "Cookie vom Browser:       " . (isset($_COOKIE[session_name()]) ? 'kommt an' : 'FEHLT') . "\n";
    echo "Alle Cookie-Namen:        " . (implode(', ', array_keys($_COOKIE)) ?: '–') . "\n";
    echo "Cookie-Pfad / Secure:     " . $p['path'] . " / " . ($p['secure'] ? 'ja' : 'nein') . "\n";
    echo "HTTPS laut Server:        " . (!empty($_SERVER['HTTPS']) ? (string)$_SERVER['HTTPS'] : '–') . "\n";
    echo "Adresse:                  " . ($_SERVER['HTTP_HOST'] ?? '?') . ($_SERVER['REQUEST_URI'] ?? '') . "\n";
    echo "SCRIPT_NAME:              " . ($_SERVER['SCRIPT_NAME'] ?? '?') . "\n";
    echo "Browser:                  " . ($_SERVER['HTTP_USER_AGENT'] ?? '?') . "\n";
    echo "Schon gesendet (Kopf):    " . (headers_sent($f, $l) ? "ja – $f:$l" : 'nein') . "\n";
}

$page = (string)($_GET['p'] ?? 'home');
$handler = $routes[$page] ?? null;
if ($handler === null) {
    not_found();
}
$handler();
