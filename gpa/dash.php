<?php
require_once 'config.php';
requireLogin();

$db     = getDB();
$userId = $_SESSION['user_id'];
$name   = $_SESSION['username'];

// ── LOAD USER PREFERENCES ──
$stmt = $db->prepare('SELECT grading_system, default_credits FROM users WHERE id = ?');
$stmt->execute([$userId]);
$userPrefs      = $stmt->fetch();
$gradingSystem  = $userPrefs['grading_system']  ?? 'us_4';
$defaultCredits = $userPrefs['default_credits'] ?? 3;
$maxGPA         = $gradingSystem === 'hu_5' ? 5.0 : 4.0;
$unit           = $gradingSystem === 'hu_5' ? '/5' : '%';

// ── HANDLE ACTIONS ──

// Add semester
if (isset($_POST['add_semester'])) {
    $semName = trim($_POST['sem_name'] ?? 'New Semester');
    $stmt = $db->prepare('INSERT INTO semesters (user_id, name) VALUES (?, ?)');
    $stmt->execute([$userId, $semName]);
    $newsemId = $db->lastInsertId();
    header('Location: dash.php?sem=' . $newsemId);
    exit;
}

// Delete semester
if (isset($_POST['delete_semester'])) {
    $sid = (int)$_POST['semester_id'];
    $db->prepare('DELETE FROM semesters WHERE id = ? AND user_id = ?')->execute([$sid, $userId]);
    header('Location: dash.php');
    exit;
}

