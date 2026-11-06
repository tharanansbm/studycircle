<?php
require_once '../config/db.php';
$pageTitle = 'Login';
$error = '';
$student_id = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($student_id === '' || $password === '') {
        $error = 'Enter your Student ID and password.';
    } else {
        $stmt = $conn->prepare('SELECT id, name, password, role, status FROM users WHERE student_id = ?');
        $stmt->bind_param('s', $student_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                $error = 'This account is blocked. Contact an administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name']    = $user['name'];
                $_SESSION['role']    = $user['role'];
                header('Location: ' . ($user['role'] === 'admin' ? '../admin/dashboard.php' : '../student/dashboard.php'));
                exit;
            }
        } else {
            $error = 'Wrong Student ID or password.';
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
    <h1>Login to NSBM StudyCircle</h1>
    <p class="sub">Welcome back! Please login to your account.</p>
    <?php if (isset($_GET['registered'])): ?><div class="alert alert-success py-2">Account created. You can log in now.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger py-2" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" class="needs-validation" novalidate>
      <div class="mb-3">
        <label class="form-label" for="student_id">Student ID</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
          <input class="form-control" id="student_id" name="student_id" value="<?= e($student_id) ?>" maxlength="20" placeholder="Enter your Student ID" required autofocus>
        </div>
      </div>
      <div class="mb-4">
        <label class="form-label" for="password">Password</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-lock"></i></span>
          <input class="form-control" type="password" id="password" name="password" placeholder="Enter your password" required>
          <button class="input-group-text toggle-pass" type="button" aria-label="Show password"><i class="bi bi-eye"></i></button>
        </div>
      </div>
      <button class="btn btn-primary w-100" type="submit">Login</button>
    </form>
    <p class="text-center mt-3 mb-0 small">Don't have an account? <a href="register.php">Register here</a></p>
  </div>
</div>
<?php include '../includes/auth_footer.php'; ?>
