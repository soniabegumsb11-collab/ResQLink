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

// Total Users
$stmt = $db->query("SELECT COUNT(*) FROM users");
$total_users = $stmt->fetchColumn();

// Total Requesters
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'requester'");
$total_requesters = $stmt->fetchColumn();

// Total Volunteers
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'volunteer'");
$total_volunteers = $stmt->fetchColumn();

// Total Relief Requests
$stmt = $db->query("SELECT COUNT(*) FROM relief_requests");
$total_requests = $stmt->fetchColumn();

// Pending Requests
$stmt = $db->query("SELECT COUNT(*) FROM relief_requests WHERE status = 'pending'");
$pending_requests = $stmt->fetchColumn();

// Approved Requests
$stmt = $db->query("SELECT COUNT(*) FROM relief_requests WHERE status = 'approved'");
$approved_requests = $stmt->fetchColumn();

// Rejected Requests
$stmt = $db->query("SELECT COUNT(*) FROM relief_requests WHERE status = 'rejected'");
$rejected_requests = $stmt->fetchColumn();

// Unread Notifications
$user_id = $_SESSION['user_id'];

$sql = "SELECT COUNT(*)
        FROM notifications
        WHERE user_id = :user_id
        AND is_read = 0";

$stmt = $db->prepare($sql);
$stmt->execute([':user_id' => $user_id]);

$unread_notifications = $stmt->fetchColumn();

