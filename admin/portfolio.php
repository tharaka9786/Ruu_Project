<?php
/**
 * Portfolio & Artworks Catalog Management
 * Ruu Arts Admin Panel
 */

require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/helpers/auth.php';
require_once __DIR__ . '/../backend/helpers/response.php';

requireAdminAuth();

$pdo = getDbConnection();
$activeNav = 'portfolio';
$pageTitle = 'Portfolio & Artworks Catalog — Ruu Arts Admin';

// Categories taxonomy
$categories = [
    'all'      => 'All Artworks',
    'fineart'  => 'Fine Art',
    'arch'     => 'Architecture',
    'food'     => 'Culinary & Food',
    'portrait' => 'Portraiture',
    'wedding'  => 'Wedding & Editorial',
    'sport'    => 'Sport & Movement',
    'stock'    => 'Stock Licensing',
    'studio'   => 'Studio & Experimental',
    'product'  => 'Commercial Product'
];

$selectedCat = sanitizeString($_GET['cat'] ?? 'all');
$searchQuery = sanitizeString($_GET['q'] ?? '');

// Build query
$sql = "SELECT * FROM portfolio_items WHERE 1=1";
$params = [];

if ($selectedCat !== 'all' && array_key_exists($selectedCat, $categories)) {
    $sql .= " AND category = ?";
    $params[] = $selectedCat;
}

if (!empty($searchQuery)) {
    $sql .= " AND (title LIKE ? OR description LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

$sql .= " ORDER BY sort_order ASC, id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$artworks = $stmt->fetchAll();

// Category counts for quick tabs
$countStmt = $pdo->query("SELECT category, COUNT(*) as count FROM portfolio_items GROUP BY category");
$catCounts = $countStmt->fetchAll(PDO::FETCH_KEY_PAIR);
$totalArtworks = array_sum($catCounts);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Action Bar -->
<div class="toolbar">
  <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
    <form method="GET" action="portfolio.php" class="search-input-wrap">
      <?php if ($selectedCat !== 'all'): ?>
        <input type="hidden" name="cat" value="<?= htmlspecialchars($selectedCat) ?>">
      <?php endif; ?>
      <svg class="search-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
      </svg>
      <input
        type="search"
        name="q"
        value="<?= htmlspecialchars($searchQuery) ?>"
        class="form-control"
        placeholder="Search title, series..."
      >
    </form>

    <div style="color: var(--clr-muted); font-size: 0.85rem;">
      Showing <?= count($artworks) ?> of <?= $totalArtworks ?> artworks
    </div>
  </div>

  <button type="button" class="btn btn-primary" onclick="openArtworkModal()">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
    Add Artwork
  </button>
</div>

<!-- Category Filters Nav Pills -->
<div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1.5rem;">
  <?php foreach ($categories as $catKey => $catLabel): 
    $isActive = ($selectedCat === $catKey);
    $badgeCount = ($catKey === 'all') ? $totalArtworks : ($catCounts[$catKey] ?? 0);
  ?>
    <a
      href="portfolio.php?cat=<?= urlencode($catKey) ?><?= !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '' ?>"
      class="btn <?= $isActive ? 'btn-primary' : 'btn-secondary' ?>"
      style="padding: 0.4rem 0.85rem; font-size: 0.8rem; border-radius: 9999px;"
    >
      <?= htmlspecialchars($catLabel) ?>
      <span style="opacity: 0.6; font-size: 0.75rem; margin-left: 0.25rem;">(<?= $badgeCount ?>)</span>
    </a>
  <?php endforeach; ?>
</div>

<!-- Artworks Grid -->
<?php if (empty($artworks)): ?>
  <div class="admin-card">
    <div class="admin-card__body" style="text-align: center; padding: 4rem 2rem;">
      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--clr-faint)" stroke-width="1.5" style="margin-bottom: 1rem;">
        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>
      </svg>
      <h3 style="color: var(--clr-ivory); margin-bottom: 0.5rem;">No Artworks Found</h3>
      <p style="color: var(--clr-muted); max-width: 420px; margin: 0 auto 1.5rem;">
        <?= !empty($searchQuery) ? 'No artwork matched your search query. Try resetting your search filter.' : 'This category does not have any artwork records yet. Click below to add one.' ?>
      </p>
      <button type="button" class="btn btn-primary" onclick="openArtworkModal('<?= htmlspecialchars($selectedCat !== 'all' ? $selectedCat : 'fineart') ?>')">
        Add First Artwork
      </button>
    </div>
  </div>
