<?php
declare(strict_types=1);

/**
 * Neuerungen-Bot: holt die Neuerungen von Gibeon OS (neuerungen.json auf GitHub, öffentlich – kein Zugang nötig)
 * und schreibt je Tag ein Thema ins Ankündigungs-Forum, unter einem bestehenden Benutzer (Standard „Markus“).
 * Kommt am selben Tag noch etwas dazu, wird der Beitrag des Tages ergänzt.
 *
 * Läuft von selbst höchstens einmal pro Stunde – nach dem Ausliefern einer Seite, damit niemand warten muss.
 * Einstellungen (ACP › Einstellungen): news_bot, news_bot_forum, news_bot_user, news_bot_source.
 */

const NEWS_BOT_SOURCE = 'https://raw.githubusercontent.com/markuspinkall-ux/creative-os/main/settings/creative_settings/neuerungen.json';
const NEWS_BOT_INTERVAL = 3600;

function news_bot_enabled(): bool
{
    return setting('news_bot', '1') === '1';
}

/** Zielforum: gewählte ID, sonst das Forum „Ankündigungen“, sonst das erste. */
function news_bot_forum(): ?array
{
    $id = (int)setting('news_bot_forum', '0');
    $f = $id ? q('SELECT * FROM forums WHERE id = ?', [$id])->fetch() : false;
    if (!$f) {
        $f = q("SELECT * FROM forums WHERE title LIKE 'Ankündigung%' ORDER BY sort_order, id LIMIT 1")->fetch()
            ?: q('SELECT * FROM forums ORDER BY sort_order, id LIMIT 1')->fetch();
    }
    return $f ?: null;
}

function news_bot_user(): ?array
{
    $name = trim((string)setting('news_bot_user', 'Markus')) ?: 'Markus';
    return q('SELECT * FROM users WHERE username = ?', [$name])->fetch() ?: null;
}

function news_bot_status(string $text): void
{
    set_setting('news_bot_status', date('d.m.Y H:i') . ' – ' . $text);
}

/** Nach dem Ausliefern der Seite aufrufen: prüft höchstens einmal pro Stunde. */
function news_bot_tick(): void
{
    try {
        if (!news_bot_enabled()) {
            return;
        }
        $last = (string)setting('news_bot_checked', '0');
        if (time() - (int)$last < NEWS_BOT_INTERVAL) {
            return;
        }
        // Nur ein Aufruf gleichzeitig: wer den Zeitstempel weiterschreibt, darf prüfen
        $st = q('UPDATE settings SET value = ? WHERE name = ? AND value = ?', [(string)time(), 'news_bot_checked', $last]);
        if ($st->rowCount() !== 1) {
            if (setting('news_bot_checked') !== null) {
                return;
            }
            set_setting('news_bot_checked', (string)time());
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        news_bot_run();
    } catch (Throwable $e) {
        try { news_bot_status('Fehler: ' . $e->getMessage()); } catch (Throwable $e2) {}
    }
}

function news_bot_fetch(): ?array
{
    $src = trim((string)setting('news_bot_source', '')) ?: NEWS_BOT_SOURCE;
    $ctx = stream_context_create(['http' => ['timeout' => 8, 'user_agent' => 'Klassik-Neo-Forum/' . APP_VERSION],
                                  'https' => ['timeout' => 8]]);
    $raw = @file_get_contents($src, false, $ctx);
    if ($raw === false && function_exists('curl_init')) {
        $c = curl_init($src);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => true,
                               CURLOPT_USERAGENT => 'Klassik-Neo-Forum/' . APP_VERSION]);
        $raw = curl_exec($c);
    }
    $data = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($data) ? $data : null;
}

/** Ein Tag als BBCode-Beitrag. */
function news_bot_body(array $e): string
{
    $out = [];
    if (!empty($e['titel'])) {
        $out[] = '[b]' . $e['titel'] . '[/b]';
    }
    foreach (['neu' => 'Neu', 'verbessert' => 'Verbessert', 'behoben' => 'Behoben'] as $k => $label) {
        $items = array_values(array_filter((array)($e[$k] ?? []), 'is_string'));
        if (!$items) {
            continue;
        }
        $out[] = "\n[b]" . $label . ":[/b]\n[list]\n" . implode("\n", array_map(fn($i) => '[*]' . $i, $items)) . "\n[/list]";
    }
    $out[] = "\n[i]Automatisch eingetragen aus den Neuerungen von Gibeon OS.[/i]";
    return implode("\n", $out);
}

