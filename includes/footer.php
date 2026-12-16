        </main>
        <footer class="footer">
            <?= APP_NAME ?> · Sistem Manajemen Arsip Digital Kegiatan dan Dokumen Program Studi ·
            Tugas Besar Sistem Basis Data
        </footer>
    </div>
</div>

<!-- Modal konfirmasi hapus / aksi berbahaya -->
<div class="modal-latar" id="modalKonfirmasi" hidden>
    <div class="modal-kotak modal-konfirmasi" role="dialog" aria-modal="true" aria-labelledby="modalKonfirmasiJudul">
        <div class="modal-kepala">
            <h3 id="modalKonfirmasiJudul">Konfirmasi</h3>
            <button type="button" class="modal-tutup" data-tutup-modal aria-label="Tutup">×</button>
        </div>
        <div class="modal-isi">
            <p id="modalKonfirmasiPesan">Yakin ingin melanjutkan tindakan ini?</p>
        </div>
        <div class="modal-kaki">
            <button type="button" class="btn btn-garis" data-tutup-modal>Batal</button>
            <button type="button" class="btn btn-bahaya-isi" id="btnKonfirmasiYa">Ya, lanjutkan</button>
        </div>
    </div>
</div>

<!-- Modal pratinjau dokumen PDF -->
<div class="modal-latar" id="modalPdf" hidden>
    <div class="modal-kotak modal-pdf" role="dialog" aria-modal="true" aria-labelledby="modalPdfJudul">
        <div class="modal-kepala">
            <h3 id="modalPdfJudul">Pratinjau Dokumen</h3>
            <div class="aksi-kanan">
                <a class="btn btn-kecil btn-garis" id="modalPdfUnduh" href="#" target="_blank" rel="noopener">Unduh</a>
                <button type="button" class="modal-tutup" data-tutup-modal aria-label="Tutup">×</button>
            </div>
        </div>
        <div class="modal-isi modal-isi-pdf">
            <iframe id="modalPdfFrame" title="Pratinjau PDF"></iframe>
        </div>
    </div>
</div>

<script src="<?= url('assets/js/app.js') ?>"></script>
<script src="<?= url('assets/js/ui.js') ?>"></script>
</body>
</html>
