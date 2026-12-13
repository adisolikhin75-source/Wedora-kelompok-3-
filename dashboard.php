<?php
$hitung = function (string $sql) use ($pdo, $id): int {
    $s = $pdo->prepare($sql);
    $s->execute([$id]);
    return (int) $s->fetchColumn();
};
$base = 'SELECT COUNT(*) FROM booking b JOIN jadwal_ketersediaan j ON j.id_jadwal=b.id_jadwal WHERE j.id_vendor=? AND b.status_booking=';
$pending = $hitung($base . "'pending'");
$confirmed = $hitung($base . "'dikonfirmasi'");
$services = $hitung('SELECT COUNT(*) FROM layanan WHERE id_vendor=?');
$packages = $hitung('SELECT COUNT(*) FROM detail_layanan dl JOIN layanan l ON l.id_layanan=dl.id_layanan WHERE l.id_vendor=?');
$s = $pdo->prepare('SELECT b.id_booking,b.nama_pemesan,b.tanggal_booking,b.status_booking,dl.nama_paket,b.total_harga
    FROM booking b JOIN jadwal_ketersediaan j ON j.id_jadwal=b.id_jadwal
    JOIN detail_layanan dl ON dl.id_detail_layanan=b.id_detail_layanan
    WHERE j.id_vendor=? ORDER BY b.tanggal_dibuat DESC, b.id_booking DESC LIMIT 5');
$s->execute([$id]);
$terbaru = $s->fetchAll();
?>

<div class="vendor-stats">
    <div><small>Pesanan Pending</small><b><?= $pending ?></b></div>
    <div><small>Dikonfirmasi</small><b><?= $confirmed ?></b></div>
    <div><small>Layanan</small><b><?= $services ?></b></div>
    <div><small>Paket</small><b><?= $packages ?></b></div>
</div>
<section class="v-card">
    <div class="v-card-head"><h2>Pesanan Terbaru</h2><a class="outline-btn small" href="?menu=pesanan">Lihat semua</a></div>
    <div class="table-wrap"><table class="table">
        <tr><th>ID</th><th>Pemesan</th><th>Paket</th><th>Tanggal</th><th>Total</th><th>Status</th></tr>
        <?php foreach ($terbaru as $r): ?>
            <tr>
                <td><a href="?menu=pesanan&id=<?= (int) $r['id_booking'] ?>">#<?= (int) $r['id_booking'] ?></a></td>
                <td><?= e($r['nama_pemesan']) ?></td><td><?= e($r['nama_paket']) ?></td>
                <td><?= e(tgl($r['tanggal_booking'])) ?></td><td><?= rp($r['total_harga']) ?></td>
                <td><span class="<?= e(statusClass($r['status_booking'])) ?>"><?= e(ucfirst($r['status_booking'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$terbaru): ?><tr><td colspan="6" class="empty-cell">Belum ada pesanan masuk.</td></tr><?php endif; ?>
    </table></div>
</section>
