<main class="auth-page">
    <section class="auth-brand">
        <div class="brand-content">
            <a class="brand-logo" href="index.php">Wedora</a>
            <p>Mulai rencanakan harimu</p>
            <i></i>
        </div>
    </section>
    <section class="auth-content">
        <form class="auth-form" method="POST" action="index.php?page=register">
            <p class="eyebrow">GABUNG BERSAMA WEDORA</p>
            <h1>Buat Akun Baru</h1>
            <p class="auth-subtitle">Daftar untuk mulai menemukan layanan pernikahan.</p>
            <?php if (!empty($flash)): ?><div class="form-alert"><?= e($flash) ?></div><?php endif; ?>

            <label for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" maxlength="100" required placeholder="Nama sesuai identitas">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="100" required placeholder="nama@email.com">

            <label for="telepon">No. Telepon</label>
            <input type="tel" id="telepon" name="telepon" maxlength="20" required placeholder="08xxxxxxxxxx">

            <label for="password">Password</label>
            <div class="password-wrapper">
                <input type="password" id="password" name="password" minlength="8" required placeholder="Minimal 8 karakter">
                <button type="button" class="toggle-password" data-target="password" aria-label="Tampilkan password">
                    <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <svg class="eye-closed" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line x1="1" y1="1" x2="23" y2="23"></line>
                    </svg>
                </button>
            </div>

            <label for="konfirmasi">Konfirmasi Password</label>
            <div class="password-wrapper">
                <input type="password" id="konfirmasi" name="konfirmasi" minlength="8" required placeholder="Ulangi password">
                <button type="button" class="toggle-password" data-target="konfirmasi" aria-label="Tampilkan konfirmasi password">
                    <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <svg class="eye-closed" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line x1="1" y1="1" x2="23" y2="23"></line>
                    </svg>
                </button>
            </div>

            <button type="submit" class="btn wide">Daftar</button>
            <p class="auth-switch">Sudah punya akun? <a href="index.php?page=login">Masuk</a></p>
            <small class="auth-note">* Data didaftarkan sebagai akun pengguna/pelanggan.</small>
        </form>
    </section>
</main>

<script>
document.querySelectorAll('.toggle-password').forEach(function (button) {
    button.addEventListener('click', function () {
        const targetId = button.getAttribute('data-target');
        const input = document.getElementById(targetId);
        const eyeOpen = button.querySelector('.eye-open');
        const eyeClosed = button.querySelector('.eye-closed');

        if (!input) return;

        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';

        if (eyeOpen) eyeOpen.style.display = isPassword ? 'none' : 'block';
        if (eyeClosed) eyeClosed.style.display = isPassword ? 'block' : 'none';
    });
});
</script>