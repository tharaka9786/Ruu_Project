<?php
/**
 * Blog & Journal Articles CMS Management
 * Ruu Arts Admin Panel
 */

require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/helpers/auth.php';
require_once __DIR__ . '/../backend/helpers/response.php';

requireAdminAuth();

$pdo = getDbConnection();
$activeNav = 'blog';
$pageTitle = 'Journal & Research Articles — Ruu Arts Admin';

$statusFilter = sanitizeString($_GET['status'] ?? 'all');
$searchQuery = sanitizeString($_GET['q'] ?? '');

$sql = "SELECT * FROM blog_articles WHERE 1=1";
$params = [];

if ($statusFilter !== 'all' && in_array($statusFilter, ['published', 'draft'])) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}

if (!empty($searchQuery)) {
    $sql .= " AND (title LIKE ? OR excerpt LIKE ? OR category LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

$sql .= " ORDER BY published_date DESC, id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$articles = $stmt->fetchAll();

// Counts
$countsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published_cnt,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_cnt
    FROM blog_articles
");
$counts = $countsStmt->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Metrics Summary -->
<div class="stats-grid" style="margin-bottom: 1.5rem;">
  <div class="stat-card">
    <div class="stat-card__header">
      <span class="stat-card__label">Total Articles</span>
      <div class="stat-card__icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
        </svg>
      </div>
    </div>
    <div class="stat-card__value"><?= (int)$counts['total'] ?></div>
    <div class="stat-card__footer">Written journal entries</div>
  </div>

  <div class="stat-card">
    <div class="stat-card__header">
      <span class="stat-card__label">Published Live</span>
      <div class="stat-card__icon" style="color: #22c55e;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
        </svg>
      </div>
    </div>
    <div class="stat-card__value"><?= (int)$counts['published_cnt'] ?></div>
    <div class="stat-card__footer">Visible on studio homepage &amp; blog</div>
  </div>

  <div class="stat-card">
    <div class="stat-card__header">
      <span class="stat-card__label">Draft Essays</span>
      <div class="stat-card__icon" style="color: var(--clr-gold);">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
        </svg>
      </div>
    </div>
    <div class="stat-card__value"><?= (int)$counts['draft_cnt'] ?></div>
    <div class="stat-card__footer">In-progress research drafts</div>
  </div>
</div>

<!-- Toolbar -->
<div class="toolbar">
  <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
    <form method="GET" action="blog.php" class="search-input-wrap">
      <?php if ($statusFilter !== 'all'): ?>
        <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
      <?php endif; ?>
      <svg class="search-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
      </svg>
      <input
        type="search"
        name="q"
        value="<?= htmlspecialchars($searchQuery) ?>"
        class="form-control"
        placeholder="Search article title or topic..."
      >
    </form>

    <div style="display: flex; gap: 0.4rem;">
      <a href="blog.php" class="btn <?= $statusFilter === 'all' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size: 0.8rem; padding: 0.35rem 0.75rem;">
        All (<?= (int)$counts['total'] ?>)
      </a>
      <a href="blog.php?status=published" class="btn <?= $statusFilter === 'published' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size: 0.8rem; padding: 0.35rem 0.75rem;">
        Published (<?= (int)$counts['published_cnt'] ?>)
      </a>
      <a href="blog.php?status=draft" class="btn <?= $statusFilter === 'draft' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size: 0.8rem; padding: 0.35rem 0.75rem;">
        Drafts (<?= (int)$counts['draft_cnt'] ?>)
      </a>
    </div>
  </div>

  <button type="button" class="btn btn-primary" onclick="openBlogModal()">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
    Write New Article
  </button>
</div>

<!-- Articles List -->
<div class="admin-card">
  <div class="admin-card__header">
    <div class="admin-card__title">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
      </svg>
      Curated Journal Articles (<?= count($articles) ?>)
    </div>
  </div>

  <div class="admin-card__body admin-card__body--flush">
    <?php if (empty($articles)): ?>
      <div style="text-align: center; padding: 3.5rem 1.5rem; color: var(--clr-muted);">
        No journal articles found matching your query.
      </div>
    <?php else: ?>
      <table class="data-table">
        <thead>
          <tr>
            <th style="width: 80px;">Cover</th>
            <th>Chapter &amp; Topic</th>
            <th>Title &amp; Excerpt</th>
            <th>Published Date</th>
            <th>Status</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($articles as $art): 
            $imgSrc = (str_starts_with($art['cover_image'], 'http') || str_starts_with($art['cover_image'], '/'))
                      ? $art['cover_image']
                      : '../' . $art['cover_image'];
          ?>
            <tr id="article-row-<?= $art['id'] ?>">
              <td>
                <img
                  src="<?= htmlspecialchars($imgSrc) ?>"
                  alt="<?= htmlspecialchars($art['title']) ?>"
                  style="width: 64px; height: 44px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--admin-border);"
                  onerror="this.src='../assets/blog-post-01.jpg'"
                >
              </td>
              <td>
                <span style="color: var(--clr-gold); font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; display: block;">
                  <?= htmlspecialchars($art['chapter']) ?>
                </span>
                <span class="badge" style="background: rgba(255, 255, 255, 0.05); color: var(--clr-ivory); font-size: 0.72rem; margin-top: 0.2rem;">
                  <?= htmlspecialchars($art['category']) ?>
                </span>
              </td>
              <td>
                <strong style="color: var(--clr-ivory); display: block; font-size: 0.95rem; margin-bottom: 0.25rem;">
                  <?= htmlspecialchars($art['title']) ?>
                </strong>
                <p style="color: var(--clr-muted); font-size: 0.8rem; margin: 0; line-height: 1.4; max-width: 480px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                  <?= htmlspecialchars($art['excerpt']) ?>
                </p>
                <?php if (!empty($art['external_link'])): ?>
                  <a href="<?= htmlspecialchars($art['external_link']) ?>" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 0.3rem; color: var(--clr-gold); font-size: 0.75rem; margin-top: 0.3rem;">
                    <span>Open External Publication Link</span>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                  </a>
                <?php endif; ?>
              </td>
              <td>
                <span style="color: var(--clr-muted); font-size: 0.85rem;">
                  <?= date('M j, Y', strtotime($art['published_date'])) ?>
                </span>
              </td>
              <td>
                <button
                  type="button"
                  id="status-btn-<?= $art['id'] ?>"
                  class="badge <?= $art['status'] === 'published' ? 'badge--success' : 'badge--warning' ?>"
                  style="cursor: pointer; border: none; font-size: 0.75rem; padding: 0.3rem 0.65rem;"
                  onclick="toggleArticleStatus(<?= $art['id'] ?>)"
                  title="Click to toggle between published and draft"
                >
                  <?= $art['status'] === 'published' ? '&bull; Published' : '&bull; Draft' ?>
                </button>
              </td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 0.4rem;">
                  <button
                    type="button"
                    class="btn btn-secondary btn-icon"
                    onclick='editArticle(<?= json_encode($art, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                    title="Edit Article"
                  >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-icon"
                    onclick="confirmDeleteArticle(<?= $art['id'] ?>, '<?= addslashes(htmlspecialchars($art['title'])) ?>')"
                    title="Delete Article"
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

<!-- ─── ADD / EDIT ARTICLE MODAL ───────────────────────────── -->
<div class="modal-backdrop" id="blogModal">
  <div class="modal-box" style="max-width: 680px;">
    <div class="modal-header">
      <h3 class="modal-title" id="blogModalTitle">Write New Article</h3>
      <button type="button" class="modal-close" onclick="closeBlogModal()">&times;</button>
    </div>

    <form id="blogForm" onsubmit="handleBlogSubmit(event)" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
        <input type="hidden" name="action" id="blogAction" value="create">
        <input type="hidden" name="id" id="blogId" value="0">
        <input type="hidden" name="existing_cover_image" id="blogExistingImage" value="">

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="blogChapter">Chapter Label *</label>
            <input type="text" name="chapter" id="blogChapter" class="form-control" required placeholder="e.g. CHAPTER 04">
          </div>

          <div class="form-group">
            <label class="form-label" for="blogCategory">Category / Topic *</label>
            <input type="text" name="category" id="blogCategory" class="form-control" required placeholder="e.g. VISUAL EXPERIMENTS">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="blogTitle">Article Title *</label>
          <input type="text" name="title" id="blogTitle" class="form-control" required placeholder="e.g. Chromatic Aberration in Modern Large-Format Lenses">
        </div>

        <!-- Cover Image Upload -->
        <div class="form-group">
          <label class="form-label">Article Cover Image *</label>
          <div class="image-preview-zone" onclick="document.getElementById('blogCoverFile').click()">
            <img id="blogImagePreview" src="" alt="Cover Preview" class="image-preview-zone__img" style="display: none;">
            <div id="blogImageEmpty">
              <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="var(--clr-gold)" stroke-width="1.5" style="margin-bottom: 0.5rem;">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
              </svg>
              <div class="image-preview-zone__text">
                <strong style="color: var(--clr-ivory);">Click to upload cover photograph</strong>
              </div>
              <div style="font-size: 0.75rem; color: var(--clr-faint); margin-top: 0.25rem;">
                JPG, PNG, or WebP
              </div>
            </div>
            <input
              type="file"
              name="cover_image"
              id="blogCoverFile"
              accept="image/jpeg,image/png,image/webp"
              style="display: none;"
              onchange="handleBlogFileSelected(this)"
            >
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="blogExcerpt">Summary / Excerpt *</label>
          <textarea name="excerpt" id="blogExcerpt" class="form-control" rows="2" required placeholder="Concise summary displayed on homepage news cards..."></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="blogDate">Publication Date</label>
            <input type="date" name="published_date" id="blogDate" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>

          <div class="form-group">
            <label class="form-label" for="blogStatus">Status</label>
            <select name="status" id="blogStatus" class="form-control">
              <option value="published">Published Live</option>
              <option value="draft">Save as Draft</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="blogExternalLink">External Publication URL (Optional)</label>
          <input type="url" name="external_link" id="blogExternalLink" class="form-control" placeholder="e.g. https://ruuart.blogspot.com/2026/10/article.html">
          <small style="color: var(--clr-faint); font-size: 0.75rem;">If linked to Blogspot, Medium, or YouTube documentary.</small>
        </div>

        <div class="form-group">
          <label class="form-label" for="blogContent">Full Essay / In-Depth Article Content (Optional)</label>
          <textarea name="content" id="blogContent" class="form-control" rows="5" placeholder="Write full article body text, technical notes, or curatorial essay..."></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeBlogModal()">Cancel</button>
        <button type="submit" class="btn btn-primary" id="saveBlogBtn">Save Article</button>
      </div>
    </form>
  </div>
</div>

<!-- ─── DELETE ARTICLE MODAL ───────────────────────────────── -->
<div class="modal-backdrop" id="deleteArtModal">
  <div class="modal-box" style="max-width: 440px;">
    <div class="modal-header">
      <h3 class="modal-title" style="color: #ef4444;">Delete Journal Article</h3>
      <button type="button" class="modal-close" onclick="closeDeleteArtModal()">&times;</button>
    </div>
    <div class="modal-body">
      <p style="color: var(--clr-ivory); margin-bottom: 0.75rem;">
        Are you sure you want to delete <strong id="deleteArtTitle" style="color: var(--clr-gold);"></strong>?
      </p>
      <p style="color: var(--clr-muted); font-size: 0.85rem;">
        This article will be permanently removed from the website and database.
      </p>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="closeDeleteArtModal()">Cancel</button>
      <button type="button" class="btn btn-danger" id="confirmDeleteArtBtn" onclick="executeDeleteArticle()">
        Confirm Delete
      </button>
    </div>
  </div>
</div>

<script>
let pendingDeleteArtId = null;

function openBlogModal() {
  document.getElementById('blogModalTitle').textContent = 'Write New Journal Article';
  document.getElementById('blogAction').value = 'create';
  document.getElementById('blogId').value = '0';
  document.getElementById('blogChapter').value = 'CHAPTER 04';
  document.getElementById('blogCategory').value = 'VISUAL ARTS';
  document.getElementById('blogTitle').value = '';
  document.getElementById('blogExcerpt').value = '';
  document.getElementById('blogDate').value = new Date().toISOString().split('T')[0];
  document.getElementById('blogStatus').value = 'published';
  document.getElementById('blogExternalLink').value = '';
  document.getElementById('blogContent').value = '';
  document.getElementById('blogExistingImage').value = '';
  document.getElementById('blogCoverFile').value = '';

  const preview = document.getElementById('blogImagePreview');
  const empty = document.getElementById('blogImageEmpty');
  preview.style.display = 'none';
  empty.style.display = 'block';

  document.getElementById('blogModal').classList.add('active');
}

function closeBlogModal() {
  document.getElementById('blogModal').classList.remove('active');
}

function editArticle(art) {
  document.getElementById('blogModalTitle').textContent = 'Edit Article #' + art.id;
  document.getElementById('blogAction').value = 'update';
  document.getElementById('blogId').value = art.id;
  document.getElementById('blogChapter').value = art.chapter;
  document.getElementById('blogCategory').value = art.category;
  document.getElementById('blogTitle').value = art.title;
  document.getElementById('blogExcerpt').value = art.excerpt;
  document.getElementById('blogDate').value = art.published_date;
  document.getElementById('blogStatus').value = art.status;
  document.getElementById('blogExternalLink').value = art.external_link || '';
  document.getElementById('blogContent').value = art.content || '';
  document.getElementById('blogExistingImage').value = art.cover_image;
  document.getElementById('blogCoverFile').value = '';

  const preview = document.getElementById('blogImagePreview');
  const empty = document.getElementById('blogImageEmpty');

  if (art.cover_image) {
    const src = (art.cover_image.startsWith('http') || art.cover_image.startsWith('/'))
      ? art.cover_image
      : '../' + art.cover_image;
    preview.src = src;
    preview.style.display = 'block';
    empty.style.display = 'none';
  } else {
    preview.style.display = 'none';
    empty.style.display = 'block';
  }

  document.getElementById('blogModal').classList.add('active');
}

function handleBlogFileSelected(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const preview = document.getElementById('blogImagePreview');
      const empty = document.getElementById('blogImageEmpty');
      preview.src = e.target.result;
      preview.style.display = 'block';
      empty.style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
  }
}

