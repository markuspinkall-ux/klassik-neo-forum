<?php
/** @var string $content */
$u = current_user();
$theme = in_array($_COOKIE['theme'] ?? '', ['light', 'dark'], true) ? $_COOKIE['theme'] : setting('default_theme', 'light');
$design = setting('design', 'gibeon') === 'klassik' ? 'klassik' : 'gibeon';
$board = setting('board_name', 'Community');
$page = $_GET['p'] ?? 'home';
$nav = ['home' => 'Forum', 'newposts' => 'Neue Beiträge', 'members' => 'Mitglieder', 'search' => 'Suche'];
?>
<!doctype html>
<html lang="de" data-theme="<?= e($theme) ?>" data-design="<?= e($design) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? '') !== '' ? $title . ' – ' . $board : $board) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono&display=swap">
<link rel="stylesheet" href="assets/css/style.css?v=<?= APP_VERSION ?>">
<?php if ($design === 'gibeon'): ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="assets/css/gibeon.css?v=<?= APP_VERSION ?>">
<?php endif; ?>
<script src="assets/js/app.js?v=<?= APP_VERSION ?>" defer></script>
</head>
<body>
<div class="framed-note" hidden>Das Forum ist hier in eine andere Seite eingebettet – so kann sich der Browser keine Anmeldung merken.
  <a href="<?= e((($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '')) ?>" target="_top">Forum direkt öffnen</a></div>
<script>
/* In einer fremden Seite eingebettet (z. B. Domain-Weiterleitung mit „Maskierung“/Frame)? Dann gelten
   Cookies als Drittanbieter-Cookies und keine Anmeldung hält. Hinweis zeigen und – wo der Browser es
   erlaubt – das Forum gleich direkt öffnen. */
if (window.top !== window.self) {
  document.currentScript.previousElementSibling.hidden = false;
  try { window.top.location.href = window.location.href; } catch (e) { /* Browser verbietet es – Hinweis bleibt */ }
}
</script>
<a class="skip" href="#main">Zum Inhalt springen</a>
<header class="topbar">
  <div class="wrap topbar-inner">
    <?php if ($home = website_link()): ?>
      <a class="back-site" href="<?= e($home) ?>" title="Zurück zur Webseite">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        <span>Zur Webseite</span>
      </a>
    <?php endif; ?>
    <a class="brand" href="<?= url() ?>">
      <span class="brand-mark" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H8l-4 4z"/></svg></span>
      <?= e($board) ?>
    </a>
    <nav class="mainnav" aria-label="Hauptnavigation">
      <?php foreach ($nav as $p => $label): ?>
        <a href="<?= url($p) ?>"<?= $page === $p ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="topbar-actions">
      <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="Hell/Dunkel umschalten" title="Hell/Dunkel umschalten">
        <svg class="i-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        <svg class="i-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>
      <?php if ($u): ?>
        <?php if ($u['is_admin']): ?><a class="btn btn-ghost-light" href="<?= url('acp') ?>">ACP</a><?php endif; ?>
        <details class="usermenu">
          <summary><span class="avatar sm" style="background:<?= e(avatar_color($u['username'])) ?>"><?= e(initials($u['username'])) ?></span><span class="usermenu-name"><?= e($u['username']) ?></span></summary>
          <div class="usermenu-panel">
            <a href="<?= url('profile', ['id' => $u['id']]) ?>">Mein Profil</a>
            <a href="<?= url('settings') ?>">Mein Konto</a>
            <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button type="submit">Abmelden</button></form>
          </div>
        </details>
      <?php else: ?>
        <a class="btn btn-ghost-light" href="<?= url('login') ?>">Anmelden</a>
        <a class="btn btn-primary" href="<?= url('register') ?>">Registrieren</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main id="main" class="wrap main">
  <?php foreach (take_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>

<footer class="footer">
  <div class="wrap footer-inner">
    <span><?= e($board) ?> · <?= e(setting('board_description', '')) ?></span>
    <span>Klassik Neo Forum <?= APP_VERSION ?></span>
  </div>
</footer>
</body>
</html>
