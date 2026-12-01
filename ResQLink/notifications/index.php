<?php

require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/layout.php';

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

$message = "";

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle notification actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // Validate CSRF token
        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            throw new Exception("Invalid request. Please try again.");
        }

        // Mark all notifications as read
        if (isset($_POST['mark_all_read'])) {

            $sql = "UPDATE notifications
                    SET is_read = 1
                    WHERE user_id = :user_id";

            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':user_id' => $user_id
            ]);

            $_SESSION['notification_message'] =
                "All notifications marked as read successfully!";

        }

        // Mark individual notification as read
        elseif (isset($_POST['mark_one_read'])) {

            $notification_id = (int)($_POST['notification_id'] ?? 0);

            if ($notification_id <= 0) {
                throw new Exception("Invalid notification.");
            }

            $sql = "UPDATE notifications
                    SET is_read = 1
                    WHERE id = :id
                    AND user_id = :user_id";

            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':id' => $notification_id,
                ':user_id' => $user_id
            ]);

            $_SESSION['notification_message'] =
                $stmt->rowCount() > 0
                ? "Notification marked as read successfully!"
                : "Notification not found or already read.";

        }

        header("Location: index.php");
        exit;

    } catch (Exception $e) {
        $message = "Unable to update the notification. Please try again."; error_log("Notification error: " . $e->getMessage());
    }
}

// Get flash message
if (isset($_SESSION['notification_message'])) {
    $message = $_SESSION['notification_message'];
    unset($_SESSION['notification_message']);
}

// Get user's notifications
$sql = "SELECT *
        FROM notifications
        WHERE user_id = :user_id
        ORDER BY created_at DESC";

$stmt = $db->prepare($sql);

$stmt->execute([
    ':user_id' => $user_id
]);

$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count unread notifications
$unread_count = 0;

foreach ($notifications as $notification) {
    if ($notification['is_read'] == 0) {
        $unread_count++;
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<?php
$notes_role = $_SESSION['role'] ?? 'requester';
rq_page_start([
    'title'    => 'My Notifications',
    'heading'  => 'Notifications',
    'subtitle' => $unread_count > 0
        ? 'You have ' . $unread_count . ' unread update' . ($unread_count === 1 ? '' : 's') . '.'
        : 'You are all caught up.',
    'active'   => 'notifications',
    'db'       => $db,
]);
?>

<?php if ($message !== ""): ?>
    <?= rq_alert($message, 'info') ?>
<?php endif; ?>

<div class="rq-card">
    <div class="rq-card-head">
        <div>
            <h3>Inbox</h3>
            <p><?= count($notifications) ?> total &middot; <?= (int)$unread_count ?> unread</p>
        </div>
        <?php if ($unread_count > 0): ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">
                <button type="submit" name="mark_all_read" value="1" class="btn btn-primary btn-sm">
                    <i class="bi bi-check2-all me-1"></i>Mark all as read
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (count($notifications) > 0): ?>
        <?php foreach ($notifications as $notification): ?>
            <?php $is_new = $notification['is_read'] == 0; ?>
            <div class="note-item <?= $is_new ? 'unread' : '' ?>">
                <div class="note-ic"><i class="bi <?= $is_new ? 'bi-bell-fill' : 'bi-bell' ?>"></i></div>
                <div class="flex-fill">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h4 class="note-title h6"><?= rq_e($notification['title']) ?></h4>
                        <?php if ($is_new): ?>
                            <span class="pill pill-assigned">New</span>
                        <?php endif; ?>
                    </div>
                    <p class="note-msg"><?= rq_e($notification['message']) ?></p>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <span class="note-time"><i class="bi bi-clock me-1"></i><?= rq_e(rq_datetime($notification['created_at'])) ?></span>
                        <?php if ($is_new): ?>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="notification_id" value="<?= rq_e($notification['id']) ?>">
                                <button type="submit" name="mark_one_read" value="1" class="btn btn-soft btn-sm">Mark as read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="rq-empty"><i class="bi bi-bell-slash"></i><h4>No notifications yet</h4><p>Updates about your requests and deliveries will show up here.</p></div>
    <?php endif; ?>
</div>

<?php rq_page_end(); ?>
