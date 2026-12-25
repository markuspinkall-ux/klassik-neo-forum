<div class="page-head">
  <div>
    <?= crumbs([['title' => 'Forenübersicht']]) ?>
    <h1>Forenübersicht</h1>
  </div>
  <form class="search-pill" method="get" action="index.php" role="search">
    <input type="hidden" name="p" value="search">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    <label class="sr-only" for="home-q">Forum durchsuchen</label>
    <input id="home-q" type="search" name="q" placeholder="Forum durchsuchen …">
  </form>
</div>

<?php if (!current_user() && setting('allow_registration') === '1'): ?>
  <div class="banner">
    <strong>Neu hier?</strong>
    <span>Registriere dich kostenlos, um Themen zu erstellen, zu antworten und mitzudiskutieren.</span>
    <a class="btn btn-primary" href="<?= url('register') ?>">Jetzt registrieren</a>
  </div>
<?php endif; ?>

<?php if (!$cats): ?>
  <div class="card empty">Es gibt noch keine Foren.<?php if (is_admin()): ?> <a href="<?= url('acp', ['s' => 'structure']) ?>">Im ACP anlegen</a><?php endif; ?></div>
<?php endif; ?>

<?php foreach ($cats as $cat): ?>
  <section class="card category" id="cat-<?= (int)$cat['id'] ?>" data-collapsible>
    <div class="card-band">
      <div>
        <h2><?= e($cat['title']) ?></h2>
        <?php if ($cat['description'] !== ''): ?><p><?= e($cat['description']) ?></p><?php endif; ?>
      </div>
      <button type="button" class="band-btn" data-collapse aria-expanded="true" aria-label="Kategorie ein- oder ausklappen">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 15 6-6 6 6"/></svg>
      </button>
    </div>
    <div class="table-scroll" data-collapse-body>
      <table class="forum-table">
        <thead><tr><th class="col-icon"><span class="sr-only">Status</span></th><th>Forum</th><th class="num">Themen</th><th class="num">Beiträge</th><th class="col-last">Letzter Beitrag</th></tr></thead>
        <tbody>
        <?php if (!$cat['forums']): ?>
          <tr><td></td><td colspan="4" class="muted">Noch keine Foren in dieser Kategorie.</td></tr>
        <?php endif; ?>
        <?php foreach ($cat['forums'] as $f): $state = !$f['allow_threads'] ? 'closed' : (forum_is_new($f) ? 'new' : 'old'); ?>
          <tr>
            <td class="col-icon"><?= forum_icon($state) ?></td>
            <td>
              <a class="forum-title" href="<?= url('forum', ['id' => $f['id']]) ?>"><?= e($f['title']) ?></a>
              <?php if ($state === 'new'): ?><span class="pill">NEU</span><?php endif; ?>
              <?php if ($f['visibility'] !== 'all'): ?><span class="pill pill-muted"><?= $f['visibility'] === 'staff' ? 'Team' : 'Mitglieder' ?></span><?php endif; ?>
              <?php if ($f['description'] !== ''): ?><div class="muted desc"><?= e($f['description']) ?></div><?php endif; ?>
              <?php if ($f['subforums']): ?>
                <div class="chips"><?php foreach ($f['subforums'] as $s): ?><a class="chip" href="<?= url('forum', ['id' => $s['id']]) ?>"><?= e($s['title']) ?></a><?php endforeach; ?></div>
              <?php endif; ?>
            </td>
            <td class="num"><?= fmt_num($f['thread_count']) ?></td>
            <td class="num"><?= fmt_num($f['post_count']) ?></td>
            <td class="col-last">
              <?php if ($f['last_at']): ?>
                <div class="lastpost">
                  <?= avatar($f['last_user'] ?? '?', 'sm', (int)($f['last_user_id'] ?? 0)) ?>
                  <div>
                    <a class="lastpost-title" href="<?= url('thread', ['id' => $f['last_thread_id'], 'page' => 'last']) ?>"><?= e(mb_strimwidth($f['last_thread_title'], 0, 42, '…')) ?></a>
                    <div class="muted small">von <?= user_link((int)$f['last_user_id'], $f['last_user']) ?> · <?= fmt_date($f['last_at']) ?></div>
                  </div>
                </div>
              <?php else: ?><span class="muted small">Noch keine Beiträge</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endforeach; ?>

<section class="card stats-box">
  <div class="stats-online">
    <h2>Wer ist online? <span class="muted"><?= count($online) ?> Mitglieder in den letzten 15 Minuten</span></h2>
    <div class="chips">
      <?php foreach ($online as $o): ?><a class="chip chip-user" href="<?= url('profile', ['id' => $o['id']]) ?>"<?= $o['name_color'] ? ' style="color:' . e($o['name_color']) . '"' : '' ?>><?= e($o['username']) ?></a><?php endforeach; ?>
      <?php if (!$online): ?><span class="muted">Gerade ist niemand angemeldet.</span><?php endif; ?>
    </div>
  </div>
  <div class="stats-numbers">
    <div><strong><?= fmt_num($stats['threads']) ?></strong><span>Themen</span></div>
    <div><strong><?= fmt_num($stats['posts']) ?></strong><span>Beiträge</span></div>
    <div><strong><?= fmt_num($stats['members']) ?></strong><span>Mitglieder</span></div>
    <div><strong class="small-strong"><?= $newest ? user_link((int)$newest['id'], $newest['username']) : '–' ?></strong><span>Neuestes Mitglied</span></div>
  </div>
</section>

<div class="legend">
  <span><?= forum_icon('new') ?> Neue Beiträge</span>
  <span><?= forum_icon('old') ?> Keine neuen Beiträge</span>
  <span><?= forum_icon('closed') ?> Geschlossen</span>
</div>
