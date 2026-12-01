<?php
declare(strict_types=1);
$isEdit = ($mode ?? 'create') === 'edit';
$val = static function (string $key, string $default = '') use ($form): string {
    return (string) ($form[$key] ?? $default);
};
?>
<form method="post" action="<?= e($actionUrl) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="form-layout">
        <div class="panel form-card">
            <section class="form-section">
                <div class="form-section__head">
                    <span class="form-section__num">1</span>
                    <div>
                        <h3>Informasi fasilitas</h3>
                        <p>Nama fasilitas harus unik agar tidak terjadi duplikasi data.</p>
                    </div>
                </div>

                <div class="field-grid">
                    <div class="field field--full">
                        <label for="nama_fasilitas">Nama fasilitas <span class="req">*</span></label>
                        <div class="input-wrap">
                            <?= icon('sparkles') ?>
                            <input class="input <?= isset($errors['nama_fasilitas']) ? 'is-invalid' : '' ?>" id="nama_fasilitas" name="nama_fasilitas" type="text" maxlength="50" value="<?= e($val('nama_fasilitas')) ?>" placeholder="Contoh: AC" required autofocus>
                        </div>
                        <?php if (isset($errors['nama_fasilitas'])): ?><span class="error-text"><?= e($errors['nama_fasilitas']) ?></span><?php endif; ?>
                    </div>

                    <div class="field field--full">
                        <label for="deskripsi_fasilitas">Deskripsi</label>
                        <textarea class="textarea" id="deskripsi_fasilitas" name="deskripsi_fasilitas" maxlength="150" placeholder="Keterangan singkat mengenai fasilitas ini…"><?= e($val('deskripsi_fasilitas')) ?></textarea>
                        <span class="hint">Opsional, maksimal 150 karakter.</span>
                    </div>

                    <div class="field field--full">
                        <div class="callout">
                            <?= icon('info') ?>
                            <span><strong>Relasi many-to-many.</strong> Fasilitas yang sama dapat dipasang di banyak kamar melalui <span class="mono">detail_fasilitas_kamar</span> dan digunakan banyak penghuni melalui <span class="mono">penggunaan_fasilitas</span>.</span>
                        </div>
                    </div>
                </div>
            </section>

            <div class="form-actions">
                <a class="btn btn--ghost" href="<?= e($cancelUrl) ?>"><?= icon('chevron-left') ?> Batal</a>
                <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= e($submitLabel) ?></button>
            </div>
        </div>

        <aside class="summary-card">
            <p class="summary-card__eyebrow">Dampak data</p>
            <h3><?= e($val('nama_fasilitas') ?: 'Fasilitas baru') ?></h3>
            <div class="summary-card__amount" style="font-size:27px"><?= (int) ($usage['kamar'] ?? 0) ?> kamar</div>
            <p class="summary-card__caption">Menggunakan fasilitas ini</p>

            <div class="summary-rows">
                <div class="summary-row"><span>Pengguna terdaftar</span><strong><?= (int) ($usage['pengguna'] ?? 0) ?> penghuni</strong></div>
                <div class="summary-row"><span>Status</span><strong><?= $isEdit ? 'Diperbarui' : 'Baru' ?></strong></div>
            </div>

            <div class="summary-note">
                <?= icon('shield') ?>
                <span>Fasilitas yang sudah dipakai tidak dapat dihapus sebelum seluruh relasinya dilepaskan. Ini menjaga integritas data operasional.</span>
            </div>
        </aside>
    </div>
</form>
