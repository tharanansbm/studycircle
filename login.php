
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>NSBM Student Login | StudyCircle</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="background-orb orb-one"></div>
  <div class="background-orb orb-two"></div>
  <main class="page-shell">
    <header class="brand">
      <div class="brand-mark">N</div>
      <div>
        <div class="brand-name">NSBM <span>STUDENT PORTAL</span></div>
        <div class="brand-subtitle">STUDYCIRCLE · LEARN • GROW • LEAD</div>
      </div>
    </header>

    <section class="auth-layout">
      <div class="welcome-panel">
        <span class="eyebrow">YOUR FUTURE STARTS HERE</span>
        <h1>Welcome<br><span>back, student.</span></h1>
        <p>Sign in to continue your learning journey and stay connected with your student community.</p>
        <div class="feature-row">
          <div class="feature-icon">✦</div>
          <div><strong>One student community</strong><small>Learn, connect and grow together.</small></div>
        </div>
        <div class="decorative-line"></div>
        <div class="campus-caption">STUDYCIRCLE <span>/</span> STUDENT ACCESS</div>
      </div>

      <div class="form-card">
        <div class="form-icon">⌁</div>
        <p class="form-kicker">GOOD TO SEE YOU AGAIN</p>
        <h2>STUDENT LOGIN</h2>
        <p class="form-description">Enter your details to access your account.</p>

        <form action="#" method="post" onsubmit="event.preventDefault(); alert('Interface only — database/login validation will be added later.');">
          <label for="student_id">Student ID</label>
          <div class="input-wrap"><span class="input-icon">♙</span><input id="student_id" name="student_id" type="text" placeholder="Enter your student ID" required></div>

          <label for="password">Password</label>
          <div class="input-wrap"><span class="input-icon">▣</span><input id="password" name="password" type="password" placeholder="Enter your password" required><button class="show-password" type="button" aria-label="Show password" onclick="togglePassword('password', this)">Show</button></div>

          <div class="form-options"><label class="remember"><input type="checkbox"> Remember me</label><a href="#" onclick="alert('Password reset will be added later.'); return false;">Forgot password?</a></div>
          <button class="primary-button" type="submit">LOGIN <span>→</span></button>
        </form>

        <div class="divider"><span>NEW TO STUDYCIRCLE?</span></div>
        <a class="secondary-button" href="register.php">CREATE STUDENT ACCOUNT <span>↗</span></a>
        <p class="bottom-note">A brighter future begins with one step.</p>
      </div>
    </section>
    <footer>© 2026 StudyCircle <span>•</span> Student Portal UI Preview</footer>
  </main>
  <script>
    function togglePassword(id, button) {
      const field = document.getElementById(id);
      const isPassword = field.type === 'password';
      field.type = isPassword ? 'text' : 'password';
      button.textContent = isPassword ? 'Hide' : 'Show';
    }
  </script>
</body>
</html>