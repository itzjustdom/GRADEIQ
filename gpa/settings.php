<?php
require_once 'config.php';
requireLogin();

$db     = getDB();
$userId = $_SESSION['user_id'];

// ── LOAD CURRENT USER ──
$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

$success = '';
$error   = '';

// ── HANDLE: grading system ──
if (isset($_POST['save_system'])) {
    // D-04: which scales are allowed depends on SHOW_US_SCALE in bootstrap.php
    $allowed = SHOW_US_SCALE ? ['us_4', 'hu_5'] : ['hu_5'];
    $system  = in_array($_POST['grading_system'] ?? '', $allowed) ? $_POST['grading_system'] : 'hu_5';
    $db->prepare('UPDATE users SET grading_system = ? WHERE id = ?')
       ->execute([$system, $userId]);
    $user['grading_system'] = $system;
    $success = 'Grading system updated.';
}

// ── HANDLE: account info ──
if (isset($_POST['save_account'])) {
    $newUsername = trim($_POST['username'] ?? '');
    $newEmail    = trim($_POST['email']    ?? '');

    if (!$newUsername || !$newEmail) {
        $error = 'Username and email cannot be empty.';
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // check if username/email taken by someone else
        $stmt = $db->prepare('SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?');
        $stmt->execute([$newUsername, $newEmail, $userId]);
        if ($stmt->fetch()) {
            $error = 'That username or email is already taken.';
        } else {
            $db->prepare('UPDATE users SET username = ?, email = ? WHERE id = ?')
               ->execute([$newUsername, $newEmail, $userId]);
            $_SESSION['username'] = $newUsername;
            $user['username'] = $newUsername;
            $user['email']    = $newEmail;
            $success = 'Account details updated.';
        }
    }
}

