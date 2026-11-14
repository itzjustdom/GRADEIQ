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
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="settingstyle.css">
  <title>Settings — GradeIQ</title>
</head>
<body>

  <div class="bg-base"></div>
  <div class="bg-blobs"></div>
  <div class="bg-stars"></div>

  <!-- NAV -->
  <nav>
    <a href="index.html" class="logo">Grade<span>IQ</span> <i class="fa-solid fa-user-graduate"></i></a>
    <ul class="nav-links">
      <li><a href="dash.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a></li>
      <li><a href="guide.html">Guide</a></li>
      <li><a href="about.html">About</a></li>
    </ul>
    <div class="nav-user">
      <span><i class="fa-solid fa-user"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
      <a href="logout.php" class="btn-logout">Log Out</a>
    </div>
  </nav>

  <div class="settings-wrapper">

    <span class="page-tag">Manage your account</span>
    <h1 class="page-title">Settings <span><i class="fa-solid fa-gear"></i></span></h1>
    <p class="page-sub">Update your grading system, account details, and password.</p>

    <!-- Alert -->
    <?php if ($success): ?>
      <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- ── GRADING SYSTEM ── -->
    <div class="settings-card">
      <div class="card-top">
        <div class="icon-box"><i class="fa-solid fa-sliders"></i></div>
        <div class="card-heading">Grading System</div>
      </div>
      <div class="rule"></div>
      <form method="POST">
        <div class="system-options">
          <?php if (SHOW_US_SCALE): /* D-04 switch in bootstrap.php */ ?>
          <div class="system-option">
            <input type="radio" name="grading_system" id="us_4" value="us_4"
              <?= ($user['grading_system'] ?? 'us_4') === 'us_4' ? 'checked' : '' ?>>
            <label for="us_4">
              US Scale — 4.0
              <span>A = 4.0 · B = 3.0 · C = 2.0</span>
            </label>
          </div>
          <?php endif; ?>
          <div class="system-option">
            <input type="radio" name="grading_system" id="hu_5" value="hu_5"
              <?= (!SHOW_US_SCALE || ($user['grading_system'] ?? 'us_4') === 'hu_5') ? 'checked' : '' ?>>
            <label for="hu_5">
              Hungarian Scale — 5.0
              <span>Jeles=5 · Jó=4 · Közepes=3</span>
            </label>
          </div>
        </div>
        <?php if (!SHOW_US_SCALE && ($user['grading_system'] ?? 'us_4') !== 'hu_5'): ?>
        <p class="form-hint">Your account still uses the old US scale. Press Save to switch to the Hungarian scale.</p>
        <?php else: ?>
        <p class="form-hint">This affects how your grades are converted to GPA points on your dashboard.</p>
        <?php endif; ?>
        <button type="submit" name="save_system" class="btn-save">
          <i class="fa-solid fa-check"></i> Save
        </button>
      </form>
    </div>

    <!-- ── ACCOUNT INFO ── -->
    <div class="settings-card">
      <div class="card-top">
        <div class="icon-box"><i class="fa-solid fa-user"></i></div>
        <div class="card-heading">Account Details</div>
      </div>
      <div class="rule"></div>
      <form method="POST">
        <div class="form-group">
          <label>Username</label>
          <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>
        <div class="info-row" style="margin-top:16px;">
          <span class="info-label">Member Since</span>
          <span class="info-value"><?= date('F j, Y', strtotime($user['created_at'])) ?></span>
        </div>
        <button type="submit" name="save_account" class="btn-save">
          <i class="fa-solid fa-check"></i> Save Changes
        </button>
      </form>
    </div>

    <!-- ── PASSWORD ── -->
    <div class="settings-card">
      <div class="card-top">
        <div class="icon-box"><i class="fa-solid fa-lock"></i></div>
        <div class="card-heading">Change Password</div>
      </div>
      <div class="rule"></div>
      <form method="POST">
        <div class="form-group">
          <label>Current Password</label>
          <input type="password" name="current_password" placeholder="Enter current password">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" placeholder="Min. 8 characters">
          </div>
          <div class="form-group">
            <label>Confirm New</label>
            <input type="password" name="confirm_password" placeholder="Repeat new password">
          </div>
        </div>
        <button type="submit" name="save_password" class="btn-save">
          <i class="fa-solid fa-check"></i> Change Password
        </button>
      </form>
    </div>

    <!-- ── DEFAULT CREDITS ── -->
    <div class="settings-card">
      <div class="card-top">
        <div class="icon-box"><i class="fa-solid fa-graduation-cap"></i></div>
        <div class="card-heading">Default Credits</div>
      </div>
      <div class="rule"></div>
      <form method="POST">
        <div class="form-group">
          <label>Default credit value when adding a subject</label>
          <input type="number" name="default_credits" min="1" max="10"
            value="<?= htmlspecialchars($user['default_credits'] ?? 3) ?>"
            placeholder="3">
          <p class="form-hint">You can still change credits per subject individually. This just pre-fills the field.</p>
        </div>
        <button type="submit" name="save_credits" class="btn-save">
          <i class="fa-solid fa-check"></i> Save
        </button>
      </form>
    </div>

  </div><!-- end settings-wrapper -->

  <footer>
    <a href="index.html" class="footer-logo">Grade<span>IQ</span> <i class="fa-solid fa-user-graduate"></i></a>
    <span class="footer-copy">© 2025 GradeIQ. All rights reserved.</span>
  </footer>

</body>
</html>