<?php
$s = $pdo->prepare('SELECT id_layanan,nama FROM layanan WHERE id_vendor=? ORDER BY nama');
$s->execute([$id]);
$services = $s->fetchAll();
$s = $pdo->prepare('SELECT dl.*, l.nama AS layanan FROM detail_layanan dl JOIN layanan l ON l.id_layanan=dl.id_layanan WHERE l.id_vendor=? ORDER BY l.nama, dl.harga');
$s->execute([$id]);
$rows = $s->fetchAll();
$edit = null;
$fotoList = [];
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT dl.* FROM detail_layanan dl JOIN layanan l ON l.id_layanan=dl.id_layanan WHERE dl.id_detail_layanan=? AND l.id_vendor=?');
    $s->execute([(int) $_GET['edit'], $id]);
    $edit = $s->fetch() ?: null;
    if ($edit) {
        $s = $pdo->prepare('SELECT id_gambar,url_gambar FROM gambar WHERE id_detail_layanan=? ORDER BY id_gambar');
        $s->execute([$edit['id_detail_layanan']]);
        $fotoList = $s->fetchAll();
    }
}
?>
<div class="v-card-head">
    <a href="?menu=paket#form" class="btn">+ Tambah Paket</a>
</div>
<div class="table-wrap"><table class="table">
    <tr><th>Layanan</th><th>Nama Paket</th><th>Durasi</th><th>Harga</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= e($r['layanan']) ?></td><td><?= e($r['nama_paket']) ?></td><td><?= e($r['durasi']) ?></td><td><?= rp($r['harga']) ?></td>
            <td><span class="<?= e(statusClass($r['status'])) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
            <td><div class="inline-actions">
                <a class="outline-btn" href="?menu=paket&edit=<?= (int) $r['id_detail_layanan'] ?>#form">Edit</a>
                <form class="inline-form" method="post" onsubmit="return confirm('Hapus paket ini?')"><?= csrfField() ?>
                    <input type="hidden" name="aksi" value="paket_hapus"><input type="hidden" name="id_detail_layanan" value="<?= (int) $r['id_detail_layanan'] ?>">
                    <button class="outline-btn">Hapus</button></form>
            </div></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty-cell">Belum ada paket.</td></tr><?php endif; ?>
</table></div>

<form id="form" method="post" enctype="multipart/form-data" class="v-card v-form"><?= csrfField() ?>
    <input type="hidden" name="aksi" value="paket_simpan">
    <input type="hidden" name="id_detail_layanan" value="<?= e($edit['id_detail_layanan'] ?? '') ?>">
    <h2><?= $edit ? 'Ubah Paket' : 'Tambah Paket' ?></h2>
    <?php if (!$services): ?><p class="muted">Buat layanan terlebih dahulu di menu <a href="?menu=layanan">Layanan</a>.</p><?php else: ?>
    <div class="v-grid">
        <div><label for="p-lay">Layanan</label>
            <select id="p-lay" name="id_layanan" required>
                <?php foreach ($services as $sv): ?><option value="<?= (int) $sv['id_layanan'] ?>" <?= (int) ($edit['id_layanan'] ?? 0) === (int) $sv['id_layanan'] ? 'selected' : '' ?>><?= e($sv['nama']) ?></option><?php endforeach; ?>
            </select></div>
        <div><label for="p-nama">Nama paket</label><input id="p-nama" name="nama_paket" required maxlength="100" value="<?= e($edit['nama_paket'] ?? '') ?>"></div>
        <div><label for="p-harga">Harga (Rp)</label><input id="p-harga" type="number" name="harga" min="1" step="1000" required value="<?= e(isset($edit['harga']) ? (int) $edit['harga'] : '') ?>"></div>
        <div><label for="p-dur">Durasi</label><input id="p-dur" name="durasi" required maxlength="50" placeholder="mis. 8 jam" value="<?= e($edit['durasi'] ?? '') ?>"></div>
    </div>
    <label for="p-desc">Deskripsi</label><textarea id="p-desc" name="deskripsi" rows="3"><?= e($edit['deskripsi'] ?? '') ?></textarea>
    <label>Status</label>
    <label class="check"><input type="checkbox" name="aktif" value="1" <?= (!$edit || $edit['status'] === 'aktif') ? 'checked' : '' ?>> Aktif (bisa dipesan)</label>
    <label>Foto paket</label>
    <?php $kembali = 'paket'; $editId = $edit['id_detail_layanan'] ?? 0; require __DIR__ . '/_foto.php'; ?>
    <input type="file" name="foto[]" multiple accept=".jpg,.jpeg,.png,.webp">
    <p class="muted small">Boleh memilih beberapa foto. JPG, PNG, atau WEBP, maksimal 2 MB per foto.</p>
    <div class="form-actions"><button class="btn" type="submit">Simpan</button><a class="outline-btn" href="?menu=paket">Batal</a></div>
    <?php endif; ?>
</form>
