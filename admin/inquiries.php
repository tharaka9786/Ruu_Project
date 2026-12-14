<?php
require_once __DIR__ . '/../backend/helpers/auth.php';
requireAdminAuth();
$pdo = getDbConnection();

// Handle CSV Export before HTML output
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=ruu_arts_inquiries_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Date', 'Full Name', 'Email', 'Phone', 'Category', 'Status', 'Message', 'Client IP']);
    
    $stmt = $pdo->query("SELECT id, created_at, full_name, email, phone, category, status, message, client_ip FROM inquiries ORDER BY created_at DESC");
    while ($row = $stmt->fetch()) {
        fputcsv($out, array_map('sanitizeCsvCell', $row));
    }
    fclose($out);
    exit;
}

$pageTitle = 'Client Inquiries';
$activeNav  = 'inquiries';
require_once __DIR__ . '/includes/header.php';

// Filtering & Search
$statusFilter = $_GET['status'] ?? 'all';
$categoryFilter = $_GET['category'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM inquiries WHERE 1=1";
$params = [];

if ($statusFilter !== 'all' && in_array($statusFilter, ['new', 'in_progress', 'replied', 'archived'])) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}

if ($categoryFilter !== 'all') {
    $sql .= " AND category = ?";
    $params[] = $categoryFilter;
}

