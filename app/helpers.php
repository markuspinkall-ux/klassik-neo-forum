<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Baut eine URL zum Front-Controller: url('thread', ['id' => 3]) => index.php?p=thread&id=3 */
function url(string $page = 'home', array $params = []): string
{
    $params = array_merge($page === 'home' ? [] : ['p' => $page], $params);
    return 'index.php' . ($params ? '?' . http_build_query($params) : '');
}

/**
 * „Zur Webseite“-Knopf oben im Forum. Einstellung website_url: leer = automatisch (liegt das Forum in
 * einem Unterordner wie /forum, führt er zur Hauptseite „/“), „aus“ = kein Knopf, sonst die Adresse.
 */
function website_link(): ?string
{
    $v = trim((string)setting('website_url', ''));
    if ($v === 'aus') {
        return null;
    }
    if ($v !== '') {
        return preg_match('~^(https?://|/)~i', $v) ? $v : null;
    }
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $dir === '' ? null : '/';
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Geheimer Schlüssel fürs Forum (einmal erzeugt, liegt in den Einstellungen). */
function csrf_secret(): string
{
    $s = (string)setting('csrf_secret', '');
    if (strlen($s) < 32) {
        $s = bin2hex(random_bytes(32));
        set_setting('csrf_secret', $s);
    }
    return $s;
}

/**
 * Zweites, vom Cookie unabhängiges Prüfzeichen für Anmeldung und Registrierung: signiert und vier
 * Stunden gültig. Manche Umgebungen (Proxys, Browser-Schutzfunktionen) schicken beim Anmelden kein
 * Cookie mit – dann scheiterte die Anmeldung bisher immer an der CSRF-Prüfung.
 */
function guest_token(): string
{
    $t = (string)time();
    return $t . '.' . hash_hmac('sha256', 'kn-gast|' . $t, csrf_secret());
}

function guest_token_ok(string $tok): bool
{
    $teile = explode('.', $tok, 2);
    if (count($teile) !== 2 || !ctype_digit($teile[0])) {
        return false;
    }
    $alter = time() - (int)$teile[0];
    return $alter >= 0 && $alter < 4 * 3600
        && hash_equals(hash_hmac('sha256', 'kn-gast|' . $teile[0], csrf_secret()), $teile[1]);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'
        . '<input type="hidden" name="_gast" value="' . e(guest_token()) . '">';
}

/** $gast: auch das signierte Prüfzeichen gilt (nur für Anmeldung und Registrierung). */
function require_post(bool $gast = false): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $gast && guest_token_ok((string)($_POST['_gast'] ?? ''))) {
        return;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(400);
        // Woran es liegt, gleich mit dazuschreiben – das spart beim Suchen viel Zeit
        if (empty($GLOBALS['session_ok'])) {
            $grund = 'Der Server kann keine Sitzung speichern (kein beschreibbarer Ordner für Sitzungen gefunden).';
        } elseif (empty($_COOKIE[session_name()])) {
            $grund = 'Dein Browser hat das Sitzungs-Cookie nicht mitgeschickt (Cookies für diese Seite erlaubt?).';
        } elseif (!is_writable((string)session_save_path())) {
            $grund = 'Der Server kann die Sitzung nicht speichern (Ordner ' . session_save_path() . ' nicht beschreibbar).';
        } else {
            $grund = 'Die Seite war zu lange offen oder wurde aus dem Zwischenspeicher geladen.';
        }
        $technik = sprintf('Methode %s · Cookies: %s · von: %s · Fetch-Site: %s · Storage-Access: ' . ($_SERVER['HTTP_SEC_FETCH_STORAGE_ACCESS'] ?? '–') . ' · Mode: ' . ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '–') . ' · an: %s',
            $_SERVER['REQUEST_METHOD'] ?? '?', implode(', ', array_keys($_COOKIE)) ?: 'keine',
            $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '–'), $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '–',
            ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? ''));
        $koepfe = [];
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) {
                $koepfe[] = strtolower(str_replace('_', '-', substr($k, 5))) . ($k === 'HTTP_COOKIE' ? '(' . strlen((string)$v) . ')' : '');
            }
        }
        $technik .= ' · Protokoll: ' . ($_SERVER['SERVER_PROTOCOL'] ?? '?') . ' · Köpfe: ' . implode(' ', $koepfe)
            . ' · Felder: ' . implode(', ', array_keys($_POST)) . ' · PHP ' . PHP_VERSION . ' · ' . ($_SERVER['SERVER_SOFTWARE'] ?? '');
        header('Content-Type: text/plain; charset=utf-8');
        exit('Ungültige Anfrage (CSRF-Prüfung fehlgeschlagen). ' . $grund . " Bitte Seite neu laden.\n\n(Für die Fehlersuche: " . $technik . ')');
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function input_int(string $key, int $default = 0): int
{
    $v = $_POST[$key] ?? $_GET[$key] ?? null;
    return is_numeric($v) ? (int)$v : $default;
}

