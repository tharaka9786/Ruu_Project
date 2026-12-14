<?php
/**
 * Store Products & Merchandise Management
 * Ruu Arts Admin Panel
 */

require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/helpers/auth.php';
require_once __DIR__ . '/../backend/helpers/response.php';

requireAdminAuth();

$pdo = getDbConnection();
$activeNav = 'store';
$pageTitle = 'Store & Print Edition Catalog — Ruu Arts Admin';

$categories = [
    'all'        => 'All Products',
    'wall-arts'  => 'Wall Arts & Canvases',
    'apparel'    => 'Studio Apparel & Hoodies',
    'drinkware'  => 'Artisanal Drinkware & Mugs',
    'stationery' => 'Stationery & Notebooks',
    'tech'       => 'Tech Accessories & Sleeves',
    'bottles'    => 'Water Bottles & Tumblers'
];

$selectedCat = sanitizeString($_GET['cat'] ?? 'all');
$stockFilter = isset($_GET['stock']) && $_GET['stock'] !== '' ? (int)$_GET['stock'] : null;
$searchQuery = sanitizeString($_GET['q'] ?? '');

$sql = "SELECT * FROM store_products WHERE 1=1";
$params = [];

if ($selectedCat !== 'all' && array_key_exists($selectedCat, $categories)) {
    $sql .= " AND category = ?";
    $params[] = $selectedCat;
}

if ($stockFilter !== null) {
    $sql .= " AND in_stock = ?";
    $params[] = $stockFilter;
}

if (!empty($searchQuery)) {
    $sql .= " AND (title LIKE ? OR description LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

$sql .= " ORDER BY sort_order ASC, id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Metrics
$metricsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN in_stock = 1 THEN 1 ELSE 0 END) as in_stock_cnt,
        SUM(CASE WHEN in_stock = 0 THEN 1 ELSE 0 END) as out_of_stock_cnt,
        SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END) as featured_cnt
    FROM store_products
");
$metrics = $metricsStmt->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Quick Stats Header -->
<div class="stats-grid" style="margin-bottom: 1.5rem;">
  <div class="stat-card">
    <div class="stat-card__header">
      <span class="stat-card__label">Total Catalog Items</span>
      <div class="stat-card__icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
          <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
        </svg>
      </div>
    </div>
    <div class="stat-card__value"><?= (int)$metrics['total'] ?></div>
    <div class="stat-card__footer">Active catalog products</div>
  </div>

  <div class="stat-card">
    <div class="stat-card__header">
      <span class="stat-card__label">Available in Stock</span>
      <div class="stat-card__icon" style="color: #22c55e;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
        </svg>
      </div>
    </div>
    <div class="stat-card__value"><?= (int)$metrics['in_stock_cnt'] ?></div>
    <div class="stat-card__footer">Ready for order & dispatch</div>
  </div>

  <div class="stat-card">
    <div class="stat-card__header">
      <span class="stat-card__label">Out of Stock</span>
      <div class="stat-card__icon" style="color: #ef4444;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
        </svg>
      </div>
    </div>
    <div class="stat-card__value"><?= (int)$metrics['out_of_stock_cnt'] ?></div>
    <div class="stat-card__footer">Print runs paused / depleted</div>
  </div>

  <div class="stat-card">
    <div class="stat-card__header">
      <span class="stat-card__label">Featured Collections</span>
      <div class="stat-card__icon" style="color: #fbbf24;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
        </svg>
      </div>
    </div>
    <div class="stat-card__value"><?= (int)$metrics['featured_cnt'] ?></div>
    <div class="stat-card__footer">Spotlighted merchandise</div>
  </div>
</div>

