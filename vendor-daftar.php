<?php
session_start();
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/includes/functions.php';
requireLogin();
$cek=$pdo->prepare('SELECT id_vendor FROM vendor WHERE id_pengguna=? LIMIT 1');
$cek->execute([$_SESSION['user']['id']]);
if($cek->fetchColumn()){header('Location: vendor/index.php');exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!csrfValid()){setFlash('Sesi formulir tidak valid. Silakan coba lagi.');header('Location: vendor-daftar.php');exit;}
 $nama=trim($_POST['nama']??'');$telepon=trim($_POST['telepon']??'');$alamat=trim($_POST['alamat']??'');$deskripsi=trim($_POST['deskripsi']??'');
 if($nama===''||$alamat===''||$telepon===''||$deskripsi==='') setFlash('Lengkapi seluruh data vendor.');
 else {
  $foto=null;
  if(!empty($_FILES['foto']['name'])){
   $ext=strtolower(pathinfo($_FILES['foto']['name'],PATHINFO_EXTENSION));
   if(!in_array($ext,['jpg','jpeg','png','webp'],true)||$_FILES['foto']['size']>2*1024*1024||@getimagesize($_FILES['foto']['tmp_name'])===false){setFlash('Foto harus JPG, PNG, atau WEBP maksimal 2 MB.');header('Location: vendor-daftar.php');exit;}
   $dir=__DIR__.'/uploads/vendor/';if(!is_dir($dir))mkdir($dir,0775,true);
   $name='vendor_'.$_SESSION['user']['id'].'_'.bin2hex(random_bytes(5)).'.'.$ext;
   if(move_uploaded_file($_FILES['foto']['tmp_name'],$dir.$name))$foto='uploads/vendor/'.$name;
  }
  $q=$pdo->prepare('INSERT INTO vendor (id_pengguna,nama,deskripsi,alamat,foto_profil,telepon,tanggal_dibuat) VALUES (?,?,?,?,?,?,NOW())');
  $q->execute([$_SESSION['user']['id'],$nama,$deskripsi,$alamat,$foto,$telepon]);
  $_SESSION['flash']='Pendaftaran vendor berhasil. Selamat datang di panel vendor Wedora!';
  header('Location: vendor/index.php');exit;
 }
}
$flash=getFlash();$pageTitle='Daftar Menjadi Vendor | Wedora';require __DIR__.'/includes/header.php';require __DIR__.'/includes/navbar.php';
?>
<main class="page" style="max-width:760px">
 <p class="eyebrow">GABUNG BERSAMA WEDORA</p><h1>Daftar Menjadi Vendor</h1>
 <p class="muted">Lengkapi profil bisnis Anda. Akun pengguna ini akan mendapatkan akses ke panel vendor setelah formulir berhasil disimpan.</p>
 <?php if($flash):?><div class="form-alert"><?=e($flash)?></div><?php endif;?>
 <form method="post" enctype="multipart/form-data" class="card form-stack">
  <?=csrfField()?>
  <label for="v-nama">Nama vendor / usaha</label>
  <input id="v-nama" name="nama" maxlength="100" required value="<?=e($_POST['nama']??'')?>">

  <label for="v-telp">Nomor telepon vendor</label>
  <input id="v-telp" name="telepon" maxlength="20" required value="<?=e($_POST['telepon']??($_SESSION['user']['telepon']??''))?>">

  <label for="v-alamat">Alamat usaha</label>
  <textarea id="v-alamat" name="alamat" rows="3" required><?=e($_POST['alamat']??'')?></textarea>

  <label for="v-desk">Deskripsi usaha</label>
  <textarea id="v-desk" name="deskripsi" rows="4" required placeholder="Jelaskan layanan dan keunggulan usaha Anda..."><?=e($_POST['deskripsi']??'')?></textarea>

  <label for="v-foto">Foto profil / logo usaha (opsional)</label>
  <input id="v-foto" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp">
  <p class="muted small">Format JPG, PNG, WEBP. Maksimal 2 MB.</p>

  <div style="display:flex;gap:10px;margin-top:18px"><button class="btn" type="submit">Daftar sebagai Vendor</button><a class="outline-btn" href="index.php">Batal</a></div>
 </form>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>