<?php
// Memproses booking dari layanan.php. Hanya menerima POST.
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$idLayanan = (int) ($_POST['id_layanan'] ?? 0);
$back = 'layanan.php?id=' . $idLayanan . '#booking';

// Harus login. Pengguna dikembalikan ke halaman layanan setelah login.
if (empty($_SESSION['user'])) {
    $_SESSION['redirect_after'] = 'layanan.php?id=' . $idLayanan;
    setFlash('Silakan masuk terlebih dahulu untuk melakukan booking.');
    header('Location: index.php?page=login');
    exit;
}

if (!csrfValid()) {
    setFlash('Sesi formulir tidak valid. Silakan coba lagi.');
    header('Location: ' . $back);
    exit;
}

$idPengguna = (int) $_SESSION['user']['id'];
$idDetail = (int) ($_POST['id_detail_layanan'] ?? 0);
$idJadwal = (int) ($_POST['id_jadwal'] ?? 0);
$nama = trim($_POST['nama_pemesan'] ?? '');
$telepon = trim($_POST['telepon'] ?? '');

if ($idDetail <= 0 || $idJadwal <= 0) {
    setFlash('Pilih paket, tanggal, dan jam terlebih dahulu.');
    header('Location: ' . $back);
    exit;
}
if ($nama === '' || mb_strlen($nama) > 100) {
    setFlash('Nama pemesan wajib diisi (maksimal 100 karakter).');
    header('Location: ' . $back);
    exit;
}
if (!preg_match('/^[0-9+\- ]{8,20}$/', $telepon)) {
    setFlash('Nomor telepon tidak valid.');
    header('Location: ' . $back);
    exit;
}

try {
    $pdo->beginTransaction();

    // Paket harus aktif dan milik layanan yang aktif.
    $stmt = $pdo->prepare("
        SELECT dl.harga, dl.nama_paket, l.nama AS layanan, v.id_vendor,
               v.id_pengguna AS pemilik_vendor
        FROM detail_layanan dl
        INNER JOIN layanan l ON l.id_layanan = dl.id_layanan
        INNER JOIN vendor v ON v.id_vendor = l.id_vendor
        WHERE dl.id_detail_layanan = ? AND dl.id_layanan = ?
          AND dl.status = 'aktif' AND l.status = 'aktif'
        LIMIT 1
    ");
    $stmt->execute([$idDetail, $idLayanan]);
    $paket = $stmt->fetch();
    if (!$paket) {
        throw new RuntimeException('Paket tidak tersedia.');
    }

    // Kunci baris jadwal agar tidak terjadi booking ganda pada slot yang sama.
    $stmt = $pdo->prepare("
        SELECT id_jadwal, tanggal
        FROM jadwal_ketersediaan
        WHERE id_jadwal = ? AND id_vendor = ? AND status_aktif = 1
        FOR UPDATE
    ");
    $stmt->execute([$idJadwal, $paket['id_vendor']]);
    $jadwal = $stmt->fetch();
    if (!$jadwal || $jadwal['tanggal'] < date('Y-m-d')) {
        throw new RuntimeException('Jadwal tidak tersedia.');
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM booking
        WHERE id_jadwal = ? AND status_booking <> 'dibatalkan'
    ");
    $stmt->execute([$idJadwal]);
    if ((int) $stmt->fetchColumn() > 0) {
        throw new RuntimeException('Jadwal sudah dipesan pelanggan lain.');
    }

    // Harga selalu diambil dari database, bukan dari form.
    $total = (float) $paket['harga'];
    $dp = round($total * DP_PERSEN / 100);

    $stmt = $pdo->prepare("
        INSERT INTO booking
            (id_pengguna, id_detail_layanan, id_jadwal, nama_pemesan, telepon,
             tanggal_booking, total_harga, jumlah_dp, sisa_pembayaran,
             status_booking, tanggal_dibuat)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->execute([
        $idPengguna, $idDetail, $idJadwal, $nama, $telepon,
        $jadwal['tanggal'], $total, $dp, $total,
    ]);
    $idBooking = (int) $pdo->lastInsertId();

    // Notifikasi untuk pelanggan dan pemilik vendor.
    $notif = $pdo->prepare("
        INSERT INTO notifikasi (id_pengguna, id_booking, judul, pesan, status_dibaca, tanggal_dibuat)
        VALUES (?, ?, ?, ?, 0, NOW())
    ");
    $notif->execute([
        $idPengguna, $idBooking, 'Booking dibuat',
        "Booking #{$idBooking} ({$paket['layanan']} - {$paket['nama_paket']}) berhasil dibuat dan menunggu konfirmasi vendor.",
    ]);
    if ($paket['pemilik_vendor']) {
        $notif->execute([
            (int) $paket['pemilik_vendor'], $idBooking, 'Pesanan baru',
            "Pesanan baru #{$idBooking} dari {$nama} untuk {$paket['nama_paket']} pada " . tgl($jadwal['tanggal']) . '.',
        ]);
    }

    $pdo->commit();
} catch (RuntimeException $ex) {
    $pdo->rollBack();
    setFlash($ex->getMessage());
    header('Location: ' . $back);
    exit;
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Booking gagal: ' . $ex->getMessage());
    setFlash('Booking gagal diproses. Silakan coba lagi.');
    header('Location: ' . $back);
    exit;
}

setFlash("Booking #{$idBooking} berhasil dibuat. Menunggu konfirmasi vendor.");
header('Location: pesanan.php?id=' . $idBooking);
exit;
