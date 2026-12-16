// =====================================================================
// ARSIPRO - app.js
// JavaScript sederhana untuk kenyamanan pengguna. Validasi utama tetap
// dilakukan di PHP (server), karena JavaScript bisa dimatikan pengguna.
// =====================================================================

document.addEventListener('DOMContentLoaded', function () {

    // 1. Tombol menu untuk layar kecil (smartphone)
    var tombol = document.getElementById('btnMenu');
    var tombolTutup = document.getElementById('btnTutupSidebar');
    var sidebar = document.getElementById('sidebar');
    function setSidebar(buka) {
        if (!sidebar) return;
        sidebar.classList.toggle('buka', buka);
        document.body.classList.toggle('sidebar-buka', buka);
    }
    if (tombol && sidebar) {
        tombol.addEventListener('click', function (e) {
            e.stopPropagation();
            setSidebar(!sidebar.classList.contains('buka'));
        });
        if (tombolTutup) {
            tombolTutup.addEventListener('click', function () {
                setSidebar(false);
            });
        }
        document.addEventListener('click', function (e) {
            if (sidebar.classList.contains('buka') && !sidebar.contains(e.target)) {
                setSidebar(false);
            }
        });
    }

    // 2. Modal konfirmasi kustom sebelum menghapus: <form data-konfirmasi="Yakin?">
    var modalKonf = document.getElementById('modalKonfirmasi');
    var pesanKonf = document.getElementById('modalKonfirmasiPesan');
    var btnKonfYa = document.getElementById('btnKonfirmasiYa');
    var formTertunda = null;

    function tutupModal(modal) {
        if (!modal) return;
        modal.hidden = true;
        if (modal.id === 'modalPdf') {
            var frame = document.getElementById('modalPdfFrame');
            if (frame) frame.src = 'about:blank';
        }
        if (modal.id === 'modalKonfirmasi') {
            formTertunda = null;
        }
    }

    document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!modalKonf || !pesanKonf || !btnKonfYa) {
                if (!confirm(form.getAttribute('data-konfirmasi'))) e.preventDefault();
                return;
            }
            e.preventDefault();
            formTertunda = form;
            pesanKonf.textContent = form.getAttribute('data-konfirmasi') || 'Yakin ingin melanjutkan tindakan ini?';
            modalKonf.hidden = false;
            btnKonfYa.focus();
        });
    });

    if (btnKonfYa) {
        btnKonfYa.addEventListener('click', function () {
            if (formTertunda) {
                var targetForm = formTertunda;
                tutupModal(modalKonf);
                // Kirim form secara langsung tanpa memicu event submit berulang
                HTMLFormElement.prototype.submit.call(targetForm);
            }
        });
    }

    // 3. Modal pratinjau PDF: <button data-preview-pdf="url" data-preview-judul="judul">
    var modalPdf = document.getElementById('modalPdf');
    var framePdf = document.getElementById('modalPdfFrame');
    var judulPdf = document.getElementById('modalPdfJudul');
    var unduhPdf = document.getElementById('modalPdfUnduh');

    document.querySelectorAll('[data-preview-pdf]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!modalPdf || !framePdf) return;
            var urlPreview = btn.getAttribute('data-preview-pdf');
            var urlUnduh = btn.getAttribute('data-unduh-pdf') || urlPreview.replace('&preview=1', '');
            var judul = btn.getAttribute('data-preview-judul') || 'Pratinjau Dokumen';
            if (judulPdf) judulPdf.textContent = judul;
            if (unduhPdf) unduhPdf.href = urlUnduh;
            framePdf.src = urlPreview;
            modalPdf.hidden = false;
        });
    });

    // Tutup modal lewat tombol tutup, klik latar belakang, atau tombol Esc
    document.querySelectorAll('.modal-latar').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) tutupModal(modal);
        });
        modal.querySelectorAll('[data-tutup-modal]').forEach(function (tutup) {
            tutup.addEventListener('click', function () {
                tutupModal(modal);
            });
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-latar:not([hidden])').forEach(tutupModal);
            setSidebar(false);
        }
    });

    // 4. Cek ukuran file sebelum diunggah: <input type="file" data-maks="10485760">
    document.querySelectorAll('input[type=file][data-maks]').forEach(function (input) {
        input.addEventListener('change', function () {
            var maks = parseInt(input.getAttribute('data-maks'), 10);
            if (input.files.length && input.files[0].size > maks) {
                alert('Ukuran file melebihi ' + Math.round(maks / 1048576) + ' MB.');
                input.value = '';
            }
        });
    });

    // 5. Notifikasi berhasil/gagal: tombol tutup & hilang otomatis untuk sukses
    document.querySelectorAll('.alert-interaktif').forEach(function (el) {
        var btnTutup = el.querySelector('.alert-tutup');
        if (btnTutup) {
            btnTutup.addEventListener('click', function () {
                el.remove();
            });
        }
        if (el.classList.contains('alert-sukses')) {
            setTimeout(function () {
                el.style.transition = 'opacity .35s, transform .35s';
                el.style.opacity = '0';
                el.style.transform = 'translateY(-4px)';
                setTimeout(function () { el.remove(); }, 350);
            }, 5000);
        }
    });

    // 6. Form persetujuan: catatan wajib jika memilih Revisi atau Ditolak
    var selectStatus = document.querySelector('select[name="status"][data-wajib-catatan]');
    if (selectStatus) {
        var inputCatatan = selectStatus.closest('form').querySelector('input[name="catatan"]');
        var aturCatatan = function () {
            if (!inputCatatan) return;
            var perlu = selectStatus.value === 'Revisi' || selectStatus.value === 'Ditolak';
            inputCatatan.required = perlu;
            inputCatatan.placeholder = perlu ? 'Wajib diisi untuk status ' + selectStatus.value : 'Opsional untuk status Disetujui';
        };
        selectStatus.addEventListener('change', aturCatatan);
        aturCatatan();
    }
});

// Ingat posisi gulir menu kiri saat pindah halaman
var menuKiri = document.getElementById('sidebar');
if (menuKiri) {
    menuKiri.scrollTop = sessionStorage.getItem('posisiMenu') || 0;
    window.addEventListener('beforeunload', function () {
        sessionStorage.setItem('posisiMenu', menuKiri.scrollTop);
    });
}