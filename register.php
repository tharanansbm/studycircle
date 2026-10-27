<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>NSBM Student Registration | StudyCircle</title>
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

    <section class="register-layout">
      <div class="register-intro">
        <span class="eyebrow">JOIN THE COMMUNITY</span>
        <h1>Your journey<br><span>starts here.</span></h1>
        <p>Create your student account and become part of a community built for learning, collaboration and new opportunities.</p>
        <div class="mini-stat"><span class="stat-dot"></span><span>LEARN TOGETHER. BUILD THE FUTURE.</span></div>
        <div class="intro-art" aria-hidden="true"><div class="art-circle">✦</div><div class="art-ring"></div><div class="art-ring ring-two"></div></div>
      </div>

      <div class="form-card register-card">
        <div class="form-icon">✧</div>
        <p class="form-kicker">START YOUR STUDENT JOURNEY</p>
        <h2>STUDENT REGISTRATION FORM</h2>
        <p class="form-description">Fill in your details to create an account.</p>

        <form action="#" method="post" onsubmit="event.preventDefault(); alert('Interface only — account creation and database connection will be added later.');">
          <div class="field-grid">
            <div class="field-group">
              <label for="student_id">Student ID <span>*</span></label>
              <div class="input-wrap"><span class="input-icon">♙</span><input id="student_id" name="student_id" type="text" placeholder="Enter student ID" required></div>
            </div>
            <div class="field-group">
              <label for="full_name">Full Name <span>*</span></label>
              <div class="input-wrap"><span class="input-icon">♧</span><input id="full_name" name="full_name" type="text" placeholder="Your full name" required></div>
            </div>
            <div class="field-group">
              <label for="dob">Date of Birth <span>*</span></label>
              <div class="input-wrap"><span class="input-icon">▦</span><input id="dob" name="dob" type="date" required></div>
            </div>
            <div class="field-group">
              <label for="programme">Degree Programme</label>
              <div class="input-wrap"><span class="input-icon">⌂</span><select id="programme" name="programme"><option value="">Select programme</option><option>Computer Science</option><option>Software Engineering</option><option>Information Systems</option><option>Business Management</option><option>Other</option></select></div>
            </div>
            <div class="field-group">
              <label for="email">Student Email <span>*</span></label>
              <div class="input-wrap"><span class="input-icon">✉</span><input id="email" name="email" type="email" placeholder="name@example.com" required></div>
            </div>
            <div class="field-group">
              <label for="whatsapp">WhatsApp Number <span>*</span></label>
              <div class="input-wrap"><span class="input-icon">◉</span><input id="whatsapp" name="whatsapp" type="tel" placeholder="+94 7X XXX XXXX" required></div>
            </div>
            <div class="field-group full-width">
              <label for="password">Create Password <span>*</span></label>
              <div class="input-wrap"><span class="input-icon">▣</span><input id="password" name="password" type="password" placeholder="At least 8 characters" minlength="8" required><button class="show-password" type="button" onclick="togglePassword('password', this)">Show</button></div>
            </div>
            <div class="field-group full-width">
              <label for="confirm_password">Confirm Password <span>*</span></label>
              <div class="input-wrap"><span class="input-icon">▣</span><input id="confirm_password" name="confirm_password" type="password" placeholder="Re-enter your password" minlength="8" required></div>
            </div>
          </div>
          <label class="terms"><input type="checkbox" required> I confirm that the information above is correct.</label>
          <button class="primary-button create-button" type="submit">CREATE ACCOUNT <span>→</span></button>
        </form>
        <p class="login-link">Already have an account? <a href="login.php">Login</a></p>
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
    document.querySelector('form').addEventListener('submit', function(event) {
      const password = document.getElementById('password').value;
      const confirmPassword = document.getElementById('confirm_password').value;
      if (password !== confirmPassword) {
        event.preventDefault();
        alert('Passwords do not match. Please check again.');
      }
    });
  </script>
</body>
</html>