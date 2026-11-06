<?php
require_once '../config/db.php';
$pageTitle = 'Register';
$errors = [];
$student_id = $name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id'] ?? '');
    $name       = trim($_POST['name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';

    if ($student_id === '' || strlen($student_id) > 20)  $errors[] = 'Enter your Student ID (up to 20 characters).';
    if ($name === '' || strlen($name) > 100)             $errors[] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))      $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 6)                           $errors[] = 'Use a password with at least 6 characters.';
    if ($password !== $confirm)                          $errors[] = 'The two passwords do not match.';

    if (!$errors) {
        try {
            // New accounts are ALWAYS students. Admin accounts are created in the database only.
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (student_id, name, email, password) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $student_id, $name, $email, $hash);
            $stmt->execute();
            header('Location: login.php?registered=1');
            exit;
        } catch (mysqli_sql_exception $ex) {
            $errors[] = ($ex->getCode() == 1062)
                ? 'This Student ID or email is already registered. Try logging in.'
                : 'Could not create the account. Please try again.';
        }
    }
}
include '../includes/auth_header.php';
?>
<div class="auth-card">
  <div class="auth-logo">
    <img src="<?= BASE_URL ?>/assets/img/studycircle-logo.png" alt="NSBM StudyCircle"
         onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
    <div class="logo-fb fallback"><i class="bi bi-mortarboard-fill"></i><div class="t">NSBM<span>StudyCircle</span></div></div>
  </div>
  <div class="auth-form">
    <h1>Create Your Account</h1>
    <p class="sub">Join NSBM StudyCircle and be part of the community.</p>
    <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2" role="alert"><?= e($err) ?></div><?php endforeach; ?>
    <form method="POST" class="needs-validation" novalidate>
      <div class="mb-3">
        <label class="form-label" for="name">Full Name</label>
        <div class="input-group"><span class="input-group-text"><i class="bi bi-person"></i></span>
          <input class="form-control" id="name" name="name" value="<?= e($name) ?>" maxlength="100" placeholder="Enter your full name" required></div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="student_id">Student ID</label>
        <div class="input-group"><span class="input-group-text"><i class="bi bi-person-badge"></i></span>
          <input class="form-control" id="student_id" name="student_id" value="<?= e($student_id) ?>" maxlength="20" placeholder="Enter your Student ID" required></div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <div class="input-group"><span class="input-group-text"><i class="bi bi-envelope"></i></span>
          <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="Enter your email" required></div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span>
          <input class="form-control" type="password" id="password" name="password" minlength="6" placeholder="Create a password" required>
          <button class="input-group-text toggle-pass" type="button" aria-label="Show password"><i class="bi bi-eye"></i></button></div>
      </div>
      <div class="mb-4">
        <label class="form-label" for="confirm_password">Confirm Password</label>
        <div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span>
          <input class="form-control" type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
          <button class="input-group-text toggle-pass" type="button" aria-label="Show password"><i class="bi bi-eye"></i></button></div>
      </div>
      <button class="btn btn-primary w-100" type="submit">Register</button>
    </form>
    <p class="text-center mt-3 mb-0 small">Already have an account? <a href="login.php">Login here</a></p>
  </div>
</div>
<?php include '../includes/auth_footer.php'; ?>
