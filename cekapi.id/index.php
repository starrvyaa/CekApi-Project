<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/csrf.php';
require __DIR__ . '/includes/icons.php';

$masuk = is_logged_in();
$cta   = $masuk ? 'pages/dashboard.php' : 'login.php';

// Status perangkat (kartu "System Online"); aman bila database belum siap
$online = false; $terakhir = null;
try {
    $row = db()->query('SELECT created_at FROM sensor_logs ORDER BY id DESC LIMIT 1')->fetch();
    if ($row) {
        $terakhir = $row['created_at'];
        $online = (time() - strtotime($terakhir)) <= DEVICE_OFFLINE_SECONDS;
    }
} catch (Throwable $e) { /* abaikan */ }

$alat = [
    ['hardware', 'chip',  'ESP32 DevKit V1', 'Mikrokontroler WiFi yang membaca semua sensor dan mengirim data ke server CEKAPI.'],
    ['hardware', 'cloud', 'Sensor MQ-2', 'Mendeteksi gas LPG dan asap di udara sebagai tanda awal terjadinya potensi kebakaran.'],
    ['hardware', 'thermo','Sensor DHT11', 'Mengukur suhu dan kelembaban ruangan dapur secara berkala.'],
    ['hardware', 'flame', 'Sensor Inframerah', 'Mendeteksi cahaya api secara langsung sebelum api membesar.'],
    ['komponen', 'bellring', 'Buzzer Alarm', 'Berbunyi otomatis saat kondisi bahaya agar penghuni segera waspada.'],
    ['komponen', 'flame', 'LED Indikator', 'Menyala atau berkedip menandakan status sistem dan tingkat bahaya.'],
    ['komponen', 'fan', 'Kipas + Relay', 'Menyalakan sirkulasi udara saat asap atau gas meningkat.'],
    ['arsitektur', 'chip', 'Sensor → ESP32', 'Sensor membaca kondisi dapur, ESP32 menilai tingkat bahaya secara lokal.'],
    ['arsitektur', 'cloud', 'WiFi → API PHP', 'Data dikirim lewat HTTP POST ke endpoint CEKAPI dan disimpan di MySQL.'],
    ['arsitektur', 'dashboard', 'Dashboard Web', 'Admin memantau data real-time, riwayat, dan mengontrol aktuator.'],
    ['online', $online ? 'bellring' : 'x', 'Status Perangkat: ' . ($online ? 'ONLINE' : 'OFFLINE'),
        $terakhir ? 'Data terakhir diterima ' . fmt_waktu($terakhir) . '.' : 'Belum ada data yang diterima dari perangkat.'],
];

// Tambahkan path foto masing-masing anggota tim di elemen ke-4
$tim = [
    ['Safina Rahmatus Sa’diyah', 'E43251922', '@starrvyaa_', 'assets/img/tim/safina.jpg'],
    ['Rifda Aprilia', 'E43252017', '@rfdaprl_', 'assets/img/tim/rifda.jpg'],
    ['Gery Riski Danindra', 'E43252067', '@kirin.ws', 'assets/img/tim/gery.jfif'],
    ['Ahmad Hafiz Azmi', 'E43252322', '@getyourcapten_', 'assets/img/tim/azmi.jpg'],
    ['Muhammad Nawawi', 'E43251617', '@awi_wul', 'assets/img/tim/nawawi.jfif'],
    ['Galih Ahmad', 'E43251817', '@nryqogalih', 'assets/img/tim/galih.jfif'],
];

