// JavaScript Wedora.
// Tambahkan interaksi halaman di file ini jika diperlukan.
// JavaScript Wedora.
// Menu akun (avatar): dibuka dengan klik, ditutup dengan klik di luar menu atau tombol Esc.
document.addEventListener('DOMContentLoaded', function () {
    var menus = document.querySelectorAll('.account-menu');
    function tutup(kecuali) {
        menus.forEach(function (m) {
            if (m !== kecuali) {
                m.classList.remove('open');
                var t = m.querySelector('.account-trigger');
                if (t) { t.setAttribute('aria-expanded', 'false'); }
            }
        });
    }
    menus.forEach(function (m) {
        var tombol = m.querySelector('.account-trigger');
        if (!tombol) { return; }
        tombol.addEventListener('click', function (e) {
            e.stopPropagation();
            tutup(m);
            var buka = m.classList.toggle('open');
            tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        });
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.account-menu')) { tutup(null); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { tutup(null); }
    });
});