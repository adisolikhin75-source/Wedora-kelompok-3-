<?php
$s = $pdo->prepare('SELECT * FROM notifikasi WHERE id_pengguna=? ORDER BY tanggal_dibuat DESC, id_notifikasi DESC LIMIT 100');
$s->execute([(int) $vendor['id_pengguna']]);
$rows = $s->fetchAll();
?>
<div class="v-card-head">
    <h1>Notifikasi</h1>
    <form method="post"><?= csrfField() ?><input type="hidden" name="aksi" value="notif_baca_semua"><button class="outline-btn">Tandai semua dibaca</button></form>
</div>
<div class="v-card"><ul class="notif-list">
    <?php foreach ($rows as $r): ?>
        <li class="<?= !$r['status_dibaca'] ? 'unread' : '' ?>"><div><strong><?= e($r['judul']) ?></strong><p><?= e($r['pesan']) ?></p></div>
            <time><?= e(tgl($r['tanggal_dibuat'])) ?> <?= e(substr($r['tanggal_dibuat'], 11, 5)) ?></time></li>
    <?php endforeach; ?>
    <?php if (!$rows): ?><li class="empty-cell">Belum ada notifikasi.</li><?php endif; ?>
</ul></div>
