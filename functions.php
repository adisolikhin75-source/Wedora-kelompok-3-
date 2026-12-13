<?php
// Persentase uang muka (DP) dari total harga. Sesuai wireframe: 30%.
const DP_PERSEN = 30;

// Mengamankan teks sebelum ditampilkan ke HTML.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Format harga ke Rupiah.
function rp($value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

// Format tanggal Y-m-d menjadi 20 Feb 2027.
function tgl(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

// Mengambil pesan flash satu kali.
function getFlash(): string
{
    $message = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);

    return $message;
}

function setFlash(string $message): void
{
    $_SESSION['flash'] = $message;
}

// Token CSRF untuk form POST.
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function csrfValid(): bool
{
    return !empty($_POST['csrf'])
        && !empty($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// Wajib login. Setelah login, pengguna dikembalikan ke halaman semula.
function requireLogin(): void
{
    if (!empty($_SESSION['user'])) {
        return;
    }

    $inVendor = str_contains($_SERVER['PHP_SELF'], '/vendor/');
    $target = ($inVendor ? 'vendor/' : '') . basename($_SERVER['PHP_SELF']);
    if (!empty($_SERVER['QUERY_STRING'])) {
        $target .= '?' . $_SERVER['QUERY_STRING'];
    }
    $_SESSION['redirect_after'] = $target;

    setFlash('Silakan masuk terlebih dahulu untuk melanjutkan.');
    header('Location: ' . ($inVendor ? '../' : '') . 'index.php?page=login');
    exit;
}

// Kelas CSS untuk lencana status.
function statusClass(string $status): string
{
    return 'badge badge-' . preg_replace('/[^a-z]/', '', strtolower($status));
}

// Kategori layanan (sama dengan filter katalog).
const KATEGORI_LAYANAN = ['Dekorasi', 'Katering', 'Fotografi', 'MUA', 'Gedung'];

// Metode pembayaran yang ditawarkan. Dalam mode simulasi tidak ada uang yang bergerak.
const METODE_BAYAR = [
    'BCA Virtual Account', 'BNI Virtual Account', 'Mandiri Virtual Account',
    'GoPay', 'QRIS',
];

// 'simulasi' = pembayaran langsung ditandai berhasil (untuk demo/uji).
// Ganti dengan integrasi Midtrans Snap saat kunci server tersedia (lihat bayar.php).
const MODE_PEMBAYARAN = 'simulasi';

// Menambahkan notifikasi untuk seorang pengguna.
function kirimNotif(PDO $pdo, int $idPengguna, ?int $idBooking, string $judul, string $pesan): void
{
    $pdo->prepare('INSERT INTO notifikasi (id_pengguna,id_booking,judul,pesan,status_dibaca,tanggal_dibuat) VALUES (?,?,?,?,0,NOW())')
        ->execute([$idPengguna, $idBooking, $judul, $pesan]);
}

// Menyimpan semua foto dari input <input type="file" name="foto[]" multiple>.
// Isi file diperiksa sebagai gambar, maksimal 2 MB per foto. Mengembalikan daftar path relatif.
function simpanFoto(string $field, string $folder): array
{
    $hasil = [];
    if (empty($_FILES[$field]['name'])) {
        return $hasil;
    }
    $names = (array) $_FILES[$field]['name'];
    $tmps = (array) $_FILES[$field]['tmp_name'];
    $errs = (array) $_FILES[$field]['error'];
    $sizes = (array) $_FILES[$field]['size'];
    $base = dirname(__DIR__) . '/uploads/' . $folder . '/';
    if (!is_dir($base)) {
        mkdir($base, 0775, true);
    }
    foreach ($names as $i => $nama) {
        if ($nama === '' || ($errs[$i] ?? 4) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (count($hasil) >= 8) {
            foreach ($hasil as $h) { hapusFile($h); }
            throw new RuntimeException('Maksimal 8 foto per unggahan.');
        }
        $ext = strtolower(pathinfo($nama, PATHINFO_EXTENSION));
        $ok = ($errs[$i] === UPLOAD_ERR_OK)
            && in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)
            && $sizes[$i] <= 2 * 1024 * 1024
            && @getimagesize($tmps[$i]) !== false;
        if (!$ok) {
            foreach ($hasil as $h) { hapusFile($h); }
            throw new RuntimeException('Foto "' . $nama . '" ditolak. Gunakan JPG, PNG, atau WEBP maksimal 2 MB.');
        }
        $file = $folder . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (move_uploaded_file($tmps[$i], $base . $file)) {
            $hasil[] = 'uploads/' . $folder . '/' . $file;
        }
    }
    return $hasil;
}

// Menghapus berkas upload dengan aman (hanya di dalam folder uploads/).
function hapusFile(?string $path): void
{
    if ($path && strpos($path, 'uploads/') === 0 && strpos($path, '..') === false) {
        $f = dirname(__DIR__) . '/' . $path;
        if (is_file($f)) {
            @unlink($f);
        }
    }
}

// Total pembayaran yang sudah berhasil untuk sebuah booking.
function totalDibayar(PDO $pdo, int $idBooking): float
{
    $s = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM pembayaran WHERE id_booking=? AND status='berhasil'");
    $s->execute([$idBooking]);
    return (float) $s->fetchColumn();
}

// Label status pembayaran tahap demi tahap untuk stepper di halaman pesanan.
function tahapPesanan(array $b, float $dibayar): int
{
    // 1 Dipesan, 2 Dikonfirmasi, 3 DP dibayar, 4 Lunas, 5 Selesai
    if ($b['status_booking'] === 'selesai') {
        return 5;
    }
    if ($b['status_booking'] === 'pending' || $b['status_booking'] === 'dibatalkan') {
        return 1;
    }
    if ($dibayar >= (float) $b['total_harga'] - 0.5) {
        return 4;
    }
    if ($dibayar >= (float) $b['jumlah_dp'] - 0.5) {
        return 3;
    }
    return 2;
}
