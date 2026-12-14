<?php
/**
 * Studio Settings & Admin Account Configuration
 * Ruu Arts Admin Panel
 */

require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/helpers/auth.php';
require_once __DIR__ . '/../backend/helpers/response.php';

requireAdminAuth();

$pdo = getDbConnection();
$activeNav = 'settings';
$pageTitle = 'Studio Configuration & Security — Ruu Arts Admin';

// Fetch current settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM studio_settings");
$settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$admin = getCurrentAdminUser();

require_once __DIR__ . '/includes/header.php';
?>

<div style="display: grid; grid-template-columns: 1fr; gap: 2rem; max-width: 1040px;">

  <!-- ─── 1. STUDIO CONTACT & IDENTITY CARD ──────────────────── -->
  <div class="admin-card">
    <div class="admin-card__header">
      <div class="admin-card__title">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
        </svg>
        Studio Identity &amp; Contact Information
      </div>
    </div>

    <div class="admin-card__body">
      <form id="studioSettingsForm" onsubmit="handleSettingsSubmit(event)">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="siteTitle">Website Title</label>
            <input type="text" id="siteTitle" name="site_title" class="form-control" value="<?= htmlspecialchars($settings['site_title'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label" for="artistName">Artist / Founder Name</label>
            <input type="text" id="artistName" name="artist_name" class="form-control" value="<?= htmlspecialchars($settings['artist_name'] ?? '') ?>">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="contactEmail">Direct Inquiries Email</label>
            <input type="email" id="contactEmail" name="contact_email" class="form-control" value="<?= htmlspecialchars($settings['contact_email'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="contactPhone">Direct Phone / WhatsApp</label>
            <input type="text" id="contactPhone" name="contact_phone" class="form-control" value="<?= htmlspecialchars($settings['contact_phone'] ?? '') ?>">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="studioLocation">Studio &amp; Location Address</label>
            <input type="text" id="studioLocation" name="studio_location" class="form-control" value="<?= htmlspecialchars($settings['studio_location'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label" for="currencyCode">Default Store Currency</label>
            <input type="text" id="currencyCode" name="currency_code" class="form-control" value="<?= htmlspecialchars($settings['currency_code'] ?? 'USD') ?>">
          </div>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 1rem;">
          <button type="submit" class="btn btn-primary" id="saveSettingsBtn">
            Save Contact Settings
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ─── 2. SOCIAL MEDIA & STOCK ECOSYSTEM ──────────────────── -->
  <div class="admin-card">
    <div class="admin-card__header">
      <div class="admin-card__title">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
          <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
        </svg>
        Creative Ecosystem &amp; Stock Contributor Platforms
      </div>
    </div>

    <div class="admin-card__body">
      <form id="socialSettingsForm" onsubmit="handleSocialSubmit(event)">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="socialYoutube">YouTube Channel URL</label>
            <input type="url" id="socialYoutube" name="social_youtube" class="form-control" value="<?= htmlspecialchars($settings['social_youtube'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label" for="socialAdobestock">Adobe Stock Contributor Portfolio</label>
            <input type="url" id="socialAdobestock" name="social_adobestock" class="form-control" value="<?= htmlspecialchars($settings['social_adobestock'] ?? '') ?>">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="socialInstagram">Instagram Profile URL</label>
            <input type="url" id="socialInstagram" name="social_instagram" class="form-control" value="<?= htmlspecialchars($settings['social_instagram'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label" for="socialLinkedin">LinkedIn Profile URL</label>
            <input type="url" id="socialLinkedin" name="social_linkedin" class="form-control" value="<?= htmlspecialchars($settings['social_linkedin'] ?? '') ?>">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="socialFacebook">Facebook Page URL</label>
            <input type="url" id="socialFacebook" name="social_facebook" class="form-control" value="<?= htmlspecialchars($settings['social_facebook'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label" for="socialBehance">Behance Portfolio URL</label>
            <input type="url" id="socialBehance" name="social_behance" class="form-control" value="<?= htmlspecialchars($settings['social_behance'] ?? '') ?>">
          </div>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 1rem;">
          <button type="submit" class="btn btn-primary" id="saveSocialBtn">
            Save Ecosystem Links
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ─── 3. SECURITY & ADMIN CREDENTIALS ────────────────────── -->
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.5rem;">
    <!-- Profile Edit -->
    <div class="admin-card">
      <div class="admin-card__header">
        <div class="admin-card__title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>
          </svg>
          Admin Account Details
        </div>
      </div>
      <div class="admin-card__body">
        <form id="profileForm" onsubmit="handleProfileSubmit(event)">
          <div class="form-group">
            <label class="form-label" for="adminFullName">Full Name</label>
            <input type="text" id="adminFullName" class="form-control" value="<?= htmlspecialchars($admin['full_name'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="adminUsername">Username</label>
            <input type="text" id="adminUsername" class="form-control" value="<?= htmlspecialchars($admin['username'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="adminEmail">Email Address</label>
            <input type="email" id="adminEmail" class="form-control" value="<?= htmlspecialchars($admin['email'] ?? '') ?>" required>
          </div>
          <button type="submit" class="btn btn-secondary" id="saveProfileBtn" style="width: 100%; margin-top: 0.5rem;">
            Update Profile
          </button>
        </form>
      </div>
    </div>

    <!-- Password Change -->
    <div class="admin-card">
      <div class="admin-card__header">
        <div class="admin-card__title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
          </svg>
          Change Access Password
        </div>
      </div>
      <div class="admin-card__body">
        <form id="passwordForm" onsubmit="handlePasswordSubmit(event)">
          <div class="form-group">
            <label class="form-label" for="currentPassword">Current Password</label>
            <input type="password" id="currentPassword" class="form-control" required placeholder="Enter current password">
          </div>
          <div class="form-group">
            <label class="form-label" for="newPassword">New Password</label>
            <input type="password" id="newPassword" class="form-control" required minlength="8" placeholder="At least 8 characters">
          </div>
          <div class="form-group">
            <label class="form-label" for="confirmPassword">Confirm New Password</label>
            <input type="password" id="confirmPassword" class="form-control" required minlength="8" placeholder="Re-enter new password">
          </div>
          <button type="submit" class="btn btn-primary" id="savePasswordBtn" style="width: 100%; margin-top: 0.5rem;">
            Update Password
          </button>
        </form>
      </div>
    </div>
  </div>