// Extra data for the redesigned dashboard
$stmt = $db->query("SELECT category, COUNT(*) AS total
                    FROM relief_requests
                    GROUP BY category
                    ORDER BY total DESC");
$category_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->query("SELECT r.id, r.category, r.location, r.people_affected,
                           r.urgency_level, r.priority_score,
                           u.name AS requester_name
                    FROM relief_requests r
                    JOIN users u ON r.requester_id = u.id
                    WHERE r.status = 'pending'
                    ORDER BY r.priority_score DESC
                    LIMIT 5");
$urgent_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_resources = (int) $db->query("SELECT COUNT(*) FROM resources")->fetchColumn();
$active_deliveries = (int) $db->query("SELECT COUNT(*) FROM assignments WHERE status = 'assigned'")->fetchColumn();
?>
<?php
rq_page_start([
    'title'    => 'Admin Dashboard',
    'heading'  => 'Admin Dashboard',
    'subtitle' => 'Disaster response management overview',
    'active'   => 'dashboard',
    'db'       => $db,
    'head'     => '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>',
]);
?>

<section class="rq-hero">
    <h2>Welcome back, <?= rq_e($_SESSION['name']) ?>!</h2>
    <p>Here is where the relief operation stands right now. Review new requests first, then match approved ones with volunteers and stock.</p>
    <div class="rq-hero-meta">
        <span><i class="bi bi-hourglass-split me-1"></i><?= (int)$pending_requests ?> waiting for review</span>
        <span><i class="bi bi-truck me-1"></i><?= (int)$active_deliveries ?> deliveries in progress</span>
        <span><i class="bi bi-bell me-1"></i><?= (int)$unread_notifications ?> unread</span>
    </div>
    <a class="btn-hero" href="requests.php?status=pending">
        <i class="bi bi-clipboard2-pulse"></i> Review pending requests
    </a>
</section>

<h2 class="rq-section-title">Platform overview</h2>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-blue">
            <div class="rq-stat-head"><span class="rq-stat-label">Total users</span><span class="rq-stat-icon"><i class="bi bi-people"></i></span></div>
            <div class="rq-stat-value"><?= (int)$total_users ?></div>
            <div class="rq-stat-note">All registered accounts</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-teal">
            <div class="rq-stat-head"><span class="rq-stat-label">Requesters</span><span class="rq-stat-icon"><i class="bi bi-person-heart"></i></span></div>
            <div class="rq-stat-value"><?= (int)$total_requesters ?></div>
            <div class="rq-stat-note">People asking for relief</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-violet">
            <div class="rq-stat-head"><span class="rq-stat-label">Volunteers</span><span class="rq-stat-icon"><i class="bi bi-person-badge"></i></span></div>
            <div class="rq-stat-value"><?= (int)$total_volunteers ?></div>
            <div class="rq-stat-note">Available to deliver</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-green">
            <div class="rq-stat-head"><span class="rq-stat-label">Resource items</span><span class="rq-stat-icon"><i class="bi bi-box-seam"></i></span></div>
            <div class="rq-stat-value"><?= $total_resources ?></div>
            <div class="rq-stat-note">Types held in stock</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-blue">
            <div class="rq-stat-head"><span class="rq-stat-label">Relief requests</span><span class="rq-stat-icon"><i class="bi bi-clipboard-data"></i></span></div>
            <div class="rq-stat-value"><?= (int)$total_requests ?></div>
            <div class="rq-stat-note">Submitted so far</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-amber">
            <div class="rq-stat-head"><span class="rq-stat-label">Pending</span><span class="rq-stat-icon"><i class="bi bi-hourglass-split"></i></span></div>
            <div class="rq-stat-value"><?= (int)$pending_requests ?></div>
            <div class="rq-stat-note">Need a decision</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-green">
            <div class="rq-stat-head"><span class="rq-stat-label">Approved</span><span class="rq-stat-icon"><i class="bi bi-check-circle"></i></span></div>
            <div class="rq-stat-value"><?= (int)$approved_requests ?></div>
            <div class="rq-stat-note">Ready for assignment</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rq-stat tone-red">
            <div class="rq-stat-head"><span class="rq-stat-label">Rejected</span><span class="rq-stat-icon"><i class="bi bi-x-circle"></i></span></div>
            <div class="rq-stat-value"><?= (int)$rejected_requests ?></div>
            <div class="rq-stat-note">Closed without action</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="rq-card h-100">
            <div class="rq-card-head">
                <div><h3>Request status</h3><p>How every request is being handled</p></div>
            </div>
            <div class="rq-card-body">
                <?php if ((int)$total_requests > 0): ?>
                    <div style="max-width: 250px; margin: 0 auto 8px;"><canvas id="statusChart"></canvas></div>
                <?php endif; ?>
                <div class="legend-row"><span><i class="bi bi-circle-fill" style="color:#f2b233"></i>Pending</span><strong><?= (int)$pending_requests ?></strong></div>
                <div class="legend-row"><span><i class="bi bi-circle-fill" style="color:#15803d"></i>Approved</span><strong><?= (int)$approved_requests ?></strong></div>
                <div class="legend-row"><span><i class="bi bi-circle-fill" style="color:#dc2626"></i>Rejected</span><strong><?= (int)$rejected_requests ?></strong></div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="rq-card h-100">
            <div class="rq-card-head">
                <div><h3>Requests by category</h3><p>Where the demand is coming from</p></div>
            </div>
            <div class="rq-card-body">
                <?php if (count($category_counts) > 0): ?>
                    <div style="position:relative; height: 290px;"><canvas id="categoryChart"></canvas></div>
                <?php else: ?>
                    <div class="rq-empty"><i class="bi bi-bar-chart"></i><h4>No data yet</h4><p>Charts appear once requests are submitted.</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="rq-card mb-4">
    <div class="rq-card-head">
        <div><h3>Needs attention first</h3><p>Pending requests with the highest priority score</p></div>
        <a href="requests.php?status=pending" class="btn btn-sm btn-soft">View all pending</a>
    </div>
    <div class="rq-card-flush">
        <?php if (count($urgent_requests) > 0): ?>
            <div class="rq-table-wrap">
                <table class="table rq-table">
                    <thead><tr><th>Request</th><th>Requester</th><th>Category</th><th>People</th><th>Urgency</th><th>Priority</th><th>Location</th></tr></thead>
                    <tbody>
                    <?php foreach ($urgent_requests as $req): ?>
                        <tr class="<?= rq_urgency_row($req['urgency_level']) ?>">
                            <td class="cell-id">#<?= (int)$req['id'] ?></td>
                            <td><?= rq_e($req['requester_name']) ?></td>
                            <td><span class="chip chip-cat"><?= rq_e($req['category']) ?></span></td>
                            <td class="tnum"><?= (int)$req['people_affected'] ?></td>
                            <td><?= rq_urgency_pill($req['urgency_level']) ?></td>
                            <td><span class="score"><?= (int)$req['priority_score'] ?></span></td>
                            <td><?= rq_e($req['location']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="rq-empty"><i class="bi bi-check2-all"></i><h4>All caught up</h4><p>There are no pending requests waiting for review.</p></div>
        <?php endif; ?>
    </div>
</div>

<h2 class="rq-section-title">Quick actions</h2>
<div class="row g-3">
    <div class="col-md-6 col-xl-4">
        <a href="requests.php" class="rq-tile tone-blue"><span class="ic"><i class="bi bi-clipboard2-pulse"></i></span>
            <span><div class="tt">Manage relief requests</div><div class="ds">Review and process requests</div></span><i class="bi bi-arrow-right go"></i></a>
    </div>
    <div class="col-md-6 col-xl-4">
        <a href="resources.php" class="rq-tile tone-teal"><span class="ic"><i class="bi bi-box-seam"></i></span>
            <span><div class="tt">Manage resources</div><div class="ds">Keep supplies up to date</div></span><i class="bi bi-arrow-right go"></i></a>
    </div>
    <div class="col-md-6 col-xl-4">
        <a href="assignments.php" class="rq-tile tone-violet"><span class="ic"><i class="bi bi-truck"></i></span>
            <span><div class="tt">Manage assignments</div><div class="ds">Coordinate relief delivery</div></span><i class="bi bi-arrow-right go"></i></a>
    </div>
    <div class="col-md-6 col-xl-4">
        <a href="reports.php" class="rq-tile tone-green"><span class="ic"><i class="bi bi-bar-chart-line"></i></span>
            <span><div class="tt">View reports</div><div class="ds">Download platform reports</div></span><i class="bi bi-arrow-right go"></i></a>
    </div>
    <div class="col-md-6 col-xl-4">
        <a href="activity_logs.php" class="rq-tile tone-amber"><span class="ic"><i class="bi bi-clock-history"></i></span>
            <span><div class="tt">Activity logs</div><div class="ds">See who did what and when</div></span><i class="bi bi-arrow-right go"></i></a>
    </div>
    <div class="col-md-6 col-xl-4">
        <a href="../notifications/index.php" class="rq-tile tone-red"><span class="ic"><i class="bi bi-bell"></i></span>
            <span><div class="tt">My notifications</div><div class="ds"><?= (int)$unread_notifications ?> unread</div></span><i class="bi bi-arrow-right go"></i></a>
    </div>
</div>

<?php ob_start(); ?>
<script>
Chart.defaults.font.family = "'Plus Jakarta Sans', 'Segoe UI', sans-serif";
Chart.defaults.color = '#6b7a90';

var statusEl = document.getElementById('statusChart');
if (statusEl) {
    new Chart(statusEl, {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'Approved', 'Rejected'],
            datasets: [{
                data: [<?= (int)$pending_requests ?>, <?= (int)$approved_requests ?>, <?= (int)$rejected_requests ?>],
                backgroundColor: ['#f2b233', '#15803d', '#dc2626'],
                borderColor: '#ffffff',
                borderWidth: 3,
                hoverOffset: 6
            }]
        },
        options: { cutout: '68%', plugins: { legend: { display: false } } }
    });
}

var categoryEl = document.getElementById('categoryChart');
if (categoryEl) {
    new Chart(categoryEl, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($category_counts, 'category'), JSON_HEX_TAG | JSON_HEX_AMP) ?>,
            datasets: [{
                label: 'Requests',
                data: <?= json_encode(array_map('intval', array_column($category_counts, 'total'))) ?>,
                backgroundColor: ['#0d9488', '#2563eb', '#6d4ae0', '#d97706'],
                borderRadius: 8,
                maxBarThickness: 56
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#edf1f7' } },
                x: { grid: { display: false } }
            }
        }
    });
}
</script>
<?php rq_page_end(ob_get_clean()); ?>
