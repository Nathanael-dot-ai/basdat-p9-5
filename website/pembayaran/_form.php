<?php
declare(strict_types=1);
/**
 * Partial form pembayaran.
 * Variabel: $mode, $form, $errors, $penghuniList, $pengurusList, $actionUrl, $submitLabel
 */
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
                        <h3>Identitas tagihan</h3>
                        <p>Pilih penghuni dan periode sewa yang dibayarkan.</p>
                    </div>
                </div>

                <div class="field-grid">
                    <div class="field field--full">
                        <label for="id_penghuni">Penghuni <span class="req">*</span></label>
                        <div class="select-wrap">
                            <select class="select <?= isset($errors['id_penghuni']) ? 'is-invalid' : '' ?>" id="id_penghuni" name="id_penghuni" required>
                                <option value="">— Pilih penghuni —</option>
                                <?php foreach ($penghuniList as $p): ?>
                                    <option value="<?= (int) $p['id_penghuni'] ?>"
                                            data-nama="<?= e($p['nama_penghuni']) ?>"
                                            data-nomor="<?= e($p['nomor_kamar']) ?>"
                                            data-tipe="<?= e($p['tipe_kamar']) ?>"
                                            data-harga="<?= (int) $p['harga_bulanan'] ?>"
                                            data-status="<?= (int) $p['status_aktif'] ?>"
                                            <?= selected($val('id_penghuni'), $p['id_penghuni']) ?>>
                                        <?= e($p['nama_penghuni']) ?> — <?= e($p['nomor_kamar']) ?> · <?= e($p['tipe_kamar']) ?> (<?= e(rupiah($p['harga_bulanan'])) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (isset($errors['id_penghuni'])): ?><span class="error-text"><?= e($errors['id_penghuni']) ?></span><?php endif; ?>
                        <span class="hint">Hanya penghuni terdaftar yang dapat memiliki transaksi pembayaran.</span>
                    </div>

                    <div class="field">
                        <label for="periode_bulan">Periode tagihan <span class="req">*</span></label>
                        <div class="select-wrap">
                            <select class="select <?= isset($errors['periode_bulan']) ? 'is-invalid' : '' ?>" id="periode_bulan" name="periode_bulan" required>
                                <?php foreach ($periodeOptions as $key => $label): ?>
                                    <option value="<?= e($key) ?>"<?= selected($val('periode_bulan'), $key) ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (isset($errors['periode_bulan'])): ?><span class="error-text"><?= e($errors['periode_bulan']) ?></span><?php endif; ?>
                        <span class="hint">Format database: <span class="mono">YYYY-MM</span>.</span>
                    </div>

                    <div class="field">
                        <label for="tanggal_bayar">Tanggal pembayaran <span class="req">*</span></label>
                        <div class="input-wrap">
                            <?= icon('calendar') ?>
                            <input class="input <?= isset($errors['tanggal_bayar']) ? 'is-invalid' : '' ?>" id="tanggal_bayar" name="tanggal_bayar" type="date" value="<?= e($val('tanggal_bayar', date('Y-m-d'))) ?>" required>
                        </div>
                        <?php if (isset($errors['tanggal_bayar'])): ?><span class="error-text"><?= e($errors['tanggal_bayar']) ?></span><?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="form-section">
                <div class="form-section__head">
                    <span class="form-section__num">2</span>
                    <div>
                        <h3>Nominal &amp; metode</h3>
                        <p>Pembayaran parsial diperbolehkan, status dapat diperbarui kemudian.</p>
                    </div>
                </div>

                <div class="field-grid">
                    <div class="field">
                        <label for="jumlah_bayar">Jumlah bayar <span class="req">*</span></label>
                        <div class="input-wrap input-wrap--prefix">
                            <span class="input-prefix">Rp</span>
                            <input class="input <?= isset($errors['jumlah_bayar']) ? 'is-invalid' : '' ?>" id="jumlah_bayar" name="jumlah_bayar" type="number" min="1" step="1000" value="<?= e($val('jumlah_bayar')) ?>" placeholder="900000" required>
                        </div>
                        <?php if (isset($errors['jumlah_bayar'])): ?><span class="error-text"><?= e($errors['jumlah_bayar']) ?></span><?php endif; ?>
                        <span class="hint">Nilai harus lebih dari 0. <button type="button" class="link-btn" data-fill-amount>Isi sesuai sewa kamar</button></span>
                    </div>

                    <div class="field">
                        <label for="status_pembayaran">Status pembayaran <span class="req">*</span></label>
                        <div class="select-wrap">
                            <select class="select <?= isset($errors['status_pembayaran']) ? 'is-invalid' : '' ?>" id="status_pembayaran" name="status_pembayaran" required>
                                <?php foreach (['Lunas', 'Belum Lunas', 'Menunggak'] as $s): ?>
                                    <option value="<?= e($s) ?>"<?= selected($val('status_pembayaran', 'Belum Lunas'), $s) ?>><?= e($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (isset($errors['status_pembayaran'])): ?><span class="error-text"><?= e($errors['status_pembayaran']) ?></span><?php endif; ?>
                    </div>

                    <div class="field field--full">
                        <label>Metode pembayaran <span class="req">*</span></label>
                        <div class="choice-grid">
                            <?php
                            $metodeList = [
                                'Tunai'    => ['wallet', 'Tunai', 'Bayar langsung'],
                                'Transfer' => ['bank', 'Transfer', 'Bank accounts'],
                                'QRIS'     => ['qr', 'QRIS', 'Pindai kode'],
                            ];
                            foreach ($metodeList as $value => [$ico, $label, $sub]):
                                ?>
                                <label class="choice">
                                    <input type="radio" name="metode_pembayaran" value="<?= e($value) ?>"<?= $val('metode_pembayaran', 'Transfer') === $value ? ' checked' : '' ?>>
                                    <?= icon($ico) ?>
                                    <span><?= e($label) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php if (isset($errors['metode_pembayaran'])): ?><span class="error-text"><?= e($errors['metode_pembayaran']) ?></span><?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="form-section">
                <div class="form-section__head">
                    <span class="form-section__num">3</span>
                    <div>
                        <h3>Verifikasi pengurus</h3>
                        <p>Transaksi dicatat atas nama pengurus yang memverifikasi.</p>
                    </div>
                </div>

                <div class="field-grid">
                    <div class="field field--full">
                        <label for="id_pengurus">Pengurus pemverifikasi <span class="req">*</span></label>
                        <div class="select-wrap">
                            <select class="select <?= isset($errors['id_pengurus']) ? 'is-invalid' : '' ?>" id="id_pengurus" name="id_pengurus" required>
                                <?php foreach ($pengurusList as $g): ?>
                                    <option value="<?= (int) $g['id_pengurus'] ?>"<?= selected($val('id_pengurus', '1'), $g['id_pengurus']) ?>>
                                        <?= e($g['nama_pengurus']) ?> — <?= e($g['nama_pemilik']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (isset($errors['id_pengurus'])): ?><span class="error-text"><?= e($errors['id_pengurus']) ?></span><?php endif; ?>
                    </div>
                    <div class="field field--full">
                        <div class="callout">
                            <?= icon('shield') ?>
                            <span><strong>Integritas data.</strong> Kombinasi penghuni dan periode bersifat unik; satu penghuni hanya boleh memiliki satu catatan pembayaran per bulan.</span>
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
            <p class="summary-card__eyebrow">Ringkasan pembayaran</p>
            <h3 id="summaryTitle"><?= $isEdit ? 'Perbarui transaksi' : 'Transaksi baru' ?></h3>
            <div class="summary-card__amount" data-amount-display>Rp 0</div>
            <p class="summary-card__caption" data-name-display>Belum ada penghuni dipilih</p>

            <div class="summary-rows">
                <div class="summary-row"><span>Kamar</span><strong data-room-display>—</strong></div>
                <div class="summary-row"><span>Tipe</span><strong data-type-display>—</strong></div>
                <div class="summary-row"><span>Sewa bulanan</span><strong data-price-display>—</strong></div>
                <div class="summary-row"><span>Periode</span><strong data-periode-display><?= e(nama_bulan($val('periode_bulan', current_periode()))) ?></strong></div>
                <div class="summary-row"><span>Metode</span><strong data-metode-display><?= e($val('metode_pembayaran', 'Transfer')) ?></strong></div>
                <div class="summary-row"><span>Status</span><strong data-payment-status><?= e($val('status_pembayaran', 'Belum Lunas')) ?></strong></div>
            </div>

            <div class="summary-note">
                <?= icon('info') ?>
                <span>Nominal boleh berbeda dari sewa bulanan untuk pembayaran parsial. Gunakan tombol “Tandai lunas” pada daftar pembayaran setelah sisa tagihan dibayar.</span>
            </div>
        </aside>
    </div>
</form>
