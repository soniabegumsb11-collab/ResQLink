<?php

require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/request_form.php';

if ($_SESSION['role'] !== 'requester') {
    header("Location: ../index.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$database = new Database();
$db = $database->getConnection();

$errors = [];
$success = "";

$category = "";
$description = "";
$people_affected = "";
$urgency_level = "";
$location = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!is_string($csrf_token) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $errors[] = "Invalid form submission. Please try again.";
    }

    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $people_affected = trim($_POST['people_affected'] ?? '');
    $urgency_level = $_POST['urgency_level'] ?? '';
    $location = trim($_POST['location'] ?? '');

    if ($category === '' || $description === '' || $location === '') {
        $errors[] = "Please fill in all required fields.";
    }

    if (
        filter_var($people_affected, FILTER_VALIDATE_INT) === false ||
        (int)$people_affected < 1
    ) {
        $errors[] = "At least one affected person is required.";
    }

    if (!in_array($category, ['Food', 'Water', 'Medicine', 'Shelter'], true)) {
        $errors[] = "Invalid relief category.";
    }

    if (!in_array($urgency_level, ['low', 'medium', 'high', 'critical'], true)) {
        $errors[] = "Invalid urgency level.";
    }

    if (empty($errors)) {

        $urgency_scores = [
            'low' => 1,
            'medium' => 2,
            'high' => 3,
            'critical' => 4
        ];

        $priority_score = (int)$people_affected * $urgency_scores[$urgency_level];

        $sql = "INSERT INTO relief_requests
                (requester_id, category, description, people_affected,
                 urgency_level, location, priority_score)
                VALUES
                (:requester_id, :category, :description, :people_affected,
                 :urgency_level, :location, :priority_score)";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            ':requester_id' => $_SESSION['user_id'],
            ':category' => $category,
            ':description' => $description,
            ':people_affected' => (int)$people_affected,
            ':urgency_level' => $urgency_level,
            ':location' => $location,
            ':priority_score' => $priority_score
        ]);

        $success = "Relief request submitted successfully!";

        $category = "";
        $description = "";
        $people_affected = "";
        $urgency_level = "";
        $location = "";

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

$userName = htmlspecialchars(
    $_SESSION['name'] ?? 'Requester',
    ENT_QUOTES,
    'UTF-8'
);
?>
<?php
rq_page_start([
    'title'    => 'Create Relief Request',
    'heading'  => 'Create Relief Request',
    'subtitle' => 'Share your emergency needs so the response team can act.',
    'active'   => 'create',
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
                <?php if ($success): ?>
                    <?= rq_alert($success, 'success') ?>
                <?php endif; ?>

                <div class="form-head">
                    <div class="ic"><i class="bi bi-clipboard2-plus"></i></div>
                    <div>
                        <h2>Relief request information</h2>
                        <p>Provide accurate details so support can reach you.</p>
                    </div>
                </div>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">

                    <?php rq_request_fields([
                        'category'        => $category,
                        'description'     => $description,
                        'people_affected' => $people_affected,
                        'urgency_level'   => $urgency_level,
                        'location'        => $location,
                    ]); ?>

                    <button type="submit" class="btn btn-primary btn-block-lg">
                        <i class="bi bi-send-fill me-2"></i>Submit relief request
                    </button>
                </form>
            </div>
        </section>
        <div class="text-center mt-3">
            <a href="dashboard.php" class="text-decoration-none fw-semibold"><i class="bi bi-arrow-left me-1"></i>Back to dashboard</a>
        </div>
    </div>
    <div class="col-lg-4">
        <?php rq_priority_panel(); ?>
    </div>
</div>

<?php rq_page_end(rq_priority_script()); ?>