<?php else: ?>
  <div class="portfolio-admin-grid">
    <?php foreach ($artworks as $item): 
      // Handle image path relative to website root
      $imgSrc = (str_starts_with($item['image_path'], 'http') || str_starts_with($item['image_path'], '/'))
                ? $item['image_path']
                : '../' . $item['image_path'];
      $catName = $categories[$item['category']] ?? ucfirst($item['category']);
    ?>
      <div class="artwork-card" id="artwork-card-<?= $item['id'] ?>">
        <div class="artwork-card__media">
          <img
            src="<?= htmlspecialchars($imgSrc) ?>"
            alt="<?= htmlspecialchars($item['title']) ?>"
            class="artwork-card__img"
            loading="lazy"
            onerror="this.src='../assets/images/portfolio/fine-art/portfolio-01.jpg'"
          >
          <div class="artwork-card__overlay">
            <span class="artwork-card__category"><?= htmlspecialchars($catName) ?></span>
            <button
              type="button"
              class="artwork-card__star <?= $item['is_featured'] ? 'is-featured' : '' ?>"
              onclick="toggleFeatured(<?= $item['id'] ?>, this)"
              title="<?= $item['is_featured'] ? 'Featured (Click to unfeature)' : 'Mark as Featured on Homepage' ?>"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="<?= $item['is_featured'] ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
              </svg>
            </button>
          </div>
        </div>

        <div class="artwork-card__body">
          <div class="artwork-card__title"><?= htmlspecialchars($item['title']) ?></div>
          <?php if (!empty($item['description'])): ?>
            <div class="artwork-card__desc"><?= htmlspecialchars($item['description']) ?></div>
          <?php else: ?>
            <div class="artwork-card__desc" style="font-style: italic; opacity: 0.5;">No description provided.</div>
          <?php endif; ?>

          <div class="artwork-card__footer">
            <span>Order #<?= (int)$item['sort_order'] ?> &bull; <?= strtoupper(htmlspecialchars($item['aspect_ratio'])) ?></span>
            <div class="artwork-card__actions">
              <button
                type="button"
                class="btn btn-secondary btn-icon"
                onclick='editArtwork(<?= json_encode($item, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                title="Edit Artwork"
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
              </button>
              <button
                type="button"
                class="btn btn-danger btn-icon"
                onclick="confirmDeleteArtwork(<?= $item['id'] ?>, '<?= addslashes(htmlspecialchars($item['title'])) ?>')"
                title="Delete Artwork"
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                </svg>
              </button>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- ─── ADD / EDIT ARTWORK MODAL ───────────────────────────── -->
