<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/layout.php';

if (($_SESSION['role'] ?? '') !== 'volunteer') {
    header("Location: ../index.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$volunteer_id = (int) $_SESSION['user_id'];

$statsSql = "SELECT
                COUNT(*) AS total_assignments,
                COALESCE(SUM(status = 'assigned'), 0) AS pending_assignments,
                COALESCE(SUM(status = 'delivered'), 0) AS completed_assignments
             FROM assignments
             WHERE volunteer_id = :volunteer_id";
$stmt = $db->prepare($statsSql);
$stmt->execute([':volunteer_id' => $volunteer_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$notificationSql = "SELECT COUNT(*) FROM notifications
                    WHERE user_id = :user_id AND is_read = 0";
$stmt = $db->prepare($notificationSql);
$stmt->execute([':user_id' => $volunteer_id]);
$unread_notifications = (int) $stmt->fetchColumn();

$recentSql = "SELECT a.id, a.quantity_assigned, a.status, a.assigned_at,
                     rr.category, rr.location, r.name AS resource_name, r.unit
              FROM assignments a
              INNER JOIN relief_requests rr ON rr.id = a.relief_request_id
              INNER JOIN resources r ON r.id = a.resource_id
              WHERE a.volunteer_id = :volunteer_id
              ORDER BY a.assigned_at DESC
              LIMIT 5";
$stmt = $db->prepare($recentSql);
$stmt->execute([':volunteer_id' => $volunteer_id]);
$recent_assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

function volunteerStatusClass($status)
{
    return $status === 'delivered' ? 'status-complete' : 'status-pending';
}
?>
<?php
$total_assign = (int) $stats['total_assignments'];
$done_assign  = (int) $stats['completed_assignments'];
$completion   = $total_assign > 0 ? (int) round($done_assign / $total_assign * 100) : 0;
rq_page_start([
    'title'    => 'Volunteer Dashboard',
    'heading'  => 'Volunteer Dashboard',
    'subtitle' => 'Your delivery workload at a glance',
    'active'   => 'dashboard',
    'db'       => $db,
]);
?>
<section class="rq-hero">
    <h2>Welcome back, <?= rq_e($_SESSION['name'] ?? 'Volunteer') ?>!</h2>
    <p>Your time and effort help deliver essential support to communities in need. Pick up your next delivery below.</p>
    <div class="rq-hero-meta">
        <span><i class="bi bi-hourglass-split me-1"></i><?= (int) $stats['pending_assignments'] ?> to deliver</span>
        <span><i class="bi bi-check2-circle me-1"></i><?= $done_assign ?> delivered</span>
        <span><i class="bi bi-graph-up-arrow me-1"></i><?= $completion ?>% completed</span>
    </div>
    <a href="assignments.php" class="btn-hero"><i class="bi bi-box-seam"></i> View my assignments</a>
</section>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <div class="rq-stat tone-blue">
            <div class="rq-stat-head"><span class="rq-stat-label">Total assignments</span><span class="rq-stat-icon"><i class="bi bi-clipboard-check"></i></span></div>
            <div class="rq-stat-value"><?= $total_assign ?></div>
            <div class="rq-stat-note">Given to you by the admin</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="rq-stat tone-amber">
            <div class="rq-stat-head"><span class="rq-stat-label">Pending assignments</span><span class="rq-stat-icon"><i class="bi bi-hourglass-split"></i></span></div>
            <div class="rq-stat-value"><?= (int) $stats['pending_assignments'] ?></div>
            <div class="rq-stat-note">Waiting for your delivery</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="rq-stat tone-teal">
            <div class="rq-stat-head"><span class="rq-stat-label">Completed deliveries</span><span class="rq-stat-icon"><i class="bi bi-check2-circle"></i></span></div>
            <div class="rq-stat-value"><?= $done_assign ?></div>
            <div class="stock-bar mt-2"><span style="width: <?= $completion ?>%"></span></div>
        </div>
    </div>
</div>
<div class="rq-card">
    <div class="rq-card-head">
        <div><h3>Recent assignments</h3><p>Your five latest deliveries</p></div>
        <a href="assignments.php" class="btn btn-sm btn-soft">View all</a>
    </div>
    <div class="rq-card-flush">
        <?php if ($recent_assignments): ?>
            <div class="rq-table-wrap">
                <table class="table rq-table">
                    <thead><tr><th>Assignment</th><th>Category</th><th>Resource</th><th>Quantity</th><th>Location</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent_assignments as $assignment): ?>
                        <tr>
                            <td class="cell-id">#<?= (int) $assignment['id'] ?></td>
                            <td><span class="chip chip-cat"><?= rq_e($assignment['category']) ?></span></td>
                            <td><?= rq_e($assignment['resource_name']) ?></td>
                            <td class="tnum"><?= (int) $assignment['quantity_assigned'] ?> <?= rq_e($assignment['unit']) ?></td>
                            <td><?= rq_e($assignment['location']) ?></td>
                            <td><?= rq_status_pill($assignment['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="rq-empty"><i class="bi bi-inbox"></i><h4>No assignments yet</h4><p>New assignments from the admin will appear here.</p></div>
        <?php endif; ?>
    </div>
</div>

<?php rq_page_end(); ?>
