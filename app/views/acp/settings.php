<?php $yn = fn($name) => '<div class="seg seg-radio"><label><input type="radio" name="' . $name . '" value="1"' . ($v[$name] === '1' ? ' checked' : '') . '> Ja</label><label><input type="radio" name="' . $name . '" value="0"' . ($v[$name] !== '1' ? ' checked' : '') . '> Nein</label></div>'; ?>
<div class="page-head"><div><p class="muted small">System</p><h1>Einstellungen</h1></div></div>
<form method="post" action="<?= acp_url('settings') ?>">
  <?= csrf_field() ?>
  <section class="card">
    <div class="card-band"><h2>Allgemein</h2></div>
    <div class="opt"><div><strong>Name des Forums</strong></div><input type="text" name="board_name" value="<?= e($v['board_name']) ?>" maxlength="80" aria-label="Name des Forums"></div>
    <div class="opt"><div><strong>Untertitel</strong><p class="muted small">Erscheint in der Fußzeile.</p></div><input type="text" name="board_description" value="<?= e($v['board_description']) ?>" maxlength="200" aria-label="Untertitel"></div>
    <div class="opt"><div><strong>Design</strong><p class="muted small">„Gibeon“ passt zu Gibeon OS (Aurora, Indigo, Schrift Inter), „Klassik“ ist die Farbwelt Grau &amp; Schwarz.</p></div>
      <div class="seg seg-radio"><label><input type="radio" name="design" value="gibeon"<?= $v['design'] !== 'klassik' ? ' checked' : '' ?>> Gibeon</label><label><input type="radio" name="design" value="klassik"<?= $v['design'] === 'klassik' ? ' checked' : '' ?>> Klassik</label></div></div>
    <div class="opt"><div><strong>Knopf „Zur Webseite“</strong><p class="muted small">Leer = automatisch (liegt das Forum in einem Unterordner wie /forum, führt er zur Hauptseite). Sonst eine Adresse wie https://example.org – oder „aus“.</p></div><input type="text" name="website_url" value="<?= e($v['website_url']) ?>" maxlength="200" placeholder="automatisch" aria-label="Adresse der Webseite"></div>
    <div class="opt"><div><strong>Standard-Darstellung</strong><p class="muted small">Jeder Besucher kann über den Mond-/Sonnen-Knopf selbst umschalten.</p></div>
      <div class="seg seg-radio"><label><input type="radio" name="default_theme" value="light"<?= $v['default_theme'] !== 'dark' ? ' checked' : '' ?>> Hell</label><label><input type="radio" name="default_theme" value="dark"<?= $v['default_theme'] === 'dark' ? ' checked' : '' ?>> Dunkel</label></div></div>
    <div class="opt"><div><strong>Themen pro Seite</strong></div><input type="number" name="threads_per_page" value="<?= (int)$v['threads_per_page'] ?>" min="5" max="100" aria-label="Themen pro Seite"></div>
    <div class="opt"><div><strong>Beiträge pro Seite</strong></div><input type="number" name="posts_per_page" value="<?= (int)$v['posts_per_page'] ?>" min="5" max="100" aria-label="Beiträge pro Seite"></div>
  </section>
  <section class="card">
    <div class="card-band"><h2>Registrierung</h2></div>
    <div class="opt"><div><strong>Neue Registrierungen erlauben</strong><p class="muted small">Bei „Nein“ kann sich niemand neu anmelden. Bestehende Konten bleiben aktiv.</p></div><?= $yn('allow_registration') ?></div>
    <div class="opt"><div><strong>E-Mail-Bestätigung erforderlich</strong><p class="muted small">Neue Konten erhalten einen Aktivierungslink. Dafür muss dein Server E-Mails versenden können.</p></div><?= $yn('require_email_verification') ?></div>
    <div class="opt"><div><strong>Freischaltung neuer Konten</strong><p class="muted small">Ob das Team neue Konten zusätzlich prüfen muss.</p></div>
      <select name="approval_mode" aria-label="Freischaltung neuer Konten"><option value="auto"<?= $v['approval_mode'] === 'auto' ? ' selected' : '' ?>>Automatisch</option><option value="manual"<?= $v['approval_mode'] === 'manual' ? ' selected' : '' ?>>Manuell durch das Team</option></select></div>
    <div class="opt"><div><strong>Länge des Benutzernamens</strong></div><div class="inline-form"><input type="number" name="username_min" value="<?= (int)$v['username_min'] ?>" min="1" max="20" aria-label="Minimale Länge"> bis <input type="number" name="username_max" value="<?= (int)$v['username_max'] ?>" min="3" max="32" aria-label="Maximale Länge"> Zeichen</div></div>
  </section>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Einstellungen speichern</button></div>
</form>