// ── HANDLE: password change ──
if (isset($_POST['save_password'])) {
    $current = trim($_POST['current_password'] ?? '');
    $new     = trim($_POST['new_password']     ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    if (!$current || !$new || !$confirm) {
        $error = 'Please fill in all password fields.';
    } elseif (!password_verify($current, $user['password'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $db->prepare('UPDATE users SET password = ? WHERE id = ?')
           ->execute([$hash, $userId]);
        $success = 'Password changed successfully.';
    }
}

// ── HANDLE: default credits ──
if (isset($_POST['save_credits'])) {
    $credits = max(1, min(10, (int)($_POST['default_credits'] ?? 3)));
    $db->prepare('UPDATE users SET default_credits = ? WHERE id = ?')
       ->execute([$credits, $userId]);
    $user['default_credits'] = $credits;
    $success = 'Default credits updated.';
}

// ── AFTER ANY SAVE: keep the message, then redirect (Post/Redirect/Get) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['flash_success'] = $success;
    $_SESSION['flash_error']   = $error;
    header('Location: settings.php');
    exit;
}

// ── SHOW THE MESSAGE FROM THE LAST SAVE, ONCE ──
$success = $_SESSION['flash_success'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!doctype html>
<!--
  SETTINGS (settings.html → settings.php)
  ───────────────────────────────────────
  Structure
    .wallpaper, .shell > nav.sidebar + .main > header.toolbar   css/09-app-layout.css
      main.page
        .page-h           "Settings"
        .states           DESIGN ONLY: #st-default · #st-saved · #st-error
          .settings       one <section> per form:              css/11-settings.css
            Appearance (browser-only, enhance.js §9) · Grading Scale ·
            Account · Password · New Courses · Log Out
    nav.tabbar            phones only
  Form fields and buttons: css/06-forms.css, css/04-buttons.css.
-->
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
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
  <title>Settings — GradeIQ</title>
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

<!-- DESIGN ONLY: remove in settings.php -->
<div class="preview" role="region" aria-label="Design preview">
  <div class="in">
    <strong>Design file.</strong>
    <span>Not connected. [BRACKETS] come from the server.</span>
    <a href="#st-default">Default</a>
    <a href="#st-saved">After saving</a>
    <a href="#st-error">Password error</a>
  </div>
</div>

<div class="shell">
  <nav class="sidebar liquid is-thick" aria-label="GradeIQ">
    <div class="sb-brand"><a class="wordmark" href="dash.html">Grade<span>IQ</span></a></div>
    <div class="sb-group">
      <a class="sb-link" href="dash.html"><i class="fa-solid fa-chart-simple" aria-hidden="true"></i>Dashboard</a>
      <a class="sb-link" href="settings.html" aria-current="page"><i class="fa-solid fa-gear" aria-hidden="true"></i>Settings</a>
      <a class="sb-link" href="guide.html"><i class="fa-solid fa-circle-question" aria-hidden="true"></i>Help</a>
    </div>
    <div class="sb-group">
      <h2 class="sb-h">Semesters</h2>
      <ul>
        <li><a class="sb-link" href="dash.html?sem=[SEM_ID]">2025/26 autumn <span class="sb-meta">Totals</span></a></li>
        <li><a class="sb-link" href="dash.html?sem=[SEM_ID]">2025/26 spring <span class="sb-meta">Totals</span></a></li>
        <li><a class="sb-link" href="dash.html?sem=[SEM_ID]">2026/27 autumn <span class="sb-meta">Now</span></a></li>
      </ul>
    </div>
    <div class="sb-who"><i class="fa-solid fa-circle-user" aria-hidden="true"></i><span>[USERNAME]</span><a href="index.html">Log Out</a></div>
  </nav>

  <div class="main">
    <header class="toolbar">
      <button type="button" class="icon-btn sb-toggle liquid" data-sidebar-toggle hidden aria-expanded="true" aria-label="Hide Sidebar">
        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2.5" y="3.5" width="15" height="13" rx="2.5"/><path d="M7.5 3.5v13"/></svg>
      </button>
      <a class="wordmark" href="dash.html">Grade<span>IQ</span></a>
    </header>

    <main id="main" tabindex="-1" class="page">
      <div class="page-h"><h1>Settings</h1></div>

      <div class="states">

      <!-- ═══════ STATE: default ═══════ -->
      <div class="state is-default" id="st-default">
        <div class="settings">

          <!-- Appearance: works in the browser only (enhance.js §9) and is
               saved on this device. NOT a form, nothing is sent to the
               server, so settings.php needs no change for it. Hidden until
               the script shows it, because without JavaScript it can't work. -->
          <section aria-labelledby="d-look-h" data-theme-setting hidden>
            <div class="section-h"><h2 id="d-look-h">Appearance</h2></div>
            <div class="card card-pad">
              <fieldset class="theme-pick" aria-describedby="d-look-hint">
                <legend class="sr-only">Appearance</legend>
                <div class="seg">
                  <input type="radio" name="theme" id="d-theme-system" value="system"><label for="d-theme-system"><i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>System</label>
                  <input type="radio" name="theme" id="d-theme-light" value="light"><label for="d-theme-light"><i class="fa-solid fa-sun" aria-hidden="true"></i>Light</label>
                  <input type="radio" name="theme" id="d-theme-dark" value="dark"><label for="d-theme-dark"><i class="fa-solid fa-moon" aria-hidden="true"></i>Dark</label>
                </div>
                <p class="hint" id="d-look-hint">System matches your device. Saved on this device.</p>
              </fieldset>
            </div>
          </section>

          <section aria-labelledby="d-scale-h">
            <div class="section-h"><h2 id="d-scale-h">Grading Scale</h2></div>
            <form method="POST" class="card card-pad">
              <fieldset>
                <legend class="sr-only">Grading scale</legend>
                <label class="radio-row" for="d-hu_5">
                  <input type="radio" name="grading_system" id="d-hu_5" value="hu_5" checked>
                  <span><b>Hungarian 1–5</b><span class="hint"><span lang="hu">jeles</span> 5 · <span lang="hu">jó</span> 4 · <span lang="hu">közepes</span> 3 · <span lang="hu">elégséges</span> 2 · <span lang="hu">elégtelen</span> 1</span></span>
                </label>
              </fieldset>
              <div class="actions"><button type="submit" name="save_system" class="btn btn-gray btn-sm">Save</button></div>
            </form>
            <p class="footnote">GradeIQ 1.0 uses the Hungarian scale only.</p>
          </section>

          <section aria-labelledby="d-acc-h">
            <div class="section-h"><h2 id="d-acc-h">Account</h2></div>
            <form method="POST" class="card card-pad form-stack">
              <div class="field"><label for="d-username">Username</label><input class="input" type="text" id="d-username" name="username" value="[USERNAME]" required autocomplete="username" autocapitalize="none" spellcheck="false"></div>
              <div class="field"><label for="d-email">Email</label><input class="input" type="email" id="d-email" name="email" value="[EMAIL]" required autocomplete="email"></div>
              <dl><div class="info"><dt>Member since</dt><dd>[MEMBER_SINCE]</dd></div></dl>
              <div class="actions"><button type="submit" name="save_account" class="btn btn-primary btn-sm">Save Changes</button></div>
            </form>
          </section>

          <section aria-labelledby="d-pw-h">
            <div class="section-h"><h2 id="d-pw-h">Password</h2></div>
            <form method="POST" class="card card-pad form-stack">
              <div class="field"><label for="d-current_password">Current password</label><input class="input" type="password" id="d-current_password" name="current_password" required autocomplete="current-password"></div>
              <div class="form-row">
                <div class="field"><label for="d-new_password">New password</label><input class="input" type="password" id="d-new_password" name="new_password" required minlength="8" autocomplete="new-password" aria-describedby="d-new-h"><p class="hint" id="d-new-h">At least 8 characters.</p></div>
                <div class="field"><label for="d-confirm_password">Repeat new password</label><input class="input" type="password" id="d-confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password"></div>
              </div>
              <div class="actions"><button type="submit" name="save_password" class="btn btn-primary btn-sm">Change Password</button></div>
            </form>
          </section>

          <section id="credits" aria-labelledby="d-cr-h">
            <div class="section-h"><h2 id="d-cr-h">New Courses</h2></div>
            <form method="POST" class="card card-pad form-stack">
              <div class="field"><label for="d-default_credits">Credits filled in for a new course</label><input class="input input-num" type="number" id="d-default_credits" name="default_credits" min="1" max="10" step="1" inputmode="numeric" value="3" required aria-describedby="d-cr-hint"><p class="hint" id="d-cr-hint">Whole number from 1 to 10. You can still change it for each course.</p></div>
              <div class="actions"><button type="submit" name="save_credits" class="btn btn-gray btn-sm">Save</button></div>
            </form>
            <p class="footnote"><span class="tag tag-optional">Optional · D-06</span> A "Total credits for your degree" field would go here, for degree progress. Not in the form contract yet.</p>
          </section>

          <section aria-labelledby="d-out-h">
            <h2 class="sr-only" id="d-out-h">Log out</h2>
            <div class="card card-pad signout">
              <span class="muted">Signed in as [USERNAME]</span>
              <a class="btn btn-gray btn-sm" href="index.html">Log Out</a>
            </div>
          </section>
        </div>
      </div>

      <!-- ═══════ STATE: after saving ═══════ -->
      <div class="state" id="st-saved">
        <div class="dnote">After <code>save_account</code>. settings.php posts to itself, so the message sits at the top. Other sections are as in Default. Other messages: "Grading scale saved." · "Password changed." · "Default credits saved."</div>
        <div class="settings">
          <div class="msg msg-success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><p><strong>Account details updated.</strong></p></div>
          <section aria-labelledby="s-acc-h">
            <div class="section-h"><h2 id="s-acc-h">Account</h2></div>
            <form method="POST" class="card card-pad form-stack">
              <div class="field"><label for="s-username">Username</label><input class="input" type="text" id="s-username" name="username" value="[USERNAME]" required autocomplete="username"></div>
              <div class="field"><label for="s-email">Email</label><input class="input" type="email" id="s-email" name="email" value="[EMAIL]" required autocomplete="email"></div>
              <div class="actions"><button type="submit" name="save_account" class="btn btn-primary btn-sm">Save Changes</button></div>
            </form>
          </section>
        </div>
      </div>

      <!-- ═══════ STATE: password error ═══════ -->
      <div class="state" id="st-error">
        <div class="dnote"><code>save_password</code> failed. Summary at the top (it takes focus), the reason next to the field. Errors and their fields: all empty → each empty field · current incorrect → Current password · under 8 characters → New password · no match → Repeat · username or email taken, or email not valid → the Account fields.</div>
        <div class="settings">
          <div class="msg msg-error" role="alert" tabindex="-1"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><p><strong>Your password wasn't changed.</strong> <a href="#e-confirm_password">The new passwords don't match.</a></p></div>
          <section aria-labelledby="e-pw-h">
            <div class="section-h"><h2 id="e-pw-h">Password</h2></div>
            <form method="POST" class="card card-pad form-stack">
              <div class="field"><label for="e-current_password">Current password</label><input class="input" type="password" id="e-current_password" name="current_password" required autocomplete="current-password"></div>
              <div class="form-row">
                <div class="field"><label for="e-new_password">New password</label><input class="input" type="password" id="e-new_password" name="new_password" required minlength="8" autocomplete="new-password" aria-describedby="e-new-h"><p class="hint" id="e-new-h">At least 8 characters.</p></div>
                <div class="field"><label for="e-confirm_password">Repeat new password</label><input class="input" type="password" id="e-confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password" aria-invalid="true" aria-describedby="e-confirm-err"><p class="field-error" id="e-confirm-err"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><span class="sr-only">Error: </span>This doesn't match the new password.</p></div>
              </div>
              <div class="actions"><button type="submit" name="save_password" class="btn btn-primary btn-sm">Change Password</button></div>
            </form>
          </section>
        </div>
      </div>

      </div>
    </main>
  </div>
</div>

<nav class="tabbar liquid is-interactive" aria-label="GradeIQ">
  <a href="dash.html"><i class="fa-solid fa-chart-simple" aria-hidden="true"></i>Dashboard</a>
  <a href="settings.html" aria-current="page"><i class="fa-solid fa-gear" aria-hidden="true"></i>Settings</a>
  <a href="guide.html"><i class="fa-solid fa-circle-question" aria-hidden="true"></i>Help</a>
</nav>
</body>
</html>
