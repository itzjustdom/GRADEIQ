<?php
require_once 'config.php';
requireLogin();

$db     = getDB();
$userId = $_SESSION['user_id'];
$name   = $_SESSION['username'];

$stmt = $db->prepare('SELECT grading_system, default_credits FROM users WHERE id = ?');
$stmt->execute([$userId]);
$userPrefs      = $stmt->fetch();
$gradingSystem  = $userPrefs['grading_system']  ?? 'us_4';
$defaultCredits = $userPrefs['default_credits'] ?? 3;
$isHu           = $gradingSystem === 'hu_5';

// ── HANDLE ACTIONS ──
// Add, edit and delete a course: shared with dash.php
require __DIR__ . '/course_actions.php';

// Delete semester (moved here from dash.php on 2026-11-19, D-14).
// New (F-09): the server refuses to delete the student's last semester.
if (isset($_POST['delete_semester'])) {
    $sid = (int)($_POST['semester_id'] ?? 0);
    $stmt = $db->prepare('SELECT COUNT(*) FROM semesters WHERE user_id = ?');
    $stmt->execute([$userId]);
    if ((int)$stmt->fetchColumn() > 1) {
        $db->prepare('DELETE FROM semesters WHERE id = ? AND user_id = ?')->execute([$sid, $userId]);
        header('Location: semesters.php');
    } else {
        header('Location: semester.php?id=' . $sid);
    }
    exit;
}

// ── LOAD DATA ──
$semesters    = userSemesters($db, $userId);       // newest first
$currentSemId = currentSemesterId($semesters);

// The semester asked for (?id=): only one of the student's own
$semId = (int)($_GET['id'] ?? 0);
$pos   = null;
foreach ($semesters as $i => $s) {
    if ((int)$s['id'] === $semId) { $pos = $i; break; }
}
if ($pos === null) {                               // unknown, someone else's, or missing id
    header('Location: semesters.php');
    exit;
}
$sem       = $semesters[$pos];
$isCurrent = $semId === $currentSemId;
$newer     = $semesters[$pos - 1] ?? null;         // the list is newest first
$older     = $semesters[$pos + 1] ?? null;

$stmt = $db->prepare('SELECT * FROM subjects WHERE semester_id = ? AND user_id = ? ORDER BY created_at ASC, id ASC');
$stmt->execute([$semId, $userId]);
$courses = $stmt->fetchAll();

$semGPA    = calcGPA($courses, $gradingSystem);
$semEarned = creditsEarned($courses, $gradingSystem);
$semTaken  = array_sum(array_column($courses, 'credits'));
$semProg   = creditsInProgress($courses);                                    // GE-04 part 2: no grade yet
$semFailed = array_sum(array_column(array_filter($courses, fn($c) => isFailed($c, $isHu)), 'credits'));   // only real failures
$semGradedCount = count(array_filter($courses, fn($c) => !isInProgress($c)));

// Editing a course (?edit=): only one that belongs to this semester
$editId = (int)($_GET['edit'] ?? 0);
if ($editId && !in_array($editId, array_map('intval', array_column($courses, 'id')), true)) {
    $editId = 0;
}

// GE-05: values held by course_actions.php for "Are you sure?" (31–99 credits), shown once
$creditCheck = $_SESSION['credit_check'] ?? null;
unset($_SESSION['credit_check']);

$openSemId = $semId;
$navPage   = 'semester';
$navName   = $name;
?>
<!doctype html>
<!--
  ONE SEMESTER (semester.php?id=…), new page from the 19 Nov design (semester.html, D-14)
  ─────────────────────────────────────────────────────────────
  Everything about one semester: its numbers, its courses, editing a
  course, deleting the semester. The current semester's courses also
  appear on the Dashboard (the same rows: partials/course_list.php).
  Structure
    .shell > nav.sidebar (partials/sidebar.php) + .main               css/09-app-layout.css
      main.page
        nav.sem-nav        ‹ Semesters · ‹ › older / newer             css/10b-semesters.css §4
        .page-h            eyebrow, name, Add Course, ••• menu
        summary card       .summary-figs + .cbar                       css/10-grades.css §1, §3
        Courses            .list > .list-h + .row ×n + .add-row        css/10-grades.css §4–5
    nav.tabbar (partials/tabbar.php)  phones only
  Not here yet (Grade Engine phase 4): totals, Passed Later / Won't Retake,
  Edit Semester (year + half), Make Current. (Courses in progress: GE-04,
  20 Nov 2026. The 31–99 credits check: GE-05, 20 Nov 2026.)
