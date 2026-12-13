<?php
// Membuat akun admin pertama. Jalankan dari terminal:
//   php tools/buat_admin.php "Nama Admin" admin@contoh.com "PasswordMinimal8"
if (PHP_SAPI !== 'cli') { exit('Hanya dapat dijalankan dari terminal.'); }
require __DIR__ . '/../config/database.php';
[$_, $nama, $email, $pass] = $argv + [null, '', '', ''];
if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
    exit("Pemakaian: php tools/buat_admin.php \"Nama\" email@contoh.com \"password-min-8\"\n");
}
$pdo->prepare('INSERT INTO admin (nama,email,password,peran) VALUES (?,?,?,?)')->execute([$nama, $email, password_hash($pass, PASSWORD_DEFAULT), 'superadmin']);
echo "Admin '{$email}' dibuat.\n";
