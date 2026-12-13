<?php
// Proses registrasi akun pelanggan.
if (($_GET['page'] ?? '') === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || mb_strlen($nama) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || mb_strlen($email) > 100 || !preg_match('/^[0-9+\\- ]{8,20}$/', $telepon)
        || strlen($password) < 8 || $password !== $konfirmasi) {
        $_SESSION['flash'] = 'Periksa kembali data registrasi. Password minimal 8 karakter dan harus sama.';
        header('Location: index.php?page=register');
        exit;
    }

    $check = $pdo->prepare("SELECT id_pengguna FROM pengguna WHERE email = ? LIMIT 1");
    $check->execute([$email]);
    if ($check->fetch()) {
        $_SESSION['flash'] = 'Email sudah terdaftar. Silakan masuk.';
        header('Location: index.php?page=register');
        exit;
    }

    $insert = $pdo->prepare("INSERT INTO pengguna (nama, email, password, telepon) VALUES (?, ?, ?, ?)");
    $insert->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT), $telepon]);
    $_SESSION['flash'] = 'Registrasi berhasil. Silakan masuk menggunakan akun baru.';
    header('Location: index.php?page=login');
    exit;
}

// Proses login hanya dijalankan saat form login dikirim.
if (
    ($_GET['page'] ?? '') === 'login' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT id_pengguna, nama, email, telepon, password
         FROM pengguna
         WHERE email = ?
         LIMIT 1"
    );

    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'      => $user['id_pengguna'],
            'nama'    => $user['nama'],
            'email'   => $user['email'],
            'telepon' => $user['telepon'],
        ];

        // Kembali ke halaman asal (mis. halaman booking) bila ada.
        $next = $_SESSION['redirect_after'] ?? 'index.php';
        unset($_SESSION['redirect_after']);

        if (!preg_match('/^(vendor\/)?[a-z_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $next)) {
            $next = 'index.php';
        }

        header('Location: ' . $next);
        exit;
    }

    $_SESSION['flash'] = 'Email atau password salah.';
    header('Location: index.php?page=login');
    exit;
}
