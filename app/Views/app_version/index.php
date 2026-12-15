<?= view('header') ?>
<?php
$errors = session('errors') ?? [];
$old = static fn (string $key, string $fallback = ''): string => (string) old($key, $row[$key] ?? $fallback);
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <strong>Versi Aplikasi Android</strong>
    <a href="<?= base_url() ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard</a>
  </div>
  <div class="card-body">
    <?php foreach (['success' => 'alert-success', 'error' => 'alert-danger'] as $key => $class): ?>
      <?php if (session()->getFlashdata($key)): ?><div class="alert <?= $class ?>"><?= esc(session()->getFlashdata($key)) ?></div><?php endif; ?>
    <?php endforeach; ?>
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <p class="text-muted small">Manifest ini dibaca oleh <code>GET /api/app/version</code> dan dipakai aplikasi Android untuk dialog pembaruan. Samakan <code>latest_version</code> dan <code>latest_version_code</code> dengan <code>pubspec.yaml</code> Android.</p>

    <form method="post" action="<?= base_url('app-version/save') ?>" class="row g-3">
      <?= csrf_field() ?>
      <div class="col-md-6">
        <label class="form-label">Versi terbaru (latest_version)</label>
        <input class="form-control" name="latest_version" value="<?= esc($old('latest_version')) ?>" placeholder="2.0.0" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">latest_version_code</label>
        <input type="number" min="1" class="form-control" name="latest_version_code" value="<?= esc($old('latest_version_code', '0')) ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">minimum_version_code</label>
        <input type="number" min="0" class="form-control" name="minimum_version_code" value="<?= esc($old('minimum_version_code', '0')) ?>" required>
      </div>
      <div class="col-12">
        <label class="form-label">Store URL (Play Store)</label>
        <input type="url" class="form-control" name="store_url" value="<?= esc($old('store_url')) ?>" placeholder="https://play.google.com/store/apps/details?id=com.dishubkotabogor.sispargo">
      </div>
      <div class="col-12">
        <label class="form-label">Pesan pembaruan</label>
        <textarea class="form-control" name="message" rows="3" maxlength="500"><?= esc($old('message')) ?></textarea>
      </div>
      <div class="col-12">
        <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Simpan Versi Aplikasi</button>
      </div>
    </form>
  </div>
</div>
<?= view('footer') ?>