<!-- Toolbar -->
<div class="toolbar">
  <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
    <form method="GET" action="store.php" class="search-input-wrap">
      <?php if ($selectedCat !== 'all'): ?>
        <input type="hidden" name="cat" value="<?= htmlspecialchars($selectedCat) ?>">
      <?php endif; ?>
      <?php if ($stockFilter !== null): ?>
        <input type="hidden" name="stock" value="<?= $stockFilter ?>">
      <?php endif; ?>
      <svg class="search-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
      </svg>
      <input
        type="search"
        name="q"
        value="<?= htmlspecialchars($searchQuery) ?>"
        class="form-control"
        placeholder="Search product title..."
      >
    </form>

    <select class="form-control" style="width: auto;" onchange="location.href='store.php?cat=' + encodeURIComponent(this.value)">
      <?php foreach ($categories as $cKey => $cLabel): ?>
        <option value="<?= htmlspecialchars($cKey) ?>" <?= $selectedCat === $cKey ? 'selected' : '' ?>>
          <?= htmlspecialchars($cLabel) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <button type="button" class="btn btn-primary" onclick="openProductModal()">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
    Add New Product
  </button>
</div>

<!-- Products Table -->
<div class="admin-card">
  <div class="admin-card__header">
    <div class="admin-card__title">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
      </svg>
      Store Catalog Inventory (<?= count($products) ?>)
    </div>
  </div>

  <div class="admin-card__body admin-card__body--flush">
    <?php if (empty($products)): ?>
      <div style="text-align: center; padding: 3.5rem 1.5rem; color: var(--clr-muted);">
        No store products found matching your current filter.
      </div>
    <?php else: ?>
      <table class="data-table">
        <thead>
          <tr>
            <th style="width: 70px;">Image</th>
            <th>Product Title &amp; Slug</th>
            <th>Category</th>
            <th>Price</th>
            <th>Available Sizes</th>
            <th>Stock Status</th>
            <th>Sort</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $prod): 
            $imgSrc = (str_starts_with($prod['primary_image'], 'http') || str_starts_with($prod['primary_image'], '/'))
                      ? $prod['primary_image']
                      : '../' . $prod['primary_image'];
            $sizesArr = json_decode($prod['available_sizes'] ?? '[]', true) ?: [];
            $catLabel = $categories[$prod['category']] ?? ucfirst($prod['category']);
          ?>
            <tr id="product-row-<?= $prod['id'] ?>">
              <td>
                <img
                  src="<?= htmlspecialchars($imgSrc) ?>"
                  alt="<?= htmlspecialchars($prod['title']) ?>"
                  style="width: 54px; height: 54px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--admin-border);"
                  onerror="this.src='../assets/images/store/fine-art/canvas-01.jpg'"
                >
              </td>
              <td>
                <strong style="color: var(--clr-ivory); display: block; font-size: 0.95rem;">
                  <?= htmlspecialchars($prod['title']) ?>
                  <?php if ($prod['is_featured']): ?>
                    <span style="color: #fbbf24; font-size: 0.75rem; margin-left: 0.35rem;" title="Featured">&#9733; Featured</span>
                  <?php endif; ?>
                </strong>
                <span style="color: var(--clr-faint); font-size: 0.75rem; font-family: monospace;">
                  /store/<?= htmlspecialchars($prod['slug']) ?>
                </span>
              </td>
              <td>
                <span class="badge" style="background: rgba(188, 183, 12, 0.1); color: var(--clr-gold); border: 1px solid rgba(188, 183, 12, 0.25);">
                  <?= htmlspecialchars($catLabel) ?>
                </span>
              </td>
              <td>
                <strong style="color: var(--clr-ivory); font-size: 0.95rem;">
                  $<?= number_format((float)$prod['price'], 2) ?>
                </strong>
                <span style="font-size: 0.75rem; color: var(--clr-faint); margin-left: 0.2rem;"><?= htmlspecialchars($prod['currency']) ?></span>
              </td>
              <td>
                <div style="display: flex; gap: 0.3rem; flex-wrap: wrap;">
                  <?php if (!empty($sizesArr)): ?>
                    <?php foreach ($sizesArr as $s): ?>
                      <span style="padding: 0.15rem 0.45rem; background: rgba(255, 255, 255, 0.05); border-radius: 4px; font-size: 0.72rem; color: var(--clr-muted);">
                        <?= htmlspecialchars($s) ?>
                      </span>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <span style="color: var(--clr-faint); font-size: 0.75rem;">Standard</span>
                  <?php endif; ?>
                </div>
              </td>
              <td>
                <button
                  type="button"
                  id="stock-btn-<?= $prod['id'] ?>"
                  class="badge <?= $prod['in_stock'] ? 'badge--success' : 'badge--warning' ?>"
                  style="cursor: pointer; border: none; font-size: 0.75rem; padding: 0.3rem 0.65rem;"
                  onclick="toggleStock(<?= $prod['id'] ?>)"
                  title="Click to toggle stock availability"
                >
                  <?= $prod['in_stock'] ? '&bull; In Stock' : '&times; Out of Stock' ?>
                </button>
              </td>
              <td>
                <span style="color: var(--clr-muted); font-size: 0.85rem;">#<?= (int)$prod['sort_order'] ?></span>
              </td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 0.4rem;">
                  <button
                    type="button"
                    class="btn btn-secondary btn-icon"
                    onclick='editProduct(<?= json_encode($prod, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                    title="Edit Product"
                  >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-icon"
                    onclick="confirmDeleteProduct(<?= $prod['id'] ?>, '<?= addslashes(htmlspecialchars($prod['title'])) ?>')"
                    title="Delete Product"
                  >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<!-- ─── ADD / EDIT PRODUCT MODAL ───────────────────────────── -->
