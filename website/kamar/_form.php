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
                        <h3>Identitas kamar</h3>
                        <p>Nomor unik, tipe, harga sewa, dan status unit.</p>
                    </div>
                </div>

                <div class="field-grid">
                    <div class="field">
                        <label for="nomor_kamar">Nomor kamar <span class="req">*</span></label>
                        <div class="input-wrap">
                            <?= icon('door') ?>
                            <input class="input <?= isset($errors['nomor_kamar']) ? 'is-invalid' : '' ?>" id="nomor_kamar" name="nomor_kamar" type="text" maxlength="5" value="<?= e($val('nomor_kamar')) ?>" placeholder="A01" required autofocus>
                        </div>
                        <?php if (isset($errors['nomor_kamar'])): ?><span class="error-text"><?= e($errors['nomor_kamar']) ?></span><?php endif; ?>
                        <span class="hint">Maksimal 5 karakter, harus unik.</span>
                    </div>

                    <div class="field">
                        <label for="tipe_kamar">Tipe kamar <span class="req">*</span></label>
                        <div class="select-wrap">
                            <select class="select <?= isset($errors['tipe_kamar']) ? 'is-invalid' : '' ?>" id="tipe_kamar" name="tipe_kamar" required>
                                <?php foreach (['Mawar', 'Bougenville'] as $t): ?>
                                    <option value="<?= e($t) ?>"<?= selected($val('tipe_kamar', 'Mawar'), $t) ?>><?= e($t) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (isset($errors['tipe_kamar'])): ?><span class="error-text"><?= e($errors['tipe_kamar']) ?></span><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="harga_bulanan">Harga sewa bulanan <span class="req">*</span></label>
                        <div class="input-wrap input-wrap--prefix">
                            <span class="input-prefix">Rp</span>
                            <input class="input <?= isset($errors['harga_bulanan']) ? 'is-invalid' : '' ?>" id="harga_bulanan" name="harga_bulanan" type="number" min="1" step="1000" value="<?= e($val('harga_bulanan')) ?>" placeholder="900000" required>
                        </div>
                        <?php if (isset($errors['harga_bulanan'])): ?><span class="error-text"><?= e($errors['harga_bulanan']) ?></span><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="status_kamar">Status kamar <span class="req">*</span></label>
                        <div class="select-wrap">
                            <select class="select <?= isset($errors['status_kamar']) ? 'is-invalid' : '' ?>" id="status_kamar" name="status_kamar" required>
                                <?php foreach (['Tersedia', 'Terisi', 'Perbaikan'] as $s): ?>
                                    <option value="<?= e($s) ?>"<?= selected($val('status_kamar', 'Tersedia'), $s) ?>><?= e($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (isset($errors['status_kamar'])): ?><span class="error-text"><?= e($errors['status_kamar']) ?></span><?php endif; ?>
                        <span class="hint">Status “Terisi” hanya valid bila kamar memiliki penghuni.</span>
                    </div>
                </div>
            </section>

            <section class="form-section">
                <div class="form-section__head">
                    <span class="form-section__num">2</span>
                    <div>
                        <h3>Fasilitas kamar</h3>
                        <p>Centang fasilitas yang tersedia dan tentukan jumlah unitnya.</p>
                    </div>
                </div>

                <div class="facility-picker">
                    <?php foreach ($facilities as $f):
                        $fid = (int) $f['id_fasilitas'];
                        $checked = isset($selectedFacilities[$fid]);
                        $qty = $checked ? (int) $selectedFacilities[$fid] : 1;
                        ?>
                        <label class="facility-option">
                            <input type="checkbox" name="fasilitas[]" value="<?= $fid ?>" data-facility-checkbox <?= checked($checked) ?>>
                            <span class="facility-option__name"><?= e($f['nama_fasilitas']) ?></span>
                            <input class="facility-option__unit" type="number" name="jumlah[<?= $fid ?>]" min="1" max="99" value="<?= $qty ?>" aria-label="Jumlah <?= e($f['nama_fasilitas']) ?>">
                        </label>
                    <?php endforeach; ?>
                </div>
                <span class="hint" style="display:block;margin-top:9px">Jumlah unit disimpan pada tabel asosiatif <span class="mono">detail_fasilitas_kamar</span>.</span>
            </section>

            <div class="form-actions">
                <a class="btn btn--ghost" href="<?= e($cancelUrl) ?>"><?= icon('chevron-left') ?> Batal</a>
                <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= e($submitLabel) ?></button>
            </div>
        </div>

        <aside class="summary-card">
            <p class="summary-card__eyebrow">Ringkasan kamar</p>
            <h3 data-kamar-nomor><?= e($val('nomor_kamar') ?: 'Kamar baru') ?></h3>
            <div class="summary-card__amount" data-kamar-harga><?= $val('harga_bulanan') ? e(rupiah($val('harga_bulanan'))) : 'Rp 0' ?></div>
            <p class="summary-card__caption">Harga sewa per bulan</p>

            <div class="summary-rows">
                <div class="summary-row"><span>Tipe</span><strong data-kamar-tipe><?= e($val('tipe_kamar', 'Mawar')) ?></strong></div>
                <div class="summary-row"><span>Status</span><strong data-kamar-status><?= e($val('status_kamar', 'Tersedia')) ?></strong></div>
                <div class="summary-row"><span>Fasilitas dipilih</span><strong><span data-fasilitas-count><?= count($selectedFacilities) ?></span> item</strong></div>
                <div class="summary-row"><span>Penghuni</span><strong><?= e($hasOccupant ? $hasOccupant : 'Belum ada') ?></strong></div>
            </div>

            <div class="summary-note">
                <?= icon('info') ?>
                <span>Status kamar dan keberadaan penghuni harus konsisten. Sistem menolak status <span class="mono" style="color:#F0C47F">Terisi</span> tanpa penghuni, atau sebaliknya.</span>
            </div>
        </aside>
    </div>
</form>
