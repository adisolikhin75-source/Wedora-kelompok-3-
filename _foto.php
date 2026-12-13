<?php
// Komponen: daftar foto yang sudah ada + tombol hapus per foto. Variabel: $fotoList, $kembali, $editId.
if (!empty($fotoList)): ?>
    <div class="foto-grid">
        <?php foreach ($fotoList as $f): ?>
            <div class="foto-item">
                <img src="../<?= e($f['url_gambar']) ?>" alt="Foto">
                <form method="post" onsubmit="return confirm('Hapus foto ini?')"><?= csrfField() ?>
                    <input type="hidden" name="aksi" value="foto_hapus"><input type="hidden" name="id_gambar" value="<?= (int) $f['id_gambar'] ?>">
                    <input type="hidden" name="kembali" value="<?= e($kembali) ?>"><input type="hidden" name="edit" value="<?= (int) $editId ?>">
                    <button type="submit" class="foto-hapus" aria-label="Hapus foto">×</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