async function handleBlogSubmit(e) {
  e.preventDefault();
  const form = document.getElementById('blogForm');
  const formData = new FormData(form);
  const saveBtn = document.getElementById('saveBlogBtn');
  const origText = saveBtn.textContent;

  saveBtn.disabled = true;
  saveBtn.textContent = 'Saving...';

  try {
    const res = await fetch('api/blog.php', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    if (data.success) {
      showToast(data.message || 'Article saved successfully!', 'success');
      closeBlogModal();
      setTimeout(() => location.reload(), 600);
    } else {
      showToast(data.error || 'Failed to save article.', 'error');
    }
  } catch (err) {
    showToast('Network error while saving article.', 'error');
  } finally {
    saveBtn.disabled = false;
    saveBtn.textContent = origText;
  }
}

async function toggleArticleStatus(id) {
  const btn = document.getElementById('status-btn-' + id);
  try {
    const res = await apiRequest('api/blog.php', {
      action: 'toggle_status',
      id: id
    });

    if (res.success) {
      if (res.status === 'published') {
        btn.className = 'badge badge--success';
        btn.innerHTML = '&bull; Published';
      } else {
        btn.className = 'badge badge--warning';
        btn.innerHTML = '&bull; Draft';
      }
      showToast(res.message, 'success');
    } else {
      showToast(res.error || 'Failed to update article status.', 'error');
    }
  } catch (err) {
    showToast('Failed to connect to server.', 'error');
  }
}

function confirmDeleteArticle(id, title) {
  pendingDeleteArtId = id;
  document.getElementById('deleteArtTitle').textContent = title;
  document.getElementById('deleteArtModal').classList.add('active');
}

function closeDeleteArtModal() {
  pendingDeleteArtId = null;
  document.getElementById('deleteArtModal').classList.remove('active');
}

async function executeDeleteArticle() {
  if (!pendingDeleteArtId) return;

  const btn = document.getElementById('confirmDeleteArtBtn');
  btn.disabled = true;
  btn.textContent = 'Deleting...';

  try {
    const res = await apiRequest('api/blog.php', {
      action: 'delete',
      id: pendingDeleteArtId
    });

    if (res.success) {
      showToast(res.message, 'success');
      const row = document.getElementById('article-row-' + pendingDeleteArtId);
      if (row) {
        row.remove();
      }
      closeDeleteArtModal();
    } else {
      showToast(res.error || 'Failed to delete article.', 'error');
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
    openBlogModal();
  }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