// Tambahkan path foto galeri (g1 - g5)
$galeri = [
    ['g1', 'assets/img/galeri/gambar1.jpg', 'Dokumentasi CEKAPI 1'],
    ['g2', 'assets/img/galeri/gambar2.jpeg', 'Dokumentasi CEKAPI 2'],
    ['g3', 'assets/img/galeri/gambar3.jfif', 'Dokumentasi CEKAPI 3'],
    ['g4', 'assets/img/galeri/gambar4.jpg', 'Dokumentasi CEKAPI 4'],
    ['g5', 'assets/img/galeri/gambar5.jpg', 'Dokumentasi CEKAPI 5'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CEKAPI.id | Deteksi Dini Kebocoran Gas dan Kebakaran Dapur</title>
  <meta name="description" content="Integrasi web dan IoT untuk deteksi dini kebocoran gas dan kebakaran dapur.">
  <link rel="icon" type="image/svg+xml" href="<?= h(base_url('assets/img/maskotLogo.png')) ?>">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,400;0,600;0,700;1,400&amp;family=Poppins:wght@400;500;600;700;800&amp;display=swap">
  <link rel="stylesheet" href="<?= h(base_url('assets/css/global.css')) ?>?v=<?= @filemtime(__DIR__ . '/assets/css/global.css') ?: time() ?>">
  <link rel="stylesheet" href="<?= h(base_url('assets/css/landing.css')) ?>?v=<?= @filemtime(__DIR__ . '/assets/css/landing.css') ?: time() ?>">
</head>
<body class="landing">

<header class="nav">
  <a class="logo" href="#beranda"><img src="<?= h(base_url('assets/img/maskotLogo.png')) ?>" alt=""><span>cekapi.id</span></a>
  <button class="nav-burger" id="burger" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="menu"><?= icon('menu', 28) ?></button>
  <nav id="menu" class="menu" aria-label="Navigasi utama">
    <a href="#beranda" class="on">Beranda</a>
    <a href="#alat-iot">Alat</a>
    <a href="#tim-galeri">Tim &amp; Galeri</a>
    <a href="<?= h(base_url($cta)) ?>"><?= $masuk ? 'Dashboard' : 'Akun' ?></a>
  </nav>
  <form class="search" action="<?= h(base_url('pages/history.php')) ?>" method="get" role="search">
    <input type="search" name="q" placeholder="PENCARIAN" aria-label="Cari riwayat">
    <button type="submit" aria-label="Cari"><?= icon('search', 22) ?></button>
  </form>
  <?php if ($masuk): ?>
    <form id="landingLogoutForm" class="nav-logout-form" method="post" action="<?= h(base_url('logout.php')) ?>">
      <?= csrf_field() ?>
      <button type="button" class="nav-logout-btn" id="landingLogoutBtn" aria-label="Logout" title="Logout">
        <?= icon('logout', 22) ?>
      </button>
    </form>
  <?php endif; ?>
</header>

<main>
  <section class="hero" id="beranda">
    <div class="hero-copy">
      <p class="eyebrow">Solusi Pintar Cegah Kebakaran Dapur</p>
      <h1>CEKAPI.id</h1>
      <p class="lead">Integrasi web dan IoT untuk <em>deteksi dini</em> kebocoran gas dan kebakaran dapur.</p>
      <a class="btn" href="<?= h(base_url($cta)) ?>">Mulai Pantau <?= icon('arrow', 18) ?></a>
    </div>
    <div class="hero-pic">
      <img src="<?= h(base_url('assets/img/kitchen-index.png')) ?>" alt="Api menyala di dapur" onerror="this.remove()">
    </div>
  </section>

  <section class="about" id="tentang">
    <div class="about-pic">
      <img src="<?= h(base_url('assets/img/imgabt.jpeg')) ?>" alt="Api kompor yang menyambar di dapur" onerror="this.remove()">
    </div>
    <div class="about-copy">
      <p class="eyebrow">TENTANG &amp; MASALAH</p>
      <h2>Mengapa Deteksi Dini Sangat Krusial?</h2>
      <p class="deskripsi-about">Sebagian besar kebakaran rumah bermula dari dapur yang terlambat ditangani—baik akibat kebocoran gas LPG maupun makanan yang gosong. CEKAPI hadir dengan teknologi IoT untuk mendeteksi gas, suhu panas, dan asap, sebelum bahaya membesar.</p>
      
      <div class="stats-container">
        <div class="stat-card">
          <h3>90%</h3>
          <p>Kebakaran rumah bermula dari kelalaian di area dapur dan kebocoran gas LPG.</p>
        </div>
        <div class="stat-card">
          <h3>24/7 <span>AKTIF</span></h3>
          <p>Pemantauan real-time tanpa henti langsung dari genggaman Anda.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="tools" id="alat-iot" aria-labelledby="ttl-alat">
    <div class="tools-filter">
      <h2 id="ttl-alat"><span>ALAT IOT</span></h2>
      <div role="tablist" aria-label="Kategori alat">
        <button type="button" role="tab" data-cat="hardware" aria-selected="true">Spesifikasi Hardware</button>
        <button type="button" role="tab" data-cat="online" aria-selected="false">System Online</button>
        <button type="button" role="tab" data-cat="komponen" aria-selected="false">Komponen Utama</button>
        <button type="button" role="tab" data-cat="arsitektur" aria-selected="false">Arsitektur IoT</button>
      </div>
    </div>
    <button class="arrow" id="prev" type="button" aria-label="Sebelumnya">‹</button>
    <div class="track" id="track" tabindex="0" aria-live="polite">
<?php foreach ($alat as [$cat, $ico, $judul, $isi]): ?>
      <article class="tcard" data-cat="<?= h($cat) ?>"<?= $cat !== 'hardware' ? ' hidden' : '' ?>>
        <div class="tcard-ico"><?= icon($ico, 84) ?></div>
        <h3><?= h($judul) ?></h3>
        <p><?= h($isi) ?></p>
      </article>
<?php endforeach; ?>
    </div>
    <button class="arrow" id="next" type="button" aria-label="Berikutnya">›</button>
  </section>

  <section class="flow" id="alur" aria-labelledby="ttl-alur">
    <p class="eyebrow">ALUR INTEGRASI IOT</p>
    <h2 id="ttl-alur">Bagaimana CEKAPI Bekerja?</h2>
    <ol class="steps">
      <li><div class="step-ico"><?= icon('chip', 96) ?></div><h3>1. Deteksi Sensor (IoT)</h3><p>Sensor api, suhu, dan asap pada miniatur dapur mendeteksi bahaya di area secara langsung (real time).</p></li>
      <li><div class="step-ico"><?= icon('cloud', 96) ?></div><h3>2. Transmisi Data</h3><p>Data yang terekam dari ruangan langsung dikirim ke database server CEKAPI melalui jaringan internet (WiFi).</p></li>
      <li><div class="step-ico"><?= icon('alert', 96) ?></div><h3>3. Pantau &amp; Alarm</h3><p>Sistem langsung menampilkan status di dashboard web dan mengirimkan peringatan/notifikasi bahaya untuk tindakan cepat.</p></li>
    </ol>
  </section>

  <section class="team-gallery" id="tim-galeri">
    <div id="tim">
      <h2 class="eyebrow">TIM PENGEMBANG</h2>
<?php foreach ($tim as [$nama, $nim, $ig, $foto]): ?>
      <article class="member">
        <div class="photo">
          <img src="<?= h(base_url($foto)) ?>" alt="Foto <?= h($nama) ?>" onerror="this.remove()">
        </div>
        <div><h3><?= h($nama) ?></h3><p><?= h($nim) ?></p><p><?= h($ig) ?></p></div>
      </article>
<?php endforeach; ?>
    </div>
    <div id="galeri">
      <h2 class="eyebrow">GALERI</h2>
      <div class="gallery" role="list">
<?php foreach ($galeri as [$kelas, $foto, $alt]): ?>
        <div class="<?= h($kelas) ?>" role="listitem">
          <img src="<?= h(base_url($foto)) ?>" alt="<?= h($alt) ?>" onerror="this.remove()">
        </div>
<?php endforeach; ?>
      </div>
    </div>
  </section>
</main>

<footer class="foot" id="kontak">
  <div class="foot-brand">
    <a class="logo" href="#beranda"><img src="<?= h(base_url('assets/img/maskotLogo.png')) ?>" alt=""><span>cekapi.id</span></a>
    <div class="foot-partners">
      <img src="<?= h(base_url('assets/img/footer-logos.png?v=' . (@filemtime(__DIR__ . '/assets/img/footer-logos.png') ?: time()))) ?>" alt="Politeknik Negeri Jember, BLU Speed, Jurusan Teknologi Informasi, Teknologi Rekayasa Komputer">
    </div>
    <p>Integrasi web dan IoT untuk <em>deteksi dini</em> kebocoran gas dan kebakaran dapur.</p>
  </div>
  <div>
    <h3>Kontak Darurat</h3>
    <ul>
      <li><a href="mailto:timhebat@gmail.com">timhebat@gmail.com</a></li>
      <li><a href="tel:+6285706687286">+62 857-0668-7286 (Aya)</a></li>
      <li><a href="#tim">Gedung Jurusan Teknologi Informasi</a></li>
      <li><a href="#tim">Politeknik Negeri Jember</a></li>
    </ul>
  </div>
  <div>
    <h3>Tautan Cepat</h3>
    <ul>
      <li><a href="#beranda">Beranda</a></li>
      <li><a href="#alur">Cara Kerja</a></li>
      <li><a href="#tim">Tim Pengembang</a></li>
      <li><a href="#galeri">Galery</a></li>
    </ul>
  </div>
  <div class="foot-bottom">
    <span>© <?= date('Y') ?> Team Hebat. All rights reserved.</span>
    <span><a href="#">Hasil Evaluasi Bahaya Api Terpadu</a> &nbsp;|&nbsp; <a href="#">Syarat</a></span>
  </div>
</footer>

<?php if ($masuk): ?>
<!-- Modal Konfirmasi Logout -->
<div class="logout-overlay" id="landingLogoutModal" role="dialog" aria-modal="true" aria-labelledby="landingLogoutTitle" hidden>
  <div class="logout-modal">
    <div class="logout-modal-icon">
      <?= icon('logout', 32) ?>
    </div>
    <h3 class="logout-modal-title" id="landingLogoutTitle">Keluar dari Akun?</h3>
    <p class="logout-modal-text">Apakah Anda yakin ingin logout dari sistem CekApi.id?</p>
    <div class="logout-modal-actions">
      <button type="button" class="btn-logout-cancel" id="landingLogoutCancel">Batal</button>
      <button type="button" class="btn-logout-confirm" id="landingLogoutConfirm">Ya, Logout</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="<?= h(base_url('assets/js/landing.js')) ?>?v=<?= @filemtime(__DIR__ . '/assets/js/landing.js') ?: time() ?>"></script>
</body>
</html>