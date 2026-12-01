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

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {

    $sql = "SELECT
                r.id,
                u.name AS requester_name,
                r.category,
                r.description,
                r.people_affected,
                r.urgency_level,
                r.priority_score,
                r.location,
                r.status,
                r.created_at
            FROM relief_requests r
            JOIN users u ON r.requester_id = u.id
            ORDER BY r.priority_score DESC";

    $stmt = $db->query($sql);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=resqlink_relief_report.csv');

    $output = fopen('php://output', 'w');

    // CSV Header
    fputcsv($output, [
        'Request ID',
        'Requester',
        'Category',
        'Description',
        'People Affected',
        'Urgency',
        'Priority Score',
        'Location',
        'Status',
        'Date'
    ], ',', '"', '');

    // CSV Data
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, $row, ',', '"', '');
    }

    fclose($output);
    exit;
}

// Report Statistics
$stmt = $db->query("SELECT COUNT(*) FROM relief_requests");
$total_requests = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM relief_requests WHERE status = 'pending'");
$pending_requests = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM relief_requests WHERE status = 'approved'");
$approved_requests = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM relief_requests WHERE status = 'rejected'");
$rejected_requests = $stmt->fetchColumn();

// Get all requests
$sql = "SELECT
            r.id,
            u.name AS requester_name,
            r.category,
            r.urgency_level,
            r.priority_score,
            r.location,
            r.status,
            r.created_at
        FROM relief_requests r
        JOIN users u ON r.requester_id = u.id
        ORDER BY r.created_at DESC";

$stmt = $db->query($sql);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php
$total_for_bar = max(1, (int) $total_requests);
$pct_pending  = round((int) $pending_requests  / $total_for_bar * 100, 1);
$pct_approved = round((int) $approved_requests / $total_for_bar * 100, 1);
$pct_rejected = round((int) $rejected_requests / $total_for_bar * 100, 1);

rq_page_start([
    'title'    => 'Reports',
    'heading'  => 'Reports',
    'subtitle' => 'A snapshot of every relief request on the platform.',
    'active'   => 'reports',
    'db'       => $db,
]);
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-blue">
            <div class="rq-stat-head"><span class="rq-stat-label">Total requests</span><span class="rq-stat-icon"><i class="bi bi-clipboard-data"></i></span></div>
            <div class="rq-stat-value"><?= (int)$total_requests ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-amber">
            <div class="rq-stat-head"><span class="rq-stat-label">Pending</span><span class="rq-stat-icon"><i class="bi bi-hourglass-split"></i></span></div>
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

<div class="rq-card mb-4">
    <div class="rq-card-head">
        <div><h3>Request pipeline</h3><p>Share of requests by decision</p></div>
        <a href="reports.php?export=csv" class="btn btn-teal btn-sm"><i class="bi bi-download me-1"></i>Download CSV report</a>
    </div>
    <div class="rq-card-body">
        <div class="pipeline" role="img" aria-label="Pending <?= $pct_pending ?>%, approved <?= $pct_approved ?>%, rejected <?= $pct_rejected ?>%">
            <?php if ((int)$total_requests > 0): ?>
                <span class="seg seg-pending" style="width: <?= $pct_pending ?>%"></span>
                <span class="seg seg-approved" style="width: <?= $pct_approved ?>%"></span>
                <span class="seg seg-rejected" style="width: <?= $pct_rejected ?>%"></span>
            <?php endif; ?>
        </div>
        <div class="pipeline-legend">
            <span><i class="bi bi-circle-fill" style="color:#f2b233"></i> Pending <b><?= $pct_pending ?>%</b></span>
            <span><i class="bi bi-circle-fill" style="color:#15803d"></i> Approved <b><?= $pct_approved ?>%</b></span>
            <span><i class="bi bi-circle-fill" style="color:#dc2626"></i> Rejected <b><?= $pct_rejected ?>%</b></span>
        </div>
    </div>
</div>

<div class="rq-card">
    <div class="rq-card-head">
        <div><h3>All relief requests</h3><p>Newest first</p></div>
    </div>
    <div class="rq-card-flush">
        <?php if (count($requests) > 0): ?>
            <div class="rq-table-wrap">
                <table class="table rq-table">
                    <thead><tr><th>ID</th><th>Requester</th><th>Category</th><th>Urgency</th><th>Priority</th><th>Location</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($requests as $request): ?>
                        <tr class="<?= rq_urgency_row($request['urgency_level']) ?>">
                            <td class="cell-id">#<?= (int)$request['id'] ?></td>
                            <td class="fw-semibold"><?= rq_e($request['requester_name']) ?></td>
                            <td><span class="chip chip-cat"><?= rq_e($request['category']) ?></span></td>
                            <td><?= rq_urgency_pill($request['urgency_level']) ?></td>
                            <td><span class="score"><?= (int)$request['priority_score'] ?></span></td>
                            <td><?= rq_e($request['location']) ?></td>
                            <td><?= rq_status_pill($request['status']) ?></td>
                            <td class="cell-muted"><?= rq_e(rq_date($request['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="rq-empty"><i class="bi bi-inbox"></i><h4>No relief requests found</h4><p>Reports fill in as requests are submitted.</p></div>
        <?php endif; ?>
    </div>
</div>

<?php rq_page_end(); ?>
