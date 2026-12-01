<?php

require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/layout.php';

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Admin Message
$admin_message = $_SESSION['admin_message'] ?? '';
unset($_SESSION['admin_message']);

// Search and Filter
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$urgency = $_GET['urgency'] ?? '';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Build conditions
$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = "(users.name LIKE :search_name
                      OR relief_requests.category LIKE :search_category
                      OR relief_requests.location LIKE :search_location)";

    $params[':search_name'] = "%$search%";
    $params[':search_category'] = "%$search%";
    $params[':search_location'] = "%$search%";
}

if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
    $conditions[] = "relief_requests.status = :status";
    $params[':status'] = $status;
}

if (in_array($urgency, ['low', 'medium', 'high', 'critical'], true)) {
    $conditions[] = "relief_requests.urgency_level = :urgency";
    $params[':urgency'] = $urgency;
}

$where = '';

if (!empty($conditions)) {
    $where = ' WHERE ' . implode(' AND ', $conditions);
}

// Count requests
$count_sql = "SELECT COUNT(*)
              FROM relief_requests
              JOIN users ON relief_requests.requester_id = users.id"
              . $where;

$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($params);

$total_requests = $count_stmt->fetchColumn();

$total_pages = max(1, (int)ceil($total_requests / $limit));

if ($page > $total_pages) {
    $page = $total_pages;
}

$offset = ($page - 1) * $limit;

// Fetch requests
$sql = "SELECT relief_requests.*, users.name AS requester_name
        FROM relief_requests
        JOIN users ON relief_requests.requester_id = users.id"
        . $where .
        " ORDER BY relief_requests.priority_score DESC
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php
rq_page_start([
    'title'    => 'Manage Relief Requests',
    'heading'  => 'Relief Requests',
    'subtitle' => 'Search, filter and approve incoming requests, highest priority first.',
    'active'   => 'requests',
    'db'       => $db,
]);

$base_query = 'search=' . urlencode($search)
    . '&status=' . urlencode($status)
    . '&urgency=' . urlencode($urgency);
$page_from = max(1, $page - 2);
$page_to   = min($total_pages, $page + 2);
?>

<div id="messageArea">
    <?php if (!empty($admin_message)): ?>
        <?= rq_alert($admin_message, 'info') ?>
    <?php endif; ?>
</div>

<form method="GET" class="rq-card rq-filter mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-lg-4">
            <label class="form-label" for="search">Search</label>
            <div class="input-icon">
                <i class="bi bi-search"></i>
                <input type="text" id="search" name="search" class="form-control"
                       placeholder="Requester, category or location"
                       value="<?= rq_e($search) ?>">
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="status">Status</label>
            <select name="status" id="status" class="form-select">
                <option value="">All statuses</option>
                <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="urgency">Urgency</label>
            <select name="urgency" id="urgency" class="form-select">
                <option value="">All urgency levels</option>
                <option value="low" <?= $urgency === 'low' ? 'selected' : '' ?>>Low</option>
                <option value="medium" <?= $urgency === 'medium' ? 'selected' : '' ?>>Medium</option>
                <option value="high" <?= $urgency === 'high' ? 'selected' : '' ?>>High</option>
                <option value="critical" <?= $urgency === 'critical' ? 'selected' : '' ?>>Critical</option>
            </select>
        </div>
        <div class="col-lg-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Apply</button>
            <a href="requests.php" class="btn btn-outline-ghost" title="Reset filters"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
    </div>
</form>

