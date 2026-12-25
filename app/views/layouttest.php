<section class="card narrow">
  <div class="card-band"><h1 class="band-title">Test 6 – Formular im Forum-Design</h1></div>
  <form class="card-pad form" method="post" action="<?= url('sitzungstest') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="testart" value="6 Formular im Forum-Design">
    <label class="field">Irgendein Text<input type="text" name="probe" value="hallo"></label>
    <div class="form-actions"><button class="btn btn-primary btn-block" type="submit">Test 6 senden</button></div>
  </form>
</section>
