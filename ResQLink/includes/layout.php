<?php
/**
 * ResQLink shared layout.
 * Every logged-in page uses rq_page_start() / rq_page_end() so that the
 * sidebar, top bar, fonts and theme are identical across all roles.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- small helpers ---------- */

function rq_e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rq_date($value)
{
    $time = $value ? strtotime((string) $value) : false;
    return $time ? date('d M Y', $time) : '—';
}

function rq_datetime($value)
{
    $time = $value ? strtotime((string) $value) : false;
    return $time ? date('d M Y, h:i A', $time) : '—';
}

function rq_unread_count($db, $userId)
{
    if (!$db) {
        return 0;
    }

    try {
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM notifications
             WHERE user_id = :user_id AND is_read = 0"
        );
        $stmt->execute([':user_id' => (int) $userId]);
        return (int) $stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/** Status pill: pending / approved / rejected / assigned / delivered */
function rq_status_pill($status)
{
    $key = strtolower((string) $status);
    $allowed = ['pending', 'approved', 'rejected', 'assigned', 'delivered'];
    $class = in_array($key, $allowed, true) ? 'pill-' . $key : '';
    return '<span class="pill ' . $class . '">' . rq_e($status) . '</span>';
}

/** Urgency pill: low / medium / high / critical */
function rq_urgency_pill($urgency)
{
    $key = strtolower((string) $urgency);
    $allowed = ['low', 'medium', 'high', 'critical'];
    $class = in_array($key, $allowed, true) ? 'pill-' . $key : '';
    return '<span class="pill ' . $class . '">' . rq_e($urgency) . '</span>';
}

/** Class that draws the coloured urgency rail on a table row */
function rq_urgency_row($urgency)
{
    $key = strtolower((string) $urgency);
    return in_array($key, ['low', 'medium', 'high', 'critical'], true) ? 'u-' . $key : '';
}

/** Alert box. $type: success | danger | info | warning */
function rq_alert($message, $type = 'info', $dismissible = true)
{
    $icons = [
        'success' => 'bi-check-circle-fill',
        'danger'  => 'bi-exclamation-triangle-fill',
        'info'    => 'bi-info-circle-fill',
        'warning' => 'bi-exclamation-circle-fill',
    ];
    $icon = $icons[$type] ?? $icons['info'];

    $html  = '<div class="alert alert-' . rq_e($type) . ($dismissible ? ' alert-dismissible fade show' : '') . ' d-flex align-items-center gap-2" role="alert">';
    $html .= '<i class="bi ' . $icon . '"></i><div>' . rq_e($message) . '</div>';
    if ($dismissible) {
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
    }
    $html .= '</div>';

    return $html;
}

/* ---------- navigation per role ---------- */

function rq_nav($role)
{
    $account = [
        ['key' => 'notifications', 'href' => '../notifications/index.php',  'icon' => 'bi-bell',        'label' => 'Notifications', 'badge' => true],
        ['key' => 'profile',       'href' => '../profile/edit_profile.php',  'icon' => 'bi-person-circle', 'label' => 'My Profile'],
        ['key' => 'password',      'href' => '../profile/change_password.php', 'icon' => 'bi-shield-lock', 'label' => 'Change Password'],
    ];

    if ($role === 'admin') {
        return [
            'Operations' => [
                ['key' => 'dashboard',   'href' => '../admin/dashboard.php',   'icon' => 'bi-grid-1x2-fill',   'label' => 'Dashboard'],
                ['key' => 'requests',    'href' => '../admin/requests.php',    'icon' => 'bi-clipboard2-pulse', 'label' => 'Relief Requests'],
                ['key' => 'resources',   'href' => '../admin/resources.php',   'icon' => 'bi-box-seam',        'label' => 'Resources'],
                ['key' => 'assignments', 'href' => '../admin/assignments.php', 'icon' => 'bi-truck',           'label' => 'Assignments'],
            ],
            'Insights' => [
                ['key' => 'reports', 'href' => '../admin/reports.php',       'icon' => 'bi-bar-chart-line', 'label' => 'Reports'],
                ['key' => 'logs',    'href' => '../admin/activity_logs.php', 'icon' => 'bi-clock-history',  'label' => 'Activity Logs'],
            ],
            'Account' => $account,
        ];
    }

    if ($role === 'volunteer') {
        return [
            'Workspace' => [
                ['key' => 'dashboard',   'href' => '../volunteer/dashboard.php',   'icon' => 'bi-grid-1x2-fill', 'label' => 'Dashboard'],
                ['key' => 'assignments', 'href' => '../volunteer/assignments.php', 'icon' => 'bi-box-seam',      'label' => 'My Assignments'],
            ],
            'Account' => $account,
        ];
    }

    return [
        'Relief' => [
            ['key' => 'dashboard',   'href' => '../requester/dashboard.php',      'icon' => 'bi-grid-1x2-fill',  'label' => 'Dashboard'],
            ['key' => 'create',      'href' => '../requester/create_request.php', 'icon' => 'bi-plus-circle',    'label' => 'Create Request'],
            ['key' => 'my_requests', 'href' => '../requester/my_requests.php',    'icon' => 'bi-clipboard-check', 'label' => 'My Requests'],
        ],
        'Account' => $account,
    ];
}

function rq_role_label($role)
{
    $labels = ['admin' => 'Administrator', 'volunteer' => 'Volunteer', 'requester' => 'Requester'];
    return $labels[$role] ?? 'Member';
}

/* ---------- page frame ---------- */

/**
 * Prints <html> up to the start of the main content area.
 *
 * Options:
 *   title     browser title (also default heading)
 *   heading   H1 shown in the top bar
 *   subtitle  line under the heading
 *   active    key of the highlighted sidebar link
 *   db        PDO connection (used for the unread notification badge)
 *   head      extra markup for <head> (e.g. a script tag)
 */
function rq_page_start(array $o = [])
{
    $role     = $_SESSION['role'] ?? 'requester';
    $name     = $_SESSION['name'] ?? 'User';
    $title    = $o['title'] ?? 'ResQLink';
    $heading  = $o['heading'] ?? $title;
    $subtitle = $o['subtitle'] ?? '';
    $active   = $o['active'] ?? '';
    $unread   = rq_unread_count($o['db'] ?? null, $_SESSION['user_id'] ?? 0);
    $initial  = strtoupper(substr(trim($name) !== '' ? trim($name) : 'U', 0, 1));
    $homeHref = '../' . $role . '/dashboard.php';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= rq_e($title) ?> | ResQLink</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/resqlink.css">
    <?= $o['head'] ?? '' ?>
</head>
<body>
<div class="rq-shell">

    <aside class="rq-sidebar" id="rqSidebar" aria-label="Main navigation">
        <a class="rq-brand" href="<?= rq_e($homeHref) ?>">
            <div class="rq-brand-name">ResQ<span>Link</span></div>
            <div class="rq-brand-tag">CONNECT • SUPPORT • REBUILD</div>
        </a>

        <?php foreach (rq_nav($role) as $groupTitle => $links): ?>
            <nav class="rq-nav-group">
                <div class="rq-nav-title"><?= rq_e($groupTitle) ?></div>
                <?php foreach ($links as $link): ?>
                    <a class="rq-link <?= $active === $link['key'] ? 'active' : '' ?>" href="<?= rq_e($link['href']) ?>">
                        <i class="bi <?= rq_e($link['icon']) ?>"></i>
                        <?= rq_e($link['label']) ?>
                        <?php if (!empty($link['badge']) && $unread > 0): ?>
                            <span class="rq-count"><?= $unread ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endforeach; ?>

        <div class="rq-sidebar-foot">
            <a class="rq-link logout" href="../auth/logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
            <div class="rq-usercard mt-2">
                <div class="rq-avatar"><?= rq_e($initial) ?></div>
                <div>
                    <div class="nm"><?= rq_e($name) ?></div>
                    <div class="rl"><?= rq_e(rq_role_label($role)) ?></div>
                </div>
            </div>
        </div>
    </aside>
    <div class="rq-backdrop" id="rqBackdrop"></div>

    <main class="rq-main">
        <header class="rq-topbar">
            <button class="rq-menu-btn" id="rqMenuBtn" type="button" aria-label="Open menu" aria-controls="rqSidebar">
                <i class="bi bi-list"></i>
            </button>
            <div class="rq-heading">
                <h1><?= rq_e($heading) ?></h1>
                <?php if ($subtitle !== ''): ?>
                    <p><?= rq_e($subtitle) ?></p>
                <?php endif; ?>
            </div>
            <div class="rq-role-chip">
                <span class="dot"><?= rq_e($initial) ?></span>
                <span><?= rq_e($name) ?> <small>· <?= rq_e(rq_role_label($role)) ?></small></span>
            </div>
        </header>

        <div class="rq-content">
<?php
}

/** Closes the layout opened by rq_page_start(). $scripts is raw markup placed before </body>. */
function rq_page_end($scripts = '')
{
    ?>
        </div>

        <footer class="rq-footer">
            <b>ResQLink</b> &copy; <?= date('Y') ?> &nbsp;|&nbsp; Disaster Response and Resource Coordination System
        </footer>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var sidebar = document.getElementById('rqSidebar');
    var backdrop = document.getElementById('rqBackdrop');
    var btn = document.getElementById('rqMenuBtn');
    if (!sidebar || !btn) { return; }
    function toggle(open) {
        sidebar.classList.toggle('open', open);
        backdrop.classList.toggle('open', open);
    }
    btn.addEventListener('click', function () { toggle(!sidebar.classList.contains('open')); });
    backdrop.addEventListener('click', function () { toggle(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { toggle(false); } });
})();
</script>
<?= $scripts ?>
</body>
</html>
<?php
}