// Add subject
if (isset($_POST['add_subject'])) {
    $semId   = (int)$_POST['semester_id'];
    $subName = trim($_POST['sub_name'] ?? '');
    $credits = max(1, (int)($_POST['credits'] ?? $defaultCredits));
    $pct     = $gradingSystem === 'hu_5'
               ? min(5, max(1, (float)($_POST['grade_pct'] ?? 1)))
               : min(100, max(0, (float)($_POST['grade_pct'] ?? 0)));
    $points  = percentToPoints($pct, $gradingSystem);
    $letter  = percentToLetter($pct, $gradingSystem);
    $stmt = $db -> prepare('SELECT id FROM semesters WHERE id = ? AND user_id = ?');
    $stmt -> execute([$semId, $userId]);
    $ownSemester = $stmt -> fetch();
    if ($subName && $ownSemester) {
        $stmt = $db->prepare('INSERT INTO subjects (user_id,semester_id,name,credits,grade_pct,letter_grade,grade_points) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([$userId, $semId, $subName, $credits, $pct, $letter, $points]);
    }
    if($ownSemester){
    header('Location: dash.php?sem='.$semId);
    exit;
    }
    else {
    header('Location: dash.php');
    exit;
    }
}

// Delete subject
if (isset($_POST['delete_subject'])) {
    $semId = (int)$_POST['semester_id'];
    $subId = (int)$_POST['subject_id'];
    $db->prepare('DELETE FROM subjects WHERE id = ? AND user_id = ?')->execute([$subId, $userId]);
    header('Location: dash.php?sem=' . $semId);
    exit;
}

// Edit subject
if (isset($_POST['edit_subject'])) {
    $semId = (int)$_POST['semester_id'];
    $subId   = (int)$_POST['subject_id'];
    $subName = trim($_POST['sub_name'] ?? '');
    $credits = max(1, (int)($_POST['credits'] ?? $defaultCredits));
    $pct     = $gradingSystem === 'hu_5'
               ? min(5, max(1, (float)($_POST['grade_pct'] ?? 1)))
               : min(100, max(0, (float)($_POST['grade_pct'] ?? 0)));
    $points  = percentToPoints($pct, $gradingSystem);
    $letter  = percentToLetter($pct, $gradingSystem);
    $stmt = $db->prepare('UPDATE subjects SET name=?,credits=?,grade_pct=?,letter_grade=?,grade_points=? WHERE id=? AND user_id=?');
    $stmt->execute([$subName, $credits, $pct, $letter, $points, $subId, $userId]);
    header('Location: dash.php?sem=' . $semId);
    exit;
}

// Set target GPA
if (isset($_POST['set_target'])) {
   $semId = (int)($_POST['semester_id'] ?? 0);
   $target = round((float)($_POST['target_gpa'] ?? 0), 2);
   $minGoal = $gradingSystem === 'hu_5' ? 1.0 : 0.0;
   $stmt = $db->prepare('SELECT id FROM semesters WHERE id = ? AND user_id = ?');
   $stmt->execute([$semId, $userId]);
   $ownSemester = (bool)$stmt->fetch();

   if($ownSemester && $target >= $minGoal && $target <= $maxGPA) {
    $stmt = $db->prepare(
      'INSERT INTO target_gpa (user_id, semester_id, target) VALUES (?, ?, ?)
      ON DUPLICATE KEY UPDATE target = VALUES(target)'
    );
    $stmt->execute ([$userId, $semId, $target]);
   }

    header('Location: dash.php' . ($semId ? '?sem=' . $semId : ''));
    exit;
}

// ── LOAD DATA ──
$semesters = $db->prepare('SELECT * FROM semesters WHERE user_id = ? ORDER BY created_at ASC');
$semesters->execute([$userId]);
$semesters = $semesters->fetchAll();

$activeSemId = (int)($_GET['sem'] ?? ($_POST['semester_id'] ?? ($semesters[0]['id'] ?? 0)));
if (!$activeSemId && !empty($semesters)) $activeSemId = $semesters[0]['id'];

// Active semester name — clean lookup
$semIndex      = array_search($activeSemId, array_column($semesters, 'id'));
$activeSemName = ($semIndex !== false && isset($semesters[$semIndex]))
                 ? $semesters[$semIndex]['name'] : '';

$subjects = [];
if ($activeSemId) {
    $stmt = $db->prepare('SELECT * FROM subjects WHERE user_id = ? AND semester_id = ? ORDER BY created_at ASC');
    $stmt->execute([$userId, $activeSemId]);
    $subjects = $stmt->fetchAll();
}

$currentGPA   = calcGPA($subjects, $gradingSystem);
$targetGPA    = null;
if ($activeSemId) {
  $stmt = $db->prepare('SELECT target FROM target_gpa WHERE semester_id = ? AND user_id = ?');
  $stmt->execute([$activeSemId, $userId]);
  $row = $stmt->fetch();
  if ($row) $targetGPA = (float)$row['target'];
}
$hasGoal = $targetGPA !== null;
$totalCredits = array_sum(array_column($subjects, 'credits'));

// Edit mode
$editSubject = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare('SELECT * FROM subjects WHERE id = ? AND user_id = ?');
    $stmt->execute([(int)$_GET['edit'], $userId]);
    $editSubject = $stmt->fetch();
}

// ── HELPERS (new design, 2026-11-15) ──
$isHu = $gradingSystem === 'hu_5';

// Escape text for HTML (course and semester names, username)
function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// Hungarian word for a 1–5 grade
function huWord(int $g): string {
    return [5 => 'jeles', 4 => 'jó', 3 => 'közepes', 2 => 'elégséges', 1 => 'elégtelen'][$g] ?? '';
}

// A failed course: 1 (elégtelen) on the Hungarian scale, F on the old US scale
function isFailed(array $s, bool $isHu): bool {
    return $isHu ? (int)$s['grade_points'] <= 1 : trim($s['letter_grade']) === 'F';
}

