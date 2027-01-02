<?php
//menyertakan code dari file koneksi
include "connection.php";
require_once "public_helper.php";

$daftar_artikel = ambil_artikel_publik($conn);
$daftar_tag = ambil_tag_terpakai($conn);

// bulan untuk kalender mood: pilihan pengunjung, atau bulan terbaru yang punya artikel
$bulan_tersedia = ambil_bulan_tersedia($conn);
$bulan_dipilih = $_GET['bulan'] ?? '';
if (!in_array($bulan_dipilih, $bulan_tersedia, true)) {
    $bulan_dipilih = $bulan_tersedia[0] ?? '';
}

$daftar_foto = $conn->query("SELECT * FROM gallery ORDER BY tanggal DESC")->fetch_all(MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
      Dino'sJEPRET | Daily Journal
    </title>

    <link rel="icon" type="image/png" href="img/logo-dino.png">

    <link 
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" 
      rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    
    <style>
    
    body { 
      color: #20231f; font-family: "DM Sans", sans-serif; 
    }
    .navbar { 
      min-height: 80px; background: #fff; 
    }
    .nav-brand { 
      color: #20231f; font-family: "Playfair Display", Georgia, serif; font-size: 1.5rem; 
    }
    .navbar .nav-link { 
      color: #454641; font-size: 1rem; 
    }

    .hero { 
      background: #f7d6da; 
    }
    .hero-inner { 
      max-width: 1696px; padding-top: 2rem !important; padding-bottom: 2rem !important; 
    }
    .hero-copy { 
      color: #626660; font-size: 1rem; line-height: 1.65; 
    }
    .hero-kicker { 
      color: #b46d4c; font-size: .9rem; font-weight: 700; letter-spacing: .18em; 
    }
    .hero-title { 
      font-family: "Playfair Display", Georgia, serif; font-size: clamp(2.8rem, 4vw, 4.5rem); line-height: 1.05; 
    }
    .hero-title em { 
      color: #b46d4c; font-weight: 500; 
    }
    .hero-link { 
      background: #202326; border-radius: 3rem; color: #fff; padding: .8rem 1.5rem; font-size: 1rem; 
    }
    .hero-link:hover { 
      background: #383b3d; color: #fff; 
    }
    .hero-image-wrap { 
      position: relative; max-width: 680px; margin-left: auto; 
    }
    .hero-image { 
      display: block; width: 100%; height: clamp(360px, 30vw, 560px); object-fit: cover; object-position: center 42%; border-radius: 48% 48% 8px 8px; 
    }
    .image-caption { 
      position: absolute; right: -12px; bottom: 8%; max-width: calc(100% - 1rem); padding: .65rem .85rem; background: #fff; color: #20231f; font-size: .8rem; font-weight: 600; 
    }
    .photo-watermark { 
      position: absolute; left: 1rem; bottom: 1rem; padding: .35rem .6rem; border: 1px solid #ffffff66; border-radius: 2rem; background: #171914bd; color: #fff; font-size: .7rem; font-weight: 700; 
    }
    
    .gallery-section { 
      background: #f7d6da !important; 
    }
    .gallery-kicker { 
      color: #b46d4c; font-size: .85rem; font-weight: 700; letter-spacing: .18em; 
    }
    .gallery-heading { 
      border-bottom: 1px solid #ffffff80; font-family: "Playfair Display", Georgia, serif; font-size: clamp(3rem, 5vw, 5rem); letter-spacing: -.04em; 
    }
    .gallery-intro { 
      color: #777b73; font-size: 1.1rem; 
    }
    .gallery-inner { 
      max-width: 1500px; 
    }
    .gallery-frame { 
      position: relative; min-height: 500px; height: min(78vh, 880px); overflow: hidden; background: #20231f; 
    }
    .gallery-item { 
      position: relative; height: min(78vh, 880px); min-height: 500px; 
    }
    .gallery-item::before { 
      content: ""; position: absolute; inset: -24px; background-image: linear-gradient(90deg, #20231f8c, #20231f25), var(--slide-image); background-position: center; background-size: cover; filter: blur(18px) brightness(.72); transform: scale(1.08); 
    }
    .gallery-image { 
      position: relative; z-index: 1; display: block; width: 100%; height: 100%; object-fit: contain; 
    }
    .gallery-caption { 
      position: absolute; z-index: 2; left: 12%; right: 12%; bottom: 12%; color: #fff; text-align: left; text-shadow: 0 2px 12px #0008; 
    }
    .gallery-caption .photo-watermark { 
      position: static; display: inline-block; margin-top: .25rem; 
    }
    .gallery-meta { 
      margin-bottom: 1rem; font-size: .85rem; font-weight: 700; letter-spacing: .15em; text-transform: uppercase; 
    }
    .gallery-title { 
      max-width: 1000px; font-family: "Playfair Display", Georgia, serif; font-size: clamp(2rem, 4vw, 4rem); 
    }
    .gallery-frame .carousel-indicators { 
      z-index: 4; 
    }
    .gallery-frame .carousel-control-prev, .gallery-frame .carousel-control-next { 
      z-index: 3; width: 10%; 
    }

    @media (max-width: 575.98px) { 
      .gallery-frame, .gallery-item { 
        min-height: 420px; height: 65vh; 
      } 
      .gallery-caption { 
        left: 8%; right: 8%; bottom: 16%; 
      } 
    }

    .photo { 
      width: 100%; aspect-ratio: 1.45; object-fit: cover; 
    }
    .article-section { 
      background: #fff; 
    }
    .article-inner { 
      max-width: 1696px; 
    }
    .article-kicker { 
      color: #b46d4c; font-size: .85rem; font-weight: 700; letter-spacing: .18em; 
    }
    .article-heading { 
      border-bottom: 1px solid #e9e6df; font-family: "Playfair Display", Georgia, serif; font-size: clamp(2.5rem, 5vw, 4.5rem); letter-spacing: -.04em; 
    }
    .article-intro { 
      max-width: 780px; color: #777b73; font-size: 1.1rem; line-height: 1.8; 
    }
    .article-card { 
      overflow: hidden; border: 1px solid #e9e6df; border-radius: 1rem; 
    }
    .article-photo { 
      position: relative; 
    }
    .article-watermark { 
      position: absolute; right: 1rem; bottom: 1rem; padding: .35rem .65rem; border: 1px solid #ffffff66; border-radius: 2rem; background: #171914bd; color: #fff; font-size: .75rem; font-weight: 700; 
    }
    .article-card .card-body { 
      padding: 1.5rem; 
    }
    .article-meta { 
      color: #b46d4c; font-size: .8rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; 
    }
    .article-card .card-title { 
      color: #20231f; font-family: "Playfair Display", Georgia, serif; font-size: 1.5rem; 
    }
    .article-card .card-text { 
      color: #777b73; font-size: 1rem; line-height: 1.8; 
    }
    .article-card .card-footer { 
      padding: 1rem 1.5rem; background: #faf9f7; color: #626660; 
    }

    .schedule-section { 
      background: #faf9f6; 
    }
    .schedule-inner, .profile-inner { 
      max-width: 1696px; 
    }
    .schedule-kicker, .profile-kicker, .footer-kicker { 
      color: #b46d4c; font-size: .85rem; font-weight: 700; letter-spacing: .18em; 
    }
    .schedule-heading, .profile-heading { 
      border-bottom: 1px solid #e9e6df; font-family: "Playfair Display", Georgia, serif; font-size: clamp(3rem, 5vw, 4.5rem); letter-spacing: -.04em; 
    }
    .schedule-intro { 
      max-width: 820px; color: #777b73; font-size: 1.1rem; line-height: 1.8; 
    }
    .schedule-card { 
      border: 1px solid #e9e6df; border-radius: 1rem; 
    }
    .schedule-card .card-body { 
      padding: 1.25rem; 
    }
    .schedule-day { 
      display: inline-block; margin-bottom: 1.25rem; padding: .55rem 1.1rem; border-radius: 2rem; font-size: .9rem; font-weight: 700; letter-spacing: .12em; 
    }
    .day-monday { 
      background: #f8dfe2; 
    } 
    .day-tuesday { 
      background: #fff0d5; 
    } 
    .day-wednesday { 
      background: #dcecf7; 
    } 
    .day-thursday { 
      background: #dceee3; 
    } 
    .day-friday { 
      background: #e9e0f6; 
    } 
    .day-sunday { 
      background: #e7e4de; 
    }
    .schedule-class { 
      border-top: 1px solid #e9e6df; padding: 1rem 0; 
    }
    .schedule-class:last-child { 
      padding-bottom: 0; 
    }
    .schedule-class h3 { 
      margin-bottom: .3rem; font-family: "Playfair Display", Georgia, serif; font-size: 1.2rem; 
    }
    .schedule-time { 
      margin-bottom: .25rem; font-weight: 700; 
    }
    .schedule-room { 
      margin-bottom: 0; color: #777b73; 
    }
    .schedule-note { 
      margin: .35rem 0 0; color: #b46d4c; font-size: .9rem; font-weight: 600; 
    }

    .profile-section { 
      background: #fff; 
    }
    .profile-intro { 
      max-width: 900px; color: #777b73; font-size: 1rem; line-height: 1.8; 
    }
    .profile-row { 
      max-width: 1400px; margin: 2.5rem auto 0; 
    }
    .profile-photo { 
      width: clamp(190px, 22vw, 280px); height: clamp(190px, 22vw, 280px); object-fit: cover; border: 8px solid #fff; box-shadow: 0 12px 36px #20231f12; 
    }
    .profile-card { 
      border: 1px solid #e9e6df; border-radius: 1rem; 
    }
    .profile-card .card-header { 
      padding: 1.25rem; background: #fff; border: 0; font-family: "Playfair Display", Georgia, serif; font-size: 1.7rem; 
    }
    .profile-table th { 
      width: 42%; color: #777b73; font-weight: 600; 
    }
    .profile-table td, .profile-table th { 
      padding: .85rem .6rem; 
    }
    .profile-table a { 
      color: #b46d4c; 
    }

    .footer-section { 
      background: #20231f; color: #e9e6df; 
    }
    .footer-inner { 
      max-width: 1500px; 
    }
    .footer-title { 
      font-family: "Playfair Display", Georgia, serif; font-size: clamp(2rem, 3.5vw, 3rem); 
    }
    .footer-copy { 
      color: #c9c4b8; 
    }
    .footer-social { 
      display: inline-flex; width: 3rem; height: 3rem; align-items: center; justify-content: center; border: 1px solid #ffffff40; border-radius: 50%; color: #e9e6df; font-size: 1.35rem; text-decoration: none; 
    }
    .footer-social:hover { 
      color: #fff; border-color: #b46d4c; 
    }
    .footer-bottom { 
      border-top: 1px solid #ffffff30; color: #c9c4b8; font-size: .82rem; 
    }

    @media (max-width: 767.98px) { 
      .profile-row { 
        margin-top: 1.5rem; 
      } 
      .profile-photo { 
        width: 210px; height: 210px; 
      } 
    }

    @media (max-width: 575.98px) { 
      .profile-table th, .profile-table td { 
        font-size: .9rem; padding: .7rem .4rem; 
      } 
      .footer-title { 
        font-size: 2rem; 
      } 
    }
    section, footer { 
      scroll-margin-top: 70px; 
    }

    @media (max-width: 575.98px) {
      .navbar { 
        min-height: 68px; 
      }
      .hero { 
        padding: 3rem 1.25rem !important; 
      }
      .hero-image-wrap { 
        margin: 1rem auto 0; 
      }
      .hero-image { 
        height: 340px; 
      }
      .image-caption { 
        right: 0; font-size: .75rem; 
      }
    }

    /* Warna khusus saat tombol Dark dipilih */
    body.dark-theme { 
      background: #20211f; color: #e8ddd8; 
    }
    body.dark-theme .navbar, body.dark-theme .footer-section { 
      background: #20211f !important; color: #e8ddd8; 
    }
    body.dark-theme .navbar .nav-brand, body.dark-theme .navbar .nav-link { 
      color: #e8ddd8 !important; 
    }
    body.dark-theme .navbar .navbar-toggler { 
      border-color: #8c817d; 
    }
    body.dark-theme .navbar .navbar-toggler-icon { 
      filter: invert(1); 
    }

    body.dark-theme .hero { 
      background: #491820 !important; color: #f0e5e0; 
    }
    body.dark-theme .hero-title { 
      color: #f0e5e0; 
    }
    body.dark-theme .hero-title em, body.dark-theme .hero-kicker { 
      color: #e5a0a4 !important; 
    }
    body.dark-theme .hero-copy { 
      color: #d2bfba !important; 
    }
    body.dark-theme .hero-link, body.dark-theme .hero-link:hover { 
      background: #e5a0a4 !important; border-color: #e5a0a4; color: #2d171a !important; 
    }
    body.dark-theme .image-caption { 
      background: #f3e8e5 !important; color: #321b1e !important; 
    }

    body.dark-theme .article-section, body.dark-theme .schedule-section, body.dark-theme .profile-section { 
      background: #252522 !important; color: #e8ddd8; 
    }
    body.dark-theme .gallery-section { 
      background: #302226 !important; color: #e8ddd8; 
    }
    body.dark-theme .article-heading, body.dark-theme .schedule-heading, body.dark-theme .profile-heading { 
      border-color: #514744; color: #f0e5e0; 
    }
    body.dark-theme .article-kicker, body.dark-theme .schedule-kicker, body.dark-theme .profile-kicker, body.dark-theme .article-meta { 
      color: #e5a0a4; 
    }
    body.dark-theme .article-intro, body.dark-theme .gallery-intro, body.dark-theme .schedule-intro, body.dark-theme .profile-intro { 
      color: #cbbab5; 
    }
    body.dark-theme .card, body.dark-theme .card-header, body.dark-theme .card-footer { 
      background: #302e2b !important; border-color: #514944; color: #e8ddd8; 
    }
    body.dark-theme .article-card .card-title, body.dark-theme .schedule-class h3, body.dark-theme .profile-card .card-header { 
      color: #f0e5e0; 
    }
    body.dark-theme .article-card .card-text, body.dark-theme .schedule-room, body.dark-theme .profile-table th { 
      color: #cbbab5; 
    }
    body.dark-theme .schedule-day { 
      color: #302321; 
    }
    body.dark-theme .schedule-note { 
      color: #e5a0a4; 
    }
    body.dark-theme .profile-table td { 
      color: #e8ddd8; 
    }
    body.dark-theme .profile-table a { 
      color: #e5a0a4; 
    }
    body.dark-theme .gallery-frame { 
      background: #20211f; 
    }
    body.dark-theme .gallery-heading { 
      border-color: #514744; color: #f0e5e0; 
    }
  </style>
  <link rel="stylesheet" href="assets/css/ai-ui.css">
</head>
<body>
  <!-- nav begin -->
  <nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid px-4 px-xl-5">
      <a class="navbar-brand nav-brand d-flex align-items-center gap-3" href="#hero">
        <img src="img/logo-dino.png" width="56" height="56" class="rounded-circle" alt="">
        Dino'sJEPRET
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka navigasi">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav ms-auto gap-lg-1 gap-xl-3">
          <li class="nav-item">
            <a class="nav-link" href="#hero">Home</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#article">Article</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#mood-calendar">Mood</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#gallery">Gallery</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#schedule">Schedule</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#profile">Profile</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="login.php" target="_blank">Login</a>
          </li>
          <li class="nav-item">
            <button type="button" class="btn btn-dark btn-sm text-nowrap" onclick="ubahTema('dark')">
              <i class="bi bi-moon-fill me-1" aria-hidden="true"></i>Dark
            </button>
          </li>
          <li class="nav-item">
            <button type="button" class="btn btn-warning btn-sm text-nowrap" onclick="ubahTema('light')">
              <i class="bi bi-sun-fill me-1" aria-hidden="true"></i>Light
            </button>
          </li>
        </ul>
      </div>
    </div>
  </nav>
  <!-- nav end -->

  <!-- hero begin -->
  <section id="hero" class="hero text-center text-sm-start py-5">
    <div class="container-fluid hero-inner px-4 px-xl-5 py-lg-5">
      <div class="row align-items-center g-5">
        <div class="col-sm-6">
          <p class="hero-kicker mb-4">
            PORTOFOLIO FOTOGRAFI · DINO
          </p>
          <h1 class="hero-title fw-bold mb-4">
            Dino'sJEPRET:<br><em>stories through the JEPRET.</em>
          </h1>
          <p class="hero-copy mb-4">
            Jepretan about everything meaningful for Dino: sorrowful, happiness, enjoyable, calmness, just everything.
          </p>
          <a class="btn hero-link mb-4" href="#gallery">
            Lihat gallery <span aria-hidden="true">→</span>
          </a>
          <p class="hero-copy small mb-0"><span class="text-success me-2">●</span>
            Semua foto di halaman ini berasal dari koleksi Dino a.k.a GA USAH LO AMBIL-AMBIL
          </p>
          <span id="tanggal"></span>
            
          <span id="jam"></span>
        </div>
        <div class="col-sm-6">
          <div class="hero-image-wrap">
            <img src="img/IMG_20250131_111430_first.jpg" class="hero-image" alt="Kucing putih bercorak hitam duduk santai di dalam pot tanaman">
            <span class="photo-watermark">Dijepret using Vivo V25E</span>
            <div class="image-caption">Meongnya Dino. Special enough to get this place</div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!-- hero end -->

  <!-- article begin -->
  <section id="article" class="article-section text-center p-5">
    <div class="container-fluid article-inner">
      <p class="article-kicker mb-3">
        CATATAN DARI BALIK JEPRETAN
      </p>
      <h2 class="article-heading fw-bold pb-3 mb-2">
        Cerita di setiap jepretan
      </h2>
      <p class="article-intro mx-auto mb-5">
        Seluruh koleksi foto Dino yang lolos sensor (harap dipahami), lengkap dengan catatan berdasarkan isi fotonya.
      </p>

      <?php if ($daftar_tag): ?>
      <div id="tagFilter" class="tag-filter-bar" role="group" aria-label="Filter artikel berdasarkan tag">
        <button type="button" class="tag-pill active" data-tag="" aria-pressed="true">Semua</button>
        <?php foreach ($daftar_tag as $tag): ?>
        <button type="button" class="tag-pill" data-tag="<?= e($tag) ?>" aria-pressed="false"><?= e($tag) ?></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <p id="filterStatus" class="visually-hidden" role="status"></p>

      <div id="articleGrid" class="row row-cols-1 row-cols-md-3 g-4 justify-content-center text-start">

        <?php tampilkan_daftar_artikel($daftar_artikel, PESAN_ARTIKEL_KOSONG); ?>

      </div>
    </div>
  </section>
  <!-- article end -->

  <!-- mood calendar begin -->
  <section id="mood-calendar" class="mood-section text-center p-5">
    <div class="container-fluid mood-inner">
      <p class="mood-kicker mb-3">SUASANA HATI DINO</p>
      <h2 class="mood-heading fw-bold pb-3 mb-2">Kalender Mood</h2>
      <p class="mood-intro mx-auto mb-5">
        Mood dari setiap catatan Dino dalam satu bulan. Pilih tanggal berwarna untuk melihat ceritanya.
      </p>

      <?php if ($bulan_dipilih === ''): ?>
      <p class="article-empty mb-0">Kalender akan terisi setelah ada artikel pertama.</p>
      <?php else: ?>
      <div class="mood-toolbar">
        <form method="get" action="index.php#mood-calendar" class="d-flex align-items-center gap-2">
          <label for="pilihBulan" class="fw-semibold">Bulan</label>
          <select id="pilihBulan" name="bulan" class="form-select">
            <?php foreach ($bulan_tersedia as $bulan): ?>
            <option value="<?= e($bulan) ?>"<?= $bulan === $bulan_dipilih ? ' selected' : '' ?>><?= e(bulan_indonesia($bulan)) ?></option>
            <?php endforeach; ?>
          </select>
          <noscript><button type="submit" class="btn btn-dark btn-sm">Tampilkan</button></noscript>
        </form>
        <ul class="mood-legend" aria-label="Keterangan warna mood">
          <?php foreach (LABEL_MOOD as $mood => $label): ?>
          <li class="mood-badge mood-<?= $mood ?>"><i class="bi <?= IKON_MOOD[$mood] ?>" aria-hidden="true"></i><?= $label ?></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div id="moodPanel">
        <?php tampilkan_kalender_mood($bulan_dipilih, ambil_mood_bulanan($conn, $bulan_dipilih)); ?>

        <?php $refleksi = ambil_refleksi($conn, $bulan_dipilih); ?>
        <div class="reflection-card">
          <h3>Refleksi <?= e(bulan_indonesia($bulan_dipilih)) ?></h3>
          <?php if ($refleksi !== ''): ?>
          <p><?= nl2br(e($refleksi)) ?></p>
          <?php else: ?>
          <p class="reflection-empty">Belum ada refleksi AI untuk bulan ini.</p>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
  <!-- mood calendar end -->

  <!-- gallery begin -->
  <section id="gallery" class="gallery-section text-center p-5">
    <div class="container-fluid gallery-inner">
      <p class="gallery-kicker mb-3">KOLEKSI FOTO DINO</p>
      <h2 class="gallery-heading fw-bold pb-3 mb-2">Gallery</h2>
      <p class="gallery-intro mb-5">
        Semua foto ditampilkan dalam slideshow berjalan. Silakan dinikmati.
      </p>
      <?php if (!$daftar_foto): ?>
      <p class="article-empty mb-0">Belum ada foto di gallery. Silakan kembali lagi nanti.</p>
      <?php else: ?>
      <div id="photoGallery" class="carousel slide gallery-frame" data-bs-ride="carousel" data-bs-interval="5000">
        <?php if (count($daftar_foto) > 1): ?>
        <div class="carousel-indicators">
          <?php foreach ($daftar_foto as $i => $foto): ?>
          <button type="button" data-bs-target="#photoGallery" data-bs-slide-to="<?= $i ?>"<?= $i === 0 ? ' class="active" aria-current="true"' : '' ?> aria-label="Foto <?= $i + 1 ?>"></button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="carousel-inner h-100">
          <?php foreach ($daftar_foto as $i => $foto): ?>
          <?php $src = 'img/' . rawurlencode(basename($foto['gambar'])); ?>
          <div class="carousel-item gallery-item<?= $i === 0 ? ' active' : '' ?>" style="--slide-image: url('<?= e($src) ?>')">
            <img src="<?= e($src) ?>" class="gallery-image" alt="<?= e($foto['alt_text'] !== '' ? $foto['alt_text'] : $foto['judul']) ?>" loading="lazy">
            <div class="gallery-caption">
              <p class="gallery-meta"><?= e($foto['kategori']) ?> · <?= e(tanggal_indonesia($foto['tanggal'])) ?></p>
              <h3 class="gallery-title"><?= e($foto['judul']) ?></h3>
              <span class="photo-watermark">Dijepret using Vivo V25E</span>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <?php if (count($daftar_foto) > 1): ?>
        <button class="carousel-control-prev" type="button" data-bs-target="#photoGallery" data-bs-slide="prev" aria-label="Foto sebelumnya">
          <span class="carousel-control-prev-icon" aria-hidden="true"></span>
          <span class="visually-hidden">Previous</span></button>
        <button class="carousel-control-next" type="button" data-bs-target="#photoGallery" data-bs-slide="next" aria-label="Foto berikutnya">
          <span class="carousel-control-next-icon" aria-hidden="true"></span>
          <span class="visually-hidden">Next</span></button>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
  <!-- gallery end -->

  <!-- schedule begin -->
  <section id="schedule" class="schedule-section text-center p-5">
    <div class="container-fluid schedule-inner">
      <p class="schedule-kicker mb-3">JADWAL KULIAH · GANJIL 2026/2027</p>
      <h2 class="schedule-heading fw-bold pb-3 mb-2">Schedule</h2>
      <p class="schedule-intro mx-auto mb-5">
        Jadwal kuliahnya Dino. Semoga survive setiap hari ya Dino
      </p>
      <div class="row row-cols-1 row-cols-md-4 g-4 justify-content-center text-start">
        <div class="col"><div class="card schedule-card h-100"><div class="card-body"><span class="schedule-day day-monday">SENIN</span>
          <div class="schedule-class">
            <h3>Logika Informatika</h3>
            <p class="schedule-time">07.00–09.30</p>
            <p class="schedule-room">Ruang H.3.8</p></div>
          <div class="schedule-class">
            <h3>Probabilitas dan Statistik</h3>
            <p class="schedule-time">09.30–12.00</p>
            <p class="schedule-room">Ruang H.4.1</p>
          </div>
          <div class="schedule-class">
            <h3>Basis Data</h3>
            <p class="schedule-time">16.20–18.00</p>
            <p class="schedule-room">Ruang H.4.9</p>
          </div>
        </div></div></div>
        <div class="col"><div class="card schedule-card h-100"><div class="card-body"><span class="schedule-day day-tuesday">SELASA</span>
          <div class="schedule-class">
            <h3>Pemrograman Berbasis Web</h3>
            <p class="schedule-time">14.10–15.50</p>
            <p class="schedule-room">Ruang H.7.1</p>
          </div>
          <div class="schedule-class">
            <h3>Latihan Mingguan E-GamelanKU</h3>
            <p class="schedule-time">18.30–Selesai</p>
            <p class="schedule-room">Ruang H.1</p>
          </div>
        </div></div></div>
        <div class="col"><div class="card schedule-card h-100"><div class="card-body"><span class="schedule-day day-wednesday">RABU</span>
          <div class="schedule-class">
            <h3>Rekayasa Perangkat Lunak</h3>
            <p class="schedule-time">09.30–12.00</p>
            <p class="schedule-room">Ruang H.5.10</p>
            <p class="schedule-note">currently switched</p>
          </div>
          <div class="schedule-class">
            <h3>Kriptografi</h3>
            <p class="schedule-time">12.30–15.00</p>
            <p class="schedule-room">Kulino</p>
          </div>
        </div></div></div>
        <div class="col"><div class="card schedule-card h-100"><div class="card-body"><span class="schedule-day day-thursday">KAMIS</span>
          <div class="schedule-class">
            <h3>Basis Data</h3>
            <p class="schedule-time">08.40–10.20</p>
            <p class="schedule-room">Ruang H.7.1</p>
          </div>
          <div class="schedule-class">
            <h3>Sistem Operasi</h3>
            <p class="schedule-time">12.30–15.00</p>
            <p class="schedule-room">Ruang H.3.1</p>
          </div>
          <div class="schedule-class">
            <h3>Rekayasa Perangkat Lunak</h3>
            <p class="schedule-time">16.00–17.40</p>
            <p class="schedule-room">Kulino</p>
          </div>
        </div></div></div>
        <div class="col"><div class="card schedule-card h-100"><div class="card-body"><span class="schedule-day day-friday">JUMAT</span>
          <div class="schedule-class">
            <h3>Data Mining</h3>
            <p class="schedule-time">12.30–15.00</p>
            <p class="schedule-room">Kulino</p>
          </div>
        </div></div></div>
        <div class="col"><div class="card schedule-card h-100"><div class="card-body"><span class="schedule-day day-sunday">MINGGU</span>
          <div class="schedule-class">
            <h3>Tidak ada agenda</h3>
            <p class="schedule-note">Silakan cari kerjaan<br>atau tidur aja plis</p>
          </div>
        </div></div></div>
      </div>
    </div>
  </section>
  <!-- schedule end -->

  <!-- profile begin -->
  <section id="profile" class="profile-section text-center p-5">
    <div class="container-fluid profile-inner">
      <p class="profile-kicker mb-3">DI BALIK DINO'SJEPRET</p>
      <h2 class="profile-heading fw-bold pb-3 mb-2">Profile</h2>
      <p class="profile-intro mx-auto my-4">
        Jeng jeng jeng, selamat! Anda menemukan makhluk di balik karakter Dino. Please keep it to yourself, dan tetap percaya identitas Dino saja.
      </p>
      <div class="row profile-row align-items-center justify-content-center g-4">
        <div class="col-md-4">
          <img src="img/foto-profile.png" class="profile-photo rounded-circle" alt="Foto Raditya Bagus Wiryanto">
        </div>
        <div class="col-md-8">
          <div class="card profile-card">
            <div class="card-header">Dino's Profile Card</div>
            <div class="card-body px-3 px-md-4">
              <table class="table profile-table align-middle text-center mb-0">
                <tbody>
                  <tr>
                    <th scope="row">Nama</th>
                    <td>Raditya Bagus Wiryanto</td>
                  </tr>
                  <tr>
                    <th scope="row">NIM</th>
                    <td>A11.2025.16435</td>
                  </tr>
                  <tr>
                    <th scope="row">Program Studi</th>
                    <td>S-1 Teknik Informatika</td>
                  </tr>
                  <tr>
                    <th scope="row">Email</th>
                    <td><a href="mailto:111202516435@mhs.dinus.ac.id">111202516435@mhs.dinus.ac.id</a></td>
                  </tr>
                  <tr>
                    <th scope="row">Telepon</th>
                    <td><a href="tel:+6285225817253">+62 852 2581 7253</a></td>
                  </tr>
                  <tr>
                    <th scope="row">Alamat</th>
                    <td>Semarang</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      </div>
    </div>
  </section>
  <!-- profile end -->

  <!-- footer begin -->
  <footer id="footer" class="footer-section text-center px-3 py-4">
    <div class="container-fluid footer-inner">
      <p class="footer-kicker mb-3">TERHUBUNG DENGAN DINO</p>
      <h2 class="footer-title mb-2">Terima kasih sudah melihat.</h2>
      <p class="footer-copy mb-3">
        Instagram Dino (Janlup follow). G ush kepoin Twitter sama WhatsApp gweh.
      </p>
      <div class="d-flex justify-content-center gap-3 mb-4">
        <a href="https://instagram.com" class="footer-social" aria-label="Instagram">
          <i class="bi bi-instagram"></i>
        </a>
        <a href="https://twitter.com" class="footer-social" aria-label="Twitter">
          <i class="bi bi-twitter-x"></i>
        </a>
        <a href="https://whatsapp.com" class="footer-social" aria-label="WhatsApp">
          <i class="bi bi-whatsapp"></i>
        </a>
      </div>
      <div class="footer-bottom pt-3">Dino'sJepret © 2026 · Dibuat dengan Bootstrap 5.3.8</div>
    </div>
  </footer>
  <!-- footer end -->

  <!-- Tombol Back to Top -->
  <button
    id="backToTop"
    class="btn btn-danger rounded-circle position-fixed bottom-0 end-0 m-3 d-none"
    >
    <i class="bi bi-arrow-up" title="Back to Top"></i>
  </button>

  <script 
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js">
  </script>
  
  <script type="text/javascript">
    function tampilkanWaktu() {
    
      const waktu = new Date();
      const tanggal = waktu.getDate();
      const bulan = waktu.getMonth();
      const tahun = waktu.getFullYear();
      const jam = waktu.getHours();
      const menit = waktu.getMinutes();
      const detik = waktu.getSeconds();

      const arrBulan = ["1", "2", "3", "4","5","6","7","8","9","10","11","12"];

      const tanggal_full = tanggal + "/" + arrBulan[bulan] + "/" + tahun;
      const jam_full = jam + ":" + menit + ":" + detik;
      
      document.getElementById("tanggal").innerHTML = tanggal_full;
      document.getElementById("jam").innerHTML = jam_full;
    }

    setInterval(tampilkanWaktu, 1000);
  </script>
  <script type="text/javascript"> 
    const backToTop = document.getElementById("backToTop");

			window.addEventListener("scroll", function () {
        if (window.scrollY > 300) {
          backToTop.classList.remove("d-none");
          backToTop.classList.add("d-block");
        } else {
          backToTop.classList.remove("d-block");
          backToTop.classList.add("d-none");
        }
      });
      
    backToTop.addEventListener("click", function () {
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  </script>
  <script>
    function ubahTema(tema) {
      document.body.classList.toggle("dark-theme", tema === "dark");
    }
  </script>
  <script>
    // Filter artikel berdasarkan tag tanpa memuat ulang halaman
    const articleSection = document.getElementById("article");
    const articleGrid = document.getElementById("articleGrid");
    const filterStatus = document.getElementById("filterStatus");
    let permintaanFilter = null;

    async function filterArtikel(tag) {
      // batalkan permintaan sebelumnya agar hasil lama tidak menimpa pilihan terbaru
      if (permintaanFilter) {
        permintaanFilter.abort();
      }
      const permintaan = new AbortController();
      permintaanFilter = permintaan;
      articleGrid.setAttribute("aria-busy", "true");

      try {
        const respons = await fetch("article_filter.php?tag=" + encodeURIComponent(tag), { signal: permintaan.signal });
        if (!respons.ok) {
          throw new Error("HTTP " + respons.status);
        }
        articleGrid.innerHTML = await respons.text();

        document.querySelectorAll("#tagFilter .tag-pill").forEach(function (pill) {
          const aktif = pill.dataset.tag === tag;
          pill.classList.toggle("active", aktif);
          pill.setAttribute("aria-pressed", aktif);
        });
        const jumlah = articleGrid.querySelectorAll(".article-card").length;
        filterStatus.textContent = jumlah + " artikel ditampilkan" + (tag ? " untuk tag " + tag : "");
        filterStatus.className = "visually-hidden";
      } catch (error) {
        if (error.name === "AbortError") {
          return;
        }
        filterStatus.textContent = "Artikel gagal difilter. Periksa koneksi lalu coba lagi.";
        filterStatus.className = "article-empty";
      }
      articleGrid.removeAttribute("aria-busy");
    }

    articleSection.addEventListener("click", async function (event) {
      const tombol = event.target.closest(".tag-pill, .tag-chip");
      if (!tombol) {
        return;
      }
      const dariKartu = tombol.classList.contains("tag-chip");
      await filterArtikel(tombol.dataset.tag);
      if (dariKartu) {
        document.getElementById("tagFilter").scrollIntoView({ behavior: "smooth", block: "center" });
      }
    });
  </script>
  <script>
    // Kalender mood: buka detail tanggal dan ganti bulan tanpa memuat ulang halaman
    const moodPanel = document.getElementById("moodPanel");
    const pilihBulan = document.getElementById("pilihBulan");

    if (moodPanel && pilihBulan) {
      moodPanel.addEventListener("click", function (event) {
        const sel = event.target.closest("button.mood-day-cell");
        if (!sel) {
          return;
        }
        const buka = sel.getAttribute("aria-expanded") !== "true";
        moodPanel.querySelectorAll("button.mood-day-cell").forEach(function (lain) {
          const aktif = lain === sel && buka;
          lain.setAttribute("aria-expanded", aktif);
          document.getElementById(lain.getAttribute("aria-controls")).hidden = !aktif;
        });
      });

      pilihBulan.addEventListener("change", async function () {
        const bulan = pilihBulan.value;
        try {
          const respons = await fetch("index.php?bulan=" + encodeURIComponent(bulan));
          if (!respons.ok) {
            throw new Error("HTTP " + respons.status);
          }
          const halaman = new DOMParser().parseFromString(await respons.text(), "text/html");
          // abaikan jawaban lama jika pengunjung sudah memilih bulan lain
          if (pilihBulan.value === bulan) {
            moodPanel.innerHTML = halaman.getElementById("moodPanel").innerHTML;
          }
        } catch (error) {
          pilihBulan.form.submit();
        }
      });
    }
  </script>
</body>
</html>
















