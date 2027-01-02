<?php
/**
 * Fungsi bantu halaman publik, dipakai bersama oleh index.php dan
 * article_filter.php agar kartu artikel selalu tampil sama.
 */

// escape output HTML
function e(?string $teks): string {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

const NAMA_BULAN = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const PESAN_ARTIKEL_KOSONG = 'Belum ada artikel. Cerita berikutnya segera menyusul.';

const LABEL_MOOD = [
    'positif' => 'Positif',
    'netral'  => 'Netral',
    'negatif' => 'Negatif',
    'belum'   => 'Belum dianalisis',
];

const IKON_MOOD = [
    'positif' => 'bi-emoji-smile',
    'netral'  => 'bi-emoji-neutral',
    'negatif' => 'bi-emoji-frown',
    'belum'   => 'bi-circle',
];

// contoh: 13 Juni 2023
function tanggal_indonesia(string $tanggal): string {
    $waktu = strtotime($tanggal);
    return date('j', $waktu) . ' ' . NAMA_BULAN[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
}

/**
 * Mengambil artikel terbaru beserta tag-nya. Jika $tag diisi,
 * hanya artikel dengan tag tersebut yang diambil.
 */
function ambil_artikel_publik(mysqli $conn, string $tag = ''): array {
    if ($tag === '') {
        $stmt = $conn->prepare("SELECT * FROM article ORDER BY tanggal DESC");
    } else {
        $stmt = $conn->prepare("SELECT article.*
                                FROM article
                                JOIN article_tags ON article_tags.article_id = article.id
                                JOIN tags ON tags.id = article_tags.tag_id
                                WHERE tags.nama = ?
                                ORDER BY article.tanggal DESC");
        $stmt->bind_param("s", $tag);
    }
    $stmt->execute();
    $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // kelompokkan tag berdasarkan id artikel
    $tags = [];
    $hasil = $conn->query("SELECT article_tags.article_id, tags.nama
                           FROM article_tags
                           JOIN tags ON tags.id = article_tags.tag_id
                           ORDER BY tags.nama");
    while ($row = $hasil->fetch_assoc()) {
        $tags[$row['article_id']][] = $row['nama'];
    }

    foreach ($daftar as &$artikel) {
        $artikel['tags'] = $tags[$artikel['id']] ?? [];
    }
    unset($artikel);

    return $daftar;
}

// mengambil nama tag yang dipakai minimal satu artikel
function ambil_tag_terpakai(mysqli $conn): array {
    $hasil = $conn->query("SELECT DISTINCT tags.nama
                           FROM tags
                           JOIN article_tags ON article_tags.tag_id = tags.id
                           ORDER BY tags.nama");
    return array_column($hasil->fetch_all(MYSQLI_ASSOC), 'nama');
}

// menampilkan semua kartu, atau pesan jika tidak ada artikel
function tampilkan_daftar_artikel(array $daftar, string $pesan_kosong): void {
    foreach ($daftar as $artikel) {
        tampilkan_kartu_artikel($artikel);
    }
    if (!$daftar) {
        echo '<div class="col-12 w-100"><p class="article-empty mb-0">' . e($pesan_kosong) . '</p></div>';
    }
}

// menampilkan satu kartu artikel
function tampilkan_kartu_artikel(array $artikel): void {
    $gambar = basename((string) $artikel['gambar']);
    $mood = (string) $artikel['mood'];
    $suasana = (string) $artikel['suasana'];
    $ringkasan = (string) $artikel['ringkasan'];
?>
        <div class="col">
          <article class="card article-card h-100">
            <?php if ($gambar !== ''): ?>
            <div class="article-photo">
              <img src="img/<?= e(rawurlencode($gambar)) ?>"
                  class="photo"
                  alt="<?= e($artikel['judul']) ?>"
                  loading="lazy">
              <span class="article-watermark">Dijepret using Vivo V25E</span>
            </div>
            <?php endif; ?>
            <div class="card-body">
              <p class="article-meta">
                  <?= e($artikel['tanggal']) ?>
              </p>
              <h3 class="card-title">
                  <?= e($artikel['judul']) ?>
              </h3>
              <?php if ($mood !== '' || $suasana !== ''): ?>
              <div class="article-moods">
                <?php if ($mood !== ''): ?>
                <span class="mood-badge mood-<?= e($mood) ?>"><i class="bi <?= e(IKON_MOOD[$mood] ?? IKON_MOOD['belum']) ?>" aria-hidden="true"></i><?= e(LABEL_MOOD[$mood] ?? $mood) ?></span>
                <?php endif; ?>
                <?php if ($suasana !== ''): ?>
                <span class="suasana-badge"><?= e($suasana) ?></span>
                <?php endif; ?>
              </div>
              <?php endif; ?>
              <p class="card-text">
                  <?= e($artikel['isi']) ?>
              </p>
              <?php if ($ringkasan !== ''): ?>
              <p class="article-tldr"><strong>TL;DR</strong> <?= e($ringkasan) ?></p>
              <?php endif; ?>
              <?php if ($artikel['tags']): ?>
              <div class="article-tags">
                <?php foreach ($artikel['tags'] as $tag): ?>
                <button type="button" class="tag-chip" data-tag="<?= e($tag) ?>">#<?= e($tag) ?></button>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
            </div>
            <div class="card-footer">
                Oleh <?= e($artikel['username']) ?>
            </div>
          </article>
        </div>
<?php
}

// daftar bulan (YYYY-MM) yang punya artikel, terbaru lebih dulu
function ambil_bulan_tersedia(mysqli $conn): array {
    $hasil = $conn->query("SELECT DISTINCT DATE_FORMAT(tanggal, '%Y-%m') AS bulan
                           FROM article
                           ORDER BY bulan DESC");
    return array_column($hasil->fetch_all(MYSQLI_ASSOC), 'bulan');
}

// contoh: 2023-09 menjadi September 2023
function bulan_indonesia(string $bulan): string {
    return NAMA_BULAN[(int) substr($bulan, 5, 2)] . ' ' . substr($bulan, 0, 4);
}

/**
 * Mengambil artikel pada satu bulan, dikelompokkan berdasarkan tanggal (1-31).
 * Satu tanggal bisa berisi beberapa artikel dengan mood berbeda.
 */
function ambil_mood_bulanan(mysqli $conn, string $bulan): array {
    $stmt = $conn->prepare("SELECT judul, mood, suasana, DAY(tanggal) AS hari
                            FROM article
                            WHERE DATE_FORMAT(tanggal, '%Y-%m') = ?
                            ORDER BY tanggal ASC");
    $stmt->bind_param("s", $bulan);
    $stmt->execute();
    $hasil = $stmt->get_result();

    $per_hari = [];
    while ($row = $hasil->fetch_assoc()) {
        $per_hari[(int) $row['hari']][] = [
            'judul'   => $row['judul'],
            'mood'    => $row['mood'] ?? 'belum',
            'suasana' => (string) $row['suasana'],
        ];
    }
    $stmt->close();

    return $per_hari;
}

// mengambil refleksi bulanan AI, atau string kosong jika belum ada
function ambil_refleksi(mysqli $conn, string $bulan): string {
    $stmt = $conn->prepare("SELECT ringkasan FROM monthly_reflections WHERE bulan = ?");
    $stmt->bind_param("s", $bulan);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (string) ($row['ringkasan'] ?? '');
}

// menampilkan grid kalender Senin-Minggu untuk satu bulan
function tampilkan_kalender_mood(string $bulan, array $per_hari): void {
    $awal = strtotime($bulan . '-01');
    $sel_kosong = (int) date('N', $awal) - 1;
    $jumlah_hari = (int) date('t', $awal);
    $nama_bulan = bulan_indonesia($bulan);
?>
        <div class="mood-calendar-grid">
          <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari): ?>
          <div class="mood-weekday"><?= $hari ?></div>
          <?php endforeach; ?>

          <?php for ($i = 0; $i < $sel_kosong; $i++): ?>
          <div class="mood-day-cell is-blank" aria-hidden="true"></div>
          <?php endfor; ?>

          <?php for ($tgl = 1; $tgl <= $jumlah_hari; $tgl++): ?>
          <?php if (empty($per_hari[$tgl])): ?>
          <div class="mood-day-cell"><span class="mood-day-number"><?= $tgl ?></span></div>
          <?php else: ?>
          <?php
          $keterangan = [];
          foreach ($per_hari[$tgl] as $artikel) {
              $keterangan[] = $artikel['judul'] . ' (' . LABEL_MOOD[$artikel['mood']] . ')';
          }
          ?>
          <button type="button" class="mood-day-cell"
                  title="<?= e(implode("\n", $keterangan)) ?>"
                  aria-label="<?= e($tgl . ' ' . $nama_bulan . ': ' . implode(', ', $keterangan)) ?>"
                  aria-expanded="false"
                  aria-controls="moodDetail<?= $tgl ?>">
            <span class="mood-day-number"><?= $tgl ?></span>
            <?php foreach ($per_hari[$tgl] as $artikel): ?>
            <span class="mood-marker mood-<?= e($artikel['mood']) ?>">
              <i class="bi <?= IKON_MOOD[$artikel['mood']] ?>" aria-hidden="true"></i>
              <span class="mood-marker-title"><?= e($artikel['judul']) ?></span>
            </span>
            <?php endforeach; ?>
          </button>
          <?php endif; ?>
          <?php endfor; ?>
        </div>

        <?php foreach ($per_hari as $tgl => $daftar): ?>
        <div class="mood-detail" id="moodDetail<?= $tgl ?>" hidden>
          <strong><?= $tgl ?> <?= e($nama_bulan) ?></strong>
          <ul>
            <?php foreach ($daftar as $artikel): ?>
            <li>
              <span class="mood-badge mood-<?= e($artikel['mood']) ?>"><i class="bi <?= IKON_MOOD[$artikel['mood']] ?>" aria-hidden="true"></i><?= LABEL_MOOD[$artikel['mood']] ?></span>
              <?php if ($artikel['suasana'] !== ''): ?>
              <span class="suasana-badge"><?= e($artikel['suasana']) ?></span>
              <?php endif; ?>
              <?= e($artikel['judul']) ?>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endforeach; ?>
<?php
}
