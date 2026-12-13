<?php
// Parameter pencarian dan filter.
$q = trim($_GET['q'] ?? '');
$cat = trim($_GET['kategori'] ?? '');
$date = trim($_GET['tanggal'] ?? '');

// Query utama katalog layanan.
$sql = "
    SELECT
        l.id_layanan,
        l.nama,
        l.kategori,
        l.tipe_sewa,
        v.nama AS vendor,
        v.alamat,
        (
            SELECT dl.harga
            FROM detail_layanan dl
            WHERE dl.id_layanan = l.id_layanan
              AND dl.status = 'aktif'
            ORDER BY dl.harga ASC
            LIMIT 1
        ) AS harga,
        (
            SELECT dl.id_detail_layanan
            FROM detail_layanan dl
            WHERE dl.id_layanan = l.id_layanan
              AND dl.status = 'aktif'
            ORDER BY dl.harga ASC
            LIMIT 1
        ) AS detail_id,
        (
            SELECT g.url_gambar
            FROM gambar g
            WHERE g.id_layanan = l.id_layanan
            LIMIT 1
        ) AS foto
    FROM layanan l
    INNER JOIN vendor v ON v.id_vendor = l.id_vendor
    WHERE l.status = 'aktif'
      AND EXISTS (
          SELECT 1
          FROM detail_layanan dl
          WHERE dl.id_layanan = l.id_layanan
            AND dl.status = 'aktif'
      )
";

$params = [];

// Filter kata kunci.
if ($q !== '') {
    $sql .= "
        AND (
            l.nama LIKE ?
            OR v.nama LIKE ?
            OR l.kategori LIKE ?
        )
    ";

    $keyword = "%{$q}%";
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

// Filter kategori.
if ($cat !== '') {
    $sql .= " AND l.kategori = ? ";
    $params[] = $cat;
}

$sql .= " ORDER BY l.id_layanan DESC ";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Filter tanggal ketersediaan.
if ($date !== '') {
    $availabilityStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM jadwal_ketersediaan j
        INNER JOIN layanan l ON l.id_vendor = j.id_vendor
        WHERE l.id_layanan = ?
          AND j.tanggal = ?
          AND j.status_aktif = 1
          AND NOT EXISTS (
              SELECT 1
              FROM booking b
              WHERE b.id_jadwal = j.id_jadwal
                AND b.status_booking <> 'dibatalkan'
          )
    ");

    $items = array_values(array_filter(
        $items,
        function ($item) use ($availabilityStmt, $date) {
            $availabilityStmt->execute([
                $item['id_layanan'],
                $date
            ]);

            return (int) $availabilityStmt->fetchColumn() > 0;
        }
    ));
}

$cats = array_merge(['Semua'], KATEGORI_LAYANAN);
?>

<main class="catalog-page">
    <main class="catalog-page">
    <section class="catalog-hero">
        <div class="catalog-hero-inner">
            <h1>Temukan Layanan Pernikahan</h1>

            <form class="search-panel" method="GET" action="index.php">
                <div class="search-field">
                    <input type="text" name="q" value="<?= e($q) ?>"
                           placeholder="Cari nama layanan atau kategori...">
                </div>
                <select name="kategori" aria-label="Pilih kategori">
                    <option value="">Semua kategori</option>
                    <?php foreach (array_slice($cats, 1) as $c): ?>
                        <option value="<?= e($c) ?>" <?= ($cat === $c) ? 'selected' : '' ?>>
                            <?= e($c) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="tanggal" value="<?= e($date) ?>" aria-label="Tanggal">
                <button type="submit" class="btn">Cari</button>
            </form>
        </div>
    </section>

     <section id="katalog" class="catalog">
        <div class="chips">
            <?php foreach ($cats as $c): ?>
                <?php
                $isSelected = (($c === 'Semua' && $cat === '') || $cat === $c);
                $categoryUrl = ($c === 'Semua')
                    ? 'index.php#katalog'
                    : 'index.php?kategori=' . urlencode($c) . '#katalog';
                ?>
                <a class="chip <?= $isSelected ? 'selected' : '' ?>" href="<?= e($categoryUrl) ?>">
                    <?= e($c) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="catalog-meta">
            <h2>Rekomendasi untukmu</h2>
            <span><?= count($items) ?> layanan tersedia</span>
        </div>

        <div class="service-grid">
            <?php foreach ($items as $it): ?>
                <article class="service-card">
                    <a class="service-image" href="layanan.php?id=<?= (int) $it['id_layanan'] ?>">
                        <img src="<?= e($it['foto'] ?: 'https://images.unsplash.com/photo-1519741497674-611481863552?w=900') ?>"
                             alt="<?= e($it['nama']) ?>">
                    </a>
                    <div class="service-info">
                        <h3><?= e($it['nama']) ?></h3>
                        <p class="vendor-name"><?= e($it['vendor']) ?> <span>· <?= e($it['kategori']) ?></span></p>
                        <p class="starting">Mulai dari <strong><?= rp($it['harga']) ?></strong></p>
                        <a class="outline-btn" href="layanan.php?id=<?= (int) $it['id_layanan'] ?>">Lihat Detail</a>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (empty($items)): ?>
                <div class="empty-state">Belum ada layanan yang sesuai. Coba ubah kata kunci atau kategori pencarian.</div>
            <?php endif; ?>
        </div>
        <p class="search-hint">Pencarian berdasarkan nama layanan atau kategori. Jika tidak ditemukan, sistem menampilkan hasil kosong.</p>
    </section>
</main>
