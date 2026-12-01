<?php

require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/layout.php';

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$database = new Database();
$db = $database->getConnection();

$message = "";
$messageType = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            throw new Exception("Invalid request. Please try again.");
        }

        $requestId = (int)($_POST['relief_request_id'] ?? 0);
        $volunteerId = (int)($_POST['volunteer_id'] ?? 0);
        $resourceId = (int)($_POST['resource_id'] ?? 0);
        $quantity = (int)($_POST['quantity_assigned'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        if ($requestId <= 0 || $volunteerId <= 0 || $resourceId <= 0 || $quantity <= 0) {
            throw new Exception("Please provide all required information correctly.");
        }

        $db->beginTransaction();

        // Check approved relief request
        $stmt = $db->prepare(
            "SELECT id FROM relief_requests
             WHERE id = :id AND status = 'approved'
             FOR UPDATE"
        );

        $stmt->execute([':id' => $requestId]);

        if (!$stmt->fetch()) {
            throw new Exception("This relief request is not approved or no longer available.");
        }

        // Check active volunteer
        $stmt = $db->prepare(
            "SELECT id FROM users
             WHERE id = :id AND role = 'volunteer' AND status = 'active'"
        );

        $stmt->execute([':id' => $volunteerId]);

        if (!$stmt->fetch()) {
            throw new Exception("Selected volunteer is not active.");
        }

        // Check resource stock
        $stmt = $db->prepare(
            "SELECT id, name, quantity_available, unit
             FROM resources
             WHERE id = :id
             FOR UPDATE"
        );

        $stmt->execute([':id' => $resourceId]);
        $resource = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$resource) {
            throw new Exception("Selected resource was not found.");
        }

        if ($quantity > $resource['quantity_available']) {
            throw new Exception(
                "Not enough stock. Available: " .
                $resource['quantity_available'] . " " . $resource['unit']
            );
        }

        // Deduct resource quantity
        $stmt = $db->prepare(
            "UPDATE resources
             SET quantity_available = quantity_available - :quantity
             WHERE id = :id AND quantity_available >= :quantity"
        );

        $stmt->execute([
            ':quantity' => $quantity,
            ':id' => $resourceId
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception("Stock update failed. Please try again.");
        }

        // Create assignment
        $stmt = $db->prepare(
            "INSERT INTO assignments
            (relief_request_id, volunteer_id, resource_id,
             quantity_assigned, assigned_by, status, notes)
            VALUES
            (:request_id, :volunteer_id, :resource_id,
             :quantity, :admin_id, 'assigned', :notes)"
        );

        $stmt->execute([
            ':request_id' => $requestId,
            ':volunteer_id' => $volunteerId,
            ':resource_id' => $resourceId,
            ':quantity' => $quantity,
            ':admin_id' => $_SESSION['user_id'],
            ':notes' => $notes !== '' ? $notes : null
        ]);

        // Get new assignment ID
        $assignmentId = $db->lastInsertId();

        // Create notification for volunteer
        $notificationTitle = "New Relief Assignment";

        $notificationMessage =
            "You have been assigned " .
            $quantity . " " . $resource['unit'] .
            " " . $resource['name'] .
            " for Food/Relief Request #" . $requestId . ".";

        $stmt = $db->prepare(
            "INSERT INTO notifications (user_id, title, message)
             VALUES (:user_id, :title, :message)"
        );

        $stmt->execute([
            ':user_id' => $volunteerId,
            ':title' => $notificationTitle,
            ':message' => $notificationMessage
        ]);

        // Insert Activity Log
        $sql = "INSERT INTO activity_logs
                (user_id, action, entity_type, entity_id, details)
                VALUES
                (:user_id, :action, :entity_type, :entity_id, :details)";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':action' => 'ASSIGN_RESOURCE',
            ':entity_type' => 'assignment',
            ':entity_id' => $assignmentId,
            ':details' => "Admin assigned " .
                $quantity . " " . $resource['unit'] .
                " " . $resource['name'] .
                " to Volunteer ID " . $volunteerId .
                " for Relief Request #" . $requestId . "."
        ]);

        // Save assignment, stock deduction,
        // notification and activity log together
        $db->commit();

        $_SESSION['assignment_message'] =
            "Assignment, notification and activity log created successfully!";

        $_SESSION['assignment_message_type'] = "success";

        header("Location: assignments.php");
        exit;

    } catch (Exception $e) {

        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $message = "Unable to complete the assignment right now. Please try again."; error_log("Assignment error: " . $e->getMessage());
        $messageType = "error";
    }
}

// Get flash message
if (isset($_SESSION['assignment_message'])) {

    $message = $_SESSION['assignment_message'];
    $messageType = $_SESSION['assignment_message_type'] ?? 'success';

    unset(
        $_SESSION['assignment_message'],
        $_SESSION['assignment_message_type']
    );
}