<div class="modal-backdrop" id="artworkModal">
  <div class="modal-box" style="max-width: 620px;">
    <div class="modal-header">
      <h3 class="modal-title" id="artworkModalTitle">Add New Artwork</h3>
      <button type="button" class="modal-close" onclick="closeArtworkModal()">&times;</button>
    </div>

    <form id="artworkForm" onsubmit="handleArtworkSubmit(event)" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
        <input type="hidden" name="action" id="artAction" value="create">
        <input type="hidden" name="id" id="artId" value="0">
        <input type="hidden" name="existing_image_path" id="artExistingImagePath" value="">

        <div class="form-group">
          <label class="form-label" for="artTitle">Artwork Title *</label>
          <input type="text" name="title" id="artTitle" class="form-control" required placeholder="e.g. Celestial Dawn: Monolithic Void">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="artCategory">Curatorial Category *</label>
            <select name="category" id="artCategory" class="form-control" required>
              <option value="fineart">Fine Art</option>
              <option value="arch">Architecture & Spatial</option>
              <option value="food">Culinary & Gastronomy</option>
              <option value="portrait">Creative Portraiture</option>
              <option value="wedding">Editorial & Wedding</option>
              <option value="sport">Action & Movement</option>
              <option value="stock">Stock Licensing</option>
              <option value="studio">Studio & Experimental</option>
              <option value="product">Commercial Product</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="artAspectRatio">Aspect Ratio</label>
            <select name="aspect_ratio" id="artAspectRatio" class="form-control">
              <option value="landscape">Landscape (16:10 / 4:3)</option>
              <option value="portrait">Portrait (3:4 / 2:3)</option>
              <option value="square">Square (1:1)</option>
              <option value="ultrawide">Cinematic Ultrawide (21:9)</option>
            </select>
          </div>
        </div>

        <!-- Image Upload Field with Live Preview -->
        <div class="form-group">
          <label class="form-label">Artwork Image *</label>
          <div class="image-preview-zone" onclick="document.getElementById('artImageFile').click()">
            <img id="imagePreview" src="" alt="Artwork Preview" class="image-preview-zone__img" style="display: none;">
            <div id="imagePreviewEmpty">
              <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="var(--clr-gold)" stroke-width="1.5" style="margin-bottom: 0.5rem;">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
              </svg>
              <div class="image-preview-zone__text">
                <strong style="color: var(--clr-ivory);">Click to upload</strong> or drag & drop high-resolution artwork
              </div>
              <div style="font-size: 0.75rem; color: var(--clr-faint); margin-top: 0.25rem;">
                PNG, JPG, or WebP up to 25MB
              </div>
            </div>
            <input
              type="file"
              name="image"
              id="artImageFile"
              accept="image/jpeg,image/png,image/webp"
              style="display: none;"
              onchange="handleImageFileSelected(this)"
            >
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="artSortOrder">Sort Order</label>
            <input type="number" name="sort_order" id="artSortOrder" class="form-control" value="0" min="0" step="1">
            <small style="color: var(--clr-faint); font-size: 0.75rem;">Lower numbers appear first in catalog.</small>
          </div>

          <div class="form-group" style="display: flex; flex-direction: column; justify-content: center;">
            <label class="form-label">Featured Showcase</label>
            <label style="display: flex; align-items: center; gap: 0.6rem; color: var(--clr-ivory); cursor: pointer; margin-top: 0.35rem;">
              <input type="checkbox" name="is_featured" id="artIsFeatured" value="1" style="accent-color: var(--clr-gold); width: 18px; height: 18px;">
              <span>Highlight on Homepage Showcase</span>
            </label>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="artDescription">Curatorial Description / Technical Notes</label>
          <textarea
            name="description"
            id="artDescription"
            class="form-control"
            rows="3"
            placeholder="e.g. Medium format visual capture with titanium frame archival canvas..."
          ></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeArtworkModal()">Cancel</button>
        <button type="submit" class="btn btn-primary" id="saveArtworkBtn">
          Save Artwork
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ─── DELETE CONFIRMATION MODAL ──────────────────────────── -->
<div class="modal-backdrop" id="deleteModal">
  <div class="modal-box" style="max-width: 440px;">
    <div class="modal-header">
      <h3 class="modal-title" style="color: #ef4444;">Delete Artwork</h3>
      <button type="button" class="modal-close" onclick="closeDeleteModal()">&times;</button>
    </div>
    <div class="modal-body">
      <p style="color: var(--clr-ivory); margin-bottom: 0.75rem;">
        Are you sure you want to delete <strong id="deleteArtworkTitle" style="color: var(--clr-gold);"></strong>?
      </p>
      <p style="color: var(--clr-muted); font-size: 0.85rem;">
        This will permanently remove the item from the studio database and delete associated uploaded image files. This action cannot be reversed.
      </p>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
      <button type="button" class="btn btn-danger" id="confirmDeleteBtn" onclick="executeDeleteArtwork()">
        Confirm Delete
      </button>
    </div>
  </div>
</div>

<script>
let pendingDeleteId = null;

function openArtworkModal(defaultCategory = null) {
  document.getElementById('artworkModalTitle').textContent = 'Add New Artwork';
  document.getElementById('artAction').value = 'create';
  document.getElementById('artId').value = '0';
  document.getElementById('artTitle').value = '';
  document.getElementById('artCategory').value = defaultCategory || 'fineart';
  document.getElementById('artAspectRatio').value = 'landscape';
  document.getElementById('artSortOrder').value = '0';
  document.getElementById('artIsFeatured').checked = false;
  document.getElementById('artDescription').value = '';
  document.getElementById('artExistingImagePath').value = '';
  document.getElementById('artImageFile').value = '';

  const preview = document.getElementById('imagePreview');
  const empty = document.getElementById('imagePreviewEmpty');
  preview.style.display = 'none';
  empty.style.display = 'block';

  document.getElementById('artworkModal').classList.add('active');
}

