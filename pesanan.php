<?php
// Pesanan Masuk: kartu ringkasan, tabel, dan panel "Detail pesanan terpilih".
$filter = $_GET['status'] ?? '';
$validStatus = ['pending', 'dikonfirmasi', 'dibatalkan', 'selesai'];
if (!in_array($filter, $validStatus, true)) {
    $filter = '';
}

$s = $pdo->prepare('SELECT b.status_booking, COUNT(*) c FROM booking b JOIN jadwal_ketersediaan j ON j.id_jadwal=b.id_jadwal WHERE j.id_vendor=? GROUP BY b.status_booking');
$s->execute([$id]);
$hitung = array_fill_keys($validStatus, 0);
foreach ($s->fetchAll() as $r) {
    $hitung[$r['status_booking']] = (int) $r['c'];
}

$sql = 'SELECT b.*, dl.nama_paket, l.nama AS nama_layanan, j.waktu_mulai, j.waktu_akhir
    FROM booking b
    JOIN jadwal_ketersediaan j ON j.id_jadwal=b.id_jadwal
    JOIN detail_layanan dl ON dl.id_detail_layanan=b.id_detail_layanan
    JOIN layanan l ON l.id_layanan=dl.id_layanan
    WHERE j.id_vendor=?';
$params = [$id];
if ($filter) {
    $sql .= ' AND b.status_booking=?';
    $params[] = $filter;
}
$s = $pdo->prepare($sql . ' ORDER BY b.tanggal_dibuat DESC, b.id_booking DESC');
$s->execute($params);
$rows = $s->fetchAll();