<div class="modal-backdrop" id="productModal">
  <div class="modal-box" style="max-width: 660px;">
    <div class="modal-header">
      <h3 class="modal-title" id="productModalTitle">Add New Store Product</h3>
      <button type="button" class="modal-close" onclick="closeProductModal()">&times;</button>
    </div>

    <form id="productForm" onsubmit="handleProductSubmit(event)" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
        <input type="hidden" name="action" id="prodAction" value="create">
        <input type="hidden" name="id" id="prodId" value="0">
        <input type="hidden" name="existing_primary_image" id="prodExistingImage" value="">

        <div class="form-group">
          <label class="form-label" for="prodTitle">Product Title *</label>
          <input type="text" name="title" id="prodTitle" class="form-control" required placeholder="e.g. Masterwork Archival Canvas Print 01">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="prodCategory">Category *</label>
            <select name="category" id="prodCategory" class="form-control" required>
              <option value="wall-arts">Wall Arts & Canvases</option>
              <option value="apparel">Studio Apparel & Hoodies</option>
              <option value="drinkware">Artisanal Drinkware & Mugs</option>
              <option value="stationery">Stationery & Notebooks</option>
              <option value="tech">Tech Accessories & Sleeves</option>
              <option value="bottles">Water Bottles & Tumblers</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="prodPrice">Price (USD $) *</label>
            <input type="number" step="0.01" min="0" name="price" id="prodPrice" class="form-control" required placeholder="180.00">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Primary Product Photograph *</label>
          <div class="image-preview-zone" onclick="document.getElementById('prodImageFile').click()">
            <img id="prodImagePreview" src="" alt="Product Preview" class="image-preview-zone__img" style="display: none;">
            <div id="prodImageEmpty">
              <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="var(--clr-gold)" stroke-width="1.5" style="margin-bottom: 0.5rem;">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
              </svg>
              <div class="image-preview-zone__text">
                <strong style="color: var(--clr-ivory);">Click to upload product image</strong>
              </div>
              <div style="font-size: 0.75rem; color: var(--clr-faint); margin-top: 0.25rem;">
                PNG, JPG, or WebP
              </div>
            </div>
            <input
              type="file"
              name="primary_image"
              id="prodImageFile"
              accept="image/jpeg,image/png,image/webp"
              style="display: none;"
              onchange="handleProductFileSelected(this)"
            >
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="prodSizes">Available Sizes (Comma Separated)</label>
          <input type="text" name="available_sizes" id="prodSizes" class="form-control" placeholder="e.g. 20&quot; x 16&quot;, 30&quot; x 20&quot;, 11&quot; x 14&quot;">
          <small style="color: var(--clr-faint); font-size: 0.75rem;">Enter comma-separated dimensions or sizes (e.g. S, M, L, XL).</small>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="prodSortOrder">Sort Order</label>
            <input type="number" name="sort_order" id="prodSortOrder" class="form-control" value="0">
          </div>

          <div class="form-group" style="display: flex; gap: 1.5rem; align-items: center; padding-top: 1.5rem;">
            <label style="display: flex; align-items: center; gap: 0.5rem; color: var(--clr-ivory); cursor: pointer;">
              <input type="checkbox" name="in_stock" id="prodInStock" value="1" checked style="accent-color: #22c55e; width: 18px; height: 18px;">
              <span>In Stock</span>
            </label>
            <label style="display: flex; align-items: center; gap: 0.5rem; color: var(--clr-ivory); cursor: pointer;">
              <input type="checkbox" name="is_featured" id="prodIsFeatured" value="1" style="accent-color: var(--clr-gold); width: 18px; height: 18px;">
              <span>Featured</span>
            </label>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="prodDesc">Product Description &amp; Specifications</label>
          <textarea name="description" id="prodDesc" class="form-control" rows="3" placeholder="Crafted with museum-grade archival canvas, 100% acid-free cotton rag..."></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeProductModal()">Cancel</button>
        <button type="submit" class="btn btn-primary" id="saveProductBtn">Save Product</button>
      </div>
    </form>
  </div>
