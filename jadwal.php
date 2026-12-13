<?php
// Kelola Jadwal: kalender bulanan. Status slot: Tersedia / Nonaktif / Dipesan.
$bulan = $_GET['bulan'] ?? date('Y-m');
$dm = DateTime::createFromFormat('!Y-m', $bulan);
if (!$dm || $dm->format('Y-m') !== $bulan) {
    $dm = new DateTime('first day of this month');
}
$bulan = $dm->format('Y-m');
$awal = $bulan . '-01';
$hariDalamBulan = (int) $dm->format('t');
$akhir = $bulan . '-' . sprintf('%02d', $hariDalamBulan);
$prev = (clone $dm)->modify('-1 month')->format('Y-m');
$next = (clone $dm)->modify('+1 month')->format('Y-m');
$namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$judulBulan = $namaBulan[(int) $dm->format('n')] . ' ' . $dm->format('Y');

$s = $pdo->prepare("SELECT j.*, (SELECT COUNT(*) FROM booking b WHERE b.id_jadwal=j.id_jadwal AND b.status_booking<>'dibatalkan') AS dipesan
    FROM jadwal_ketersediaan j WHERE j.id_vendor=? AND j.tanggal BETWEEN ? AND ? ORDER BY j.tanggal, j.waktu_mulai");
$s->execute([$id, $awal, $akhir]);
$perHari = [];
foreach ($s->fetchAll() as $j) {
    $j['status'] = $j['dipesan'] > 0 ? 'dipesan' : ((int) $j['status_aktif'] === 1 ? 'tersedia' : 'nonaktif');
    $perHari[$j['tanggal']][] = $j;
}
$labelStatus = ['tersedia' => 'Tersedia', 'nonaktif' => 'Nonaktif', 'dipesan' => 'Dipesan'];

$pilihTgl = $_GET['tanggal'] ?? '';
$dt = DateTime::createFromFormat('Y-m-d', $pilihTgl);
if (!$dt || $dt->format('Y-m-d') !== $pilihTgl || substr($pilihTgl, 0, 7) !== $bulan) {
    $pilihTgl = ($bulan === date('Y-m')) ? date('Y-m-d') : $awal;
}
$slotHari = $perHari[$pilihTgl] ?? [];
$editSlot = null;
if (isset($_GET['edit_slot'])) {
    foreach ($slotHari as $sl) {
        if ((int) $sl['id_jadwal'] === (int) $_GET['edit_slot'] && $sl['status'] !== 'dipesan') { $editSlot = $sl; }
    }
}
$lampau = $pilihTgl < date('Y-m-d');
$offset = (int) $dm->format('N') - 1; // Senin = 0
$u = fn(array $x) => '?' . http_build_query(['menu' => 'jadwal'] + $x);
?>
<div class="v-card-head">
    
</div>
<div class="cal-legend"><span class="slot-chip tersedia">Tersedia</span><span class="slot-chip nonaktif">Nonaktif</span><span class="slot-chip dipesan">Dipesan</span></div>

<div class="v-schedule">
    <section class="v-card cal-card">
        <div class="cal-nav">
            <a class="outline-btn" href="<?= e($u(['bulan' => $prev])) ?>" aria-label="Bulan sebelumnya">‹</a>
            <h2><?= e($judulBulan) ?></h2>
            <a class="outline-btn" href="<?= e($u(['bulan' => $next])) ?>" aria-label="Bulan berikutnya">›</a>
        </div>
        <div class="cal-grid">
            <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h): ?><div class="cal-dow"><?= $h ?></div><?php endforeach; ?>
            <?php for ($i = 0; $i < $offset; $i++): ?><div class="cal-cell empty"></div><?php endfor; ?>
            <?php for ($d = 1; $d <= $hariDalamBulan; $d++):
                $tg = $bulan . '-' . sprintf('%02d', $d);
                $sl = $perHari[$tg] ?? [];
                $cls = 'cal-cell' . ($tg === $pilihTgl ? ' selected' : '') . ($tg === date('Y-m-d') ? ' today' : '') . ($tg < date('Y-m-d') ? ' past' : ''); ?>
                <a class="<?= $cls ?>" href="<?= e($u(['bulan' => $bulan, 'tanggal' => $tg])) ?>">
                    <span class="cal-day"><?= $d ?></span>
                    <?php foreach (array_slice($sl, 0, 3) as $x): ?>
                        <span class="slot-chip <?= $x['status'] ?>" title="<?= e($labelStatus[$x['status']]) ?>"><?= e(substr($x['waktu_mulai'], 0, 5)) ?> <?= e($labelStatus[$x['status']]) ?></span>
                    <?php endforeach; ?>
                    <?php if (count($sl) > 3): ?><span class="cal-more">+<?= count($sl) - 3 ?> lagi</span><?php endif; ?>
                </a>
            <?php endfor; ?>
        </div>
    </section>

    <aside>
        <section class="v-card" style="margin-top:0">
            <h2><?= e(tgl($pilihTgl)) ?></h2>
            <?php if (!$slotHari): ?><p class="muted small">Belum ada slot pada tanggal ini.</p><?php endif; ?>
            <ul class="slot-rows">
                <?php foreach ($slotHari as $x): ?>
                    <li>
                        <div><strong><?= e(substr($x['waktu_mulai'], 0, 5)) ?>–<?= e(substr($x['waktu_akhir'], 0, 5)) ?></strong>
                            <span class="slot-chip <?= $x['status'] ?>"><?= e($labelStatus[$x['status']]) ?></span></div>
                        <?php if ($x['status'] !== 'dipesan'): ?>
                            <div class="inline-actions">
                                <a class="outline-btn" href="<?= e($u(['bulan' => $bulan, 'tanggal' => $pilihTgl, 'edit_slot' => $x['id_jadwal']])) ?>#form-slot">Ubah</a>
                                <form class="inline-form" method="post"><?= csrfField() ?><input type="hidden" name="aksi" value="jadwal_toggle"><input type="hidden" name="id_jadwal" value="<?= (int) $x['id_jadwal'] ?>">
                                    <button class="outline-btn"><?= $x['status'] === 'tersedia' ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                                <form class="inline-form" method="post" onsubmit="return confirm('Hapus slot ini?')"><?= csrfField() ?><input type="hidden" name="aksi" value="jadwal_hapus"><input type="hidden" name="id_jadwal" value="<?= (int) $x['id_jadwal'] ?>">
                                    <button class="outline-btn">Hapus</button></form>
                            </div>
                        <?php else: ?><small class="muted">Sudah dibooking pelanggan</small><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <form id="form-slot" method="post" class="v-card v-form"><?= csrfField() ?>
            <input type="hidden" name="aksi" value="jadwal_simpan">
            <input type="hidden" name="id_jadwal" value="<?= e($editSlot['id_jadwal'] ?? '') ?>">
            <h2><?= $editSlot ? 'Ubah Slot' : 'Tambah Slot' ?></h2>
            <?php if ($lampau && !$editSlot): ?>
                <p class="muted small">Tanggal sudah lewat. Pilih tanggal hari ini atau setelahnya untuk menambah slot.</p>
            <?php else: ?>
                <label for="j-tgl">Tanggal</label><input id="j-tgl" type="date" name="tanggal" min="<?= date('Y-m-d') ?>" required value="<?= e($editSlot['tanggal'] ?? $pilihTgl) ?>">
                <div class="v-grid">
                    <div><label for="j-m">Jam mulai</label><input id="j-m" type="time" name="waktu_mulai" required value="<?= e(substr($editSlot['waktu_mulai'] ?? '08:00', 0, 5)) ?>"></div>
                    <div><label for="j-a">Jam akhir</label><input id="j-a" type="time" name="waktu_akhir" required value="<?= e(substr($editSlot['waktu_akhir'] ?? '17:00', 0, 5)) ?>"></div>
                </div>
                <label class="check"><input type="checkbox" name="aktif" value="1" <?= (!$editSlot || (int) $editSlot['status_aktif'] === 1) ? 'checked' : '' ?>> Aktif (bisa dipilih pelanggan)</label>
                <div class="form-actions"><button class="btn" type="submit">Simpan slot</button>
                    <?php if ($editSlot): ?><a class="outline-btn" href="<?= e($u(['bulan' => $bulan, 'tanggal' => $pilihTgl])) ?>">Batal</a><?php endif; ?></div>
            <?php endif; ?>
        </form>
    </aside>
</div>
