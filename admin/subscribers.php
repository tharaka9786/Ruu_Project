<?php
require_once __DIR__ . '/../backend/helpers/auth.php';
requireAdminAuth();
$pdo = getDbConnection();

// Handle CSV Export before HTML output
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=ruu_arts_subscribers_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Email Address', 'Status', 'Source Page', 'Subscribed At']);
    
    $stmt = $pdo->query("SELECT id, email, status, source_page, subscribed_at FROM newsletter_subscribers ORDER BY subscribed_at DESC");
    while ($row = $stmt->fetch()) {
        fputcsv($out, array_map('sanitizeCsvCell', $row));
    }
    fclose($out);
    exit;
}

$pageTitle = 'Newsletter Subscribers';
$activeNav  = 'subscribers';
require_once __DIR__ . '/includes/header.php';

// Search
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';

$sql = "SELECT * FROM newsletter_subscribers WHERE 1=1";
$params = [];

if ($statusFilter !== 'all') {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}

if ($search !== '') {
    $sql .= " AND email LIKE ?";
    $params[] = "%$search%";
}

$sql .= " ORDER BY subscribed_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subscribers = $stmt->fetchAll();
?>

<!-- ─── TOOLBAR ─────────────────────────────────────────────── -->
<div class="toolbar">
  <form method="GET" action="subscribers.php" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
    <div class="search-input-wrap">
      <svg class="search-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
      <input type="text" name="search" class="form-control" placeholder="Search email address..." value="<?= htmlspecialchars($search) ?>">
    </div>

    <select name="status" class="form-control" style="width: auto;" onchange="this.form.submit()">
      <option value="all" <?= ($statusFilter === 'all') ? 'selected' : '' ?>>All Statuses</option>
      <option value="active" <?= ($statusFilter === 'active') ? 'selected' : '' ?>>Active</option>
      <option value="unsubscribed" <?= ($statusFilter === 'unsubscribed') ? 'selected' : '' ?>>Unsubscribed</option>
    </select>

    <button type="submit" class="btn btn--secondary">Filter</button>
    <?php if ($statusFilter !== 'all' || $search !== ''): ?>
      <a href="subscribers.php" class="btn btn--secondary" style="font-size: 0.8rem;">Clear</a>
    <?php endif; ?>
  </form>

  <div style="display: flex; gap: 0.75rem;">
    <button type="button" class="btn btn--primary" onclick="openModal('addSubscriberModal')">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Add Subscriber</span>
    </button>
    <a href="subscribers.php?export=csv" class="btn btn--secondary">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
      <span>Export CSV</span>
    </a>
  </div>
</div>

<!-- ─── SUBSCRIBERS TABLE ───────────────────────────────────── -->
<div class="admin-card">
  <div class="admin-card__header">
    <h2 class="admin-card__title">
      <span>Subscribed Contacts (<?= count($subscribers) ?>)</span>
    </h2>
  </div>

  <div class="admin-card__body admin-card__body--flush">
    <div class="admin-table-wrapper">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Email Address</th>
            <th>Source Page</th>
            <th>Status</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($subscribers)): ?>
            <tr>
              <td colspan="5" style="text-align: center; color: var(--clr-faint); padding: 3rem;">
                No subscribers found matching your search.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($subscribers as $sub): ?>
              <tr id="subRow-<?= $sub['id'] ?>">
                <td>
                  <span style="font-size: 0.82rem; color: var(--clr-muted);">
                    <?= date('M j, Y — H:i', strtotime($sub['subscribed_at'])) ?>
                  </span>
                </td>
                <td>
                  <a href="mailto:<?= htmlspecialchars($sub['email']) ?>" style="color: var(--clr-gold); font-weight: 500;">
                    <?= htmlspecialchars($sub['email']) ?>
                  </a>
                </td>
                <td>
                  <span style="font-size: 0.82rem; color: var(--clr-faint);"><?= htmlspecialchars($sub['source_page'] ?? 'Website') ?></span>
                </td>
                <td>
                  <span class="badge badge--<?= $sub['status'] === 'active' ? 'replied' : 'archived' ?>" id="subBadge-<?= $sub['id'] ?>">
                    <?= htmlspecialchars($sub['status']) ?>
                  </span>
                </td>
                <td style="text-align: right; white-space: nowrap;">
                  <button 
                    type="button" 
                    class="btn btn--secondary btn--sm"
                    onclick="toggleSubStatus(<?= $sub['id'] ?>, '<?= $sub['status'] === 'active' ? 'unsubscribed' : 'active' ?>')"
                  >
                    Set to <?= $sub['status'] === 'active' ? 'Unsubscribed' : 'Active' ?>
                  </button>
                  <button 
                    type="button" 
                    class="btn-icon" 
                    title="Delete Subscriber"
                    onclick="deleteSubscriber(<?= $sub['id'] ?>)"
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

<!-- ─── ADD SUBSCRIBER MODAL ────────────────────────────────── -->
<div class="modal-backdrop" id="addSubscriberModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3 class="modal-title">Add Newsletter Subscriber</h3>
      <button type="button" class="btn-icon" onclick="closeModal('addSubscriberModal')">&times;</button>
    </div>
    <form id="addSubscriberForm">
      <div class="modal-body">
        <div class="form-group">
          <label for="subEmailInput" class="form-label">Email Address</label>
          <input type="email" id="subEmailInput" class="form-control" required placeholder="collector@example.com">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn--secondary" onclick="closeModal('addSubscriberModal')">Cancel</button>
        <button type="submit" class="btn btn--primary">Add Subscriber</button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('addSubscriberForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const email = document.getElementById('subEmailInput').value.trim();
  const formData = new FormData();
  formData.append('email', email);

  const res = await apiRequest('api/subscribers.php?action=add', 'POST', formData);
  if (res.success) {
    showToast('Subscriber added successfully!', 'success');
    closeModal('addSubscriberModal');
    setTimeout(() => window.location.reload(), 600);
  } else {
    showToast(res.error || 'Failed to add subscriber.', 'error');
  }
});

async function toggleSubStatus(id, newStatus) {
  const formData = new FormData();
  formData.append('id', id);
  formData.append('status', newStatus);

  const res = await apiRequest('api/subscribers.php?action=toggle_status', 'POST', formData);
  if (res.success) {
    showToast(`Status updated to ${newStatus}.`, 'success');
    setTimeout(() => window.location.reload(), 500);
  } else {
    showToast(res.error || 'Failed to update status.', 'error');
  }
}

async function deleteSubscriber(id) {
  if (!confirm('Are you sure you want to remove this subscriber?')) return;

  const formData = new FormData();
  formData.append('id', id);

  const res = await apiRequest('api/subscribers.php?action=delete', 'POST', formData);
  if (res.success) {
    const row = document.getElementById(`subRow-${id}`);
    if (row) row.remove();
    showToast('Subscriber removed.', 'success');
  } else {
    showToast(res.error || 'Failed to delete subscriber.', 'error');
  }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

