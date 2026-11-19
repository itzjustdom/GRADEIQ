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
    $raw = trim($_POST['default_credits'] ?? '');
    if(!ctype_digit($raw) || (int)$raw < 1 || (int)$raw > 10){
      $error = 'Default credits is the value for a typical subject (1-10). For a larger subject, like a thesis, or a 0-credit subject, like PE, enter its credits on the subject itself.';
    } else {
  
    $credits = (int)$raw;
    $db->prepare('UPDATE users SET default_credits = ? WHERE id = ?')
       ->execute([$credits, $userId]);
    $user['default_credits'] = $credits;
    $success = 'Default credits updated.';
    }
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

// ── LOAD DATA FOR THE PAGE ──
$semesters    = userSemesters($db, $userId);
$currentSemId = currentSemesterId($semesters);
$navPage      = 'settings';
$navName      = $user['username'];
?>
<!doctype html>
<!--
  SETTINGS (settings.php), migrated from the 19 Nov design (settings.html)
  ───────────────────────────────────────
  Structure
    .wallpaper, .shell > nav.sidebar + .main > header.toolbar   css/09-app-layout.css
      (sidebar and phone tab bar: partials/sidebar.php, partials/tabbar.php)
      main.page
        .page-h           "Settings"
        .settings         one <section> per form:              css/11-settings.css
          messages after saving (flash) ·
          This Device: Appearance + Celebrations (browser-only, enhance.js §9, §11) ·
          Grading Scale (information; the save_system form only if SHOW_US_SCALE) ·
          Account · Password · New Courses · Help · Log Out
    nav.tabbar            phones only: Dashboard · Semesters · Settings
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
  <title><?= $error ? 'Error: ' : '' ?>Settings — GradeIQ</title>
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

