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

// Get all activity logs with user information
$sql = "SELECT
            activity_logs.id,
            activity_logs.action,
            activity_logs.entity_type,
            activity_logs.entity_id,
            activity_logs.details,
            activity_logs.created_at,
            users.name AS user_name,
            users.role AS user_role
        FROM activity_logs
        INNER JOIN users
        ON activity_logs.user_id = users.id
        ORDER BY activity_logs.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute();

$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php
rq_page_start([
    'title'    => 'Activity Logs',
    'heading'  => 'Activity Logs',
    'subtitle' => 'A full history of what happened on the platform and who did it.',
    'active'   => 'logs',
    'db'       => $db,
]);
?>

<div class="rq-card">
    <div class="rq-card-head">
        <div><h3>System activity history</h3><p><?= count($logs) ?> recorded event<?= count($logs) === 1 ? '' : 's' ?>, newest first</p></div>
    </div>
    <div class="rq-card-flush">
        <?php if (count($logs) > 0): ?>
            <div class="rq-table-wrap">
                <table class="table rq-table">
                    <thead><tr><th>ID</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th><th>Date &amp; time</th></tr></thead>
                    <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="cell-id">#<?= (int)$log['id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= rq_e($log['user_name']) ?></div>
                                <div class="cell-muted text-capitalize"><?= rq_e($log['user_role']) ?></div>
                            </td>
                            <td><span class="chip"><?= rq_e(str_replace('_', ' ', $log['action'])) ?></span></td>
                            <td>
                                <span class="text-capitalize"><?= rq_e($log['entity_type']) ?></span>
                                <span class="cell-muted"> #<?= rq_e($log['entity_id'] ?? 'N/A') ?></span>
                            </td>
                            <td class="cell-wide"><?= rq_e($log['details'] ?? '') ?></td>
                            <td class="cell-muted"><?= rq_e(rq_datetime($log['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="rq-empty"><i class="bi bi-clock-history"></i><h4>No activity logs found</h4><p>Actions such as approvals and assignments will be listed here.</p></div>
        <?php endif; ?>
    </div>
</div>

<?php rq_page_end(); ?>
