<main class="auth-page">
    <section class="auth-brand">
        <div class="brand-content">
            <a class="brand-logo" href="index.php">Wedora</a>
            <p>Temukan vendor pernikahan impianmu</p>
            <span>Booking mudah, bayar DP aman via Midtrans</span>
            <i></i>
        </div>
    </section>

    <section class="auth-content">
        <form class="auth-form" method="POST" action="index.php?page=login">
            <p class="eyebrow">SELAMAT DATANG KEMBALI</p>
            <h1>Masuk</h1>
            <p class="auth-subtitle">Silakan login untuk melanjutkan.</p>

            <?php if (!empty($flash)): ?>
                <div class="form-alert"><?= e($flash) ?></div>
            <?php endif; ?>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required
                   placeholder="nama@email.com" autocomplete="email">

            <label for="password">Password</label>
            <!-- 1. Bungkus input password dengan div.password-wrapper -->
            <div class="password-wrapper">
                <input type="password" id="password" name="password" required
                       placeholder="Masukkan password" autocomplete="current-password">
                
                <button type="button" id="togglePassword" class="toggle-password" aria-label="Tampilkan password">
                    <!-- Ikon Mata Terbuka -->
                    <svg id="eyeOpen" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <!-- Ikon Mata Dicoret (Disembunyikan di awal) -->
                    <svg id="eyeClosed" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line x1="1" y1="1" x2="23" y2="23"></line>
                    </svg>
                </button>
            </div>

            <button type="submit" class="btn wide">Masuk</button>
            <p class="auth-switch">Belum punya akun? <a href="index.php?page=register">Daftar sekarang</a></p>
            <small class="auth-note">* Pesan reservasi hanya muncul jika login pengguna.</small>
        </form>
    </section>
</main>


<!-- 3. Tambahkan JavaScript ini sebelum tag tutup </body> -->
<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const passwordInput = document.getElementById('password');
    const eyeOpen = document.getElementById('eyeOpen');
    const eyeClosed = document.getElementById('eyeClosed');

    // Ubah tipe input antara 'password' dan 'text'
    const isPassword = passwordInput.getAttribute('type') === 'password';
    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');

    // Ganti tampilan ikon mata
    eyeOpen.style.display = isPassword ? 'none' : 'block';
    eyeClosed.style.display = isPassword ? 'block' : 'none';
});
</script>