// The grade field: 5–1 buttons (Hungarian) or a % box (old US accounts).
// No "Not Yet" yet: an empty grade would be saved as a fail (PLAN step 2 + 4).
function gradeField(string $prefix, bool $isHu, $current = null): string {
    if (!$isHu) {
        $val = $current === null ? '' : h($current);
        return '<div class="field"><label for="' . $prefix . '-grade">Grade %</label>'
             . '<input class="input input-num" type="number" id="' . $prefix . '-grade" name="grade_pct" min="0" max="100" step="0.1" inputmode="decimal" value="' . $val . '" required></div>';
    }
    $out = '<fieldset class="field"><legend class="field-label">Grade</legend><div class="seg">';
    foreach ([5, 4, 3, 2, 1] as $g) {
        $id      = $prefix . '-g' . $g;
        $word    = huWord($g);
        $title   = $g === 1 ? $word . ': failed' : $word;
        $spoken  = $g === 1 ? $word . ', failed' : $word;
        $req     = $g === 5 ? ' required' : '';
        $checked = ($current !== null && (int)$current === $g) ? ' checked' : '';
        $out .= '<input type="radio" name="grade_pct" id="' . $id . '" value="' . $g . '"' . $req . $checked . '>'
              . '<label for="' . $id . '" title="' . $title . '">' . $g . '<span class="sr-only"> ' . $spoken . '</span></label>';
    }
    return $out . '</div></fieldset>';
}

// Edit mode only counts when the course belongs to the semester on screen
if ($editSubject && (int)$editSubject['semester_id'] !== (int)$activeSemId) {
    $editSubject = null;
}