</div>

<!-- ─── DELETE PRODUCT MODAL ───────────────────────────────── -->
<div class="modal-backdrop" id="deleteProdModal">
  <div class="modal-box" style="max-width: 440px;">
    <div class="modal-header">
      <h3 class="modal-title" style="color: #ef4444;">Delete Product</h3>
      <button type="button" class="modal-close" onclick="closeDeleteProductModal()">&times;</button>
    </div>
    <div class="modal-body">
      <p style="color: var(--clr-ivory); margin-bottom: 0.75rem;">
        Are you sure you want to delete <strong id="deleteProdTitle" style="color: var(--clr-gold);"></strong>?
      </p>
      <p style="color: var(--clr-muted); font-size: 0.85rem;">
        This product will be permanently deleted from the store database.
      </p>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="closeDeleteProductModal()">Cancel</button>
      <button type="button" class="btn btn-danger" id="confirmDeleteProdBtn" onclick="executeDeleteProduct()">
        Confirm Delete
      </button>
    </div>
  </div>
</div>

<script>
let pendingDeleteProdId = null;

function openProductModal() {
  document.getElementById('productModalTitle').textContent = 'Add New Store Product';
  document.getElementById('prodAction').value = 'create';
  document.getElementById('prodId').value = '0';
  document.getElementById('prodTitle').value = '';
  document.getElementById('prodCategory').value = 'wall-arts';
  document.getElementById('prodPrice').value = '';
  document.getElementById('prodSizes').value = '';
  document.getElementById('prodInStock').checked = true;
  document.getElementById('prodIsFeatured').checked = false;
  document.getElementById('prodSortOrder').value = '0';
  document.getElementById('prodDesc').value = '';
  document.getElementById('prodExistingImage').value = '';
  document.getElementById('prodImageFile').value = '';

  const preview = document.getElementById('prodImagePreview');
  const empty = document.getElementById('prodImageEmpty');
  preview.style.display = 'none';
  empty.style.display = 'block';

  document.getElementById('productModal').classList.add('active');
}

function closeProductModal() {
  document.getElementById('productModal').classList.remove('active');
}