function view(string $name, array $data = [], string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/app/views/' . $name . '.php';
    $content = ob_get_clean();
    require APP_ROOT . '/app/views/' . $layout . '.php';
}

function not_found(string $msg = 'Diese Seite gibt es nicht.'): never
{
    http_response_code(404);
    view('message', ['title' => 'Nicht gefunden', 'message' => $msg]);
    exit;
}

function forbidden(string $msg = 'Dafür fehlen dir die Rechte.'): never
{
    http_response_code(403);
    view('message', ['title' => 'Kein Zugriff', 'message' => $msg]);
    exit;
}

function fmt_date(?string $dt): string
{
    if (!$dt) {
        return '';
    }
    $t = strtotime($dt);
    $time = date('H:i', $t);
    if (date('Y-m-d', $t) === date('Y-m-d')) {
        return 'Heute, ' . $time;
    }
    if (date('Y-m-d', $t) === date('Y-m-d', strtotime('-1 day'))) {
        return 'Gestern, ' . $time;
    }
    return date('d.m.Y, H:i', $t);
}

function fmt_num(int|string|null $n): string
{
    return number_format((int)$n, 0, ',', '.');
}

function initials(string $name): string
{
    $clean = preg_replace('/[^\p{L}\p{N}]/u', '', $name) ?: $name;
    return mb_strtoupper(mb_substr($clean, 0, 2));
}

/** Gleichbleibende Avatarfarbe pro Benutzername (Graustufen-Theme mit dezenten Tönen). */
function avatar_color(string $name): string
{
    $palette = ['#3F3F46', '#52525B', '#27272A', '#44403C', '#334155', '#3B3B3B'];
    return $palette[crc32($name) % count($palette)];
}

function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per' => $perPage];
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}


/* ---------- Fehlersuche Anmeldung: kurzes Protokoll (ohne Passwörter, nur Namen und Kürzel) ---------- */
function anmelde_log_datei(): string
{
    $d = APP_ROOT . '/app/storage';
    if (!is_dir($d)) {
        @mkdir($d, 0700, true);
    }
    return (is_dir($d) && is_writable($d) ? $d : sys_get_temp_dir()) . '/kn-anmelde-log.json';
}

function anmelde_log(string $was): void
{
    $f = anmelde_log_datei();
    $log = json_decode((string)@file_get_contents($f), true);
    if (!is_array($log)) {
        $log = [];
    }
    $sid = (string)($_COOKIE[session_name()] ?? '');
    $log[] = [
        'zeit' => date('H:i:s'),
        'was' => $was,
        'anfrage' => ($_SERVER['REQUEST_METHOD'] ?? '?') . ' ' . ($_SERVER['REQUEST_URI'] ?? ''),
        'cookies' => implode(', ', array_keys($_COOKIE)) ?: 'keine',
        'sitzung_vom_browser' => $sid !== '' ? substr($sid, 0, 6) . '…' : '–',
        'sitzung_jetzt' => session_id() !== '' ? substr(session_id(), 0, 6) . '…' : '–',
        'angemeldet' => !empty($_SESSION['uid']) ? 'ja' : 'nein',
        'fetch' => ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '–') . ' / ' . ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '–') . ' / storage-access: ' . ($_SERVER['HTTP_SEC_FETCH_STORAGE_ACCESS'] ?? '–'),
        'browser' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), -40),
    ];
    $log = array_slice($log, -40);
    @file_put_contents($f, json_encode($log, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

/** Nach einem Anmeldeversuch zehn Minuten lang jeden Aufruf mitschreiben. */
function anmelde_log_aktiv(): bool
{
    $f = anmelde_log_datei() . '.bis';
    return is_file($f) && (int)@file_get_contents($f) > time();
}

function anmelde_log_starten(): void
{
    @file_put_contents(anmelde_log_datei() . '.bis', (string)(time() + 600));
}
