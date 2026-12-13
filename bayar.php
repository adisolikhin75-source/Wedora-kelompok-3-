<?php
// Pembayaran DP / pelunasan.
// MODE_PEMBAYARAN = 'simulasi': pembayaran langsung dicatat berhasil (tanpa uang sungguhan).
// Untuk Midtrans sungguhan: buat transaksi Snap di blok "SIMULASI" di bawah, simpan status 'pending',
// lalu ubah menjadi 'berhasil' lewat endpoint notifikasi (webhook) Midtrans setelah memverifikasi signature_key.
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$idPengguna = (int) $_SESSION['user']['id'];
$idBooking = (int) ($_REQUEST['id'] ?? 0);
$jenis = $_REQUEST['jenis'] ?? '';
if (!in_array($jenis, ['dp', 'pelunasan'], true)) {
    header('Location: pesanan.php');
    exit;
}

// Mengembalikan [booking, nominal, alasan_tolak].
$muat = function (bool $kunci) use ($pdo, $idBooking, $idPengguna, $jenis): array {
    $s = $pdo->prepare('SELECT b.*, dl.nama_paket, l.nama AS layanan, v.id_pengguna AS pemilik_vendor
        FROM booking b JOIN detail_layanan dl ON dl.id_detail_layanan=b.id_detail_layanan
        JOIN layanan l ON l.id_layanan=dl.id_layanan JOIN vendor v ON v.id_vendor=l.id_vendor
        WHERE b.id_booking=? AND b.id_pengguna=? LIMIT 1' . ($kunci ? ' FOR UPDATE' : ''));
    $s->execute([$idBooking, $idPengguna]);
    $b = $s->fetch();
    if (!$b) {
        return [null, 0, 'Pesanan tidak ditemukan.'];
    }
    if ($b['status_booking'] !== 'dikonfirmasi') {
        return [$b, 0, 'Pembayaran hanya dapat dilakukan setelah vendor mengonfirmasi pesanan.'];
    }
    $dibayar = totalDibayar($pdo, $idBooking);
    $total = (float) $b['total_harga'];
    $dp = (float) $b['jumlah_dp'];
    if ($jenis === 'dp') {
        if ($dibayar >= $dp - 0.5) {
            return [$b, 0, 'DP untuk pesanan ini sudah dibayar.'];
        }
        return [$b, $dp - $dibayar, ''];
    }
    if ($dibayar < $dp - 0.5) {
        return [$b, 0, 'Bayar DP terlebih dahulu sebelum pelunasan.'];
    }
    if ($dibayar >= $total - 0.5) {
        return [$b, 0, 'Pesanan ini sudah lunas.'];
    }
    return [$b, $total - $dibayar, ''];
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        setFlash('Sesi formulir tidak valid. Silakan coba lagi.');
        header('Location: pesanan.php?id=' . $idBooking);
        exit;
    }
    $metode = $_POST['metode'] ?? '';
    if (!in_array($metode, METODE_BAYAR, true)) {
        setFlash('Pilih metode pembayaran.');
        header('Location: bayar.php?id=' . $idBooking . '&jenis=' . $jenis);
        exit;
    }
    try {
        $pdo->beginTransaction();
        [$b, $nominal, $tolak] = $muat(true); // baris booking dikunci agar tidak terbayar dua kali
        if ($tolak) {
            throw new RuntimeException($tolak);
        }
        // ---- SIMULASI: ganti blok ini dengan pembuatan transaksi Midtrans Snap ----
        $pdo->prepare('INSERT INTO pembayaran (id_booking,jenis_pembayaran,metode_pembayaran,jumlah,status,tanggal_dibuat) VALUES (?,?,?,?,?,NOW())')
            ->execute([$idBooking, $jenis === 'dp' ? 'DP' : 'pelunasan', $metode, $nominal, 'berhasil']);
        // ---------------------------------------------------------------------------
        $sisa = max(0, (float) $b['total_harga'] - totalDibayar($pdo, $idBooking));
        $pdo->prepare('UPDATE booking SET sisa_pembayaran=? WHERE id_booking=?')->execute([$sisa, $idBooking]);
        $label = $jenis === 'dp' ? 'DP' : 'Pelunasan';
        kirimNotif($pdo, $idPengguna, $idBooking, 'Pembayaran berhasil', "{$label} pesanan #{$idBooking} sebesar " . rp($nominal) . ' berhasil dibayar.');
        if ($b['pemilik_vendor']) {
            kirimNotif($pdo, (int) $b['pemilik_vendor'], $idBooking, 'Pembayaran diterima', "{$label} pesanan #{$idBooking} sebesar " . rp($nominal) . ' telah diterima.');
        }
        $pdo->commit();
        setFlash("Pembayaran {$label} berhasil dicatat.");
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash($ex instanceof RuntimeException ? $ex->getMessage() : 'Pembayaran gagal diproses. Silakan coba lagi.');
        if (!($ex instanceof RuntimeException)) {
            error_log('Pembayaran gagal: ' . $ex->getMessage());
        }
    }
    header('Location: pesanan.php?id=' . $idBooking);
    exit;
}

[$b, $nominal, $tolak] = $muat(false);
if ($tolak) {
    setFlash($tolak);
    header('Location: pesanan.php' . ($b ? '?id=' . $idBooking : ''));
    exit;
}
$label = $jenis === 'dp' ? 'DP' : 'Pelunasan';
$flash = getFlash();
$pageTitle = "Bayar {$label} | Wedora";
$activeNav = 'pesanan';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main class="page" style="max-width:640px">
    <p class="breadcrumb"><a href="pesanan.php?id=<?= $idBooking ?>">‹ Kembali ke detail pesanan</a></p>
    <h1>Bayar <?= e($label) ?> · Pesanan #<?= $idBooking ?></h1>
    <p class="muted"><?= e($b['layanan']) ?> — <?= e($b['nama_paket']) ?></p>
    <?php if (MODE_PEMBAYARAN === 'simulasi'): ?><div class="notice" style="margin:0 0 14px">Mode simulasi: tidak ada uang yang dipindahkan. Pembayaran langsung dicatat berhasil.</div><?php endif; ?>
    <form method="post" class="card"><?= csrfField() ?>
        <input type="hidden" name="id" value="<?= $idBooking ?>"><input type="hidden" name="jenis" value="<?= e($jenis) ?>">
        <dl class="kv">
            <dt>Total pesanan</dt><dd><?= rp($b['total_harga']) ?></dd>
            <dt>Jumlah <?= e($label) ?></dt><dd><strong><?= rp($nominal) ?></strong></dd>
        </dl>
        <h3>Metode pembayaran</h3>
        <div class="pay-methods">
            <?php foreach (METODE_BAYAR as $i => $m): ?>
                <label class="opt"><input type="radio" name="metode" value="<?= e($m) ?>" <?= $i === 0 ? 'checked' : '' ?>> <?= e($m) ?></label>
            <?php endforeach; ?>
        </div>
        <button class="btn" type="submit">Bayar <?= rp($nominal) ?></button>
    </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
