<?php

require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/layout.php';

if ($_SESSION['role'] !== 'requester') {
    header("Location: ../index.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Delete Message
$delete_message = $_SESSION['delete_message'] ?? '';
unset($_SESSION['delete_message']);

// Fetch Requests
$sql = "SELECT * FROM relief_requests
        WHERE requester_id = :requester_id
        ORDER BY created_at DESC";

$stmt = $db->prepare($sql);

$stmt->execute([
    ':requester_id' => $user_id
]);

$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Request Statistics
$total_requests = count($requests);
$pending_requests = 0;
$approved_requests = 0;
$rejected_requests = 0;

foreach ($requests as $request) {
    if ($request['status'] === 'pending') {
        $pending_requests++;
    } elseif ($request['status'] === 'approved') {
        $approved_requests++;
    } elseif ($request['status'] === 'rejected') {
        $rejected_requests++;
    }
}
?>
<?php
rq_page_start([
    'title'    => 'My Relief Requests',
    'heading'  => 'My Relief Requests',
    'subtitle' => 'Track and manage your submitted requests.',
    'active'   => 'my_requests',
    'db'       => $db,
]);
?>

<?php if (!empty($delete_message)): ?>
    <?= rq_alert($delete_message, stripos($delete_message, 'successfully') !== false ? 'success' : 'danger') ?>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-blue">
            <div class="rq-stat-head"><span class="rq-stat-label">Total requests</span><span class="rq-stat-icon"><i class="bi bi-clipboard-data"></i></span></div>
            <div class="rq-stat-value"><?= (int)$total_requests ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-amber">
            <div class="rq-stat-head"><span class="rq-stat-label">Pending</span><span class="rq-stat-icon"><i class="bi bi-clock-history"></i></span></div>
            <div class="rq-stat-value"><?= (int)$pending_requests ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-green">
            <div class="rq-stat-head"><span class="rq-stat-label">Approved</span><span class="rq-stat-icon"><i class="bi bi-check-circle"></i></span></div>
            <div class="rq-stat-value"><?= (int)$approved_requests ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-red">
            <div class="rq-stat-head"><span class="rq-stat-label">Rejected</span><span class="rq-stat-icon"><i class="bi bi-x-circle"></i></span></div>
            <div class="rq-stat-value"><?= (int)$rejected_requests ?></div>
        </div>
    </div>
</div>

<div class="rq-card">
    <div class="rq-card-head">
        <div><h3>All my requests</h3><p>Only pending requests can be edited or deleted.</p></div>
        <a href="create_request.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Create new request</a>
    </div>
    <div class="rq-card-flush">
        <?php if (count($requests) > 0): ?>
            <div class="rq-table-wrap">
                <table class="table rq-table">
                    <thead>
                        <tr><th>ID</th><th>Category</th><th>Description</th><th>People</th><th>Urgency</th><th>Priority</th><th>Location</th><th>Status</th><th>Date</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($requests as $request): ?>
                        <tr class="<?= rq_urgency_row($request['urgency_level']) ?>">
                            <td class="cell-id">#<?= (int)$request['id'] ?></td>
                            <td><span class="chip chip-cat"><?= rq_e($request['category']) ?></span></td>
                            <td class="cell-wide"><?= rq_e($request['description']) ?></td>
                            <td class="tnum"><?= (int)$request['people_affected'] ?></td>
                            <td><?= rq_urgency_pill($request['urgency_level']) ?></td>
                            <td><span class="score"><?= (int)$request['priority_score'] ?></span></td>
                            <td><?= rq_e($request['location']) ?></td>
                            <td><?= rq_status_pill($request['status']) ?></td>
                            <td class="cell-muted"><?= rq_e(rq_date($request['created_at'])) ?></td>
                            <td>
                                <?php if ($request['status'] === 'pending'): ?>
                                    <div class="d-flex gap-1">
                                        <a href="edit_request.php?id=<?= (int)$request['id'] ?>" class="btn btn-soft btn-sm"><i class="bi bi-pencil-square"></i> Edit</a>
                                        <form method="POST" action="delete_request.php" onsubmit="return confirm('Are you sure you want to delete this request?');">
                                            <input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">
                                            <button type="submit" class="btn btn-soft-danger btn-sm"><i class="bi bi-trash"></i> Delete</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="cell-muted"><i class="bi bi-lock-fill me-1"></i>Locked</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="rq-empty">
                <i class="bi bi-inbox"></i>
                <h4>No relief requests yet</h4>
                <p>You have not submitted any requests. Create your first one to get started.</p>
                <a href="create_request.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Create relief request</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php rq_page_end(); ?>
