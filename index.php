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
    'login-test' => 'page_session_test',
    'layouttest' => 'page_layout_test',
    'login-sim' => 'page_login_sim',
];

/** Test 7: wie eine erfolgreiche Anmeldung (neue Sitzungs-ID, Weiterleitung) – ohne Benutzer. */
function page_login_sim(): void
{
    if (is_post()) {
        require_post(true);
        anmelde_log_starten();
        anmelde_log('Test 7 abgeschickt');
        session_regenerate_id(true);
        $_SESSION['sim'] = date('H:i:s');
        anmelde_log('Test 7: neue Sitzung');
        redirect(url('sitzungstest'));
    }
    echo '<!doctype html><meta charset="utf-8"><body style="font:15px system-ui;margin:32px"><form method="post" action="' . e(url('login-sim')) . '">'
        . csrf_field() . '<button type="submit">Test 7: Anmeldung nachspielen</button></form></body>';
}

function page_layout_test(): void
{
    view('layouttest', ['title' => 'Test 6']);
}

/** Hilfe bei Anmeldeproblemen: zeigt, ob Sitzung und Cookie ankommen (keine Geheimnisse, nur Namen). */
function page_session_test(): void
{
    $_SESSION['test_zaehler'] = (int)($_SESSION['test_zaehler'] ?? 0) + 1;
    $p = session_get_cookie_params();
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    $zeilen = [
        'Version' => APP_VERSION,
        'Anfrage' => ($_SERVER['REQUEST_METHOD'] ?? '?') . ' über ' . ($_SERVER['SERVER_PROTOCOL'] ?? '?'),
        'Sitzung gestartet' => !empty($GLOBALS['session_ok']) ? 'ja' : 'NEIN',
        'Sitzungsordner' => session_save_path() . (is_writable((string)session_save_path()) ? ' (beschreibbar)' : ' (NICHT beschreibbar)'),
        'Aufrufe in dieser Sitzung' => (string)$_SESSION['test_zaehler'],
        'Cookie vom Browser' => isset($_COOKIE[session_name()]) ? 'kommt an' : 'FEHLT',
        'Alle Cookie-Namen' => implode(', ', array_keys($_COOKIE)) ?: '–',
        'Cookie-Kopf roh (Länge)' => (string)strlen((string)($_SERVER['HTTP_COOKIE'] ?? '')),
        'Cookie-Pfad / Secure' => $p['path'] . ' / ' . ($p['secure'] ? 'ja' : 'nein'),
        'HTTPS laut Server' => !empty($_SERVER['HTTPS']) ? (string)$_SERVER['HTTPS'] : '–',
        'Adresse' => ($_SERVER['HTTP_HOST'] ?? '?') . ($_SERVER['REQUEST_URI'] ?? ''),
        'Inhalt (POST)' => (string)($_SERVER['CONTENT_LENGTH'] ?? '0') . ' Bytes, Felder: ' . (implode(', ', array_keys($_POST)) ?: '–'),
        'Fetch-Mode / Dest / Storage-Access' => ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '–') . ' / ' . ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '–') . ' / ' . ($_SERVER['HTTP_SEC_FETCH_STORAGE_ACCESS'] ?? '–'),
        'Test' => (string)($_POST['testart'] ?? '–'),
        'Test 7 (Anmeldung nachgespielt um)' => (string)($_SESSION['sim'] ?? '–'),
        'Browser' => $_SERVER['HTTP_USER_AGENT'] ?? '?',
    ];
    echo '<!doctype html><meta charset="utf-8"><title>Sitzungstest</title><body style="font:15px/1.5 system-ui,sans-serif;margin:32px;max-width:900px">';
    echo '<h1 style="font-size:22px">Klassik Neo Forum – Sitzungstest</h1><table style="border-collapse:collapse">';
    foreach ($zeilen as $k => $v) {
        echo '<tr><td style="padding:3px 18px 3px 0;color:#555">' . e($k) . '</td><td><b>' . e($v) . '</b></td></tr>';
    }
    echo '</table>';
    $log = json_decode((string)@file_get_contents(anmelde_log_datei()), true);
    if (is_array($log) && $log) {
        echo '<h2 style="font-size:18px">Letzte Anmeldeversuche</h2><pre style="font-size:12px;background:#f3f4f8;padding:12px;border-radius:10px;white-space:pre-wrap">';
        foreach (array_slice($log, -12) as $z) {
            echo e(implode(' | ', $z)) . "\n";
        }
        echo '</pre>';
    }
    echo '<p>1. Seite neu laden – „Aufrufe“ muss steigen. 2. Dann diesen Knopf drücken (schickt ein Formular wie die Anmeldung):</p>';
    echo '<form method="post" action="' . e(url('sitzungstest')) . '"><input type="hidden" name="probe" value="1">'
        . '<button type="submit" style="font-size:16px;padding:10px 18px">Formular-Test senden</button></form>';
    echo '<p>3. Und dieser Test sieht aus wie die Anmeldung (mit Passwortfeld – einfach etwas Beliebiges eintippen, z. B. „test1234“, NICHT dein echtes Passwort):</p>';
    echo '<form method="post" action="' . e(url('sitzungstest')) . '">' . csrf_field() . '<input type="hidden" name="back" value="">'
        . '<input type="text" name="username" value="probe" autocomplete="off"> <input type="password" name="password" autocomplete="off" placeholder="test1234"> '
        . '<button type="submit" style="font-size:16px;padding:10px 18px">Anmelde-Test senden</button></form>';
    echo '<p>4. Wie die echte Anmeldung (gleiche Felder, Browser darf ausfüllen) – an eine andere Adresse:</p>';
    echo '<form method="post" action="' . e(url('sitzungstest')) . '">' . csrf_field() . '<input type="hidden" name="testart" value="4 Felder wie Anmeldung">'
        . '<input type="text" name="username" autocomplete="username"> <input type="password" name="password" autocomplete="current-password" placeholder="test1234"> '
        . '<button type="submit">Test 4 senden</button></form>';
    echo '<p>5. Einfache Felder, aber an eine Adresse mit „login“:</p>';
    echo '<form method="post" action="' . e(url('login-test')) . '">' . csrf_field() . '<input type="hidden" name="testart" value="5 Adresse mit login">'
        . '<input type="text" name="username" value="probe" autocomplete="off"> <input type="password" name="password" autocomplete="off" placeholder="test1234"> '
        . '<button type="submit">Test 5 senden</button></form>';
    if (isset($_POST['_csrf'])) {
        echo '<p><b>CSRF-Prüfung: ' . (hash_equals(csrf_token(), (string)$_POST['_csrf']) ? 'bestanden' : 'NICHT bestanden') . '</b></p>';
    }
    echo '</body>';
}

$page = (string)($_GET['p'] ?? 'home');
if ($page !== 'login' && $page !== 'sitzungstest' && anmelde_log_aktiv()) {
    anmelde_log('Aufruf nach der Anmeldung');
}
$handler = $routes[$page] ?? null;
if ($handler === null) {
    not_found();
}
$handler();