$goalMet  = $hasGoal && !empty($subjects) && $currentGPA >= $targetGPA;
$rulerNow = number_format($currentGPA, 2, '.', '');
$rulerGoal = $hasGoal ? number_format($targetGPA, 2, '.', '') : '';
?>
<!doctype html>
<!--
  DASHBOARD (dash.php), migrated from the design's dash.php on 2026-11-15.
  Shows only what the backend supports today (PLAN_1.0: step 7 ahead of 2–6).
  Not here yet, added by later steps: "Not Yet" grades, totals semesters,
  overall average, possible range, what you need, messages after saving.
  Structure
    nav.sidebar     logo, Dashboard/Settings/Help, Semesters list, Log Out   css/09-app-layout.css
    .main > main.page
      .page-h       semester name, Semesters pull-down (phones), "…" menu    css/09-app-layout.css §6
      .card         this semester's average, credits, goal + 1–5 ruler       css/10-dashboard.css §1–3
      section       Courses: .list > .row ×n + .add-row (or the edit row)     css/10-dashboard.css §4–5
      section       Goal: .goal-grid                                          css/10-dashboard.css §8
    nav.tabbar      phones only: Dashboard · Settings · Help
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
  <title>Dashboard — GradeIQ</title>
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

  <!-- Sidebar: tablet and desktop -->
  <nav class="sidebar liquid is-thick" aria-label="GradeIQ">
    <div class="sb-brand"><a class="wordmark" href="dash.php">Grade<span>IQ</span></a></div>

    <div class="sb-group">
      <a class="sb-link" href="dash.php" aria-current="page"><i class="fa-solid fa-chart-simple" aria-hidden="true"></i>Dashboard</a>
      <a class="sb-link" href="settings.php"><i class="fa-solid fa-gear" aria-hidden="true"></i>Settings</a>
      <a class="sb-link" href="guide.html"><i class="fa-solid fa-circle-question" aria-hidden="true"></i>Help</a>
    </div>

    <div class="sb-group">
      <div class="sb-h">
        <h2 id="sb-sem-h">Semesters</h2>
        <details class="pop">
          <summary class="icon-btn" aria-label="Add Semester" title="Add Semester"><i class="fa-solid fa-plus" aria-hidden="true"></i></summary>
          <div class="liquid pop-panel is-form is-left">
            <form method="POST" class="form-stack">
              <div class="field">
                <label for="sb-sem_name">New semester</label>
                <input class="input" type="text" id="sb-sem_name" name="sem_name" required maxlength="60" placeholder="e.g. 2026/27 spring">
              </div>
              <button type="submit" name="add_semester" class="btn btn-primary btn-sm">Add Semester</button>
            </form>
          </div>
        </details>
      </div>
      <ul aria-labelledby="sb-sem-h">
        <?php foreach ($semesters as $sem): ?>
        <li><a class="sb-link" href="?sem=<?= (int)$sem['id'] ?>"<?= (int)$sem['id'] === (int)$activeSemId ? ' aria-current="page"' : '' ?>><?= h($sem['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="sb-who"><i class="fa-solid fa-circle-user" aria-hidden="true"></i><span><?= h($name) ?></span><a class="btn btn-gray btn-sm" href="logout.php">Log Out</a></div>
  </nav>

  <div class="main">
    <header class="toolbar">
      <button type="button" class="icon-btn sb-toggle liquid" data-sidebar-toggle hidden aria-expanded="true" aria-label="Hide Sidebar">
        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2.5" y="3.5" width="15" height="13" rx="2.5"/><path d="M7.5 3.5v13"/></svg>
      </button>
      <a class="wordmark" href="dash.php">Grade<span>IQ</span></a>
      <span class="toolbar-title sr-only">Dashboard</span>
    </header>

    <main id="main" tabindex="-1" class="page">

    <?php if (!$activeSemId): ?>
      <!-- No semesters at all: only "add your first semester" -->
      <div class="page-h"><h1 id="page-h">No semesters yet</h1></div>
      <section class="card card-pad" aria-labelledby="page-h">
        <form method="POST" class="goal-form">
          <div class="field is-wide">
            <label for="first-sem_name">First semester</label>
            <input class="input" type="text" id="first-sem_name" name="sem_name" required maxlength="60" placeholder="e.g. 2026/27 autumn">
          </div>
          <button type="submit" name="add_semester" class="btn btn-primary">Add Semester</button>
        </form>
      </section>
    <?php else: ?>

      <div class="page-h">
        <h1 id="page-h"><?= h($activeSemName) ?></h1>
        <div class="page-h-end">
          <!-- Phones: the semester list as a pull-down -->
          <details class="pop sem-pick">
            <summary class="btn btn-gray btn-sm">Semesters</summary>
            <div class="liquid pop-panel">
              <?php foreach ($semesters as $sem): $isOpen = (int)$sem['id'] === (int)$activeSemId; ?>
              <a class="menu-item" href="?sem=<?= (int)$sem['id'] ?>"<?= $isOpen ? ' aria-current="page"' : '' ?>><?php if ($isOpen): ?><i class="fa-solid fa-check" aria-hidden="true"></i><?php endif; ?><?= h($sem['name']) ?></a>
              <?php endforeach; ?>
              <hr class="menu-sep">
              <form method="POST" class="form-stack menu-form">
                <div class="field">
                  <label for="pick-sem_name">New semester</label>
                  <input class="input" type="text" id="pick-sem_name" name="sem_name" required maxlength="60">
                </div>
                <button type="submit" name="add_semester" class="btn btn-primary btn-sm">Add Semester</button>
              </form>
            </div>
          </details>
          <?php if (count($semesters) > 1): ?>
          <details class="pop">
            <summary class="icon-btn" aria-label="Semester actions" title="Semester actions"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></summary>
            <div class="liquid pop-panel">
              <details class="pop confirm">
                <summary class="menu-item is-destructive"><i class="fa-solid fa-trash" aria-hidden="true"></i>Delete Semester…</summary>
                <div class="confirm-box">
                  <p>Delete <strong><?= h($activeSemName) ?></strong> and its <?= count($subjects) ?> <?= count($subjects) === 1 ? 'course' : 'courses' ?>? You can't undo this.</p>
                  <form method="POST" class="confirm-actions">
                    <input type="hidden" name="semester_id" value="<?= (int)$activeSemId ?>">
                    <a class="btn btn-gray btn-sm" href="?sem=<?= (int)$activeSemId ?>" data-close>Cancel</a>
                    <button type="submit" name="delete_semester" class="btn btn-destructive btn-sm">Delete Semester</button>
                  </form>
                </div>
              </details>
            </div>
          </details>
          <?php endif; ?>
        </div>
      </div>

      <?php if (!$isHu): ?>
      <p class="notice"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>This account still uses the old US scale. GradeIQ 1.0 works with the Hungarian 1–5 scale. <a href="settings.php">Switch in Settings</a></span></p>
      <?php endif; ?>

      <?php if (!empty($subjects)): ?>
      <!-- Summary: what today's backend can work out (one semester only) -->
      <section class="card card-pad" aria-labelledby="sum-h">
        <h2 class="sr-only" id="sum-h">Where you stand</h2>
        <dl class="summary-figs">
          <div class="sfig">
            <dt>This semester's average</dt>
            <dd class="fig"><?= number_format($currentGPA, 2) ?></dd>
            <dd class="fig-note"><?= count($subjects) ?> <?= count($subjects) === 1 ? 'course' : 'courses' ?> with a grade</dd>
          </div>
          <div class="sfig">
            <dt>Credits taken</dt>
            <dd class="fig"><?= (int)$totalCredits ?></dd>
            <dd class="fig-note">This semester, including failed courses</dd>
          </div>
          <div class="sfig">
            <dt>Your goal</dt>
            <dd class="fig"><?= $hasGoal ? number_format($targetGPA, 2) : '-' ?></dd>
            <?php if ($hasGoal): ?>
            <dd><a class="goal-word <?= $goalMet ? 'is-met' : 'is-unreach' ?>" href="#goal-h"><i class="fa-solid <?= $goalMet ? 'fa-circle-check' : 'fa-minus' ?>" aria-hidden="true"></i><?= $goalMet ? 'At or above your goal' : 'Below your goal so far' ?></a></dd>
            <?php else: ?>
            <dd><a class="goal-word" href="#goal-h"><i class="fa-solid fa-bullseye" aria-hidden="true"></i>Set a goal</a></dd>
            <?php endif; ?>
          </div>
        </dl>

        <?php if ($isHu): ?>
        <!-- Ruler: only "now" and the goal; the possible range comes with PLAN step 6 -->
        <figure class="ruler" style="--now:<?= $rulerNow ?>; --lo:<?= $rulerNow ?>; --hi:<?= $rulerNow ?> <?= $hasGoal ? '; --goal:' . $rulerGoal : '' ?>">
          <figcaption class="sr-only">On the 1 to 5 scale: this semester <?= $rulerNow ?>, goal <?= $hasGoal ? $rulerGoal : 'not set' ?>.</figcaption>
          <div class="ruler-track" aria-hidden="true"><span class="ruler-line"></span><?php if ($hasGoal): ?><span class="ruler-goal"></span><?php endif; ?><span class="ruler-now"></span></div>
          <ol class="ruler-ticks" aria-hidden="true">
            <li><b>1</b><span lang="hu">elégtelen</span></li>
            <li><b>2</b><span lang="hu">elégséges</span></li>
            <li><b>3</b><span lang="hu">közepes</span></li>
            <li><b>4</b><span lang="hu">jó</span></li>
            <li><b>5</b><span lang="hu">jeles</span></li>
          </ol>
          <p class="ruler-key" aria-hidden="true"><span><i class="k-now"></i>This semester</span><?php if ($hasGoal): ?><span><i class="k-goal"></i>Goal</span><?php endif; ?></p>
        </figure>
        <!-- D-03 is still open: today's calcGPA counts a failed course as 1  UPDATED NOW CLOSED -->
        <p class="summary-foot">
          <span>Failed courses (1) are left out of this average, as the national rule requires. <a class="unconfirmed" href="guide.html#rules">Check your TVSZ</a></span>
          <span>Shown to 2 decimals. <a class="unconfirmed" href="guide.html#rules">Rounding not confirmed</a></span>
        </p>
        <?php endif; ?>
      </section>
      <?php endif; ?>

      <!-- Courses -->
      <section class="section" aria-labelledby="courses-h">
        <div class="section-h"><h2 id="courses-h">Courses</h2><p><?= empty($subjects) ? 'None yet' : count($subjects) . (count($subjects) === 1 ? ' course' : ' courses') ?></p></div>
        <div class="card list">
          <?php if (!empty($subjects)): ?>
          <ul>
            <?php foreach ($subjects as $s):
              $sid    = (int)$s['id'];
              $failed = isFailed($s, $isHu);
              $grade  = (int)$s['grade_points'];
            ?>
            <?php if ($editSubject && (int)$editSubject['id'] === $sid): ?>
            <!-- Editing this course (?edit=id): the row opens in place -->
            <li class="row is-editing" id="subject-form">
              <div class="row-name"><b>Edit <?= h($s['name']) ?></b></div>
              <form method="POST" class="row-act" aria-labelledby="courses-h">
                <input type="hidden" name="semester_id" value="<?= (int)$activeSemId ?>">
                <input type="hidden" name="subject_id" value="<?= $sid ?>">
                <div class="add-form">
                  <div class="field"><label for="edit-sub_name">Course name</label><input class="input" type="text" id="edit-sub_name" name="sub_name" required maxlength="100" value="<?= h($s['name']) ?>"></div>
                  <div class="field"><label for="edit-credits">Credits</label><input class="input input-num" type="number" id="edit-credits" name="credits" min="1" max="10" step="1" inputmode="numeric" value="<?= (int)$s['credits'] ?>" required></div>
                  <?= gradeField('edit', $isHu, $isHu ? $grade : $s['grade_pct']) ?>
                  <div class="edit-actions">
                    <a class="btn btn-gray" href="?sem=<?= (int)$activeSemId ?>">Cancel</a>
                    <button type="submit" name="edit_subject" class="btn btn-primary">Save Changes</button>
                  </div>
                </div>
              </form>
            </li>
            <?php else: ?>
            <li class="row">
              <div class="row-name"><b><?= h($s['name']) ?></b><span><?= (int)$s['credits'] ?> credits</span></div>
              <div class="row-state">
                <?php if ($failed): ?>
                <span class="status status-failed"><i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>Failed<span class="retake">Retake needed</span></span>
                <?php else: ?>
                <span class="status status-done"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Completed</span>
                <?php endif; ?>
              </div>
              <div class="row-act">
                <?php if ($isHu): ?>
                <span class="grade<?= $failed ? ' is-failed' : '' ?>"><b><?= $grade ?></b><span lang="hu"><?= huWord($grade) ?></span></span>
                <?php else: ?>
                <span class="grade<?= $failed ? ' is-failed' : '' ?>"><b><?= h(trim($s['letter_grade'])) ?></b><span><?= number_format((float)$s['grade_pct'], 1) ?>%</span></span>
                <?php endif; ?>
              </div>
              <details class="pop row-more">
                <summary class="icon-btn" aria-label="More for <?= h($s['name']) ?>"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></summary>
                <div class="liquid pop-panel">
                  <a class="menu-item" href="?sem=<?= (int)$activeSemId ?>&amp;edit=<?= $sid ?>#subject-form"><i class="fa-solid fa-pen" aria-hidden="true"></i>Edit Course</a>
                  <hr class="menu-sep">
                  <details class="pop confirm">
                    <summary class="menu-item is-destructive"><i class="fa-solid fa-trash" aria-hidden="true"></i>Delete Course…</summary>
                    <div class="confirm-box">
                      <p>Delete <strong><?= h($s['name']) ?></strong>? Its grade and credits leave your averages. You can't undo this.</p>
                      <form method="POST" class="confirm-actions">
                        <input type="hidden" name="subject_id" value="<?= $sid ?>">
                        <input type="hidden" name="semester_id" value="<?= (int)$activeSemId ?>">
                        <a class="btn btn-gray btn-sm" href="?sem=<?= (int)$activeSemId ?>" data-close>Cancel</a>
                        <button type="submit" name="delete_subject" class="btn btn-destructive btn-sm">Delete Course</button>
                      </form>
                    </div>
                  </details>
                </div>
              </details>
            </li>
            <?php endif; ?>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>

          <?php if (!$editSubject): ?>
          <div class="add-row" id="add-course">
            <form method="POST" class="add-form" aria-labelledby="add-h">
              <h3 class="sr-only" id="add-h">Add a course</h3>
              <input type="hidden" name="semester_id" value="<?= (int)$activeSemId ?>">
              <div class="field">
                <label for="add-sub_name">New course</label>
                <input class="input" type="text" id="add-sub_name" name="sub_name" required maxlength="100" autocomplete="off" placeholder="Course name">
              </div>
              <div class="field">
                <label for="add-credits">Credits</label>
                <input class="input input-num" type="number" id="add-credits" name="credits" min="1" max="10" step="1" inputmode="numeric" value="<?= (int)$defaultCredits ?>" required>
              </div>
              <?= gradeField('add', $isHu) ?>
              <button type="submit" name="add_subject" class="btn btn-primary">Add Course</button>
            </form>
          </div>
          <?php endif; ?>
        </div>
        <?php if ($isHu): ?>
        <p class="footnote"><span lang="hu">5 jeles · 4 jó · 3 közepes · 2 elégséges</span> · <span lang="hu">1 elégtelen</span> means failed: no credits, retake needed. Credits are whole numbers from 1 to 10.</p>
        <?php endif; ?>
      </section>

      <!-- Goal: saved in target_gpa, one per semester (F-11 fixed 2026-11-15) -->
      <section class="section" aria-labelledby="goal-h">
        <div class="section-h"><h2 id="goal-h">Goal</h2><p>The average you're aiming for</p></div>
        <div class="card card-pad goal-grid">
          <form method="POST" class="goal-form">
            <input type="hidden" name="semester_id" value="<?= (int)$activeSemId ?>">
            <div class="field">
              <label for="target_gpa">Goal average</label>
              <input class="input input-num" type="number" id="target_gpa" name="target_gpa" min="<?= $isHu ? '1' : '0' ?>" max="<?= $maxGPA ?>" step="0.01" inputmode="decimal" value="<?= $rulerGoal ?>" placeholder="e.g. 4.00" aria-describedby="target-hint">
            </div>
            <button type="submit" name="set_target" class="btn btn-gray">Save Goal</button>
            <p class="hint" id="target-hint">From <?= $isHu ? '1.00' : '0.00' ?> to <?= number_format($maxGPA, 2) ?>.</p>
          </form>
          <?php if (empty($subjects)): ?>
          <div class="goal-out is-none">
            <p class="goal-state"><i class="fa-solid fa-bullseye" aria-hidden="true"></i>No grades yet</p>
            <p class="muted">Add your courses with their grades to compare this semester with your goal.</p>
          </div>
          <?php elseif (!$hasGoal): ?>
          <div class="goal-out is-none">
            <p class="goal-state"><i class="fa-solid fa-bullseye" aria-hidden="true"></i>No goal yet</p>
            <p class="muted">Enter the average you're aiming for and press Save Goal.</p>
          </div>
          <?php elseif ($goalMet): ?>
          <div class="goal-out is-met">
            <p class="goal-state"><i class="fa-solid fa-check" aria-hidden="true"></i>At or above your goal</p>
            <p>This semester's average is <strong><?= number_format($currentGPA, 2) ?></strong>. Your goal is <strong><?= number_format($targetGPA, 2) ?></strong>.</p>
          </div>
          <?php else: ?>
          <div class="goal-out is-unreach">
            <p class="goal-state"><i class="fa-solid fa-minus" aria-hidden="true"></i>Below your goal so far</p>
            <p>This semester's average is <strong><?= number_format($currentGPA, 2) ?></strong>. Your goal is <strong><?= number_format($targetGPA, 2) ?></strong>.</p>
            <p class="muted">Working out the grades you still need is coming in a later update.</p>
          </div>
          <?php endif; ?>
        </div>
      </section>

    <?php endif; ?>
    </main>
  </div><!-- /main -->
</div><!-- /shell -->

<!-- Phone tab bar (the sidebar replaces it from 768 px) -->
<nav class="tabbar liquid is-interactive" aria-label="GradeIQ">
  <a href="dash.php" aria-current="page"><i class="fa-solid fa-chart-simple" aria-hidden="true"></i>Dashboard</a>
  <a href="settings.php"><i class="fa-solid fa-gear" aria-hidden="true"></i>Settings</a>
  <a href="guide.html"><i class="fa-solid fa-circle-question" aria-hidden="true"></i>Help</a>
</nav>

<script>
  // Back button may show Chrome's saved copy of this page; reload it from the server
  // so the data is current (F-34 follow-up)
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) location.reload();
  });
</script>
</body>
</html>