function closeArtworkModal() {
  document.getElementById('artworkModal').classList.remove('active');
}

function editArtwork(item) {
  document.getElementById('artworkModalTitle').textContent = 'Edit Artwork #' + item.id;
  document.getElementById('artAction').value = 'update';
  document.getElementById('artId').value = item.id;
  document.getElementById('artTitle').value = item.title;
  document.getElementById('artCategory').value = item.category;
  document.getElementById('artAspectRatio').value = item.aspect_ratio || 'landscape';
  document.getElementById('artSortOrder').value = item.sort_order || 0;
  document.getElementById('artIsFeatured').checked = parseInt(item.is_featured) === 1;
  document.getElementById('artDescription').value = item.description || '';
  document.getElementById('artExistingImagePath').value = item.image_path;
  document.getElementById('artImageFile').value = '';

  const preview = document.getElementById('imagePreview');
  const empty = document.getElementById('imagePreviewEmpty');

  if (item.image_path) {
    const src = (item.image_path.startsWith('http') || item.image_path.startsWith('/'))
      ? item.image_path
      : '../' + item.image_path;
    preview.src = src;
    preview.style.display = 'block';
    empty.style.display = 'none';
  } else {
    preview.style.display = 'none';
    empty.style.display = 'block';
  }

  document.getElementById('artworkModal').classList.add('active');
}

function handleImageFileSelected(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const preview = document.getElementById('imagePreview');
      const empty = document.getElementById('imagePreviewEmpty');
      preview.src = e.target.result;
      preview.style.display = 'block';
      empty.style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
  }
}

async function handleArtworkSubmit(e) {
  e.preventDefault();
  const form = document.getElementById('artworkForm');
  const formData = new FormData(form);
  const saveBtn = document.getElementById('saveArtworkBtn');
  const origText = saveBtn.textContent;

  saveBtn.disabled = true;
  saveBtn.textContent = 'Saving...';

  try {
    const res = await fetch('api/portfolio.php', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    if (data.success) {
      showToast(data.message || 'Artwork saved successfully!', 'success');
      closeArtworkModal();
      setTimeout(() => location.reload(), 600);
    } else {
      showToast(data.error || 'Failed to save artwork.', 'error');
    }
  } catch (err) {
    showToast('Network error while saving artwork.', 'error');
  } finally {
    saveBtn.disabled = false;
    saveBtn.textContent = origText;
  }
}

async function toggleFeatured(id, btn) {
  try {
    const res = await apiRequest('api/portfolio.php', {
      action: 'toggle_featured',
      id: id
    });

    if (res.success) {
      if (res.is_featured) {
        btn.classList.add('is-featured');
        btn.querySelector('svg').setAttribute('fill', 'currentColor');
      } else {
        btn.classList.remove('is-featured');
        btn.querySelector('svg').setAttribute('fill', 'none');
      }
      showToast(res.message, 'success');
    } else {
      showToast(res.error || 'Failed to update featured state.', 'error');
    }
  } catch (err) {
    showToast('Failed to connect to server.', 'error');
  }
}

function confirmDeleteArtwork(id, title) {
  pendingDeleteId = id;
  document.getElementById('deleteArtworkTitle').textContent = title;
  document.getElementById('deleteModal').classList.add('active');
}

function closeDeleteModal() {
  pendingDeleteId = null;
  document.getElementById('deleteModal').classList.remove('active');
}

async function executeDeleteArtwork() {
  if (!pendingDeleteId) return;

  const btn = document.getElementById('confirmDeleteBtn');
  btn.disabled = true;
  btn.textContent = 'Deleting...';

  try {
    const res = await apiRequest('api/portfolio.php', {
      action: 'delete',
      id: pendingDeleteId
    });

    if (res.success) {
      showToast(res.message, 'success');
      const card = document.getElementById('artwork-card-' + pendingDeleteId);
      if (card) {
        card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        card.style.opacity = '0';
        card.style.transform = 'scale(0.9)';
        setTimeout(() => card.remove(), 300);
      }
      closeDeleteModal();
    } else {
      showToast(res.error || 'Failed to delete artwork.', 'error');
    }
  } catch (err) {
    showToast('Failed to connect to server.', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Confirm Delete';
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (new URLSearchParams(window.location.search).get('action') === 'add') {
    openArtworkModal();
  }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

