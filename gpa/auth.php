<?php
require_once 'config.php';
requireGuest();

// ── ERROR MESSAGE from login.php / register.php (?error=…&side=register) ──
$error = $_GET['error'] ?? '';   // e.g. 'invalid', or '' if none
$side  = $_GET['side']  ?? '';   // 'register', or ''

// Only sentences from these lists are ever printed, never what's in the address.
$loginMessages = [
    'invalid' => "That username and password don't match. Check both and try again.",
    'empty'   => 'Fill in your username and password.',
];
$registerMessages = [
    'empty'  => 'Fill in every field.',
    'email'  => 'Enter an email address like name@example.com.',
    'short'  => 'Your password needs at least 8 characters.',
    'exists' => 'That username or email is already registered. Log in instead, or choose another.',
];

$loginError    = ($side !== 'register') ? ($loginMessages[$error]    ?? '') : '';
$registerError = ($side === 'register') ? ($registerMessages[$error] ?? '') : '';
?>
<!doctype html>
<!--
  LOG IN / CREATE AN ACCOUNT ( auth.php)
  ─────────────────────────────────────────────────
  Structure
    .wallpaper            soft coloured background            css/02-base.css
    header.auth-top       the logo only, links home           css/13-auth.css §1
    main.auth             fills the screen, centres the card  css/13-auth.css
      h1.sr-only          page heading for screen readers
      .bg-word            the giant "GradeIQ" (decorative)    css/13-auth.css §2
      .states             DESIGN ONLY: one block per server response
        .flip[data-flip] > .auth-grid                         css/13-auth.css §3–4 (+ enhance.js §5)
          section.auth-card.flip-face.is-front   Log In            → form action="login.php"
          section.auth-card.flip-face.is-back    Create an Account → form action="register.php"
  The yellow-grey bar at the top (.preview) and the .dnote boxes are
  design-only: delete them in PHP (css/99-preview.css).
-->
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light dark">
  <!-- Theme: picks light or dark BEFORE the page is drawn, so it never flashes
       the wrong one. Choice comes from Settings → Appearance (saved on this
       device); "System" follows the device. Kept in sync by enhance.js §9. -->
  <script>
    (function () {
      var choice = null;
      try { choice = localStorage.getItem('gradeiq-theme'); } catch (e) { /* storage blocked: use System */ }
      var dark = choice === 'dark' ||
                 (choice !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
      document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
    })();
  </script>
  <title>Log In or Create an Account — GradeIQ</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hubot+Sans:wdth,wght@100..125,700..900&family=Inter:opsz,wght@14..32,400..800&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="assets/css/main.css">
  <script src="assets/enhance.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="wallpaper" aria-hidden="true"></div>

<header class="auth-top">
  <a class="wordmark" href="index.html" aria-label="GradeIQ home">Grade<span>IQ</span></a>
</header>

<main id="main" tabindex="-1" class="auth">
  <!-- Content layer: a huge GradeIQ the glass sheet bends. Decorative; the h1 carries the name. -->
  <div class="bg-word" aria-hidden="true"><span>Grade</span><span>IQ</span></div>
  <h1 class="sr-only">Log in to GradeIQ or create an account</h1>

  <div class="states">

  <!-- ═══════ STATE: default ═══════
       The flip: .flip[data-flip] holds both forms. enhance.js turns them into
       the front and back of one card. Server: add data-start="back" when
       side=register (the script also reads ?side=register). -->
  <div class="state is-default" id="au-default">
    <div class="flip" data-flip>
      <div class="auth-grid">
        <section class="auth-card liquid is-interactive flip-face is-front" id="a-login" aria-labelledby="a-login-h">
          <h2 id="a-login-h">Log In</h2>
          <p class="card-sub">Welcome back.</p>
          <?php if ($loginError): ?>
          <div class="msg msg-error" role="alert" tabindex="-1"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><p><?= $loginError ?></p></div>
          <?php endif; ?>
          <form action="login.php" method="POST" class="form-stack">
            <div class="field"><label for="a-login-username">Username</label><input class="input" type="text" id="a-login-username" name="username" required autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="user2345"></div>
            <div class="field"><label for="a-login-password">Password</label><input class="input" type="password" id="a-login-password" name="password" required autocomplete="current-password" placeholder="Please remember"></div>
            <button type="submit" class="btn btn-primary btn-block">Log In</button>
          </form>
          <p class="auth-jump">New to GradeIQ? <a href="#a-register" data-flip-to="back">Create an Account</a></p>
        </section>

        <section class="auth-card liquid is-interactive flip-face is-back" id="a-register" aria-labelledby="a-register-h">
          <h2 id="a-register-h">Create an Account</h2>
          <p class="card-sub">Free. Takes under a minute.</p>
          <?php if ($registerError): ?>
          <div class="msg msg-error" role="alert" tabindex="-1"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><p>Your account wasn't created. <?= $registerError ?></p></div>
          <?php endif; ?>
          <form action="register.php" method="POST" class="form-stack">
            <div class="field"><label for="a-reg-username">Username</label><input class="input" type="text" id="a-reg-username" name="username" required autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="username"></div>
            <div class="field"><label for="a-reg-email">Email</label><input class="input" type="email" id="a-reg-email" name="email" required autocomplete="email" placeholder="example@gmail.com"></div>
            <div class="field"><label for="a-reg-password">Password</label><input class="input" type="password" id="a-reg-password" name="password" required minlength="8" autocomplete="new-password" aria-describedby="a-reg-pw-h" placeholder="password"><p class="hint" id="a-reg-pw-h">At least 8 characters.</p></div>
            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
          </form>
          <p class="auth-jump">Already have an account? <a href="#a-login" data-flip-to="front">Log In</a></p>
        </section>
      </div>
    </div>
  </div>

  </div>
</main>

  <script>
  window.addEventListener('pageshow', (event) => {
    if(event.persisted){
      location.reload();
    }
  });
  </script>

</body>
</html>