<div class="rq-card">
    <div class="rq-card-head">
        <div>
            <h3>All relief requests</h3>
            <p class="rq-meta-line"><strong><?= (int)$total_requests ?></strong> matching request<?= (int)$total_requests === 1 ? '' : 's' ?></p>
        </div>
        <span class="rq-meta-line">Page <?= (int)$page ?> of <?= (int)$total_pages ?></span>
    </div>
    <div class="rq-card-flush">
        <?php if (count($requests) > 0): ?>
            <div class="rq-table-wrap">
                <table class="table rq-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>Requester</th><th>Category</th><th>Description</th><th>People</th>
                            <th>Urgency</th><th>Priority</th><th>Location</th><th>Status</th><th>Date</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($requests as $request): ?>
                        <tr id="request-row-<?= (int)$request['id'] ?>" class="<?= rq_urgency_row($request['urgency_level']) ?>">
                            <td class="cell-id">#<?= (int)$request['id'] ?></td>
                            <td class="fw-semibold"><?= rq_e($request['requester_name']) ?></td>
                            <td><span class="chip chip-cat"><?= rq_e($request['category']) ?></span></td>
                            <td class="cell-wide"><?= rq_e($request['description']) ?></td>
                            <td class="tnum"><?= (int)$request['people_affected'] ?></td>
                            <td><?= rq_urgency_pill($request['urgency_level']) ?></td>
                            <td><span class="score"><?= (int)$request['priority_score'] ?></span></td>
                            <td><?= rq_e($request['location']) ?></td>
                            <td class="request-status"><?= rq_status_pill($request['status']) ?></td>
                            <td class="cell-muted"><?= rq_e(rq_date($request['created_at'])) ?></td>
                            <td class="request-actions">
                                <?php if ($request['status'] === 'pending'): ?>
                                    <form class="status-form d-flex gap-1">
                                        <input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">
                                        <button type="submit" name="status" value="approved" class="btn btn-success btn-sm">
                                            <i class="bi bi-check-lg"></i> Approve
                                        </button>
                                        <button type="submit" name="status" value="rejected" class="btn btn-soft-danger btn-sm">
                                            <i class="bi bi-x-lg"></i> Reject
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="cell-muted">No action available</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
                <div class="p-3 border-top d-flex justify-content-center">
                    <nav aria-label="Request pagination">
                        <ul class="pagination">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= $base_query ?>&page=<?= $page - 1 ?>">Previous</a>
                            </li>
                            <?php for ($i = $page_from; $i <= $page_to; $i++): ?>
                                <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= $base_query ?>&page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= $base_query ?>&page=<?= $page + 1 ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="rq-empty">
                <i class="bi bi-inboxes"></i>
                <h4>No relief requests found</h4>
                <p>Try a different search or clear the filters to see every request.</p>
                <a href="requests.php" class="btn btn-soft btn-sm">Clear filters</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php ob_start(); ?>
<script>
function showMessage(type, text) {
    var area = document.getElementById('messageArea');
    var box = document.createElement('div');
    box.className = 'alert alert-' + type;
    box.setAttribute('role', 'alert');
    box.textContent = text;
    area.replaceChildren(box);
}

document.querySelectorAll('.status-form').forEach(function (form) {
    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        var button = event.submitter;
        var row = form.closest('tr');
        var statusCell = row.querySelector('.request-status');
        var actionCell = row.querySelector('.request-actions');
        var formData = new FormData(form);
        formData.append('status', button.value);
        var originalHtml = button.innerHTML;

        form.querySelectorAll('button').forEach(function (btn) { btn.disabled = true; });
        button.textContent = 'Processing...';

        try {
            var response = await fetch('update_request_status.php', { method: 'POST', body: formData });
            var result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Something went wrong.');
            }

            var pill = document.createElement('span');
            pill.className = 'pill pill-' + result.status;
            pill.textContent = result.status;
            statusCell.replaceChildren(pill);

            var none = document.createElement('span');
            none.className = 'cell-muted';
            none.textContent = 'No action available';
            actionCell.replaceChildren(none);

            showMessage('success', result.message);
        } catch (error) {
            form.querySelectorAll('button').forEach(function (btn) { btn.disabled = false; });
            button.innerHTML = originalHtml;
            showMessage('danger', error.message);
        }
    });
});
</script>
<?php rq_page_end(ob_get_clean()); ?>