if ($search !== '') {
    $sql .= " AND (full_name LIKE ? OR email LIKE ? OR message LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$inquiries = $stmt->fetchAll();

// Distinct categories for filter dropdown
$categories = $pdo->query("SELECT DISTINCT category FROM inquiries WHERE category IS NOT NULL AND category != ''")->fetchAll(PDO::FETCH_COLUMN);
?>

<!-- ─── TOOLBAR & FILTERS ───────────────────────────────────── -->
<div class="toolbar">
  <form method="GET" action="inquiries.php" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
    <div class="search-input-wrap">
      <svg class="search-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
      <input type="text" name="search" class="form-control" placeholder="Search name, email, or text..." value="<?= htmlspecialchars($search) ?>">
    </div>

    <select name="status" class="form-control" style="width: auto;" onchange="this.form.submit()">
      <option value="all" <?= ($statusFilter === 'all') ? 'selected' : '' ?>>All Statuses</option>
      <option value="new" <?= ($statusFilter === 'new') ? 'selected' : '' ?>>New</option>
      <option value="in_progress" <?= ($statusFilter === 'in_progress') ? 'selected' : '' ?>>In Progress</option>
      <option value="replied" <?= ($statusFilter === 'replied') ? 'selected' : '' ?>>Replied</option>
      <option value="archived" <?= ($statusFilter === 'archived') ? 'selected' : '' ?>>Archived</option>
    </select>

    <?php if (!empty($categories)): ?>
      <select name="category" class="form-control" style="width: auto;" onchange="this.form.submit()">
        <option value="all">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= htmlspecialchars($cat) ?>" <?= ($categoryFilter === $cat) ? 'selected' : '' ?>>
            <?= htmlspecialchars($cat) ?>
          </option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>

    <button type="submit" class="btn btn--secondary">Filter</button>
    <?php if ($statusFilter !== 'all' || $categoryFilter !== 'all' || $search !== ''): ?>
      <a href="inquiries.php" class="btn btn--secondary" style="font-size: 0.8rem;">Clear</a>
    <?php endif; ?>
  </form>

  <div style="display: flex; gap: 0.75rem;">
    <a href="inquiries.php?export=csv" class="btn btn--secondary">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
      <span>Export CSV</span>
    </a>
  </div>
</div>

<!-- ─── INQUIRIES LISTING TABLE ─────────────────────────────── -->
<div class="admin-card">
  <div class="admin-card__header">
    <h2 class="admin-card__title">
      <span>Customer &amp; Commercial Inquiries (<?= count($inquiries) ?>)</span>
    </h2>
  </div>

  <div class="admin-card__body admin-card__body--flush">
    <div class="admin-table-wrapper">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Client Name</th>
            <th>Email &amp; Phone</th>
            <th>Category</th>
            <th>Status</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody id="inquiriesTableBody">
          <?php if (empty($inquiries)): ?>
            <tr>
              <td colspan="6" style="text-align: center; color: var(--clr-faint); padding: 3rem;">
                No inquiries matching the selected filters.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($inquiries as $inq): ?>
              <tr id="inqRow-<?= $inq['id'] ?>">
                <td>
                  <span style="font-size: 0.8rem; color: var(--clr-muted);">
                    <?= date('M j, Y', strtotime($inq['created_at'])) ?><br>
                    <span style="font-size: 0.72rem; color: var(--clr-faint);"><?= date('H:i', strtotime($inq['created_at'])) ?></span>
                  </span>
                </td>
                <td>
                  <strong><?= htmlspecialchars($inq['full_name']) ?></strong>
                </td>
                <td>
                  <a href="mailto:<?= htmlspecialchars($inq['email']) ?>" style="color: var(--clr-gold); font-size: 0.85rem;">
                    <?= htmlspecialchars($inq['email']) ?>
                  </a>
                  <?php if (!empty($inq['phone'])): ?>
                    <br><span style="font-size: 0.78rem; color: var(--clr-faint);"><?= htmlspecialchars($inq['phone']) ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <span style="font-size: 0.85rem; color: var(--clr-muted);"><?= htmlspecialchars($inq['category']) ?></span>
                </td>
                <td>
                  <span class="badge badge--<?= htmlspecialchars($inq['status']) ?>" id="badge-<?= $inq['id'] ?>">
                    <?= htmlspecialchars(str_replace('_', ' ', $inq['status'])) ?>
                  </span>
                </td>
                <td style="text-align: right; white-space: nowrap;">
                  <button 
                    type="button" 
                    class="btn btn--secondary btn--sm" 
                    onclick='viewInquiry(<?= json_encode($inq, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'
                  >
                    View &amp; Reply
                  </button>
                  <button 
                    type="button" 
                    class="btn-icon" 
                    title="Delete Inquiry"
                    onclick="deleteInquiry(<?= $inq['id'] ?>)"
                  >
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ─── INQUIRY DETAIL & REPLY MODAL ────────────────────────── -->
<div class="modal-backdrop" id="inquiryModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3 class="modal-title" id="inqModalTitle">Inquiry Details</h3>
      <button type="button" class="btn-icon" onclick="closeModal('inquiryModal')">&times;</button>
    </div>
    <div class="modal-body">
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
        <div>
          <span class="form-label">Client Name</span>
          <div id="inqModalName" style="font-weight: 600; color: var(--clr-cream);"></div>
        </div>
        <div>
          <span class="form-label">Category</span>
          <div id="inqModalCategory" style="color: var(--clr-gold);"></div>
        </div>
        <div>
          <span class="form-label">Email</span>
          <div id="inqModalEmail"></div>
        </div>
        <div>
          <span class="form-label">Phone / WhatsApp</span>
          <div id="inqModalPhone"></div>
        </div>
        <div>
          <span class="form-label">Received Date</span>
          <div id="inqModalDate" style="color: var(--clr-muted);"></div>
        </div>
        <div>
          <span class="form-label">Current Status</span>
          <select id="inqModalStatusSelect" class="form-control" style="padding: 0.35rem 0.5rem; font-size: 0.8rem;">
            <option value="new">New</option>
            <option value="in_progress">In Progress</option>
            <option value="replied">Replied</option>
            <option value="archived">Archived</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <span class="form-label">Project Details / Message</span>
        <div id="inqModalMessage" style="background: rgba(0,0,0,0.4); border: 1px solid var(--admin-border); padding: 1rem; border-radius: var(--radius-sm); white-space: pre-wrap; line-height: 1.7; font-size: 0.92rem; color: var(--clr-cream); max-height: 250px; overflow-y: auto;"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn--secondary" onclick="closeModal('inquiryModal')">Close</button>
      <button type="button" class="btn btn--secondary" id="inqUpdateStatusBtn">Update Status</button>
      <a href="#" class="btn btn--primary" id="inqReplyMailBtn" target="_blank">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
        <span>Reply via Email</span>
      </a>
    </div>
  </div>
</div>

<script>
let activeInquiry = null;

function viewInquiry(data) {
  activeInquiry = data;
  document.getElementById('inqModalName').textContent = data.full_name;
  document.getElementById('inqModalCategory').textContent = data.category;
  const emailWrap = document.getElementById('inqModalEmail');
  emailWrap.textContent = '';
  const emailLink = document.createElement('a');
  emailLink.href = 'mailto:' + String(data.email || '').trim();
  emailLink.style.color = 'var(--clr-gold)';
  emailLink.textContent = String(data.email || '');
  emailWrap.appendChild(emailLink);
  document.getElementById('inqModalPhone').textContent = data.phone || 'Not provided';
  document.getElementById('inqModalDate').textContent = data.created_at;
  document.getElementById('inqModalMessage').textContent = data.message;
  document.getElementById('inqModalStatusSelect').value = data.status;

  const subject = encodeURIComponent(`Re: [Ruu Arts] ${data.category} inquiry`);
  const body = encodeURIComponent(`Dear ${data.full_name},\n\nThank you for reaching out to Ruu Arts regarding "${data.category}".\n\n\nBest regards,\nJanaka Chathuranga\nRuu Arts Studio\njanakachathuranga1122@gmail.com\n+94 71 399 1194`);
  document.getElementById('inqReplyMailBtn').href = `mailto:${data.email}?subject=${subject}&body=${body}`;

  openModal('inquiryModal');
}

document.getElementById('inqUpdateStatusBtn').addEventListener('click', async () => {
  if (!activeInquiry) return;
  const newStatus = document.getElementById('inqModalStatusSelect').value;

  const formData = new FormData();
  formData.append('id', activeInquiry.id);
  formData.append('status', newStatus);

  const res = await apiRequest('api/inquiries.php?action=update_status', 'POST', formData);
  if (res.success) {
    showToast(`Status updated to "${newStatus.replace('_', ' ')}"`, 'success');
    activeInquiry.status = newStatus;

    // Update row badge
    const badge = document.getElementById(`badge-${activeInquiry.id}`);
    if (badge) {
      badge.className = `badge badge--${newStatus}`;
      badge.textContent = newStatus.replace('_', ' ');
    }
  } else {
    showToast(res.error || 'Failed to update status', 'error');
  }
});

async function deleteInquiry(id) {
  if (!confirm('Are you sure you want to permanently delete this client inquiry?')) return;

  const formData = new FormData();
  formData.append('id', id);

  const res = await apiRequest('api/inquiries.php?action=delete', 'POST', formData);
  if (res.success) {
    const row = document.getElementById(`inqRow-${id}`);
    if (row) row.remove();
    showToast('Inquiry deleted successfully.', 'success');
  } else {
    showToast(res.error || 'Failed to delete inquiry.', 'error');
  }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

