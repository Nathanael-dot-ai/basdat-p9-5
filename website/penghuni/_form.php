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
                        <h3>Identitas penghuni</h3>
                        <p>Data dasar yang akan tampil pada transaksi pembayaran.</p>
                    </div>
                </div>

                <div class="field-grid">
                    <div class="field field--full">
                        <label for="nama_penghuni">Nama lengkap <span class="req">*</span></label>
                        <div class="input-wrap">
                            <?= icon('users') ?>
                            <input class="input <?= isset($errors['nama_penghuni']) ? 'is-invalid' : '' ?>" id="nama_penghuni" name="nama_penghuni" type="text" maxlength="50" value="<?= e($val('nama_penghuni')) ?>" placeholder="Contoh: Ahmad Fauzi" required autofocus>
                        </div>
                        <?php if (isset($errors['nama_penghuni'])): ?><span class="error-text"><?= e($errors['nama_penghuni']) ?></span><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="no_telp_penghuni">Nomor telepon</label>
                        <div class="input-wrap">
                            <?= icon('phone') ?>
                            <input class="input <?= isset($errors['no_telp_penghuni']) ? 'is-invalid' : '' ?>" id="no_telp_penghuni" name="no_telp_penghuni" type="tel" maxlength="15" value="<?= e($val('no_telp_penghuni')) ?>" placeholder="08xxxxxxxxxx">
                        </div>
                        <?php if (isset($errors['no_telp_penghuni'])): ?><span class="error-text"><?= e($errors['no_telp_penghuni']) ?></span><?php endif; ?>
                        <span class="hint">Opsional. Gunakan 9–15 digit angka.</span>
                    </div>

                    <div class="field">
                        <label for="tanggal_masuk">Tanggal masuk <span class="req">*</span></label>
                        <div class="input-wrap">
                            <?= icon('calendar') ?>
                            <input class="input <?= isset($errors['tanggal_masuk']) ? 'is-invalid' : '' ?>" id="tanggal_masuk" name="tanggal_masuk" type="date" value="<?= e($val('tanggal_masuk', date('Y-m-d'))) ?>" required>
                        </div>
                        <?php if (isset($errors['tanggal_masuk'])): ?><span class="error-text"><?= e($errors['tanggal_masuk']) ?></span><?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="form-section">
                <div class="form-section__head">
                    <span class="form-section__num">2</span>
                    <div>
                        <h3>Penempatan kamar</h3>
                        <p>Pilih kamar yang masih tersedia untuk penghuni ini.</p>
                    </div>
                </div>

                <div class="field-grid">
                    <div class="field field--full">
                        <label for="id_kamar">Kamar <span class="req">*</span></label>
                        <div class="select-wrap">
                            <select class="select <?= isset($errors['id_kamar']) ? 'is-invalid' : '' ?>" id="id_kamar" name="id_kamar" required>
                                <option value="">— Pilih kamar —</option>
                                <?php foreach ($kamarList as $k): ?>
                                    <option value="<?= (int) $k['id_kamar'] ?>"
                                            data-nomor="<?= e($k['nomor_kamar']) ?>"
                                            data-tipe="<?= e($k['tipe_kamar']) ?>"
                                            data-harga="<?= (int) $k['harga_bulanan'] ?>"
                                            data-status="<?= e($k['status_kamar']) ?>"
                                            <?= selected($val('id_kamar'), $k['id_kamar']) ?>>
                                        <?= e($k['nomor_kamar']) ?> — <?= e($k['tipe_kamar']) ?> (<?= e(rupiah($k['harga_bulanan'])) ?>/bulan)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (isset($errors['id_kamar'])): ?><span class="error-text"><?= e($errors['id_kamar']) ?></span><?php endif; ?>
                        <span class="hint">Hanya kamar tanpa penghuni yang ditampilkan. Kapasitas kamar adalah satu orang.</span>
                    </div>

                    <div class="field field--full">
                        <div class="callout">
                            <?= icon('info') ?>
                            <span><strong>Relasi kamar–penghuni 1:1.</strong> Constraint <span class="mono">UNIQUE (id_kamar)</span> menolak penempatan penghuni kedua pada kamar yang sama.</span>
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
            <p class="summary-card__eyebrow">Profil penghuni</p>
            <div style="display:flex;align-items:center;gap:14px;margin-top:16px">
                <span class="avatar avatar--amber" style="width:52px;height:52px;font-size:15px" data-initials-preview><?= e(initials($val('nama_penghuni', 'Penghuni Baru'))) ?></span>
                <div>
                    <h3 style="margin:0;font-size:20px" data-name-preview><?= e($val('nama_penghuni') ?: 'Penghuni baru') ?></h3>
                    <p style="font-size:10px;color:#A8C2B5;margin-top:2px">Penghuni Kost Cahaya Putra</p>
                </div>
            </div>

            <div class="summary-card__amount" style="font-size:27px;margin-top:24px" data-room-summary>—</div>
            <p class="summary-card__caption">Kamar yang ditempati</p>

            <div class="summary-rows">
                <div class="summary-row"><span>Tipe kamar</span><strong data-room-type>—</strong></div>
                <div class="summary-row"><span>Sewa bulanan</span><strong data-room-price>—</strong></div>
                <div class="summary-row"><span>Status kamar</span><strong data-room-status>—</strong></div>
                <div class="summary-row"><span>Tanggal masuk</span><strong><?= e(format_tanggal($val('tanggal_masuk', date('Y-m-d')))) ?></strong></div>
            </div>

            <div class="summary-note">
                <?= icon('shield') ?>
                <span>Data penghuni terhubung ke tabel <span class="mono" style="color:#F0C47F">pembayaran</span> melalui foreign key <span class="mono" style="color:#F0C47F">id_penghuni</span> dengan aturan <span class="mono" style="color:#F0C47F">ON DELETE RESTRICT</span>.</span>
            </div>
            <span class="summary-card__status"><i></i> Siap disimpan ke database</span>
        </aside>
    </div>
</form>