</div>

<script>
async function handleSettingsSubmit(e) {
  e.preventDefault();
  const btn = document.getElementById('saveSettingsBtn');
  btn.disabled = true;
  btn.textContent = 'Saving...';

  try {
    const res = await apiRequest('api/settings.php', {
      action: 'update_settings',
      site_title: document.getElementById('siteTitle').value.trim(),
      artist_name: document.getElementById('artistName').value.trim(),
      contact_email: document.getElementById('contactEmail').value.trim(),
      contact_phone: document.getElementById('contactPhone').value.trim(),
      studio_location: document.getElementById('studioLocation').value.trim(),
      currency_code: document.getElementById('currencyCode').value.trim()
    });

    if (res.success) {
      showToast(res.message, 'success');
    } else {
      showToast(res.error || 'Failed to update settings.', 'error');
    }
  } catch (err) {
    showToast('Failed to connect to server.', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Save Contact Settings';
  }
}

async function handleSocialSubmit(e) {
  e.preventDefault();
  const btn = document.getElementById('saveSocialBtn');
  btn.disabled = true;
  btn.textContent = 'Saving...';

  try {
    const res = await apiRequest('api/settings.php', {
      action: 'update_settings',
      social_youtube: document.getElementById('socialYoutube').value.trim(),
      social_adobestock: document.getElementById('socialAdobestock').value.trim(),
      social_instagram: document.getElementById('socialInstagram').value.trim(),
      social_linkedin: document.getElementById('socialLinkedin').value.trim(),
      social_facebook: document.getElementById('socialFacebook').value.trim(),
      social_behance: document.getElementById('socialBehance').value.trim()
    });

    if (res.success) {
      showToast(res.message, 'success');
    } else {
      showToast(res.error || 'Failed to update ecosystem links.', 'error');
    }
  } catch (err) {
    showToast('Failed to connect to server.', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Save Ecosystem Links';
  }
}

async function handleProfileSubmit(e) {
  e.preventDefault();
  const btn = document.getElementById('saveProfileBtn');
  btn.disabled = true;
  btn.textContent = 'Saving...';

  try {
    const res = await apiRequest('api/settings.php', 'POST', {
      action: 'update_profile',
      full_name: document.getElementById('adminFullName').value.trim(),
      username: document.getElementById('adminUsername').value.trim(),
      email: document.getElementById('adminEmail').value.trim()
    });

    if (res.success) {
      showToast(res.message, 'success');
    } else {
      showToast(res.error || 'Failed to update profile.', 'error');
    }
  } catch (err) {
    showToast('Failed to connect to server.', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Update Profile';
  }
}

async function handlePasswordSubmit(e) {
  e.preventDefault();
  const cur = document.getElementById('currentPassword').value;
  const next = document.getElementById('newPassword').value;
  const conf = document.getElementById('confirmPassword').value;

  if (next !== conf) {
    showToast('New passwords do not match.', 'error');
    return;
  }

  const btn = document.getElementById('savePasswordBtn');
  btn.disabled = true;
  btn.textContent = 'Updating Password...';

  try {
    const res = await apiRequest('api/settings.php', {
      action: 'change_password',
      current_password: cur,
      new_password: next,
      confirm_password: conf
    });

    if (res.success) {
      showToast(res.message, 'success');
      document.getElementById('passwordForm').reset();
    } else {
      showToast(res.error || 'Failed to change password.', 'error');
    }
  } catch (err) {
    showToast('Failed to connect to server.', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Update Password';
  }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

