/* Fungsi umum: menu mobile + pencarian semua halaman + notifikasi lonceng + modal logout + toast + fetch CSRF */
(() => {
  'use strict';
  const C = window.CEKAPI = window.CEKAPI || {};

  function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, (m) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  // ---- Menu samping (mobile) ----
  const sidebar = document.getElementById('sidebar');
  const toggle  = document.getElementById('navToggle');
  const backdrop = document.getElementById('backdrop');
  function setNav(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('is-open', open);
    backdrop && backdrop.classList.toggle('show', open);
    toggle && toggle.setAttribute('aria-expanded', String(open));
  }
  toggle && toggle.addEventListener('click', () => setNav(!sidebar.classList.contains('is-open')));
  backdrop && backdrop.addEventListener('click', () => setNav(false));

  // ---- Kotak Pencarian (Semua Halaman) ----
  const searchWrapper = document.getElementById('searchWrapper');
  const searchToggle  = document.getElementById('searchToggle');
  const searchPopover = document.getElementById('searchPopover');
  const searchInput   = document.getElementById('globalSearchInput');
  const searchForm    = document.getElementById('globalSearchForm');
  const searchClear   = document.getElementById('searchClearBtn');
  const searchResults = document.getElementById('searchResults');
  let searchTimer;
  let lastSearchPayload = null;

  function isHistoryPage() {
    return /\/history\.php$/i.test(location.pathname);
  }

  function syncClearBtn() {
    if (!searchClear || !searchInput) return;
    searchClear.hidden = searchInput.value.trim() === '';
  }

  function clearPageHighlights() {
    document.querySelectorAll('.search-match').forEach((el) => el.classList.remove('search-match'));
  }

  function filterCurrentPage(q) {
    clearPageHighlights();
    const term = q.trim().toLowerCase();
    let firstMatch = null;
    let matchCount = 0;

    // 1. Halaman Dashboard: Kartu indikator + Bagian + Tabel Log Insiden Aktif
    if (document.getElementById('cards')) {
      document.querySelectorAll('#cards .card').forEach((card) => {
        if (term && card.textContent.toLowerCase().includes(term)) {
          card.classList.add('search-match');
          firstMatch = firstMatch || card;
          matchCount++;
        }
      });

      const grafikTitle = document.getElementById('ttl-grafik');
      if (term && grafikTitle && ('grafik chart pemantauan kurva').includes(term)) {
        const box = grafikTitle.closest('section');
        if (box) {
          box.classList.add('search-match');
          firstMatch = firstMatch || box;
          matchCount++;
        }
      }

      const tbody = document.getElementById('incidents');
      if (tbody) {
        const oldTemp = tbody.querySelector('tr[data-search-empty]');
        if (oldTemp) oldTemp.remove();
        let rowShown = 0;
        tbody.querySelectorAll('tr').forEach((tr) => {
          if (tr.querySelector('td.empty')) return;
          const ok = !term || tr.textContent.toLowerCase().includes(term);
          tr.style.display = ok ? '' : 'none';
          if (ok && term) {
            rowShown++;
            firstMatch = firstMatch || tr;
            matchCount++;
          }
        });
        if (term && rowShown === 0 && tbody.querySelectorAll('tr').length > 0) {
          const emptyTr = document.createElement('tr');
          emptyTr.setAttribute('data-search-empty', '1');
          emptyTr.innerHTML = '<td class="empty" colspan="4">Tidak ada insiden yang cocok.</td>';
          tbody.appendChild(emptyTr);
        }
      }
    }

    // 2. Halaman Alat IoT: Kontrol perangkat + Peringatan + Catatan Aktivitas
    if (document.querySelector('.iot-grid')) {
      document.querySelectorAll('.ctrl').forEach((ctrl) => {
        if (term && ctrl.textContent.toLowerCase().includes(term)) {
          ctrl.classList.add('search-match');
          firstMatch = firstMatch || ctrl;
          matchCount++;
        }
      });

      const warnCard = document.querySelector('.warn-card');
      if (term && warnCard && (warnCard.textContent + ' peringatan hari ini').toLowerCase().includes(term)) {
        warnCard.classList.add('search-match');
        firstMatch = firstMatch || warnCard;
        matchCount++;
      }

      const actList = document.getElementById('actList');
      const actEmpty = document.getElementById('actEmpty');
      if (actList) {
        let actShown = 0;
        const allItems = actList.querySelectorAll('li');
        allItems.forEach((li) => {
          const ok = !term || li.textContent.toLowerCase().includes(term);
          li.style.display = ok ? '' : 'none';
          if (ok && term) {
            actShown++;
            firstMatch = firstMatch || li;
            matchCount++;
          }
        });
        if (actEmpty && allItems.length > 0) {
          actEmpty.hidden = !(term && actShown === 0);
        }
      }
    }

    // 3. Halaman History: Pratinjau filter langsung baris tabel yang tampil
    if (document.querySelector('.sensor-log-table tbody')) {
      const tbody = document.querySelector('.sensor-log-table tbody');
      const oldTemp = tbody.querySelector('tr[data-search-empty]');
      if (oldTemp) oldTemp.remove();
      let rowShown = 0;
      tbody.querySelectorAll('tr').forEach((tr) => {
        if (tr.querySelector('td.empty')) return;
        const ok = !term || tr.textContent.toLowerCase().includes(term);
        tr.style.display = ok ? '' : 'none';
        if (ok && term) {
          rowShown++;
          firstMatch = firstMatch || tr;
          matchCount++;
        }
      });
      if (term && rowShown === 0 && tbody.querySelectorAll('tr').length > 0) {
        const emptyTr = document.createElement('tr');
        emptyTr.setAttribute('data-search-empty', '1');
        emptyTr.innerHTML = '<td class="empty" colspan="7">Tidak ada data yang cocok di halaman ini. Tekan Enter untuk cari semua halaman.</td>';
        tbody.appendChild(emptyTr);
      }
    }

    return { count: matchCount, first: firstMatch };
  }

  function setSearchOpen(open) {
    if (!searchPopover || !searchToggle) return;
    if (open) setNotifOpen(false);
    searchPopover.hidden = !open;
    searchPopover.classList.toggle('show', open);
    searchToggle.setAttribute('aria-expanded', String(open));
    if (open && searchInput) {
      syncClearBtn();
      setTimeout(() => {
        searchInput.focus();
        searchInput.select();
      }, 20);
      if (searchInput.value.trim() !== '') {
        runLiveSearch(searchInput.value.trim());
      }
    }
  }

  async function runLiveSearch(q) {
    if (!searchResults) return null;
    if (!q) {
      searchResults.hidden = true;
      searchResults.innerHTML = '';
      lastSearchPayload = null;
      return null;
    }

    searchResults.hidden = false;
    searchResults.innerHTML = '<div class="search-status-msg">Mencari...</div>';

    try {
      const res = await fetch(C.base + '/api/search.php?q=' + encodeURIComponent(q), {
        credentials: 'same-origin'
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      if (!data.ok) throw new Error(data.error || 'Gagal');
      lastSearchPayload = data;

      if (!data.items || data.items.length === 0) {
        searchResults.innerHTML = '<div class="search-status-msg">Tidak ditemukan hasil untuk "' + escapeHtml(q) + '".</div>';
        return data;
      }

      const rowsHtml = data.items.map((item) => {
        let badgeCls = 'is-page';
        if (item.kind === 'alat') {
          badgeCls = 'is-alat';
        } else if (item.kind === 'history') {
          const st = item.status || '';
          badgeCls = st === 'aman' ? 'is-aman'
            : (st === 'waspada' ? 'is-waspada' : (st === 'bahaya' ? 'is-bahaya' : ''));
        }
        return (
          '<a class="search-result-item" href="' + escapeHtml(item.url) + '">' +
            '<div class="search-result-main">' +
              '<div class="search-result-time">' + escapeHtml(item.title) + '</div>' +
              '<div class="search-result-meta">' + escapeHtml(item.desc) + '</div>' +
            '</div>' +
            '<span class="search-result-badge ' + badgeCls + '">' + escapeHtml(item.badge) + '</span>' +
          '</a>'
        );
      }).join('');

      const footerLink = data.historyTotal > 0
        ? '<a class="search-view-all" href="' + escapeHtml(data.historyUrl) + '">Lihat ' + Number(data.historyTotal) + ' data di History &rarr;</a>'
        : '';

      searchResults.innerHTML = rowsHtml + footerLink;
      return data;
    } catch (_) {
      searchResults.innerHTML = '<div class="search-status-msg">Gagal memuat pratinjau pencarian.</div>';
      return null;
    }
  }

  searchToggle && searchToggle.addEventListener('click', (e) => {
    e.stopPropagation();
    const isOpen = searchPopover && searchPopover.classList.contains('show');
    setSearchOpen(!isOpen);
  });

  searchInput && searchInput.addEventListener('input', () => {
    syncClearBtn();
    const q = searchInput.value.trim();
    filterCurrentPage(q);
    clearTimeout(searchTimer);
    if (!q) {
      if (searchResults) {
        searchResults.hidden = true;
        searchResults.innerHTML = '';
      }
      lastSearchPayload = null;
      return;
    }
    searchTimer = setTimeout(() => runLiveSearch(q), 200);
  });

  searchClear && searchClear.addEventListener('click', () => {
    if (!searchInput) return;
    searchInput.value = '';
    syncClearBtn();
    filterCurrentPage('');
    if (searchResults) {
      searchResults.hidden = true;
      searchResults.innerHTML = '';
    }
    lastSearchPayload = null;
    if (isHistoryPage() && new URLSearchParams(location.search).has('q')) {
      location.href = C.base + '/pages/history.php';
      return;
    }
    searchInput.focus();
  });

  document.querySelectorAll('.search-chip').forEach((chip) => {
    chip.addEventListener('click', () => {
      if (!searchInput) return;
      searchInput.value = chip.dataset.query || '';
      syncClearBtn();
      filterCurrentPage(searchInput.value.trim());
      runLiveSearch(searchInput.value.trim());
      searchInput.focus();
    });
  });

  searchForm && searchForm.addEventListener('submit', async (e) => {
    if (!searchInput) return;
    const q = searchInput.value.trim();

    if (isHistoryPage()) {
      if (q === '') {
        e.preventDefault();
        location.href = C.base + '/pages/history.php';
      }
      return;
    }

    e.preventDefault();
    if (q === '') {
      filterCurrentPage('');
      searchInput.focus();
      return;
    }

    const res = filterCurrentPage(q);
    if (res.count > 0) {
      setSearchOpen(false);
      res.first && res.first.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }

    const data = (lastSearchPayload && lastSearchPayload.q === q)
      ? lastSearchPayload
      : await runLiveSearch(q);

    if (data && data.items && data.items.length > 0) {
      location.href = data.items[0].url;
    } else {
      location.href = C.base + '/pages/history.php?q=' + encodeURIComponent(q);
    }
  });

  const urlQ = new URLSearchParams(location.search).get('q');
  if (urlQ && !isHistoryPage()) {
    setTimeout(() => filterCurrentPage(urlQ), 250);
  }

  // ---- Notifikasi Lonceng (Badge + Floating Toast + Popover Scrollable) ----
  const notifWrapper    = document.getElementById('notifWrapper');
  const notifToggle     = document.getElementById('notifToggle');
  const notifBadge      = document.getElementById('notifBadge');
  const notifDropdown   = document.getElementById('notifDropdown');
  const notifList       = document.getElementById('notifList');
  const notifUnreadPill = document.getElementById('notifUnreadPill');
  const notifMarkAllBtn = document.getElementById('notifMarkAllBtn');
  const notifToast      = document.getElementById('notifFloatingToast');
  const notifToastTitle = document.getElementById('notifToastTitle');
  const notifToastDesc  = document.getElementById('notifToastDesc');
  const notifToastTime  = document.getElementById('notifToastTime');
  const notifToastClose = document.getElementById('notifToastClose');

  const READ_IDS_KEY    = 'cekapi_notif_read_ids';
  const READ_ALL_AT_KEY = 'cekapi_notif_read_all_at';
  let notifItems        = [];
  let notifServerTime   = 0;
  let notifLoadedOnce   = false;
  const toastedIds      = new Set();
  let notifToastTimer;
  let activeToastItem   = null;

  function loadReadIds() {
    try {
      const raw = localStorage.getItem(READ_IDS_KEY);
      const arr = raw ? JSON.parse(raw) : [];
      return new Set(Array.isArray(arr) ? arr : []);
    } catch (_) {
      return new Set();
    }
  }

  function saveReadIds(set) {
    try {
      const arr = Array.from(set).slice(-120);
      localStorage.setItem(READ_IDS_KEY, JSON.stringify(arr));
    } catch (_) { /* abaikan */ }
  }

  function getReadAllAt() {
    try {
      return Number(localStorage.getItem(READ_ALL_AT_KEY) || 0);
    } catch (_) {
      return 0;
    }
  }

  function setReadAllAt(ts) {
    try {
      localStorage.setItem(READ_ALL_AT_KEY, String(ts));
    } catch (_) { /* abaikan */ }
  }

  function isItemUnread(item, readIds, readAllAt) {
    if (readIds.has(item.id)) return false;
    if (readAllAt > 0 && Number(item.ts || 0) <= readAllAt) return false;
    return true;
  }

  function hideFloatingToast() {
    if (!notifToast) return;
    notifToast.classList.remove('show');
    notifToast.hidden = true;
    clearTimeout(notifToastTimer);
    activeToastItem = null;
  }

  function showFloatingToast(item) {
    if (!notifToast || !item) return;
    if (notifDropdown && notifDropdown.classList.contains('show')) return;

    activeToastItem = item;
    notifToast.className = 'notif-floating-toast show type-' + (item.type || 'sensor');
    notifToast.hidden = false;
    if (notifToastTitle) notifToastTitle.textContent = item.title || 'Notifikasi Baru';
    if (notifToastDesc) notifToastDesc.textContent = item.desc || '';
    if (notifToastTime) notifToastTime.textContent = item.time || '';

    clearTimeout(notifToastTimer);
    notifToastTimer = setTimeout(hideFloatingToast, 4500);
  }

  function renderNotifications() {
    const readIds   = loadReadIds();
    const readAllAt = getReadAllAt();
    let unreadCount = 0;

    notifItems.forEach((item) => {
      if (isItemUnread(item, readIds, readAllAt)) unreadCount++;
    });

    if (notifBadge) {
      notifBadge.hidden = unreadCount === 0;
      notifBadge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
    }

    if (notifUnreadPill) {
      notifUnreadPill.hidden = unreadCount === 0;
      notifUnreadPill.textContent = unreadCount + ' baru';
    }

    if (notifMarkAllBtn) {
      notifMarkAllBtn.disabled = unreadCount === 0;
      notifMarkAllBtn.style.opacity = unreadCount === 0 ? '0.45' : '1';
    }

    if (!notifList) return;
    if (notifItems.length === 0) {
      notifList.innerHTML = '<div class="notif-empty">Belum ada notifikasi aktivitas atau sensor.</div>';
      return;
    }

    notifList.innerHTML = notifItems.map((item) => {
      const unread = isItemUnread(item, readIds, readAllAt);
      const cls = 'notif-item type-' + escapeHtml(item.type || 'sensor') + (unread ? ' is-unread' : '');
      return (
        '<a class="' + cls + '" href="' + escapeHtml(item.url || '#') + '" data-notif-id="' + escapeHtml(item.id) + '">' +
          '<span class="notif-dot" aria-hidden="true"></span>' +
          '<div class="notif-content">' +
            '<div class="notif-title">' + escapeHtml(item.title) + '</div>' +
            '<div class="notif-desc">' + escapeHtml(item.desc) + '</div>' +
            '<div class="notif-time">' + escapeHtml(item.time) + '</div>' +
          '</div>' +
          (unread ? '<span class="notif-unread-dot" aria-label="Belum dibaca"></span>' : '') +
        '</a>'
      );
    }).join('');
  }

  function markSingleRead(id) {
    if (!id) return;
    const readIds = loadReadIds();
    readIds.add(id);
    saveReadIds(readIds);
    renderNotifications();
  }

  function markAllAsRead() {
    const readIds = loadReadIds();
    let maxTs = notifServerTime || Math.floor(Date.now() / 1000);
    notifItems.forEach((item) => {
      readIds.add(item.id);
      if (Number(item.ts || 0) > maxTs) maxTs = Number(item.ts);
    });
    saveReadIds(readIds);
    setReadAllAt(maxTs);
    renderNotifications();
  }

  function setNotifOpen(open) {
    if (!notifDropdown || !notifToggle) return;
    if (open) {
      setSearchOpen(false);
      hideFloatingToast();
    }
    notifDropdown.hidden = !open;
    notifDropdown.classList.toggle('show', open);
    notifToggle.setAttribute('aria-expanded', String(open));
  }

  async function fetchNotifications(forceToast = false) {
    if (!notifWrapper) return;
    try {
      const res = await fetch(C.base + '/api/notifications.php', {
        credentials: 'same-origin',
        cache: 'no-store'
      });
      if (!res.ok) return;
      const data = await res.json();
      if (!data.ok || !Array.isArray(data.items)) return;

      const prevItems = notifItems;
      notifItems      = data.items;
      notifServerTime = Number(data.server_time || 0);

      const readIds   = loadReadIds();
      const readAllAt = getReadAllAt();

      if (!notifLoadedOnce) {
        notifLoadedOnce = true;
        notifItems.forEach((item) => toastedIds.add(item.id));
        if (forceToast && notifItems.length > 0) {
          showFloatingToast(notifItems[0]);
        }
      } else {
        const prevIds = new Set(prevItems.map((i) => i.id));
        const newestNew = notifItems.find(
          (item) => !prevIds.has(item.id) && !toastedIds.has(item.id) && isItemUnread(item, readIds, readAllAt)
        );
        notifItems.forEach((item) => toastedIds.add(item.id));
        if (newestNew) {
          showFloatingToast(newestNew);
        } else if (forceToast && notifItems.length > 0 && isItemUnread(notifItems[0], readIds, readAllAt)) {
          showFloatingToast(notifItems[0]);
        }
      }

      renderNotifications();
    } catch (_) {
      // Abaikan error jaringan sementara saat polling
    }
  }

  C.refreshNotifications = (showToastForLatest = false) => fetchNotifications(showToastForLatest);

  notifToggle && notifToggle.addEventListener('click', (e) => {
    e.stopPropagation();
    const isOpen = notifDropdown && notifDropdown.classList.contains('show');
    setNotifOpen(!isOpen);
  });

  notifMarkAllBtn && notifMarkAllBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    markAllAsRead();
  });

  notifList && notifList.addEventListener('click', (e) => {
    const link = e.target.closest('a[data-notif-id]');
    if (!link) return;
    markSingleRead(link.getAttribute('data-notif-id'));
  });

  notifToastClose && notifToastClose.addEventListener('click', (e) => {
    e.stopPropagation();
    hideFloatingToast();
  });

  notifToast && notifToast.addEventListener('click', () => {
    if (activeToastItem) {
      markSingleRead(activeToastItem.id);
    }
    hideFloatingToast();
    setNotifOpen(true);
  });

  notifToast && notifToast.addEventListener('mouseenter', () => clearTimeout(notifToastTimer));
  notifToast && notifToast.addEventListener('mouseleave', () => {
    if (notifToast.classList.contains('show')) {
      notifToastTimer = setTimeout(hideFloatingToast, 2500);
    }
  });

  if (notifWrapper) {
    fetchNotifications(false);
    window.setInterval(() => {
      if (document.visibilityState === 'visible') {
        fetchNotifications(false);
      }
    }, 5000);
  }

  document.addEventListener('click', (e) => {
    if (searchWrapper && !searchWrapper.contains(e.target)) {
      setSearchOpen(false);
    }
    if (notifWrapper && !notifWrapper.contains(e.target)) {
      setNotifOpen(false);
    }
  });

  // ---- Modal Edit Profil Admin ----
  const profileBtn         = document.getElementById('profileBtn');
  const profileAvatar      = document.getElementById('profileAvatar');
  const profileName        = document.getElementById('profileName');
  const profileEmail       = document.getElementById('profileEmail');
  const profileModal       = document.getElementById('profileModal');
  const profileModalAvatar = document.getElementById('profileModalAvatar');
  const profileCloseBtn    = document.getElementById('profileCloseBtn');
  const profileCancelBtn   = document.getElementById('profileCancelBtn');
  const profileForm        = document.getElementById('profileForm');
  const pfName             = document.getElementById('pfName');
  const pfEmail            = document.getElementById('pfEmail');
  const pfCurrentPass      = document.getElementById('pfCurrentPass');
  const pfNewPass          = document.getElementById('pfNewPass');
  const pfConfirmPass      = document.getElementById('pfConfirmPass');
  const pfErr              = document.getElementById('pfErr');
  const profileSaveBtn     = document.getElementById('profileSaveBtn');

  function openProfileModal() {
    if (!profileModal) return;
    setNav(false);
    setSearchOpen(false);
    setNotifOpen(false);
    hideFloatingToast();

    if (pfName && profileName) pfName.value = profileName.textContent.trim();
    if (pfEmail && profileEmail) pfEmail.value = profileEmail.textContent.trim();
    if (profileModalAvatar && profileAvatar) {
      profileModalAvatar.textContent = profileAvatar.textContent.trim();
    }
    if (pfCurrentPass) pfCurrentPass.value = '';
    if (pfNewPass) pfNewPass.value = '';
    if (pfConfirmPass) pfConfirmPass.value = '';
    if (pfErr) {
      pfErr.textContent = '';
      pfErr.hidden = true;
    }

    profileModal.hidden = false;
    profileModal.classList.add('show');
    setTimeout(() => pfName && pfName.focus(), 20);
  }

  function closeProfileModal() {
    if (!profileModal) return;
    profileModal.classList.remove('show');
    profileModal.hidden = true;
  }

  profileBtn && profileBtn.addEventListener('click', openProfileModal);
  profileCloseBtn && profileCloseBtn.addEventListener('click', closeProfileModal);
  profileCancelBtn && profileCancelBtn.addEventListener('click', closeProfileModal);

  profileModal && profileModal.addEventListener('click', (e) => {
    if (e.target === profileModal) closeProfileModal();
  });

  profileForm && profileForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!pfErr || !profileSaveBtn) return;

    const name            = (pfName ? pfName.value : '').trim();
    const email           = (pfEmail ? pfEmail.value : '').trim();
    const currentPassword = pfCurrentPass ? pfCurrentPass.value : '';
    const newPassword     = pfNewPass ? pfNewPass.value : '';
    const confirmPassword = pfConfirmPass ? pfConfirmPass.value : '';

    pfErr.textContent = '';
    pfErr.hidden = true;

    if (name.length < 2) {
      pfErr.textContent = 'Nama minimal 2 karakter.';
      pfErr.hidden = false;
      pfName && pfName.focus();
      return;
    }
    if (!email) {
      pfErr.textContent = 'Email wajib diisi.';
      pfErr.hidden = false;
      pfEmail && pfEmail.focus();
      return;
    }
    if (newPassword || confirmPassword) {
      if (!currentPassword) {
        pfErr.textContent = 'Masukkan password saat ini untuk mengganti password.';
        pfErr.hidden = false;
        pfCurrentPass && pfCurrentPass.focus();
        return;
      }
      if (newPassword.length < 6) {
        pfErr.textContent = 'Password baru minimal 6 karakter.';
        pfErr.hidden = false;
        pfNewPass && pfNewPass.focus();
        return;
      }
      if (newPassword !== confirmPassword) {
        pfErr.textContent = 'Konfirmasi password baru tidak cocok.';
        pfErr.hidden = false;
        pfConfirmPass && pfConfirmPass.focus();
        return;
      }
    }

    profileSaveBtn.disabled = true;
    try {
      const data = await C.postJSON('profile.php', {
        name,
        email,
        current_password: currentPassword,
        new_password: newPassword,
        confirm_password: confirmPassword
      });
      if (data.admin) {
        if (profileName) profileName.textContent = data.admin.nama;
        if (profileEmail) profileEmail.textContent = data.admin.email;
        if (profileAvatar) profileAvatar.textContent = data.admin.initial;
        if (profileModalAvatar) profileModalAvatar.textContent = data.admin.initial;
      }
      closeProfileModal();
      C.toast('Profil admin berhasil diperbarui.');
    } catch (err) {
      pfErr.textContent = err.message || 'Gagal memperbarui profil.';
      pfErr.hidden = false;
    } finally {
      profileSaveBtn.disabled = false;
    }
  });

  // ---- Modal Konfirmasi Logout ----
  const logoutModal = document.getElementById('logoutModal');
  const logoutForm  = document.getElementById('logoutForm');

  window.openLogoutModal = () => {
    if (!logoutModal) return;
    setNav(false);
    setSearchOpen(false);
    setNotifOpen(false);
    closeProfileModal();
    hideFloatingToast();
    logoutModal.hidden = false;
    logoutModal.classList.add('show');
  };

  window.closeLogoutModal = () => {
    if (!logoutModal) return;
    logoutModal.classList.remove('show');
    logoutModal.hidden = true;
  };

  window.confirmLogout = () => {
    if (logoutForm) logoutForm.submit();
  };

  logoutModal && logoutModal.addEventListener('click', (e) => {
    if (e.target === logoutModal) window.closeLogoutModal();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      setNav(false);
      setSearchOpen(false);
      setNotifOpen(false);
      closeProfileModal();
      hideFloatingToast();
      window.closeLogoutModal();
    }
  });

  // ---- Toast ----
  let timer;
  C.toast = (msg, isError = false) => {
    const el = document.getElementById('toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.toggle('error', isError);
    el.classList.add('show');
    clearTimeout(timer);
    timer = setTimeout(() => el.classList.remove('show'), 2800);
  };

  // ---- POST JSON dengan token CSRF ----
  C.postJSON = async (path, body) => {
    const res = await fetch(C.base + '/api/' + path, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf },
      body: JSON.stringify(body)
    });
    if (res.status === 401) { location.href = C.base + '/login.php'; throw new Error('Sesi berakhir'); }
    let data = {};
    try { data = await res.json(); } catch (_) { /* abaikan */ }
    if (!res.ok || data.ok === false) throw new Error(data.error || ('Gagal (HTTP ' + res.status + ')'));
    return data;
  };
})();