// Pesanan terpilih: dari ?id=, jika tidak ada pakai baris pertama di daftar.
$pilihId = (int) ($_GET['id'] ?? 0);
$pilih = null;
foreach ($rows as $r) {
    if ($pilihId === (int) $r['id_booking']) { $pilih = $r; }
}
if (!$pilih && !$pilihId && $rows) {
    $pilih = $rows[0];
}
if (!$pilih && $pilihId) { // pesanan di luar filter aktif tetap boleh dibuka
    $s = $pdo->prepare('SELECT b.*, dl.nama_paket, l.nama AS nama_layanan, j.waktu_mulai, j.waktu_akhir
        FROM booking b JOIN jadwal_ketersediaan j ON j.id_jadwal=b.id_jadwal
        JOIN detail_layanan dl ON dl.id_detail_layanan=b.id_detail_layanan
        JOIN layanan l ON l.id_layanan=dl.id_layanan WHERE b.id_booking=? AND j.id_vendor=?');
    $s->execute([$pilihId, $id]);
    $pilih = $s->fetch() ?: null;
}
$pay = [];
$dibayar = 0.0;
if ($pilih) {
    $s = $pdo->prepare('SELECT jenis_pembayaran, metode_pembayaran, jumlah, status, tanggal_dibuat FROM pembayaran WHERE id_booking=? ORDER BY id_pembayaran DESC');
    $s->execute([$pilih['id_booking']]);
    $pay = $s->fetchAll();
    $dibayar = totalDibayar($pdo, (int) $pilih['id_booking']);
}
$link = fn(string $st) => '?menu=pesanan' . ($st ? '&status=' . $st : '');
?>
<h1>Pesanan Masuk</h1>
<p class="muted">Tinjau detail pesanan dan konfirmasi atau tolak pesanan pelanggan.</p>

<div class="order-cards">
    <a class="order-card pending <?= $filter === 'pending' ? 'on' : '' ?>" href="<?= $link($filter === 'pending' ? '' : 'pending') ?>"><small>Pending</small><b><?= $hitung['pending'] ?></b></a>
    <a class="order-card dikonfirmasi <?= $filter === 'dikonfirmasi' ? 'on' : '' ?>" href="<?= $link($filter === 'dikonfirmasi' ? '' : 'dikonfirmasi') ?>"><small>Dikonfirmasi</small><b><?= $hitung['dikonfirmasi'] ?></b></a>
    <a class="order-card dibatalkan <?= $filter === 'dibatalkan' ? 'on' : '' ?>" href="<?= $link($filter === 'dibatalkan' ? '' : 'dibatalkan') ?>"><small>Dibatalkan</small><b><?= $hitung['dibatalkan'] ?></b></a>
</div>
<?php if ($filter): ?><p class="small muted">Menampilkan status <strong><?= e(ucfirst($filter)) ?></strong>. <a href="?menu=pesanan">Tampilkan semua</a></p><?php endif; ?>

<div class="order-layout">
    <div class="table-wrap">
        <table class="table">
            <tr><th>ID</th><th>Pemesan</th><th>Paket</th><th>Tanggal</th><th>Jam</th><th>Total / DP</th><th>Status</th><th>Aksi</th></tr>
            <?php foreach ($rows as $r):
                $sel = $pilih && (int) $pilih['id_booking'] === (int) $r['id_booking']; ?>
                <tr class="<?= $sel ? 'row-selected' : '' ?>">
                    <td>#<?= (int) $r['id_booking'] ?></td>
                    <td><?= e($r['nama_pemesan']) ?><br><small><?= e($r['telepon']) ?></small></td>
                    <td><?= e($r['nama_paket']) ?></td>
                    <td><?= e(tgl($r['tanggal_booking'])) ?></td>
                    <td><?= e(substr($r['waktu_mulai'], 0, 5)) ?>–<?= e(substr($r['waktu_akhir'], 0, 5)) ?></td>
                    <td><?= rp($r['total_harga']) ?><br><small>DP <?= rp($r['jumlah_dp']) ?></small></td>
                    <td><span class="<?= e(statusClass($r['status_booking'])) ?>"><?= e(ucfirst($r['status_booking'])) ?></span></td>
                    <td>
                        <div class="inline-actions">
                            <a class="outline-btn" href="<?= e($link($filter) . '&id=' . (int) $r['id_booking']) ?>">Detail</a>
                            <?php if ($r['status_booking'] === 'pending'): ?>
                                <?php foreach (['dikonfirmasi' => ['Konfirmasi', 'btn'], 'dibatalkan' => ['Tolak', 'outline-btn']] as $st => [$lb, $cl]): ?>
                                    <form class="inline-form" method="post"><?= csrfField() ?>
                                        <input type="hidden" name="aksi" value="status_booking"><input type="hidden" name="id_booking" value="<?= (int) $r['id_booking'] ?>"><input type="hidden" name="status" value="<?= $st ?>">
                                        <button class="<?= $cl ?>"><?= $lb ?></button></form>
                                <?php endforeach; ?>
                            <?php elseif ($r['status_booking'] === 'dikonfirmasi'): ?>
                                <form class="inline-form" method="post"><?= csrfField() ?>
                                    <input type="hidden" name="aksi" value="status_booking"><input type="hidden" name="id_booking" value="<?= (int) $r['id_booking'] ?>"><input type="hidden" name="status" value="selesai">
                                    <button class="btn">Tandai selesai</button></form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="empty-cell">Belum ada pesanan<?= $filter ? ' dengan status ini' : '' ?>.</td></tr><?php endif; ?>
        </table>
    </div>

    <aside class="v-card order-detail">
        <h2>Detail pesanan terpilih</h2>
        <?php if (!$pilih): ?>
            <p class="muted">Pilih pesanan pada tabel untuk melihat rinciannya.</p>
        <?php else: ?>
            <p><strong>#<?= (int) $pilih['id_booking'] ?></strong> <span class="<?= e(statusClass($pilih['status_booking'])) ?>"><?= e(ucfirst($pilih['status_booking'])) ?></span></p>
            <dl class="kv">
                <dt>Pemesan</dt><dd><?= e($pilih['nama_pemesan']) ?></dd>
                <dt>Telepon</dt><dd><?= e($pilih['telepon']) ?></dd>
                <dt>Layanan</dt><dd><?= e($pilih['nama_layanan']) ?></dd>
                <dt>Paket</dt><dd><?= e($pilih['nama_paket']) ?></dd>
                <dt>Tanggal</dt><dd><?= e(tgl($pilih['tanggal_booking'])) ?>, <?= e(substr($pilih['waktu_mulai'], 0, 5)) ?>–<?= e(substr($pilih['waktu_akhir'], 0, 5)) ?></dd>
                <dt>Total</dt><dd><strong><?= rp($pilih['total_harga']) ?></strong></dd>
                <dt>DP (<?= DP_PERSEN ?>%)</dt><dd><?= rp($pilih['jumlah_dp']) ?></dd>
                <dt>Sudah dibayar</dt><dd><?= rp($dibayar) ?></dd>
                <dt>Sisa</dt><dd><?= rp(max(0, (float) $pilih['total_harga'] - $dibayar)) ?></dd>
            </dl>
            <h3>Riwayat pembayaran</h3>
            <?php if (!$pay): ?><p class="muted small">Belum ada pembayaran.</p><?php else: ?>
                <ul class="pay-list"><?php foreach ($pay as $p): ?>
                    <li><span><?= e($p['jenis_pembayaran']) ?> · <?= rp($p['jumlah']) ?></span><span class="<?= e(statusClass($p['status'])) ?>"><?= e(ucfirst($p['status'])) ?></span></li>
                <?php endforeach; ?></ul>
            <?php endif; ?>
            <?php if ($pilih['status_booking'] === 'pending'): ?>
                <div class="inline-actions" style="margin-top:14px">
                    <?php foreach (['dikonfirmasi' => ['Konfirmasi', 'btn'], 'dibatalkan' => ['Tolak', 'outline-btn']] as $st => [$lb, $cl]): ?>
                        <form class="inline-form" method="post"><?= csrfField() ?>
                            <input type="hidden" name="aksi" value="status_booking"><input type="hidden" name="id_booking" value="<?= (int) $pilih['id_booking'] ?>"><input type="hidden" name="status" value="<?= $st ?>">
                            <button class="<?= $cl ?>"><?= $lb ?></button></form>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($pilih['status_booking'] === 'dikonfirmasi'): ?>
                <form method="post" style="margin-top:14px"><?= csrfField() ?>
                    <input type="hidden" name="aksi" value="status_booking"><input type="hidden" name="id_booking" value="<?= (int) $pilih['id_booking'] ?>"><input type="hidden" name="status" value="selesai">
                    <button class="btn">Tandai selesai</button></form>
            <?php endif; ?>
        <?php endif; ?>
    </aside>
</div>