<div class="shell">
<?php include __DIR__ . '/partials/sidebar.php'; ?>

  <div class="main">
    <header class="toolbar">
      <button type="button" class="icon-btn sb-toggle liquid" data-sidebar-toggle hidden aria-expanded="true" aria-label="Hide Sidebar">
        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2.5" y="3.5" width="15" height="13" rx="2.5"/><path d="M7.5 3.5v13"/></svg>
      </button>
      <a class="wordmark" href="dash.php">Grade<span>IQ</span></a>
    </header>

    <main id="main" tabindex="-1" class="page">
      <div class="page-h"><h1>Settings</h1></div>

      <div class="settings">
        <?php if ($success): ?>
        <div class="msg msg-success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><p><strong><?= h($success) ?></strong></p></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="msg msg-error" role="alert" tabindex="-1"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><p><?= h($error) ?></p></div>
        <?php endif; ?>

        <!-- This Device: Appearance and Celebrations work in the browser
             only (enhance.js §9 and §11) and are saved on this device.
             Not forms: nothing is sent to the server. Hidden until the
             script shows it, because without JavaScript it can't work. -->
        <section aria-labelledby="d-dev-h" data-theme-setting data-celebrate-setting hidden>
          <div class="section-h"><h2 id="d-dev-h">This Device</h2></div>
          <div class="card card-pad">
            <div class="device-row">
              <h3 id="d-look-h">Appearance</h3>
              <fieldset class="icon-seg" aria-labelledby="d-look-h" aria-describedby="d-look-hint">
                <div class="seg">
                  <input type="radio" name="theme" id="d-theme-system" value="system"><label for="d-theme-system"><i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>System</label>
                  <input type="radio" name="theme" id="d-theme-light" value="light"><label for="d-theme-light"><i class="fa-solid fa-sun" aria-hidden="true"></i>Light</label>
                  <input type="radio" name="theme" id="d-theme-dark" value="dark"><label for="d-theme-dark"><i class="fa-solid fa-moon" aria-hidden="true"></i>Dark</label>
                </div>
                <p class="hint" id="d-look-hint">System matches your device.</p>
              </fieldset>
            </div>
            <div class="device-row">
              <h3 id="d-cel-h">Celebrations</h3>
              <fieldset class="icon-seg" aria-labelledby="d-cel-h" aria-describedby="d-cel-hint">
                <div class="seg">
                  <input type="radio" name="celebrate" id="d-cel-on" value="on"><label for="d-cel-on"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>On</label>
                  <input type="radio" name="celebrate" id="d-cel-off" value="off"><label for="d-cel-off"><i class="fa-solid fa-minus" aria-hidden="true"></i>Off</label>
                </div>
                <p class="hint" id="d-cel-hint">A short animation when a semester is finished or a goal is met. The message shows either way.</p>
              </fieldset>
            </div>
          </div>
          <p class="footnote">Saved on this device only.</p>
        </section>

        <!-- Grading Scale: information in 1.0 (D-04). The save_system form
             comes back only when SHOW_US_SCALE is true in bootstrap.php. -->
        <section aria-labelledby="d-scale-h">
          <div class="section-h"><h2 id="d-scale-h">Grading Scale</h2></div>
          <?php if (SHOW_US_SCALE): ?>
          <form method="POST" class="card card-pad">
            <fieldset>
              <legend class="sr-only">Grading scale</legend>
              <label class="radio-row" for="d-hu_5">
                <input type="radio" name="grading_system" id="d-hu_5" value="hu_5"<?= $user['grading_system'] === 'hu_5' ? ' checked' : '' ?> required>
                <span><b>Hungarian 1–5</b><span class="hint"><span lang="hu">jeles</span> 5 · <span lang="hu">jó</span> 4 · <span lang="hu">közepes</span> 3 · <span lang="hu">elégséges</span> 2 · <span lang="hu">elégtelen</span> 1 (failed)</span></span>
              </label>
              <label class="radio-row" for="d-us_4">
                <input type="radio" name="grading_system" id="d-us_4" value="us_4"<?= $user['grading_system'] === 'us_4' ? ' checked' : '' ?>>
                <span><b>US 4.0</b><span class="hint">Percentages turned into letter grades</span></span>
              </label>
            </fieldset>
            <div class="actions"><button type="submit" name="save_system" class="btn btn-gray btn-sm">Save</button></div>
          </form>
          <?php else: ?>
          <div class="card card-pad scale-info">
            <b>Hungarian 1–5</b>
            <span class="hint"><span lang="hu">jeles</span> 5 · <span lang="hu">jó</span> 4 · <span lang="hu">közepes</span> 3 · <span lang="hu">elégséges</span> 2 · <span lang="hu">elégtelen</span> 1 (failed)</span>
          </div>
          <?php endif; ?>
          <p class="footnote">GradeIQ 1.0 uses the Hungarian scale only, for now. More scales may be added in future updates.</p>
        </section>

        <section aria-labelledby="d-acc-h">
          <div class="section-h"><h2 id="d-acc-h">Account</h2></div>
          <form method="POST" class="card card-pad form-stack">
            <div class="field"><label for="d-username">Username</label><input class="input" type="text" id="d-username" name="username" value="<?= h($user['username']) ?>" required autocomplete="username" autocapitalize="none" spellcheck="false"></div>
            <div class="field"><label for="d-email">Email</label><input class="input" type="email" id="d-email" name="email" value="<?= h($user['email']) ?>" required autocomplete="email"></div>
            <dl><div class="info"><dt>Member since</dt><dd><?= h(date('Y M j', strtotime($user['created_at']))) ?></dd></div></dl>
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
            <div class="field"><label for="d-default_credits">Credits filled in for a new course</label><input class="input input-num" type="number" id="d-default_credits" name="default_credits" min="1" max="10" step="1" inputmode="numeric" value="<?= (int)$user['default_credits'] ?>" required aria-describedby="d-cr-hint"><p class="hint" id="d-cr-hint">Whole number from 1 to 10. You can still change it for each course.</p></div>
            <div class="actions"><button type="submit" name="save_credits" class="btn btn-gray btn-sm">Save</button></div>
          </form>
        </section>

        <section aria-labelledby="d-help-h">
          <div class="section-h"><h2 id="d-help-h">Help</h2></div>
          <div class="card card-pad">
            <a class="link-row" href="guide.html"><span>How GradeIQ works, and its rules</span><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
          </div>
        </section>

        <section aria-labelledby="d-out-h">
          <h2 class="sr-only" id="d-out-h">Log out</h2>
          <div class="card card-pad signout">
            <span class="muted">Signed in as <?= h($user['username']) ?></span>
            <a class="btn btn-gray btn-sm" href="logout.php">Log Out</a>
          </div>
        </section>
      </div>
    </main>
  </div>
</div>

<?php include __DIR__ . '/partials/tabbar.php'; ?>

<script>
  // F-34 follow-up: a copy restored from the Back/Forward cache is reloaded,
  // so an old form can never be sent again.
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) location.reload();
  });
</script>
</body>
</html>
