<?php
declare(strict_types=1);
$flashes = take_flashes();
?>
        </main>
        <footer class="app-footer">
            <span>© <?= date('Y') ?> Kost Cahaya Putra · Sistem Manajemen Sewa</span>
            <span>Tugas Proyek Fase 4 — Basis Data · IPB University</span>
        </footer>
    </div>
</div>

<div class="toast-stack" id="toastStack" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
        <div class="toast toast--<?= e($flash['type']) ?>" role="status">
            <span class="toast__icon"><?= icon($flash['type'] === 'success' ? 'circle-check' : ($flash['type'] === 'error' ? 'circle-alert' : 'info')) ?></span>
            <p><?= e($flash['message']) ?></p>
            <button type="button" class="toast__close" data-toast-close aria-label="Tutup"><?= icon('x') ?></button>
        </div>
    <?php endforeach; ?>
</div>

<div class="modal" id="deleteModal" hidden>
    <div class="modal__backdrop" data-modal-close></div>
    <div class="modal__dialog" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
        <span class="modal__icon"><?= icon('trash') ?></span>
        <p class="eyebrow">Konfirmasi tindakan</p>
        <h3 id="deleteModalTitle">Hapus data ini?</h3>
        <p class="modal__copy"><strong data-delete-label>Data</strong> akan dihapus permanen dari database. Tindakan ini tidak dapat dibatalkan.</p>
        <div class="modal__actions">
            <button type="button" class="btn btn--ghost" data-modal-close>Batal</button>
            <button type="button" class="btn btn--danger" data-confirm-delete><?= icon('trash') ?> Ya, hapus</button>
        </div>
    </div>
</div>

<script src="<?= e(asset('js/app.js')) ?>?v=1"></script>
</body>
</html>
