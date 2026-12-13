<header class="navbar">
    <a class="logo" href="index.php">Wedora<span>.</span></a>
    <nav>
        <a href="index.php" class="<?= ($activeNav ?? 'home') === 'home' ? 'active' : '' ?>">Beranda</a>
        <a href="index.php#katalog">Vendor</a>
        <a href="pesanan.php" class="<?= ($activeNav ?? '') === 'pesanan' ? 'active' : '' ?>">Pesanan Saya</a>
        <a href="pesanan.php#notifikasi">Notifikasi <i class="dot"></i></a>
    </nav>
    <div class="user-area">
        <?php if (!empty($_SESSION['user'])): ?>
            <span>Halo, <?= e($_SESSION['user']['nama']) ?></span>
            <div class="account-menu">
                <button type="button" class="user-avatar account-trigger" aria-label="Menu akun"><?= e(strtoupper(substr($_SESSION['user']['nama'], 0, 1))) ?></button>
                <div class="account-dropdown">
                    <a href="profil.php">Kelola Profil</a>
                    <?php
                    $vendorMenuCheck = $pdo->prepare('SELECT id_vendor FROM vendor WHERE id_pengguna=? LIMIT 1');
                    $vendorMenuCheck->execute([$_SESSION['user']['id']]);
                    $isVendor = (bool)$vendorMenuCheck->fetchColumn();
                    ?>
                    <?php if ($isVendor): ?><a href="vendor/index.php">Panel Vendor</a><?php else: ?><a href="vendor-daftar.php">Daftar Menjadi Vendor</a><?php endif; ?>
                    <a href="logout.php" class="dropdown-logout">Logout</a>
                </div>
            </div>
        <?php else: ?>
            <div class="account-menu">
                <button type="button" class="user-avatar account-trigger guest-avatar" aria-label="Menu akun" aria-haspopup="true" aria-expanded="false">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                </button>
                <div class="account-dropdown">
                    <a href="index.php?page=login">Masuk</a>
                    <a href="index.php?page=register">Daftar</a>
                     <a href="vendor-daftar.php">Daftar Menjadi Vendor</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</header>
<?php if (!empty($flash)): ?><div class="notice"><?= e($flash) ?></div><?php endif; ?>
