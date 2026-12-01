<?php
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once '../config/database.php';
require_once '../classes/Auth.php';

$database = new Database();
$db = $database->getConnection();

$auth = new Auth($db);

$errors = [];
$success = "";

$name = "";
$email = "";
$phone = "";
$address = "";
$role = "requester";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = "Your session has expired. Please refresh the page and try again.";
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $role = $_POST['role'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $errors[] = "Please fill in all required fields.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (!in_array($role, ['requester', 'volunteer'], true)) {
        $errors[] = "Invalid user role.";
    }

    if (empty($errors)) {
        try {
            $result = $auth->register(
                $name,
                $email,
                $password,
                $phone,
                $address,
                $role
            );

            if ($result) {
                $success = "Registration successful! You can now login.";

                $name = "";
                $email = "";
                $phone = "";
                $address = "";
                $role = "requester";
            }

        } catch (PDOException $e) {
            $errors[] = "This email may already be registered.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | ResQLink</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/resqlink.css">
</head>
<body>
<div class="auth-shell">

    <section class="auth-aside">
        <div class="rq-brand">
            <div class="rq-brand-name">ResQ<span>Link</span></div>
            <div class="rq-brand-tag">CONNECT • SUPPORT • REBUILD</div>
        </div>
        <div>
            <h1>Join the people who show up when it matters.</h1>
            <p>Create a free account as a requester to ask for help, or as a volunteer to deliver it.</p>
            <ul class="auth-points">
                <li><i class="bi bi-person-heart"></i>Requesters ask for food, water, medicine and shelter</li>
                <li><i class="bi bi-person-badge"></i>Volunteers receive assignments and confirm delivery</li>
                <li><i class="bi bi-shield-check"></i>Passwords are stored securely</li>
            </ul>
        </div>
        <small>ResQLink &copy; <?= date('Y') ?> &middot; Disaster Response and Resource Coordination System</small>
    </section>

    <section class="auth-main">
        <div class="auth-card wide">
            <div class="auth-mobile-brand">
                <div class="rq-brand-name">ResQ<span>Link</span></div>
                <div class="rq-brand-tag">CONNECT • SUPPORT • REBUILD</div>
            </div>

            <h2>Create your account</h2>
            <p class="sub">It takes less than a minute.</p>

            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i><div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endforeach; ?>

            <?php if ($success): ?>
                <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <div><?= htmlspecialchars($success) ?> <a href="login.php" class="fw-bold">Go to login</a></div>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-3">
                    <label class="form-label">I want to join as <span class="req">*</span></label>
                    <div class="role-pick">
                        <label class="choice choice-row">
                            <input type="radio" name="role" value="requester" <?= $role === 'requester' ? 'checked' : '' ?> required>
                            <span class="choice-box"><i class="bi bi-person-heart"></i>Requester</span>
                        </label>
                        <label class="choice choice-row">
                            <input type="radio" name="role" value="volunteer" <?= $role === 'volunteer' ? 'checked' : '' ?>>
                            <span class="choice-box"><i class="bi bi-person-badge"></i>Volunteer</span>
                        </label>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Full name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" class="form-control" value="<?= htmlspecialchars($name) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email <span class="req">*</span></label>
                        <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password">Password <span class="req">*</span></label>
                        <input type="password" id="password" name="password" class="form-control" minlength="8" autocomplete="new-password" required>
                        <div class="field-help">At least 8 characters.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="confirm_password">Confirm password <span class="req">*</span></label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" autocomplete="new-password" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" class="form-control" value="<?= htmlspecialchars($phone) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="address">Address</label>
                        <textarea id="address" name="address" class="form-control" rows="2"><?= htmlspecialchars($address) ?></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-block-lg">Create account</button>
                    </div>
                </div>
            </form>

            <p class="text-center mt-4 mb-0">
                Already have an account?
                <a href="login.php" class="fw-bold text-decoration-none">Log in</a>
            </p>
            <p class="text-center mt-3 mb-0">
                <a href="../index.php" class="text-secondary text-decoration-none small"><i class="bi bi-arrow-left me-1"></i>Back to home</a>
            </p>
        </div>
    </section>

</div>
</body>
</html>
