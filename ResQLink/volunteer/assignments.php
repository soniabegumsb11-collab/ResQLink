<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/layout.php';

if ($_SESSION['role'] !== 'volunteer') {
    header("Location: ../index.php");
    exit;
}
$database = new Database();
$db = $database->getConnection();

$volunteer_id = $_SESSION['user_id'];

$message = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            throw new Exception("Invalid request. Please try again.");
        }

        $assignment_id = (int)($_POST['assignment_id'] ?? 0);

        if ($assignment_id <= 0) {
            throw new Exception("Invalid assignment.");
        }

        $db->beginTransaction();

        $sql = "SELECT
                    a.id,
                    a.assigned_by,
                    u.name AS volunteer_name
                FROM assignments a
                INNER JOIN users u
                    ON a.volunteer_id = u.id
                WHERE a.id = :assignment_id
                AND a.volunteer_id = :volunteer_id
                AND a.status = 'assigned'
                FOR UPDATE";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            ':assignment_id' => $assignment_id,
            ':volunteer_id' => $volunteer_id
        ]);

        $assignment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$assignment) {
            throw new Exception(
                "Assignment could not be updated. Please check its status."
            );
        }

        $sql = "UPDATE assignments
                SET status = 'delivered',
                    delivered_at = CURRENT_TIMESTAMP
                WHERE id = :assignment_id
                AND volunteer_id = :volunteer_id
                AND status = 'assigned'";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            ':assignment_id' => $assignment_id,
            ':volunteer_id' => $volunteer_id
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception("Delivery update failed.");
        }

        $notificationTitle = "Relief Delivery Completed";

        $notificationMessage =
            "Volunteer " . $assignment['volunteer_name'] .
            " has completed delivery for Assignment #" .
            $assignment_id . ".";

        $sql = "INSERT INTO notifications
                    (user_id, title, message)
                VALUES
                    (:user_id, :title, :message)";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            ':user_id' => $assignment['assigned_by'],
            ':title' => $notificationTitle,
            ':message' => $notificationMessage
        ]);

        $logAction = "COMPLETE_DELIVERY";
        $entityType = "assignment";

        $logDetails =
            "Volunteer " . $assignment['volunteer_name'] .
            " completed delivery for Assignment #" .
            $assignment_id . ".";

        $sql = "INSERT INTO activity_logs
                    (user_id, action, entity_type, entity_id, details)
                VALUES
                    (:user_id, :action, :entity_type, :entity_id, :details)";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            ':user_id' => $volunteer_id,
            ':action' => $logAction,
            ':entity_type' => $entityType,
            ':entity_id' => $assignment_id,
            ':details' => $logDetails
        ]);

        $db->commit();

        $_SESSION['delivery_message'] =
            "Delivery completed successfully! Admin has been notified.";

        header("Location: assignments.php");
        exit;

    } catch (Exception $e) {

        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $message = "Unable to update the delivery status. Please try again."; error_log("Delivery update error: " . $e->getMessage());
    }
}

if (isset($_SESSION['delivery_message'])) {
    $message = $_SESSION['delivery_message'];
    unset($_SESSION['delivery_message']);
}

$sql = "SELECT
            a.id AS assignment_id,
            a.quantity_assigned,
            a.status AS assignment_status,
            a.assigned_at,
            a.delivered_at,
            a.notes,
            rr.category,
            rr.description,
            rr.people_affected,
            rr.urgency_level,
            rr.priority_score,
            rr.location,
            r.name AS resource_name
        FROM assignments a
        INNER JOIN relief_requests rr
            ON a.relief_request_id = rr.id
        LEFT JOIN resources r
            ON a.resource_id = r.id
        WHERE a.volunteer_id = :volunteer_id
        ORDER BY a.assigned_at DESC";

$stmt = $db->prepare($sql);

$stmt->execute([
    ':volunteer_id' => $volunteer_id
]);

$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<?php
$open_count = 0;
foreach ($assignments as $a_row) {
    if ($a_row['assignment_status'] === 'assigned') {
        $open_count++;
    }
}

rq_page_start([
    'title'    => 'My Assignments',
    'heading'  => 'My Assignments',
    'subtitle' => $open_count > 0
        ? $open_count . ' deliver' . ($open_count === 1 ? 'y' : 'ies') . ' waiting for you.'
        : 'Every assigned delivery is listed here.',
    'active'   => 'assignments',
    'db'       => $db,
]);
?>

<?php if ($message !== ""): ?>
    <?= rq_alert($message, 'info') ?>
<?php endif; ?>

<?php if (count($assignments) > 0): ?>
    <div class="row g-3">
        <?php foreach ($assignments as $assignment): ?>
            <?php $delivered = $assignment['assignment_status'] === 'delivered'; ?>
            <div class="col-xl-6">
                <article class="assign-card <?= rq_urgency_row($assignment['urgency_level']) ?>">
                    <header class="assign-head">
                        <div>
                            <div class="assign-id">Assignment #<?= rq_e($assignment['assignment_id']) ?></div>
                            <span class="chip chip-cat"><?= rq_e($assignment['category']) ?></span>
                        </div>
                        <?= rq_status_pill($assignment['assignment_status']) ?>
                    </header>

                    <p class="assign-desc"><?= rq_e($assignment['description']) ?></p>

                    <dl class="assign-facts">
                        <div><dt>Location</dt><dd><?= rq_e($assignment['location']) ?></dd></div>
                        <div><dt>People affected</dt><dd class="tnum"><?= rq_e($assignment['people_affected']) ?></dd></div>
                        <div><dt>Urgency</dt><dd><?= rq_urgency_pill($assignment['urgency_level']) ?></dd></div>
                        <div><dt>Priority score</dt><dd><span class="score"><?= rq_e($assignment['priority_score']) ?></span></dd></div>
                        <div><dt>Resource</dt><dd><?= rq_e($assignment['resource_name'] ?? 'Not specified') ?></dd></div>
                        <div><dt>Quantity</dt><dd class="tnum"><?= rq_e($assignment['quantity_assigned']) ?></dd></div>
                        <div><dt>Assigned</dt><dd><?= rq_e(rq_datetime($assignment['assigned_at'])) ?></dd></div>
                        <div><dt>Delivered</dt><dd><?= $assignment['delivered_at'] ? rq_e(rq_datetime($assignment['delivered_at'])) : 'Not delivered yet' ?></dd></div>
                    </dl>

                    <?php if (!empty($assignment['notes'])): ?>
                        <div class="assign-note"><i class="bi bi-chat-left-text me-2"></i><?= rq_e($assignment['notes']) ?></div>
                    <?php endif; ?>

                    <footer class="assign-foot">
                        <?php if (!$delivered): ?>
                            <form method="POST" action="assignments.php" onsubmit="return confirm('Have you completed this delivery?');">
                                <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="assignment_id" value="<?= rq_e($assignment['assignment_id']) ?>">
                                <button type="submit" class="btn btn-teal"><i class="bi bi-check2-circle me-2"></i>Mark as delivered</button>
                            </form>
                        <?php else: ?>
                            <span class="text-success fw-bold"><i class="bi bi-patch-check-fill me-1"></i>Delivery completed</span>
                        <?php endif; ?>
                    </footer>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="rq-card">
        <div class="rq-empty"><i class="bi bi-inbox"></i><h4>No assignments yet</h4><p>You do not have any assigned relief tasks yet. New ones will show up here.</p>
            <a href="dashboard.php" class="btn btn-soft btn-sm">Back to dashboard</a></div>
    </div>
<?php endif; ?>

<?php rq_page_end(); ?>
