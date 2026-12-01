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

// Get relief request statistics
$sql = "SELECT
            COUNT(*) AS total_requests,
            COALESCE(SUM(status = 'pending'), 0) AS pending_requests,
            COALESCE(SUM(status = 'approved'), 0) AS approved_requests,
            COALESCE(SUM(status = 'rejected'), 0) AS rejected_requests
        FROM relief_requests
        WHERE requester_id = :requester_id";

$stmt = $db->prepare($sql);
$stmt->execute([
    ':requester_id' => $user_id
]);

$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get unread notification count
$sql = "SELECT COUNT(*)
        FROM notifications
        WHERE user_id = :user_id
        AND is_read = 0";

$stmt = $db->prepare($sql);
$stmt->execute([
    ':user_id' => $user_id
]);

$unread_notifications = $stmt->fetchColumn();

$total_requests = (int) $stats['total_requests'];
$pending_requests = (int) $stats['pending_requests'];
$approved_requests = (int) $stats['approved_requests'];
$rejected_requests = (int) $stats['rejected_requests'];
$unread_notifications = (int) $unread_notifications;

$stmt = $db->prepare("SELECT id, category, people_affected, urgency_level, status, created_at
                      FROM relief_requests
                      WHERE requester_id = :requester_id
                      ORDER BY created_at DESC
                      LIMIT 5");
$stmt->execute([':requester_id' => $user_id]);
$recent_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php
rq_page_start([
    'title'    => 'Requester Dashboard',
    'heading'  => 'Requester Dashboard',
    'subtitle' => 'Your personal relief request overview',
    'active'   => 'dashboard',
    'db'       => $db,
]);
?>

<section class="rq-hero">
    <h2>Welcome back, <?= rq_e($_SESSION['name']) ?>!</h2>
    <p>Tell us what support you need and follow each request from submission to delivery.</p>
    <div class="rq-hero-meta">
        <span><i class="bi bi-hourglass-split me-1"></i><?= $pending_requests ?> pending</span>
        <span><i class="bi bi-check-circle me-1"></i><?= $approved_requests ?> approved</span>
        <span><i class="bi bi-bell me-1"></i><?= $unread_notifications ?> unread</span>
    </div>
    <a href="create_request.php" class="btn-hero"><i class="bi bi-plus-circle"></i> Create new request</a>
</section>

<h2 class="rq-section-title">Your request overview</h2>
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="rq-stat tone-blue">
            <div class="rq-stat-head"><span class="rq-stat-label">Total requests</span><span class="rq-stat-icon"><i class="bi bi-clipboard-data"></i></span></div>
            <div class="rq-stat-value"><?= $total_requests ?></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="rq-stat tone-amber">
            <div class="rq-stat-head"><span class="rq-stat-label">Pending</span><span class="rq-stat-icon"><i class="bi bi-hourglass-split"></i></span></div>
            <div class="rq-stat-value"><?= $pending_requests ?></div>
            <div class="rq-stat-note">Awaiting admin review</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="rq-stat tone-green">
            <div class="rq-stat-head"><span class="rq-stat-label">Approved</span><span class="rq-stat-icon"><i class="bi bi-check-circle"></i></span></div>
            <div class="rq-stat-value"><?= $approved_requests ?></div>
            <div class="rq-stat-note">Support is being arranged</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="rq-stat tone-red">
            <div class="rq-stat-head"><span class="rq-stat-label">Rejected</span><span class="rq-stat-icon"><i class="bi bi-x-circle"></i></span></div>
            <div class="rq-stat-value"><?= $rejected_requests ?></div>
        </div>
    </div>
</div>

<div class="rq-card mb-4">
    <div class="rq-card-head">
        <div><h3>Recent requests</h3><p>Your five latest submissions</p></div>
        <a href="my_requests.php" class="btn btn-sm btn-soft">View all</a>
    </div>
    <div class="rq-card-flush">
        <?php if (count($recent_requests) > 0): ?>
            <div class="rq-table-wrap">
                <table class="table rq-table">
                    <thead><tr><th>ID</th><th>Category</th><th>People</th><th>Urgency</th><th>Status</th><th>Submitted</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent_requests as $req): ?>
                        <tr class="<?= rq_urgency_row($req['urgency_level']) ?>">
                            <td class="cell-id">#<?= (int)$req['id'] ?></td>
                            <td><span class="chip chip-cat"><?= rq_e($req['category']) ?></span></td>
                            <td class="tnum"><?= (int)$req['people_affected'] ?></td>
                            <td><?= rq_urgency_pill($req['urgency_level']) ?></td>
                            <td><?= rq_status_pill($req['status']) ?></td>
                            <td class="cell-muted"><?= rq_e(rq_date($req['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="rq-empty"><i class="bi bi-inbox"></i><h4>No requests yet</h4><p>Need food, water, medicine or shelter? Submit your first request.</p>
                <a href="create_request.php" class="btn btn-primary btn-sm">Create relief request</a></div>
        <?php endif; ?>
    </div>
</div>

<h2 class="rq-section-title">Quick actions</h2>
<div class="row g-3">
    <div class="col-md-6">
        <a href="create_request.php" class="rq-tile tone-blue"><span class="ic"><i class="bi bi-plus-circle"></i></span>
            <span><div class="tt">Create relief request</div><div class="ds">Request food, water, medicine or shelter</div></span><i class="bi bi-arrow-right go"></i></a>
    </div>
    <div class="col-md-6">
        <a href="my_requests.php" class="rq-tile tone-green"><span class="ic"><i class="bi bi-list-check"></i></span>
            <span><div class="tt">My relief requests</div><div class="ds">View and manage your submissions</div></span><i class="bi bi-arrow-right go"></i></a>
    </div>
    <div class="col-md-6">
        <a href="../notifications/index.php" class="rq-tile tone-amber"><span class="ic"><i class="bi bi-bell"></i></span>
            <span><div class="tt">My notifications</div><div class="ds"><?= $unread_notifications ?> unread update<?= $unread_notifications === 1 ? '' : 's' ?></div></span><i class="bi bi-arrow-right go"></i></a>
    </div>
    <div class="col-md-6">
        <a href="../profile/edit_profile.php" class="rq-tile tone-violet"><span class="ic"><i class="bi bi-person-gear"></i></span>
            <span><div class="tt">Edit my profile</div><div class="ds">Keep your contact details current</div></span><i class="bi bi-arrow-right go"></i></a>
    </div>
</div>

<?php rq_page_end(); ?>
