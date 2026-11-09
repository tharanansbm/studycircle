/* StudyCircle shared scripts. Keep togglePw and toggleSide: other pages call them. */
function togglePw(btn){var i=btn.parentElement.querySelector('input');i.type=i.type==='password'?'text':'password';}
function toggleSide(){document.getElementById('side').classList.toggle('open');}

document.addEventListener('DOMContentLoaded', function () {
  // 1. Success messages fade out after 5 seconds.
  document.querySelectorAll('.ok').forEach(function (el) {
    setTimeout(function () { el.style.transition = 'opacity .5s'; el.style.opacity = '0'; setTimeout(function () { el.remove(); }, 500); }, 5000);
  });

  // 2. Stop double submits: disable the submit button after the form is sent.
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;                 // e.g. the user clicked Cancel in a confirm box
      var b = f.querySelector('button:not([type=button]), input[type=submit]');
      if (b) setTimeout(function () { b.disabled = true; }, 0);
    });
  });
  window.addEventListener('pageshow', function () {   // coming back with the Back button
    document.querySelectorAll('form button:disabled').forEach(function (b) { b.disabled = false; });
  });

  // 3. Warn before uploading a file bigger than 10 MB (the server checks this too).
  document.querySelectorAll('input[type=file]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var f = inp.files && inp.files[0];
      if (f && f.size > 10 * 1024 * 1024) { alert('This file is bigger than 10 MB. Please choose a smaller file.'); inp.value = ''; }
    });
  });

  // 4. On phones, tapping outside the sidebar closes it.
  document.addEventListener('click', function (e) {
    var s = document.getElementById('side');
    if (s && s.classList.contains('open') && !s.contains(e.target) && !e.target.closest('.menu-btn')) s.classList.remove('open');
  });
});
