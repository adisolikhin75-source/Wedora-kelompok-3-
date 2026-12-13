<?php
$s = $pdo->prepare('SELECT * FROM layanan WHERE id_vendor=? ORDER BY tanggal_dibuat DESC, id_layanan DESC');
$s->execute([$id]);
$rows = $s->fetchAll();
$edit = null;
$fotoList = [];
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM layanan WHERE id_layanan=? AND id_vendor=?');
    $s->execute([(int) $_GET['edit'], $id]);
    $edit = $s->fetch() ?: null;
    if ($edit) {
        $s = $pdo->prepare('SELECT id_gambar,url_gambar FROM gambar WHERE id_layanan=? ORDER BY id_gambar');
        $s->execute([$edit['id_layanan']]);
        $fotoList = $s->fetchAll();
    }
}
$kategori = KATEGORI_LAYANAN;
if ($edit && !in_array($edit['kategori'], $kategori, true)) {
    $kategori[] = $edit['kategori']; // nilai lama dari data sebelumnya tetap tampil
}
?>
<div class="v-card-head v-card-head-right">
    <a href="?menu=layanan#form" class="btn">+ Tambah Layanan</a>
</div>
<div class="table-wrap"><table class="table">
    <tr><th>Nama Layanan</th><th>Kategori</th><th>Tipe Sewa</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= e($r['nama']) ?></td><td><?= e($r['kategori']) ?></td><td><?= e($r['tipe_sewa']) ?></td>
            <td><span class="<?= e(statusClass($r['status'])) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
            <td><div class="inline-actions">
                <a class="outline-btn" href="?menu=layanan&edit=<?= (int) $r['id_layanan'] ?>#form">Edit</a>
                <form class="inline-form" method="post" onsubmit="return confirm('Hapus layanan ini beserta paket dan fotonya?')"><?= csrfField() ?>
                    <input type="hidden" name="aksi" value="layanan_hapus"><input type="hidden" name="id_layanan" value="<?= (int) $r['id_layanan'] ?>">
                    <button class="outline-btn">Hapus</button></form>
            </div></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty-cell">Belum ada layanan. Tambahkan layanan pertama Anda di bawah.</td></tr><?php endif; ?>
</table></div>

<form id="form" method="post" enctype="multipart/form-data" class="v-card v-form"><?= csrfField() ?>
    <input type="hidden" name="aksi" value="layanan_simpan">
    <input type="hidden" name="id_layanan" value="<?= e($edit['id_layanan'] ?? '') ?>">
    <h2><?= $edit ? 'Ubah Layanan' : 'Tambah Layanan' ?></h2>
    <div class="v-grid">
        <div><label for="f-nama">Nama layanan</label><input id="f-nama" name="nama" maxlength="100" required value="<?= e($edit['nama'] ?? '') ?>"></div>
        <div><label for="f-kat">Kategori</label>
            <select id="f-kat" name="kategori" required>
                <option value="">— Pilih kategori —</option>
                <?php foreach ($kategori as $k): ?><option value="<?= e($k) ?>" <?= ($edit['kategori'] ?? '') === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
            </select></div>
        <div><label for="f-tipe">Tipe sewa</label>
            <select id="f-tipe" name="tipe_sewa">
                <?php foreach (['per paket', 'per jam', 'per hari'] as $t): ?><option <?= ($edit['tipe_sewa'] ?? 'per paket') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
            </select></div>
        <div><label>Status</label>
            <label class="check"><input type="checkbox" name="aktif" value="1" <?= (!$edit || $edit['status'] === 'aktif') ? 'checked' : '' ?>> Aktif (tampil di katalog)</label></div>
    </div>
    <label>Foto layanan</label>
    <?php $kembali = 'layanan'; $editId = $edit['id_layanan'] ?? 0; require __DIR__ . '/_foto.php'; ?>
    <input type="file" name="foto[]" multiple accept=".jpg,.jpeg,.png,.webp">
    <p class="muted small">Boleh memilih beberapa foto. JPG, PNG, atau WEBP, maksimal 2 MB per foto.</p>
    <div class="form-actions"><button class="btn" type="submit">Simpan</button><a class="outline-btn" href="?menu=layanan">Batal</a></div>
</form>