// Fetch approved requests
$stmt = $db->prepare(
    "SELECT id, category, location, people_affected
     FROM relief_requests
     WHERE status = 'approved'
     ORDER BY id DESC"
);

$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch active volunteers
$stmt = $db->prepare(
    "SELECT id, name
     FROM users
     WHERE role = 'volunteer' AND status = 'active'
     ORDER BY name"
);

$stmt->execute();
$volunteers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch available resources
$stmt = $db->prepare(
    "SELECT id, name, category, quantity_available, unit
     FROM resources
     WHERE quantity_available > 0
     ORDER BY name"
);

$stmt->execute();
$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch existing assignments
$stmt = $db->prepare(
    "SELECT a.*,
            r.category,
            r.location,
            u.name AS volunteer_name,
            res.name AS resource_name,
            res.unit
     FROM assignments a
     JOIN relief_requests r ON a.relief_request_id = r.id
     JOIN users u ON a.volunteer_id = u.id
     JOIN resources res ON a.resource_id = res.id
     ORDER BY a.id DESC"
);

$stmt->execute();
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<?php
rq_page_start([
    'title'    => 'Manage Assignments',
    'heading'  => 'Assignments',
    'subtitle' => 'Match approved requests with a volunteer and available stock.',
    'active'   => 'assignments',
    'db'       => $db,
]);
?>

<?php if ($message !== ""): ?>
    <?= rq_alert($message, $messageType === 'success' ? 'success' : 'danger') ?>
<?php endif; ?>

<div class="rq-card mb-4">
    <div class="rq-card-head">
        <div><h3>Create new assignment</h3><p>Stock is deducted and the volunteer is notified automatically.</p></div>
    </div>
    <div class="rq-card-body">
        <?php if (count($requests) === 0): ?>
            <div class="alert alert-warning mb-3">There are no approved relief requests to assign right now.</div>
        <?php endif; ?>
        <form method="POST" action="assignments.php">
            <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="relief_request_id">Approved relief request</label>
                    <select name="relief_request_id" id="relief_request_id" class="form-select" required>
                        <option value="">Select request</option>
                        <?php foreach ($requests as $request): ?>
                            <option value="<?= rq_e($request['id']) ?>">
                                <?= rq_e('#' . $request['id'] . ' - ' . $request['category'] . ' - ' . $request['location'] . ' - ' . $request['people_affected'] . ' people') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="volunteer_id">Volunteer</label>
                    <select name="volunteer_id" id="volunteer_id" class="form-select" required>
                        <option value="">Select volunteer</option>
                        <?php foreach ($volunteers as $volunteer): ?>
                            <option value="<?= rq_e($volunteer['id']) ?>"><?= rq_e($volunteer['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="resource_id">Resource</label>
                    <select name="resource_id" id="resource_id" class="form-select" required>
                        <option value="">Select resource</option>
                        <?php foreach ($resources as $resource): ?>
                            <option value="<?= rq_e($resource['id']) ?>">
                                <?= rq_e($resource['name'] . ' - ' . $resource['quantity_available'] . ' ' . $resource['unit'] . ' available') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="quantity_assigned">Quantity to assign</label>
                    <input type="number" name="quantity_assigned" id="quantity_assigned" class="form-control" min="1" placeholder="e.g. 25" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="notes">Notes <span class="text-muted fw-normal">(optional)</span></label>
                    <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="Pickup point, route or handover instructions"></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-truck me-2"></i>Assign resource</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="rq-card">
    <div class="rq-card-head">
        <div><h3>All assignments</h3><p><?= count($assignments) ?> total</p></div>
    </div>
    <div class="rq-card-flush">
        <?php if (count($assignments) > 0): ?>
            <div class="rq-table-wrap">
                <table class="table rq-table">
                    <thead><tr><th>ID</th><th>Request</th><th>Volunteer</th><th>Resource</th><th>Quantity</th><th>Status</th><th>Assigned</th></tr></thead>
                    <tbody>
                    <?php foreach ($assignments as $assignment): ?>
                        <tr>
                            <td class="cell-id">#<?= rq_e($assignment['id']) ?></td>
                            <td>#<?= rq_e($assignment['relief_request_id']) ?> <span class="chip chip-cat ms-1"><?= rq_e($assignment['category']) ?></span></td>
                            <td class="fw-semibold"><?= rq_e($assignment['volunteer_name']) ?></td>
                            <td><?= rq_e($assignment['resource_name']) ?></td>
                            <td class="tnum"><?= rq_e($assignment['quantity_assigned'] . ' ' . $assignment['unit']) ?></td>
                            <td><?= rq_status_pill($assignment['status']) ?></td>
                            <td class="cell-muted"><?= rq_e(rq_datetime($assignment['assigned_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="rq-empty"><i class="bi bi-truck"></i><h4>No assignments yet</h4><p>Assignments you create above will be tracked here.</p></div>
        <?php endif; ?>
    </div>
</div>

<?php rq_page_end(); ?>
