<?php
declare(strict_types=1);
/* Einmaliger Installer: legt die Tabellen an, erstellt den Administrator und schreibt config.php. */

const CONFIG_FILE = __DIR__ . '/config.php';
session_start();

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$done = false;
$errors = [];
$f = [
    'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => '', 'db_pass' => '',
    'board_name' => 'Community', 'admin_user' => '', 'admin_email' => '',
];

if (is_file(CONFIG_FILE)) {
    $locked = true;
} else {
    $locked = false;
    if (empty($_SESSION['inst_csrf'])) {
        $_SESSION['inst_csrf'] = bin2hex(random_bytes(16));
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($f as $k => $v) {
            $f[$k] = trim((string)($_POST[$k] ?? ''));
        }
        $pw = (string)($_POST['admin_pass'] ?? '');
        if (!hash_equals($_SESSION['inst_csrf'], (string)($_POST['_csrf'] ?? ''))) {
            $errors[] = 'Sitzung abgelaufen, bitte Seite neu laden.';
        }
        if ($f['db_name'] === '' || $f['db_user'] === '') {
            $errors[] = 'Bitte Datenbankname und Datenbankbenutzer angeben.';
        }
        if (mb_strlen($f['admin_user']) < 3) {
            $errors[] = 'Der Admin-Benutzername braucht mindestens 3 Zeichen.';
        }
        if (!filter_var($f['admin_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Bitte eine gültige Admin-E-Mail angeben.';
        }
        if (mb_strlen($pw) < 8) {
            $errors[] = 'Das Admin-Passwort braucht mindestens 8 Zeichen.';
        }
        if (!$errors) {
            try {
                $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $f['db_host'], (int)$f['db_port'], $f['db_name']),
                    $f['db_user'], $f['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                if ($pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn()) {
                    throw new RuntimeException('In dieser Datenbank gibt es schon eine Tabelle „users“. Bitte eine leere Datenbank verwenden.');
                }
                $sql = (string)file_get_contents(__DIR__ . '/install/schema.sql');
                $sql = preg_replace('/^--.*$/m', '', $sql);
                foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
                    if (trim($stmt) !== '') {
                        $pdo->exec($stmt);
                    }
                }
                $pdo->prepare('UPDATE settings SET value = ? WHERE name = ?')->execute([$f['board_name'] ?: 'Community', 'board_name']);
                $pdo->prepare('INSERT INTO users (username, email, password_hash, group_id, status) VALUES (?, ?, ?, 1, "active")')
                    ->execute([$f['admin_user'], $f['admin_email'], password_hash($pw, PASSWORD_DEFAULT)]);

                $config = "<?php\n// Automatisch vom Installer erstellt am " . date('d.m.Y H:i') . "\nreturn " . var_export([
                    'db' => ['host' => $f['db_host'], 'port' => (int)$f['db_port'], 'name' => $f['db_name'], 'user' => $f['db_user'], 'pass' => $f['db_pass']],
                    'timezone' => 'Europe/Berlin',
                    'mail_from' => null,
                ], true) . ";\n";
                if (@file_put_contents(CONFIG_FILE, $config, LOCK_EX) === false) {
                    $manualConfig = $config;
                }
                $done = true;
            } catch (Throwable $ex) {
                $errors[] = $ex instanceof PDOException ? 'Datenbankfehler: ' . $ex->getMessage() : $ex->getMessage();
            }
        }
    }
}
?>
<!doctype html>
<html lang="de" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Installation – Klassik Neo Forum</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar"><div class="wrap topbar-inner"><span class="brand"><span class="brand-mark" aria-hidden="true">K</span>Klassik Neo Forum</span></div></header>
<main class="wrap main">
  <section class="card narrow-wide" style="margin:0 auto;width:100%">
    <div class="card-band"><h1 class="band-title">Installation</h1></div>
    <div class="card-pad form">
      <?php if ($locked): ?>
        <p>Das Forum ist bereits installiert. Zum Neu-Installieren lösche <code>config.php</code> und leere die Datenbank.</p>
        <a class="btn btn-primary" href="index.php">Zum Forum</a>
      <?php elseif ($done): ?>
        <div class="alert alert-success">Fertig! Das Forum ist eingerichtet.</div>
        <?php if (!empty($manualConfig)): ?>
          <div class="alert alert-error">config.php konnte nicht geschrieben werden. Lege die Datei bitte selbst im Forenordner an, mit diesem Inhalt:</div>
          <textarea readonly rows="14" style="width:100%;font-family:monospace"><?= h($manualConfig) ?></textarea>
        <?php endif; ?>
        <p><strong>Wichtig:</strong> Lösche jetzt aus Sicherheitsgründen die Datei <code>install.php</code> vom Server.</p>
        <a class="btn btn-primary" href="index.php?p=login">Als Administrator anmelden</a>
      <?php else: ?>
        <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= h($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" class="form">
          <input type="hidden" name="_csrf" value="<?= h($_SESSION['inst_csrf']) ?>">
          <fieldset class="fieldset form"><legend>MySQL-Datenbank</legend>
            <div class="field-row">
              <label class="field">Server<input name="db_host" value="<?= h($f['db_host']) ?>" required></label>
              <label class="field field-sm">Port<input name="db_port" value="<?= h($f['db_port']) ?>" inputmode="numeric"></label>
            </div>
            <label class="field">Datenbankname<input name="db_name" value="<?= h($f['db_name']) ?>" required></label>
            <div class="field-row">
              <label class="field">Benutzer<input name="db_user" value="<?= h($f['db_user']) ?>" required autocomplete="off"></label>
              <label class="field">Passwort<input type="password" name="db_pass" autocomplete="off"></label>
            </div>
          </fieldset>
          <fieldset class="fieldset form"><legend>Forum &amp; Administrator</legend>
            <label class="field">Name des Forums<input name="board_name" value="<?= h($f['board_name']) ?>"></label>
            <div class="field-row">
              <label class="field">Admin-Benutzername<input name="admin_user" value="<?= h($f['admin_user']) ?>" required></label>
              <label class="field">Admin-E-Mail<input type="email" name="admin_email" value="<?= h($f['admin_email']) ?>" required></label>
            </div>
            <label class="field">Admin-Passwort (mind. 8 Zeichen)<input type="password" name="admin_pass" minlength="8" required autocomplete="new-password"></label>
          </fieldset>
          <div class="form-actions"><button class="btn btn-primary" type="submit">Forum installieren</button></div>
        </form>
      <?php endif; ?>
    </div>
  </section>
</main>
</body>
</html>
