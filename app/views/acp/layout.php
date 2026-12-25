<?php
$theme = in_array($_COOKIE['theme'] ?? '', ['light', 'dark'], true) ? $_COOKIE['theme'] : setting('default_theme', 'light');
$design = setting('design', 'gibeon') === 'klassik' ? 'klassik' : 'gibeon';
$current = input('s', 'dashboard');
$alias = ['user' => 'users', 'forum' => 'structure', 'category' => 'structure'];
$current = $alias[$current] ?? $current;
?>
<!doctype html>
<html lang="de" data-theme="<?= e($theme) ?>" data-design="<?= e($design) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> – Admin-Kontrollzentrum</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="assets/css/style.css?v=<?= APP_VERSION ?>">
<?php if ($design === 'gibeon'): ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="assets/css/gibeon.css?v=<?= APP_VERSION ?>">
<?php endif; ?>
<script src="assets/js/app.js?v=<?= APP_VERSION ?>" defer></script>
</head>
<body class="acp">
<header class="topbar">
  <div class="topbar-inner acp-top">
    <a class="brand" href="<?= url('acp') ?>"><span class="brand-mark" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H8l-4 4z"/></svg></span><?= e(setting('board_name', 'Community')) ?> <span class="brand-sub">Admin-Kontrollzentrum</span></a>
    <div class="topbar-actions">
      <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="Hell/Dunkel umschalten">
        <svg class="i-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        <svg class="i-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>
      <a class="btn btn-ghost-light" href="<?= url() ?>">Zum Forum</a>
    </div>
  </div>
</header>
<div class="acp-shell">
  <nav class="acp-nav" aria-label="ACP-Navigation">
    <?php foreach (ACP_NAV as $group => $items): ?>
      <div class="acp-nav-group">
        <div class="acp-nav-title"><?= e($group) ?></div>
        <?php foreach ($items as $key => $label): ?>
          <a href="<?= acp_url($key) ?>"<?= $current === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($key === 'pending' && $pendingCount): ?><span class="count"><?= (int)$pendingCount ?></span><?php endif; ?></a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </nav>
  <main class="acp-main" id="main">
    <?php foreach (take_flashes() as $f): ?><div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div><?php endforeach; ?>
    <?= $content ?>
  </main>
</div>
</body>
</html>
