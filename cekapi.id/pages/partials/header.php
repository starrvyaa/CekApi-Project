<?php
$adm        = current_admin();
$warn       = hitung_peringatan_hari_ini();
$ini        = mb_strtoupper(mb_substr($adm['nama'], 0, 1));
$searchVal  = trim((string) ($_GET['q'] ?? ''));
$historyUrl = base_url('pages/history.php');
?>
<header class="topbar">
  <button class="icon-btn nav-toggle" id="navToggle" type="button" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false"><?= icon('menu') ?></button>
  <a class="logo" href="<?= h(base_url('index.php')) ?>">
    <img src="<?= h(base_url('assets/img/maskotLogo.png')) ?>" alt="">
    <span>cekapi.id</span>
  </a>
  <div class="spacer"></div>
  <div class="top-actions">
    <div class="search-wrapper" id="searchWrapper">
      <button class="icon-btn" id="searchToggle" type="button" aria-label="Buka pencarian" aria-expanded="false" aria-controls="searchPopover"><?= icon('search', 32) ?></button>
      <div class="search-popover" id="searchPopover" hidden>
        <form class="search-form" id="globalSearchForm" method="get" action="<?= h($historyUrl) ?>" role="search">
          <span class="search-input-wrap">
            <?= icon('search', 18) ?>
            <input type="search" name="q" id="globalSearchInput" value="<?= h($searchVal) ?>" placeholder="Cari di semua halaman..." autocomplete="off">
            <button type="button" class="search-clear" id="searchClearBtn" aria-label="Hapus kata kunci" hidden>&times;</button>
          </span>
          <button type="submit" class="search-submit">Cari</button>
        </form>
        <div class="search-suggestions" id="searchSuggestions">
          <span class="search-hint-label">Cepat:</span>
          <button type="button" class="search-chip" data-query="Suhu">Suhu</button>
          <button type="button" class="search-chip" data-query="Buzzer">Buzzer</button>
          <button type="button" class="search-chip" data-query="WASPADA">WASPADA</button>
          <button type="button" class="search-chip" data-query="BAHAYA">BAHAYA</button>
        </div>
        <div class="search-results" id="searchResults" hidden></div>
      </div>
    </div>

    <div class="notif-wrapper" id="notifWrapper">
      <button class="icon-btn" id="notifToggle" type="button" aria-label="Notifikasi" aria-expanded="false" aria-controls="notifDropdown">
        <?= icon('bell', 30) ?>
        <span class="notif-badge" id="notifBadge" hidden>0</span>
      </button>

      <!-- Floating Toast Sementara di Dekat Ikon Lonceng -->
      <div class="notif-floating-toast" id="notifFloatingToast" role="status" aria-live="polite" hidden>
        <span class="notif-toast-dot" id="notifToastDot"></span>
        <div class="notif-toast-body">
          <div class="notif-toast-title" id="notifToastTitle"></div>
          <div class="notif-toast-desc" id="notifToastDesc"></div>
          <div class="notif-toast-time" id="notifToastTime"></div>
        </div>
        <button type="button" class="notif-toast-close" id="notifToastClose" aria-label="Tutup notifikasi">&times;</button>
      </div>

      <!-- Dropdown Popover Notifikasi Compact & Scrollable -->
      <div class="notif-dropdown" id="notifDropdown" role="region" aria-label="Daftar notifikasi" hidden>
        <div class="notif-header">
          <span class="notif-header-title">
            Notifikasi
            <span class="notif-unread-pill" id="notifUnreadPill" hidden>0 baru</span>
          </span>
          <button type="button" class="notif-mark-read" id="notifMarkAllBtn">Tandai semua sudah dibaca</button>
        </div>
        <div class="notif-list" id="notifList">
          <div class="notif-empty">Memuat notifikasi...</div>
        </div>
      </div>
    </div>

    <button type="button" class="profile" id="profileBtn" aria-label="Edit profil admin" aria-haspopup="dialog" aria-controls="profileModal" title="Edit Profil Admin">
      <span class="avatar" id="profileAvatar" aria-hidden="true"><?= h($ini) ?></span>
      <div><b id="profileName"><?= h($adm['nama']) ?></b><small id="profileEmail"><?= h($adm['email']) ?></small></div>
      <span class="profile-edit-ico" aria-hidden="true"><?= icon('edit', 16) ?></span>
    </button>
  </div>
</header>
