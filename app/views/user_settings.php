<div class="page-head"><div><?= crumbs([['title' => 'Mein Konto']]) ?><h1>Mein Konto</h1></div></div>
<?= error_list($errors) ?>
<section class="card narrow-wide">
  <form class="card-pad form" method="post" action="<?= url('settings') ?>">
    <?= csrf_field() ?>
    <label class="field">E-Mail-Adresse<input type="email" name="email" value="<?= e($u['email']) ?>" required></label>
    <label class="field">Benutzertitel
      <input type="text" name="custom_title" value="<?= e($u['custom_title']) ?>" maxlength="60" <?= $canTitle ? '' : 'disabled' ?> placeholder="<?= e(user_title($u)) ?>">
      <small class="muted"><?= $canTitle ? 'Leer lassen, um deinen Rang anzuzeigen.' : 'Ein eigener Titel ist ab ' . fmt_num(setting('custom_title_min_posts', '250')) . ' Beiträgen möglich.' ?></small>
    </label>
    <fieldset class="fieldset">
      <legend>Passwort ändern</legend>
      <div class="field-row">
        <label class="field">Aktuelles Passwort<input type="password" name="current_password" autocomplete="current-password"></label>
        <label class="field">Neues Passwort<input type="password" name="new_password" minlength="8" autocomplete="new-password"></label>
      </div>
    </fieldset>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Speichern</button></div>
  </form>
</section>