-->
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="color-scheme" content="light dark">
  <script>
    (function () {
      var choice = null;
      try { choice = localStorage.getItem('gradeiq-theme'); } catch (e) { /* storage blocked: use System */ }
      var dark = choice === 'dark' ||
                 (choice !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
      document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
    })();
  </script>
  <title><?= h($sem['name']) ?> — GradeIQ</title>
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
      <nav class="sem-nav" aria-label="Semester">
        <a class="back-link" href="semesters.php"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i>Semesters</a>
        <?php if ($older || $newer): ?>
        <div class="sem-step">
          <?php if ($older): ?><a class="icon-btn" href="semester.php?id=<?= (int)$older['id'] ?>" aria-label="Previous semester: <?= h($older['name']) ?>" title="<?= h($older['name']) ?>"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a><?php endif; ?>
          <?php if ($newer): ?><a class="icon-btn" href="semester.php?id=<?= (int)$newer['id'] ?>" aria-label="Next semester: <?= h($newer['name']) ?>" title="<?= h($newer['name']) ?>"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a><?php endif; ?>
        </div>
        <?php endif; ?>
      </nav>

      <div class="page-h">
        <?php if ($isCurrent): ?><p class="eyebrow">Current semester</p><?php endif; ?>
        <h1 id="sem-h"><?= h($sem['name']) ?></h1>
        <?php if (!$courses): ?><span class="tag tag-optional">Empty</span><?php endif; ?>
        <div class="page-h-end">
          <?php if ($courses && !$editId): ?>
          <a class="btn btn-primary btn-sm" href="#add-course"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add Course</a>
          <?php endif; ?>
          <?php if (count($semesters) > 1): ?>
          <details class="pop">
            <summary class="icon-btn" aria-label="Semester actions" title="Semester actions"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></summary>
            <div class="liquid pop-panel">
              <details class="pop confirm">
                <summary class="menu-item is-destructive"><i class="fa-solid fa-trash" aria-hidden="true"></i>Delete Semester…</summary>
                <div class="confirm-box">
                  <p>Delete <strong><?= h($sem['name']) ?></strong><?= $courses ? ' and its ' . count($courses) . (count($courses) === 1 ? ' course' : ' courses') : '' ?>? Your averages are worked out again without them. You can't undo this.</p>
                  <form method="POST" class="confirm-actions">
                    <input type="hidden" name="semester_id" value="<?= $semId ?>">
                    <a class="btn btn-gray btn-sm" href="semester.php?id=<?= $semId ?>" data-close>Keep Semester</a>
                    <button type="submit" name="delete_semester" class="btn btn-destructive btn-sm">Delete Semester</button>
                  </form>
                </div>
              </details>
            </div>
          </details>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($courses): ?>
      <section class="card card-pad" aria-labelledby="sum-h">
        <h2 class="sr-only" id="sum-h">This semester in numbers</h2>
        <dl class="summary-figs">
          <div class="sfig">
            <dt>Semester average<?php if ($semProg): ?> so far <span class="tag tag-progress">In progress</span><?php endif; ?></dt>
            <?php if ($semEarned > 0): ?>
            <dd class="fig"><?= number_format($semGPA, 2) ?></dd>
            <?php else: ?>
            <dd class="fig"><span class="fig-empty">None yet</span></dd>
            <?php endif; ?>
            <dd class="fig-note">From <?= $semGradedCount ?> graded <?= $semGradedCount === 1 ? 'course' : 'courses' ?>, failed ones left out</dd>
          </div>
          <div class="sfig">
            <dt>Credits earned <span class="tag tag-final">Final</span></dt>
            <dd class="fig"><?= (int)$semEarned ?></dd>
            <dd class="fig-note">Of <?= (int)$semTaken ?> credits taken</dd>
          </div>
          <div class="sfig is-bad">
            <dt>Failed this semester</dt>
            <dd class="fig"><?= (int)$semFailed ?><small>cr</small></dd>
            <dd class="fig-note">A record: it stays, even after a retake</dd>
          </div>
        </dl>
        <div class="cbar" role="img" aria-label="<?= (int)$semTaken ?> credits: <?= (int)$semEarned ?> earned, <?= (int)$semFailed ?> failed, <?= (int)$semProg ?> in progress"><?php if ($semEarned): ?><i class="is-earned" style="--n:<?= (int)$semEarned ?>"></i><?php endif; ?><?php if ($semFailed): ?><i class="is-failed" style="--n:<?= (int)$semFailed ?>"></i><?php endif; ?><?php if ($semProg): ?><i class="is-prog" style="--n:<?= (int)$semProg ?>"></i><?php endif; ?></div>
        <ul class="cbar-key" aria-hidden="true">
          <li class="is-earned"><i class="fa-solid fa-circle-check"></i><b><?= (int)$semEarned ?></b> earned</li>
          <?php if ($semFailed): ?><li class="is-failed"><i class="fa-solid fa-circle-xmark"></i><b><?= (int)$semFailed ?></b> failed</li><?php endif; ?>
          <?php if ($semProg): ?><li class="is-prog"><i class="fa-regular fa-clock"></i><b><?= (int)$semProg ?></b> in progress</li><?php endif; ?>
        </ul>
      </section>
      <?php endif; ?>

      <section class="section" aria-labelledby="courses-h">
        <div class="section-h"><h2 id="courses-h">Courses</h2><p><?= $courses ? count($courses) . (count($courses) === 1 ? ' course' : ' courses') : 'None yet' ?></p></div>
        <div class="card list">
          <?php if (!$courses): ?>
          <div class="empty">
            <i class="fa-solid fa-book-open" aria-hidden="true"></i>
            <h3>Add your courses</h3>
            <p>Name and credits. Leave the grade on Not Yet until you have it.</p>
          </div>
          <?php endif; ?>
          <?php
            $listCourses = $courses;
            $listSemId   = $semId;
            $listSemName = $sem['name'];
            $listBack    = 'semester';
            $listEditId  = $editId;
            $listShowAdd = true;
            $listCheck   = $creditCheck;
            include __DIR__ . '/partials/course_list.php';
          ?>
        </div>
        <p class="footnote"><span lang="hu">5 jeles · 4 jó · 3 közepes · 2 elégséges</span> · <span lang="hu">1 elégtelen</span> means failed: no credits, retake needed. Not Yet means in progress: left out of every number until it has a grade. Credits are whole numbers from 0 to 99; most courses have 1 to 30.</p>
      </section>
    </main>
  </div>
</div>

<?php include __DIR__ . '/partials/tabbar.php'; ?>

<script>
  // F-34 follow-up: a copy restored from the Back/Forward cache is reloaded.
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) location.reload();
  });
</script>
</body>
</html>
