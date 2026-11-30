<?php
/** Variabel: $pageLibs (URL skrip eksternal), $pageJs (nama file js tanpa .js) */
$pageLibs = $pageLibs ?? [];
$pageJs   = $pageJs ?? [];
$jsVer    = static fn (string $rel): string => (string) (@filemtime(__DIR__ . '/../../assets/js/' . $rel) ?: 1);
?>
</div><!-- /.shell -->
<?php $admModal = current_admin(); ?>
<!-- Modal Edit Profil Admin -->
<div class="profile-overlay" id="profileModal" role="dialog" aria-modal="true" aria-labelledby="profileModalTitle" hidden>
  <div class="profile-modal">
    <button type="button" class="profile-close" id="profileCloseBtn" aria-label="Tutup modal">&times;</button>
    <div class="profile-modal-head">
      <span class="profile-modal-avatar" id="profileModalAvatar" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($admModal['nama'], 0, 1))) ?></span>
      <div>
        <h3 class="profile-modal-title" id="profileModalTitle">Edit Profil Admin</h3>
        <p class="profile-modal-sub">Perbarui nama, email, atau password akun admin.</p>
      </div>
    </div>
    <form id="profileForm" novalidate>
      <div class="pf-group">
        <label for="pfName">Nama Admin</label>
        <input type="text" id="pfName" name="name" value="<?= h($admModal['nama']) ?>" required maxlength="100" autocomplete="name">
      </div>
      <div class="pf-group">
        <label for="pfEmail">Email</label>
        <input type="email" id="pfEmail" name="email" value="<?= h($admModal['email']) ?>" required autocomplete="email">
      </div>
      <div class="pf-divider"><span>Ubah Password (Opsional)</span></div>
      <div class="pf-group">
        <label for="pfCurrentPass">Password Saat Ini</label>
        <input type="password" id="pfCurrentPass" name="current_password" placeholder="Diisi jika ingin mengubah password" autocomplete="current-password">
      </div>
      <div class="pf-row2">
        <div class="pf-group">
          <label for="pfNewPass">Password Baru</label>
          <input type="password" id="pfNewPass" name="new_password" placeholder="Min. 6 karakter" autocomplete="new-password">
        </div>
        <div class="pf-group">
          <label for="pfConfirmPass">Konfirmasi Password</label>
          <input type="password" id="pfConfirmPass" name="confirm_password" placeholder="Ulangi password baru" autocomplete="new-password">
        </div>
      </div>
      <p class="pf-err" id="pfErr" hidden></p>
      <div class="pf-actions">
        <button type="button" class="btn-pf-cancel" id="profileCancelBtn">Batal</button>
        <button type="submit" class="btn-pf-save" id="profileSaveBtn">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Konfirmasi Logout -->
<div class="logout-overlay" id="logoutModal" role="dialog" aria-modal="true" aria-labelledby="logoutModalTitle" hidden>
  <div class="logout-modal">
    <div class="logout-modal-icon">
      <svg xmlns="http://www.w3.org/2000/svg" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#d10f1f" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
    </div>
    <h3 class="logout-modal-title" id="logoutModalTitle">Keluar dari Akun?</h3>
    <p class="logout-modal-text">Apakah Anda yakin ingin logout dari sistem CekApi.id?</p>
    <div class="logout-modal-actions">
      <button type="button" class="btn-logout-cancel" onclick="closeLogoutModal()">Batal</button>
      <button type="button" class="btn-logout-confirm" onclick="confirmLogout()">Ya, Logout</button>
    </div>
  </div>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script>
  window.CEKAPI = { base: <?= json_encode(BASE_URL) ?>, csrf: <?= json_encode(csrf_token()) ?> };
</script>
<?php foreach ($pageLibs as $src): ?>
<script src="<?= h($src) ?>"></script>
<?php endforeach; ?>
<script src="<?= h(base_url('assets/js/app.js')) ?>?v=<?= $jsVer('app.js') ?>"></script>
<?php foreach ($pageJs as $j): ?>
<script src="<?= h(base_url('assets/js/' . $j . '.js')) ?>?v=<?= $jsVer($j . '.js') ?>"></script>
<?php endforeach; ?>
</body>
</html>