function news_bot_title(array $e): string
{
    $d = DateTime::createFromFormat('Y-m-d', (string)$e['datum']);
    $t = 'Neuerungen vom ' . ($d ? $d->format('d.m.Y') : $e['datum']);
    if (!empty($e['titel'])) {
        $t .= ': ' . $e['titel'];
    }
    return mb_strimwidth($t, 0, 160, '…');
}

/** Prüfen und eintragen. $erzwingen = Knopf „Jetzt prüfen“ im ACP. Gibt eine Meldung zurück. */
function news_bot_run(): string
{
    $forum = news_bot_forum();
    $user = news_bot_user();
    if (!$forum) {
        $msg = 'Kein Forum für die Ankündigungen gefunden.';
        news_bot_status($msg);
        return $msg;
    }
    if (!$user) {
        $msg = 'Den Benutzer „' . (setting('news_bot_user', 'Markus') ?: 'Markus') . '“ gibt es im Forum nicht.';
        news_bot_status($msg);
        return $msg;
    }
    $data = news_bot_fetch();
    if ($data === null) {
        $msg = 'Die Neuerungen konnten nicht geladen werden (GitHub nicht erreichbar?).';
        news_bot_status($msg);
        return $msg;
    }
    $entries = array_values(array_filter($data, fn($e) => is_array($e) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($e['datum'] ?? ''))));
    usort($entries, fn($a, $b) => strcmp($a['datum'], $b['datum']));
    $seen = json_decode((string)setting('news_bot_seen', ''), true);
    $first = !is_array($seen);
    $seen = is_array($seen) ? $seen : [];
    $neu = $geaendert = 0;
    foreach ($entries as $i => $e) {
        $tag = $e['datum'];
        $body = news_bot_body($e);
        $hash = sha1($body);
        // Beim ersten Mal nur den neuesten Tag eintragen – die alten gelten als bekannt
        if ($first && $i < count($entries) - 1) {
            $seen[$tag] = ['h' => $hash];
            continue;
        }
        $known = $seen[$tag] ?? null;
        if ($known && ($known['h'] ?? '') === $hash) {
            continue;
        }
        $post = !empty($known['p']) ? q('SELECT p.id, p.thread_id FROM posts p WHERE p.id = ?', [(int)$known['p']])->fetch() : false;
        if ($known && !$post) {
            // Tag war schon bekannt (oder das Thema wurde gelöscht): nichts neu anlegen
            $seen[$tag]['h'] = $hash;
            continue;
        }
        if ($post) {
            q('UPDATE posts SET body = ?, edited_at = NOW() WHERE id = ?', [$body, $post['id']]);
            q('UPDATE threads SET title = ? WHERE id = ?', [news_bot_title($e), $post['thread_id']]);
            $seen[$tag] = ['h' => $hash, 'p' => (int)$post['id']];
            $geaendert++;
            continue;
        }
        db()->beginTransaction();
        q('INSERT INTO threads (forum_id, user_id, title, last_post_user_id) VALUES (?, ?, ?, ?)', [$forum['id'], $user['id'], news_bot_title($e), $user['id']]);
        $tid = (int)db()->lastInsertId();
        q('INSERT INTO posts (thread_id, user_id, body, ip, is_approved) VALUES (?, ?, ?, NULL, 1)', [$tid, $user['id'], $body]);
        $pid = (int)db()->lastInsertId();
        db()->commit();
        recount_thread($tid);
        $seen[$tag] = ['h' => $hash, 'p' => $pid];
        $neu++;
    }
    set_setting('news_bot_seen', json_encode($seen));
    if ($neu) {
        recount_forum((int)$forum['id']);
        recount_user((int)$user['id']);
    }
    $msg = $neu || $geaendert
        ? sprintf('%d neue Ankündigung(en), %d ergänzt – als %s in „%s“.', $neu, $geaendert, $user['username'], $forum['title'])
        : 'Geprüft – nichts Neues.';
    news_bot_status($msg);
    return $msg;
}