function editProduct(prod) {
  document.getElementById('productModalTitle').textContent = 'Edit Product #' + prod.id;
  document.getElementById('prodAction').value = 'update';
  document.getElementById('prodId').value = prod.id;
  document.getElementById('prodTitle').value = prod.title;
  document.getElementById('prodCategory').value = prod.category;
  document.getElementById('prodPrice').value = prod.price;

  let sizes = [];
  try {
    sizes = typeof prod.available_sizes === 'string' ? JSON.parse(prod.available_sizes) : prod.available_sizes;
  } catch(e) {}
  document.getElementById('prodSizes').value = Array.isArray(sizes) ? sizes.join(', ') : '';

  document.getElementById('prodInStock').checked = parseInt(prod.in_stock) === 1;
  document.getElementById('prodIsFeatured').checked = parseInt(prod.is_featured) === 1;
  document.getElementById('prodSortOrder').value = prod.sort_order || 0;
  document.getElementById('prodDesc').value = prod.description || '';
  document.getElementById('prodExistingImage').value = prod.primary_image;
  document.getElementById('prodImageFile').value = '';

  const preview = document.getElementById('prodImagePreview');
  const empty = document.getElementById('prodImageEmpty');

  if (prod.primary_image) {
    const src = (prod.primary_image.startsWith('http') || prod.primary_image.startsWith('/'))
      ? prod.primary_image
      : '../' + prod.primary_image;
    preview.src = src;
    preview.style.display = 'block';
    empty.style.display = 'none';
  } else {
    preview.style.display = 'none';
    empty.style.display = 'block';
  }

  document.getElementById('productModal').classList.add('active');
}

function handleProductFileSelected(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const preview = document.getElementById('prodImagePreview');
      const empty = document.getElementById('prodImageEmpty');
      preview.src = e.target.result;
      preview.style.display = 'block';
      empty.style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
  }
}

async function handleProductSubmit(e) {
  e.preventDefault();
  const form = document.getElementById('productForm');
  const formData = new FormData(form);
  const saveBtn = document.getElementById('saveProductBtn');
  const origText = saveBtn.textContent;

  saveBtn.disabled = true;
  saveBtn.textContent = 'Saving...';

  try {
    const res = await fetch('api/store.php', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    if (data.success) {
      showToast(data.message || 'Product saved successfully!', 'success');
      closeProductModal();
      setTimeout(() => location.reload(), 600);
    } else {
      showToast(data.error || 'Failed to save product.', 'error');
    }
  } catch (err) {
    showToast('Network error while saving product.', 'error');
  } finally {
    saveBtn.disabled = false;
    saveBtn.textContent = origText;
  }
}

async function toggleStock(id) {
  const btn = document.getElementById('stock-btn-' + id);
  try {
    const res = await apiRequest('api/store.php', {
      action: 'toggle_stock',
      id: id
    });

    if (res.success) {
      if (res.in_stock) {
        btn.className = 'badge badge--success';
        btn.innerHTML = '&bull; In Stock';
      } else {
        btn.className = 'badge badge--warning';
        btn.innerHTML = '&times; Out of Stock';
      }
      showToast(res.message, 'success');
    } else {
      showToast(res.error || 'Failed to update stock.', 'error');
    }
  } catch (err) {
    showToast('Failed to connect to server.', 'error');
  }
}

function confirmDeleteProduct(id, title) {
  pendingDeleteProdId = id;
  document.getElementById('deleteProdTitle').textContent = title;
  document.getElementById('deleteProdModal').classList.add('active');
}

function closeDeleteProductModal() {
  pendingDeleteProdId = null;
  document.getElementById('deleteProdModal').classList.remove('active');
}

async function executeDeleteProduct() {
  if (!pendingDeleteProdId) return;

  const btn = document.getElementById('confirmDeleteProdBtn');
  btn.disabled = true;
  btn.textContent = 'Deleting...';

  try {
    const res = await apiRequest('api/store.php', {
      action: 'delete',
      id: pendingDeleteProdId
    });

    if (res.success) {
      showToast(res.message, 'success');
      const row = document.getElementById('product-row-' + pendingDeleteProdId);
      if (row) {
        row.remove();
      }
      closeDeleteProductModal();
    } else {
      showToast(res.error || 'Failed to delete product.', 'error');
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
    openProductModal();
  }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

