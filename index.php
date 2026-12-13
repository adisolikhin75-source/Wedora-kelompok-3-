<?php
// Panel vendor Wedora: router, pemeriksaan akses, dan kerangka halaman.
session_start();
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
requireLogin();

$q = $pdo->prepare('SELECT * FROM vendor WHERE id_pengguna=? LIMIT 1');
$q->execute([$_SESSION['user']['id']]);
$vendor = $q->fetch();
if (!$vendor) {
    setFlash('Daftarkan akun Anda sebagai vendor terlebih dahulu.');
    header('Location: ../vendor-daftar.php');
    exit;
}
$id = (int) $vendor['id_vendor'];

$judul = [
    'dashboard'  => 'Dashboard',
    'pesanan'    => 'Pesanan Masuk',
    'layanan'    => 'Kelola Layanan',
    'paket'      => 'Kelola Paket Layanan',
    'jadwal'     => 'Jadwal Ketersediaan',
    'profil'     => 'Profil Vendor',
    'notifikasi' => 'Notifikasi',
];
$menuLabel = [
    'dashboard'  => 'Dashboard',
    'pesanan'    => 'Pesanan Masuk',
    'layanan'    => 'Layanan',
    'paket'      => 'Paket',
    'jadwal'     => 'Jadwal',
    'profil'     => 'Profil Vendor',
    'notifikasi' => 'Notifikasi',
];
$page = $_GET['menu'] ?? 'dashboard';
if (!isset($judul[$page])) {
    $page = 'dashboard';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        setFlash('Sesi tidak valid. Muat ulang halaman lalu coba kembali.');
        header('Location: index.php?menu=' . $page);
        exit;
    }
    require __DIR__ . '/aksi.php'; // selalu berakhir dengan redirect
}

$flash = getFlash();
$pageTitle = $judul[$page] . ' | Panel Vendor Wedora';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="vendor-shell">
    <aside class="vendor-side">
        <div class="vendor-brand-row">
            <a class="logo" href="../index.php">Wedora</a>
            <a href="../index.php" class="back-customer" title="Kembali ke halaman pelanggan" aria-label="Kembali ke halaman pelanggan">←</a>
        </div>
        <small>Panel Vendor</small>
        <?php foreach ($menuLabel as $k => $v): ?>
            <a class="<?= $page === $k ? 'active' : '' ?>" href="index.php?menu=<?= $k ?>"><?= e($v) ?></a>
        <?php endforeach; ?>
        <a href="../logout.php" class="logout">Keluar</a>
    </aside>
    <main class="vendor-main">
        <header class="vendor-top">
            <div class="vendor-top-left"><span class="muted"></span><strong><?= e($judul[$page]) ?></strong></div>
            <div class="vendor-user">
                <span class="vendor-name"><?= e($vendor['nama']) ?></span>
                <span class="user-avatar"><?= e(strtoupper(substr($vendor['nama'], 0, 1))) ?></span>
            </div>
        </header>
        <div class="vendor-content">
            <?php if ($flash): ?><div class="notice"><?= e($flash) ?></div><?php endif; ?>
            <?php require __DIR__ . '/halaman/' . $page . '.php'; ?>
        </div>
    </main>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>