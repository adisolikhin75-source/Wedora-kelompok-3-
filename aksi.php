<?php
// Semua aksi POST panel vendor. Dipanggil dari vendor/index.php setelah login & CSRF diperiksa.
// Variabel tersedia: $pdo, $vendor, $id (id_vendor), $page.

function goV(string $menu, string $extra = ''): void
{
    header('Location: index.php?menu=' . $menu . $extra);
    exit;
}

// Pastikan sebuah foto milik vendor ini (lewat layanan atau paket). Mengembalikan baris foto atau null.
function fotoMilikVendor(PDO $pdo, int $idGambar, int $idVendor): ?array
{
    $s = $pdo->prepare('SELECT g.* FROM gambar g
        LEFT JOIN layanan l1 ON l1.id_layanan = g.id_layanan
        LEFT JOIN detail_layanan dl ON dl.id_detail_layanan = g.id_detail_layanan
        LEFT JOIN layanan l2 ON l2.id_layanan = dl.id_layanan
        WHERE g.id_gambar = ? AND (l1.id_vendor = ? OR l2.id_vendor = ?) LIMIT 1');
    $s->execute([$idGambar, $idVendor, $idVendor]);
    return $s->fetch() ?: null;
}

$act = $_POST['aksi'] ?? '';
$saved = [];

try {
    if ($act === 'status_booking') {
        $bid = (int) ($_POST['id_booking'] ?? 0);
        $st = $_POST['status'] ?? '';
        if (!in_array($st, ['dikonfirmasi', 'dibatalkan', 'selesai'], true)) {
            throw new Exception('Status tidak valid.');
        }
        $from = ($st === 'selesai') ? 'dikonfirmasi' : 'pending';
        $s = $pdo->prepare('UPDATE booking b JOIN jadwal_ketersediaan j ON j.id_jadwal=b.id_jadwal
            SET b.status_booking=? WHERE b.id_booking=? AND j.id_vendor=? AND b.status_booking=?');
        $s->execute([$st, $bid, $id, $from]);
        if (!$s->rowCount()) {
            throw new Exception('Pesanan tidak ditemukan atau statusnya sudah berubah.');
        }
        $u = $pdo->prepare('SELECT id_pengguna FROM booking WHERE id_booking=?');
        $u->execute([$bid]);
        if ($uid = $u->fetchColumn()) {
            $pesan = [
                'dikonfirmasi' => "Pesanan #{$bid} dikonfirmasi vendor. Silakan bayar DP.",
                'dibatalkan'   => "Pesanan #{$bid} tidak dapat diterima vendor.",
                'selesai'      => "Pesanan #{$bid} telah selesai. Terima kasih!",
            ][$st];
            kirimNotif($pdo, (int) $uid, $bid, 'Status pesanan diperbarui', $pesan);
        }
        setFlash('Status pesanan berhasil diperbarui.');
        goV('pesanan', '&id=' . $bid);
    }

    if ($act === 'layanan_simpan') {
        $lid = (int) ($_POST['id_layanan'] ?? 0);
        $nama = trim($_POST['nama'] ?? '');
        $kat = trim($_POST['kategori'] ?? '');
        $tipe = trim($_POST['tipe_sewa'] ?? 'per paket');
        $st = isset($_POST['aktif']) ? 'aktif' : 'nonaktif';
        if ($nama === '' || mb_strlen($nama) > 100) {
            throw new Exception('Nama layanan wajib diisi (maksimal 100 karakter).');
        }
        $lama = null;
        if ($lid) {
            $o = $pdo->prepare('SELECT kategori FROM layanan WHERE id_layanan=? AND id_vendor=?');
            $o->execute([$lid, $id]);
            $lama = $o->fetchColumn();
            if ($lama === false) {
                throw new Exception('Layanan tidak ditemukan.');
            }
        }
        // Kategori harus dari daftar; nilai lama di data lama tetap boleh dipertahankan.
        if (!in_array($kat, KATEGORI_LAYANAN, true) && $kat !== $lama) {
            throw new Exception('Pilih kategori dari daftar.');
        }
        if (!in_array($tipe, ['per paket', 'per jam', 'per hari'], true)) {
            $tipe = 'per paket';
        }
        $saved = simpanFoto('foto', 'layanan');
        if ($lid) {
            $pdo->prepare('UPDATE layanan SET nama=?,kategori=?,tipe_sewa=?,status=? WHERE id_layanan=? AND id_vendor=?')
                ->execute([$nama, $kat, $tipe, $st, $lid, $id]);
        } else {
            $pdo->prepare('INSERT INTO layanan (id_vendor,nama,kategori,tipe_sewa,status,tanggal_dibuat) VALUES (?,?,?,?,?,NOW())')
                ->execute([$id, $nama, $kat, $tipe, $st]);
            $lid = (int) $pdo->lastInsertId();
        }
        $g = $pdo->prepare('INSERT INTO gambar (id_layanan,url_gambar,tanggal_dibuat) VALUES (?,?,NOW())');
        foreach ($saved as $img) {
            $g->execute([$lid, $img]);
        }
        setFlash('Data layanan tersimpan.');
        goV('layanan');
    }

    if ($act === 'layanan_hapus') {
        $lid = (int) ($_POST['id_layanan'] ?? 0);
        $o = $pdo->prepare('SELECT 1 FROM layanan WHERE id_layanan=? AND id_vendor=?');
        $o->execute([$lid, $id]);
        if (!$o->fetchColumn()) {
            throw new Exception('Layanan tidak ditemukan.');
        }
        $c = $pdo->prepare('SELECT COUNT(*) FROM booking b JOIN detail_layanan dl ON dl.id_detail_layanan=b.id_detail_layanan WHERE dl.id_layanan=?');
        $c->execute([$lid]);
        if ((int) $c->fetchColumn() > 0) {
            throw new Exception('Layanan sudah memiliki riwayat pesanan sehingga tidak dapat dihapus. Hapus centang Aktif untuk menonaktifkannya.');
        }
        $f = $pdo->prepare('SELECT g.url_gambar FROM gambar g LEFT JOIN detail_layanan dl ON dl.id_detail_layanan=g.id_detail_layanan WHERE g.id_layanan=? OR dl.id_layanan=?');
        $f->execute([$lid, $lid]);
        $files = $f->fetchAll(PDO::FETCH_COLUMN);
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE g FROM gambar g LEFT JOIN detail_layanan dl ON dl.id_detail_layanan=g.id_detail_layanan WHERE g.id_layanan=? OR dl.id_layanan=?')->execute([$lid, $lid]);
            $pdo->prepare('DELETE FROM detail_layanan WHERE id_layanan=?')->execute([$lid]);
            $pdo->prepare('DELETE FROM layanan WHERE id_layanan=? AND id_vendor=?')->execute([$lid, $id]);
            $pdo->commit();
        } catch (Throwable $x) {
            $pdo->rollBack();
            throw $x;
        }
        foreach ($files as $fl) {
            hapusFile($fl);
        }
        setFlash('Layanan berhasil dihapus.');
        goV('layanan');
    }

    if ($act === 'paket_simpan') {
        $pid = (int) ($_POST['id_detail_layanan'] ?? 0);
        $lid = (int) ($_POST['id_layanan'] ?? 0);
        $nm = trim($_POST['nama_paket'] ?? '');
        $desc = trim($_POST['deskripsi'] ?? '');
        $harga = (float) ($_POST['harga'] ?? 0);
        $dur = trim($_POST['durasi'] ?? '');
        $st = isset($_POST['aktif']) ? 'aktif' : 'nonaktif';
        $own = $pdo->prepare('SELECT id_layanan FROM layanan WHERE id_layanan=? AND id_vendor=?');
        $own->execute([$lid, $id]);
        if (!$own->fetchColumn() || $nm === '' || $harga <= 0 || $harga > 9999999999 || mb_strlen($nm) > 100 || mb_strlen($dur) > 50 || $dur === '') {
            throw new Exception('Periksa layanan, nama paket, harga, dan durasi.');
        }
        if ($pid) {
            $po = $pdo->prepare('SELECT 1 FROM detail_layanan dl JOIN layanan l ON l.id_layanan=dl.id_layanan WHERE dl.id_detail_layanan=? AND l.id_vendor=?');
            $po->execute([$pid, $id]);
            if (!$po->fetchColumn()) {
                throw new Exception('Paket tidak ditemukan.');
            }
        }
        $saved = simpanFoto('foto', 'paket');
        if ($pid) {
            $pdo->prepare('UPDATE detail_layanan SET id_layanan=?,nama_paket=?,deskripsi=?,harga=?,durasi=?,status=? WHERE id_detail_layanan=?')
                ->execute([$lid, $nm, $desc, $harga, $dur, $st, $pid]);
        } else {
            $pdo->prepare('INSERT INTO detail_layanan (id_layanan,nama_paket,deskripsi,harga,durasi,status) VALUES (?,?,?,?,?,?)')
                ->execute([$lid, $nm, $desc, $harga, $dur, $st]);
            $pid = (int) $pdo->lastInsertId();
        }
        $g = $pdo->prepare('INSERT INTO gambar (id_detail_layanan,url_gambar,tanggal_dibuat) VALUES (?,?,NOW())');
        foreach ($saved as $img) {
            $g->execute([$pid, $img]);
        }
        setFlash('Paket layanan tersimpan.');
        goV('paket');
    }

    if ($act === 'paket_hapus') {
        $pid = (int) ($_POST['id_detail_layanan'] ?? 0);
        $o = $pdo->prepare('SELECT 1 FROM detail_layanan dl JOIN layanan l ON l.id_layanan=dl.id_layanan WHERE dl.id_detail_layanan=? AND l.id_vendor=?');
        $o->execute([$pid, $id]);
        if (!$o->fetchColumn()) {
            throw new Exception('Paket tidak ditemukan.');
        }
        $c = $pdo->prepare('SELECT COUNT(*) FROM booking WHERE id_detail_layanan=?');
        $c->execute([$pid]);
        if ((int) $c->fetchColumn() > 0) {
            throw new Exception('Paket sudah memiliki riwayat pesanan sehingga tidak dapat dihapus. Hapus centang Aktif untuk menonaktifkannya.');
        }
        $f = $pdo->prepare('SELECT url_gambar FROM gambar WHERE id_detail_layanan=?');
        $f->execute([$pid]);
        $files = $f->fetchAll(PDO::FETCH_COLUMN);
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM gambar WHERE id_detail_layanan=?')->execute([$pid]);
            $pdo->prepare('DELETE FROM detail_layanan WHERE id_detail_layanan=?')->execute([$pid]);
            $pdo->commit();
        } catch (Throwable $x) {
            $pdo->rollBack();
            throw $x;
        }
        foreach ($files as $fl) {
            hapusFile($fl);
        }
        setFlash('Paket berhasil dihapus.');
        goV('paket');
    }

    if ($act === 'foto_hapus') {
        $foto = fotoMilikVendor($pdo, (int) ($_POST['id_gambar'] ?? 0), $id);
        if (!$foto) {
            throw new Exception('Foto tidak ditemukan.');
        }
        $pdo->prepare('DELETE FROM gambar WHERE id_gambar=?')->execute([$foto['id_gambar']]);
        hapusFile($foto['url_gambar']);
        setFlash('Foto dihapus.');
        $kembali = $_POST['kembali'] ?? 'layanan';
        $edit = (int) ($_POST['edit'] ?? 0);
        goV($kembali === 'paket' ? 'paket' : 'layanan', $edit ? '&edit=' . $edit . '#form' : '');
    }

    if ($act === 'jadwal_simpan') {
        $jid = (int) ($_POST['id_jadwal'] ?? 0);
        $tgl = $_POST['tanggal'] ?? '';
        $mul = $_POST['waktu_mulai'] ?? '';
        $akh = $_POST['waktu_akhir'] ?? '';
        $aktif = isset($_POST['aktif']) ? 1 : 0;
        $d = DateTime::createFromFormat('Y-m-d', $tgl);
        if (!$d || $d->format('Y-m-d') !== $tgl) {
            throw new Exception('Tanggal tidak valid.');
        }
        if ($tgl < date('Y-m-d')) {
            throw new Exception('Tanggal tidak boleh di masa lalu.');
        }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $mul) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $akh) || $mul >= $akh) {
            throw new Exception('Jam akhir harus setelah jam mulai.');
        }
        if ($jid) {
            $ck = $pdo->prepare('SELECT 1 FROM booking WHERE id_jadwal=? AND status_booking<>\'dibatalkan\'');
            $ck->execute([$jid]);
            if ($ck->fetchColumn()) {
                throw new Exception('Slot sudah dipesan, tanggal dan jamnya tidak dapat diubah.');
            }
        }
        $ov = $pdo->prepare('SELECT COUNT(*) FROM jadwal_ketersediaan WHERE id_vendor=? AND tanggal=? AND waktu_mulai<? AND waktu_akhir>? AND id_jadwal<>?');
        $ov->execute([$id, $tgl, $akh, $mul, $jid]);
        if ((int) $ov->fetchColumn() > 0) {
            throw new Exception('Jam bentrok dengan jadwal lain pada tanggal tersebut.');
        }
        if ($jid) {
            $pdo->prepare('UPDATE jadwal_ketersediaan SET tanggal=?,waktu_mulai=?,waktu_akhir=?,status_aktif=? WHERE id_jadwal=? AND id_vendor=?')
                ->execute([$tgl, $mul, $akh, $aktif, $jid, $id]);
        } else {
            $pdo->prepare('INSERT INTO jadwal_ketersediaan (id_vendor,tanggal,waktu_mulai,waktu_akhir,status_aktif) VALUES (?,?,?,?,?)')
                ->execute([$id, $tgl, $mul, $akh, $aktif]);
        }
        setFlash('Jadwal berhasil disimpan.');
        goV('jadwal', '&bulan=' . substr($tgl, 0, 7) . '&tanggal=' . $tgl);
    }

    if ($act === 'jadwal_toggle') {
        $jid = (int) ($_POST['id_jadwal'] ?? 0);
        $ck = $pdo->prepare('SELECT j.tanggal FROM jadwal_ketersediaan j WHERE j.id_jadwal=? AND j.id_vendor=?');
        $ck->execute([$jid, $id]);
        $tgl = $ck->fetchColumn();
        if (!$tgl) {
            throw new Exception('Jadwal tidak ditemukan.');
        }
        $bk = $pdo->prepare('SELECT 1 FROM booking WHERE id_jadwal=? AND status_booking<>\'dibatalkan\'');
        $bk->execute([$jid]);
        if ($bk->fetchColumn()) {
            throw new Exception('Slot sudah dipesan dan tidak dapat dinonaktifkan.');
        }
        $pdo->prepare('UPDATE jadwal_ketersediaan SET status_aktif = 1 - status_aktif WHERE id_jadwal=? AND id_vendor=?')->execute([$jid, $id]);
        setFlash('Status slot diperbarui.');
        goV('jadwal', '&bulan=' . substr($tgl, 0, 7) . '&tanggal=' . $tgl);
    }

    if ($act === 'jadwal_hapus') {
        $jid = (int) ($_POST['id_jadwal'] ?? 0);
        $ck = $pdo->prepare('SELECT tanggal FROM jadwal_ketersediaan WHERE id_jadwal=? AND id_vendor=?');
        $ck->execute([$jid, $id]);
        $tgl = $ck->fetchColumn();
        if (!$tgl) {
            throw new Exception('Jadwal tidak ditemukan.');
        }
        $jc = $pdo->prepare('SELECT COUNT(*) FROM booking WHERE id_jadwal=?');
        $jc->execute([$jid]);
        if ((int) $jc->fetchColumn() > 0) {
            throw new Exception('Jadwal sudah dipakai booking dan tidak dapat dihapus.');
        }
        $pdo->prepare('DELETE FROM jadwal_ketersediaan WHERE id_jadwal=? AND id_vendor=?')->execute([$jid, $id]);
        setFlash('Jadwal berhasil dihapus.');
        goV('jadwal', '&bulan=' . substr($tgl, 0, 7) . '&tanggal=' . $tgl);
    }

    if ($act === 'profil_simpan') {
        $nm = trim($_POST['nama'] ?? '');
        $tel = trim($_POST['telepon'] ?? '');
        $al = trim($_POST['alamat'] ?? '');
        $ds = trim($_POST['deskripsi'] ?? '');
        if (!$nm || !$tel || !$al || !$ds || mb_strlen($nm) > 100 || !preg_match('/^[0-9+\- ]{8,20}$/', $tel)) {
            throw new Exception('Periksa kembali nama, telepon (8-20 digit), alamat, dan deskripsi.');
        }
        $foto = simpanFoto('foto', 'vendor')[0] ?? null;
        if ($foto) {
            $pdo->prepare('UPDATE vendor SET nama=?,telepon=?,alamat=?,deskripsi=?,foto_profil=? WHERE id_vendor=?')->execute([$nm, $tel, $al, $ds, $foto, $id]);
            hapusFile($vendor['foto_profil']);
        } else {
            $pdo->prepare('UPDATE vendor SET nama=?,telepon=?,alamat=?,deskripsi=? WHERE id_vendor=?')->execute([$nm, $tel, $al, $ds, $id]);
        }
        setFlash('Profil vendor diperbarui.');
        goV('profil');
    }

    if ($act === 'notif_baca_semua') {
        $pdo->prepare('UPDATE notifikasi SET status_dibaca=1 WHERE id_pengguna=?')->execute([(int) $vendor['id_pengguna']]);
        setFlash('Semua notifikasi ditandai sudah dibaca.');
        goV('notifikasi');
    }
} catch (Throwable $e) {
    foreach ($saved as $f) {
        hapusFile($f);
    }
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash($e instanceof PDOException ? 'Tidak dapat menyimpan data. Periksa kembali isian Anda.' : $e->getMessage());
    if ($e instanceof PDOException) {
        error_log('Panel vendor: ' . $e->getMessage());
    }
    goV($page);
}
