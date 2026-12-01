<?php

require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/request_form.php';

if ($_SESSION['role'] !== 'requester') {
    header("Location: ../index.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$request_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($request_id < 1) {
    header("Location: my_requests.php");
    exit;
}

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch request belonging to the logged-in requester
$sql = "SELECT * FROM relief_requests
        WHERE id = :id AND requester_id = :requester_id";

$stmt = $db->prepare($sql);
$stmt->execute([
    ':id' => $request_id,
    ':requester_id' => $user_id
]);

$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    header("Location: my_requests.php");
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF Verification
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (
        !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)
    ) {
        $errors[] = "Invalid form submission. Please try again.";
    }

    // Submitted values
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $people_affected = trim($_POST['people_affected'] ?? '');
    $urgency_level = $_POST['urgency_level'] ?? '';
    $location = trim($_POST['location'] ?? '');

    // Preserve submitted values
    $request['category'] = $category;
    $request['description'] = $description;
    $request['people_affected'] = $people_affected;
    $request['urgency_level'] = $urgency_level;
    $request['location'] = $location;

    // Check request status
    if ($request['status'] !== 'pending') {
        $errors[] = "Only pending requests can be edited.";
    }

    // Required field validation
    if (
        $category === '' ||
        $description === '' ||
        $location === ''
    ) {
        $errors[] = "Please fill in all required fields.";
    }

    // People affected validation
    if (
        filter_var($people_affected, FILTER_VALIDATE_INT) === false ||
        (int)$people_affected < 1
    ) {
        $errors[] = "At least one affected person is required.";
    }

    // Category validation
    if (!in_array(
        $category,
        ['Food', 'Water', 'Medicine', 'Shelter'],
        true
    )) {
        $errors[] = "Invalid relief category.";
    }

    // Urgency validation
    if (!in_array(
        $urgency_level,
        ['low', 'medium', 'high', 'critical'],
        true
    )) {
        $errors[] = "Invalid urgency level.";
    }

    // Update database
    if (empty($errors)) {

        $urgency_scores = [
            'low' => 1,
            'medium' => 2,
            'high' => 3,
            'critical' => 4
        ];

        $priority_score =
            (int)$people_affected * $urgency_scores[$urgency_level];

        $sql = "UPDATE relief_requests
                SET category = :category,
                    description = :description,
                    people_affected = :people_affected,
                    urgency_level = :urgency_level,
                    location = :location,
                    priority_score = :priority_score
                WHERE id = :id
                AND requester_id = :requester_id
                AND status = 'pending'";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            ':category' => $category,
            ':description' => $description,
            ':people_affected' => (int)$people_affected,
            ':urgency_level' => $urgency_level,
            ':location' => $location,
            ':priority_score' => $priority_score,
            ':id' => $request_id,
            ':requester_id' => $user_id
        ]);

        if ($stmt->rowCount() > 0) {

            $success = "Relief request updated successfully!";

        } else {

            // Check whether the request is still pending
            $check = $db->prepare(
                "SELECT status FROM relief_requests
                 WHERE id = :id AND requester_id = :requester_id"
            );

            $check->execute([
                ':id' => $request_id,
                ':requester_id' => $user_id
            ]);

            $current_request = $check->fetch(PDO::FETCH_ASSOC);

            if (
                $current_request &&
                $current_request['status'] === 'pending'
            ) {
                $success = "No changes were needed. Your request is already up to date.";
            } else {
                $errors[] = "This request is no longer pending and cannot be edited.";
            }
        }

        // Refresh request data
        $stmt = $db->prepare(
            "SELECT * FROM relief_requests
             WHERE id = :id AND requester_id = :requester_id"
        );

        $stmt->execute([
            ':id' => $request_id,
            ':requester_id' => $user_id
        ]);

        $request = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$userName = $_SESSION['name'] ?? 'Requester';
?>
<?php
rq_page_start([
    'title'    => 'Edit Relief Request',
    'heading'  => 'Edit Relief Request',
    'subtitle' => 'Update the details so the right support can reach you.',
    'active'   => 'my_requests',
    'db'       => $db,
]);
?>

<div class="row g-3">
    <div class="col-lg-8">
        <section class="rq-card">
            <div class="rq-card-body">
                <?php foreach ($errors as $error): ?>
                    <?= rq_alert($error, 'danger') ?>
                <?php endforeach; ?>
                <?php if (!empty($success)): ?>
                    <?= rq_alert($success, 'success') ?>
                <?php endif; ?>

                <?php if ($request['status'] === 'pending'): ?>
                    <div class="form-head">
                        <div class="ic"><i class="bi bi-clipboard2-check"></i></div>
                        <div>
                            <h3>Update request information</h3>
                            <p>Request ID: <span class="chip">#<?= (int)$request_id ?></span></p>
                        </div>
                    </div>

                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">

                        <?php rq_request_fields($request); ?>

                        <button type="submit" class="btn btn-primary btn-block-lg">
                            <i class="bi bi-check2-circle me-2"></i>Save changes
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-lock-fill me-2"></i>This request is no longer pending and cannot be edited.
                    </div>
                <?php endif; ?>
            </div>
        </section>
        <div class="text-center mt-3">
            <a href="my_requests.php" class="text-decoration-none fw-semibold"><i class="bi bi-arrow-left me-1"></i>Back to my requests</a>
        </div>
    </div>
    <div class="col-lg-4">
        <?php rq_priority_panel(); ?>
    </div>
</div>

<?php rq_page_end(rq_priority_script()); ?>
