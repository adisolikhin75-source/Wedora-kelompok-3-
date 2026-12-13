<h1>Profil Vendor</h1>
<p class="muted">Informasi ini ditampilkan kepada calon pelanggan di katalog Wedora.</p>
<form method="post" enctype="multipart/form-data" class="v-card v-form"><?= csrfField() ?>
    <input type="hidden" name="aksi" value="profil_simpan">
    <div class="v-profile-photo"><?php if ($vendor['foto_profil']): ?><img src="../<?= e($vendor['foto_profil']) ?>" alt="Foto vendor"><?php else: ?><span><?= e(strtoupper(substr($vendor['nama'], 0, 1))) ?></span><?php endif; ?></div>
    <label for="v-foto">Ganti foto profil / logo</label><input id="v-foto" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp">
    <label for="v-nama">Nama vendor</label><input id="v-nama" name="nama" maxlength="100" required value="<?= e($vendor['nama']) ?>">
    <label for="v-tel">Telepon</label><input id="v-tel" name="telepon" maxlength="20" required value="<?= e($vendor['telepon']) ?>">
    <label for="v-al">Alamat</label><textarea id="v-al" name="alamat" rows="3" required><?= e($vendor['alamat']) ?></textarea>
    <label for="v-ds">Deskripsi usaha</label><textarea id="v-ds" name="deskripsi" rows="4" required><?= e($vendor['deskripsi']) ?></textarea>
    <div class="form-actions"><button class="btn" type="submit">Simpan perubahan</button><a class="outline-btn" href="?menu=profil">Batal</a></div>
</form>
