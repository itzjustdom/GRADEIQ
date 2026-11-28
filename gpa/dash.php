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
$isHu           = $gradingSystem === 'hu_5';

// ── HANDLE ACTIONS ──
// Add, edit and delete a course: shared with semester.php
require __DIR__ . '/course_actions.php';
// Add and delete a semester moved to semesters.php and semester.php (D-14, 19 Nov 2026).

// Set target GPA (saved in target_gpa, one per semester; F-11)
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

    header('Location: dash.php#goal-h');
    exit;
}

// ── LOAD DATA ──
$semesters    = userSemesters($db, $userId);          // newest first
$currentSemId = currentSemesterId($semesters);        // interim: the newest (D-13 adds "Make Current")
$currentSem   = $semesters[0] ?? null;

// Every course in every one of the student's semesters (GE-01: overall = all of them, divided once)
$stmt = $db->prepare(
    'SELECT s.*
       FROM subjects s
       JOIN semesters sem ON sem.id = s.semester_id
      WHERE sem.user_id = ?
      ORDER BY s.created_at ASC, s.id ASC'
);
$stmt->execute([$userId]);
$allCourses = $stmt->fetchAll();

// The current semester's courses
$curCourses = array_values(array_filter($allCourses, fn($c) => (int)$c['semester_id'] === $currentSemId));

// Overall numbers (all semesters)
$overallGPA     = calcGPA($allCourses, $gradingSystem);
$overallEarned  = creditsEarned($allCourses, $gradingSystem);
$failedCourses  = array_values(array_filter($allCourses, fn($c) => isFailed($c, $isHu)));
$stillToPass    = array_sum(array_column($failedCourses, 'credits'));   // D-12: none can be marked "dealt with" yet
$hasGraded      = $overallEarned > 0;                                    // GE-07: no graded credits → words, never 0.00

// Current semester numbers
$curGPA     = calcGPA($curCourses, $gradingSystem);
$curEarned  = creditsEarned($curCourses, $gradingSystem);
$curTaken   = array_sum(array_column($curCourses, 'credits'));
$curProg    = creditsInProgress($curCourses);                     // GE-04 part 2: no grade yet (amber)
// Only real failures. Before Not Yet this was taken − earned, which would count in-progress credits as failed.
$curFailed  = array_sum(array_column(array_filter($curCourses, fn($c) => isFailed($c, $isHu)), 'credits'));

// Goal for the current semester, from target_gpa (null = none saved yet), compared with the OVERALL average
$targetGPA = null;
if ($currentSemId) {
    $stmt = $db->prepare('SELECT target FROM target_gpa WHERE semester_id = ? AND user_id = ?');
    $stmt->execute([$currentSemId, $userId]);
    $row = $stmt->fetch();
    if ($row) $targetGPA = (float)$row['target'];
}
$hasGoal   = $targetGPA !== null;
$goalMet   = $hasGoal && $hasGraded && round($overallGPA, 2) >= $targetGPA;
$rulerNow  = $hasGraded ? number_format($overallGPA, 2, '.', '') : '';
$rulerGoal = $hasGoal ? number_format($targetGPA, 2, '.', '') : '';

$isNewAccount = empty($allCourses);   // no course anywhere yet: welcome + two ways to start

// For the shared sidebar, tab bar and course rows
// GE-05: values held by course_actions.php for "Are you sure?" (31–99 credits), shown once
$creditCheck = $_SESSION['credit_check'] ?? null;
unset($_SESSION['credit_check']);

$navPage = 'dash';
$navName = $name;
?>
<!doctype html>
<!--
  DASHBOARD (dash.php), migrated from the 19 Nov design (dash.html, D-14)
  ────────────────────────────────
  The overview across ALL semesters, plus the current semester's courses.
  Past semesters live on semesters.php and semester.php?id=.
  Shows what the backend supports today. Later Grade Engine phases add:
  courses in progress ("Not Yet"), the possible range, what you need,
  Passed Later / Won't Retake, totals semesters. Charts, celebrations and
  Needs Attention are after 1.0 (PL-07).
  Structure
    .shell > nav.sidebar (partials/sidebar.php) + .main               css/09-app-layout.css
      main.page
        .page-h            "Dashboard"
        .standing          overall average (hero), credits earned,   css/10a-overview.css §1
                           still to pass, the goal line
        Current semester   .cur-h + .card.list (summary, rows, add)   css/10a-overview.css §2, 10-grades.css §3–5
                           rows: partials/course_list.php
        Goal               .goal-card (ruler, state, form)           css/10a-overview.css §3
        .summary-foot      the small print                            css/10-grades.css §9
    nav.tabbar (partials/tabbar.php)  phones only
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
<?php include __DIR__ . '/partials/sidebar.php'; ?>

  <div class="main">
    <header class="toolbar">
      <button type="button" class="icon-btn sb-toggle liquid" data-sidebar-toggle hidden aria-expanded="true" aria-label="Hide Sidebar">
        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2.5" y="3.5" width="15" height="13" rx="2.5"/><path d="M7.5 3.5v13"/></svg>
      </button>
      <a class="wordmark" href="dash.php">Grade<span>IQ</span></a>
    </header>

    <main id="main" tabindex="-1" class="page">
      <div class="page-h"><h1 id="dash-h">Dashboard</h1></div>

      <?php if (!$isHu): ?>
      <p class="notice"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>This account still uses the old US scale. GradeIQ 1.0 works with the Hungarian 1–5 scale. <a href="settings.php">Switch in Settings</a></span></p>
      <?php endif; ?>

      <?php if ($isNewAccount): ?>
      <!-- New account: no numbers yet, just two ways to start -->
      <section class="card card-pad welcome" aria-labelledby="w-h">
        <h2 id="w-h">Welcome to GradeIQ</h2>
        <p>Add your courses with their credits and grades. Then you'll see your overall average, your credits, and how you stand against the goal you choose.</p>
        <ul class="legend" aria-label="What the labels mean">
          <li><span class="tag tag-final">Final</span> Settled by grades you've entered.</li>
          <li><span class="tag tag-progress">In progress</span> Can still change this semester.</li>
          <li><span class="tag tag-projection">Projection</span> What could happen. Never a promise.</li>
        </ul>
      </section>

      <section class="section" aria-labelledby="start-h">
        <div class="section-h"><h2 id="start-h">How Do You Want to Start?</h2></div>
        <div class="choices">
          <?php if ($currentSem): ?>
          <a class="choice-card" href="semester.php?id=<?= $currentSemId ?>#add-course">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            <h3>Start With This Semester</h3>
            <p>For <?= h($currentSem['name']) ?>. Add the courses you're taking now.</p>
          </a>
          <?php endif; ?>
          <a class="choice-card" href="semesters.php#add-semester">
            <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
            <h3>Add Earlier Semesters First</h3>
            <p>In a later year? Add each finished semester and its courses, so your overall average is complete.</p>
          </a>
        </div>
      </section>

      <?php else: ?>
      <!-- Where you stand: one hero number, two supporting numbers, the goal -->
      <section class="card card-pad standing" aria-labelledby="st-h">
        <h2 class="sr-only" id="st-h">Where you stand</h2>
        <dl class="standing-figs">
          <div class="sfig is-hero">
            <?php if ($hasGraded): ?>
            <dt>Overall average <span class="tag tag-final">Final</span></dt>
            <dd class="fig"><?= number_format($overallGPA, 2) ?></dd>
            <dd class="fig-note">All semesters, from grades you've entered</dd>
            <?php else: ?>
            <dt>Overall average</dt>
            <dd class="fig"><span class="fig-empty">No graded credits yet</span></dd>
            <dd class="fig-note">It appears with your first grade from 2 to 5.</dd>
            <?php endif; ?>
          </div>
          <div class="sfig">
            <dt>Credits earned <span class="tag tag-final">Final</span></dt>
            <dd class="fig"><?= (int)$overallEarned ?></dd>
            <dd class="fig-note">All semesters</dd>
          </div>
          <div class="sfig">
            <dt>Still to pass</dt>
            <dd class="fig"><?= (int)$stillToPass ?><small>cr</small></dd>
            <dd class="fig-note"><?php if ($failedCourses): ?>From <?= count($failedCourses) ?> failed <?= count($failedCourses) === 1 ? 'course' : 'courses' ?><?php else: ?>No failed courses<?php endif; ?></dd>
          </div>
        </dl>
        <?php if ($hasGoal): ?>
        <p class="standing-goal">
          <b>Goal <?= number_format($targetGPA, 2) ?></b>
          <a class="goal-word <?= $goalMet ? 'is-met' : 'is-unreach' ?>" href="#goal-h"><i class="fa-solid <?= $goalMet ? 'fa-circle-check' : 'fa-minus' ?>" aria-hidden="true"></i><?= $goalMet ? 'At or above your goal' : 'Below your goal so far' ?></a>
        </p>
        <?php else: ?>
        <p class="standing-goal"><b>No goal yet</b><a class="chev" href="#goal-h">Set a Goal</a></p>
        <?php endif; ?>
      </section>

      <?php if ($currentSem): ?>
      <!-- The current semester: its numbers and courses -->
      <section class="section" aria-labelledby="cur-h">
        <div class="cur-h">
          <p class="eyebrow">Current semester</p>
          <h2 id="cur-h"><?= h($currentSem['name']) ?></h2>
          <a class="chev" href="semester.php?id=<?= $currentSemId ?>">Open Semester</a>
        </div>
        <div class="card list">
          <?php if ($curCourses): ?>
          <div class="cur-sum">
            <dl class="summary-figs">
              <div class="sfig">
                <dt>Semester average<?php if ($curProg): ?> so far <span class="tag tag-progress">In progress</span><?php endif; ?></dt>
                <?php if ($curEarned > 0): ?>
                <dd class="fig"><?= number_format($curGPA, 2) ?></dd>
                <?php else: ?>
                <dd class="fig"><span class="fig-empty">None yet</span></dd>
                <?php endif; ?>
              </div>
            </dl>
            <div>
              <div class="cbar" role="img" aria-label="<?= (int)$curTaken ?> credits this semester: <?= (int)$curEarned ?> earned, <?= (int)$curFailed ?> failed, <?= (int)$curProg ?> in progress"><?php if ($curEarned): ?><i class="is-earned" style="--n:<?= (int)$curEarned ?>"></i><?php endif; ?><?php if ($curFailed): ?><i class="is-failed" style="--n:<?= (int)$curFailed ?>"></i><?php endif; ?><?php if ($curProg): ?><i class="is-prog" style="--n:<?= (int)$curProg ?>"></i><?php endif; ?></div>
              <ul class="cbar-key" aria-hidden="true">
                <li class="is-earned"><i class="fa-solid fa-circle-check"></i><b><?= (int)$curEarned ?></b> earned</li>
                <?php if ($curFailed): ?><li class="is-failed"><i class="fa-solid fa-circle-xmark"></i><b><?= (int)$curFailed ?></b> failed</li><?php endif; ?>
                <?php if ($curProg): ?><li class="is-prog"><i class="fa-regular fa-clock"></i><b><?= (int)$curProg ?></b> in progress</li><?php endif; ?>
              </ul>
            </div>
          </div>
          <?php endif; ?>
          <?php
            $listCourses = $curCourses;
            $listSemId   = $currentSemId;
            $listSemName = $currentSem['name'];
            $listBack    = 'dash';
            $listEditId  = 0;
            $listShowAdd = true;
            $listCheck   = $creditCheck;
            include __DIR__ . '/partials/course_list.php';
          ?>
        </div>
        <p class="footnote"><span lang="hu">5 jeles · 4 jó · 3 közepes · 2 elégséges</span> · <span lang="hu">1 elégtelen</span> means failed: no credits, retake needed. Not Yet means in progress: left out of every number until it has a grade. Credits are whole numbers from 0 to 99; most courses have 1 to 30.</p>
      </section>

      <!-- Goal: the overall average aimed for by the end of the current semester -->
      <section class="section" aria-labelledby="goal-h">
        <div class="section-h"><h2 id="goal-h">Goal</h2><p>Overall average by the end of <?= h($currentSem['name']) ?></p></div>
        <div class="card card-pad goal-card">
          <?php if ($hasGraded && $isHu): ?>
          <!-- Ruler: now and the goal; the possible range comes with GE-11 -->
          <figure class="ruler is-bare" style="--now:<?= $rulerNow ?>; --lo:<?= $rulerNow ?>; --hi:<?= $rulerNow ?><?= $hasGoal ? '; --goal:' . $rulerGoal : '' ?>">
            <figcaption class="sr-only">On the 1 to 5 scale: now <?= $rulerNow ?>, goal <?= $hasGoal ? $rulerGoal : 'not set' ?>.</figcaption>
            <div class="ruler-track" aria-hidden="true"><span class="ruler-line"></span><?php if ($hasGoal): ?><span class="ruler-goal"></span><?php endif; ?><span class="ruler-now"></span></div>
            <ol class="ruler-ticks" aria-hidden="true">
              <li><b>1</b><span lang="hu">elégtelen</span></li>
              <li><b>2</b><span lang="hu">elégséges</span></li>
              <li><b>3</b><span lang="hu">közepes</span></li>
              <li><b>4</b><span lang="hu">jó</span></li>
              <li><b>5</b><span lang="hu">jeles</span></li>
            </ol>
            <p class="ruler-key" aria-hidden="true"><span><i class="k-now"></i>Now</span><?php if ($hasGoal): ?><span><i class="k-goal"></i>Goal</span><?php endif; ?></p>
          </figure>
          <?php endif; ?>

          <?php if (!$hasGoal): ?>
          <div class="goal-out is-none">
            <p class="goal-state"><i class="fa-solid fa-bullseye" aria-hidden="true"></i>No goal yet</p>
            <p class="muted">Choose the overall average you're aiming for.</p>
          </div>
          <?php elseif (!$hasGraded): ?>
          <div class="goal-out is-none">
            <p class="goal-state"><i class="fa-solid fa-bullseye" aria-hidden="true"></i>No graded credits yet</p>
            <p class="muted">Your goal is <strong><?= number_format($targetGPA, 2) ?></strong>. The comparison appears with your first grade from 2 to 5.</p>
          </div>
          <?php elseif ($goalMet): ?>
          <div class="goal-out is-met">
            <p class="goal-state"><i class="fa-solid fa-check" aria-hidden="true"></i>At or above your goal</p>
            <p>Your overall average is <strong><?= number_format($overallGPA, 2) ?></strong>. Your goal is <strong><?= number_format($targetGPA, 2) ?></strong>.</p>
          </div>
          <?php else: ?>
          <div class="goal-out is-unreach">
            <p class="goal-state"><i class="fa-solid fa-minus" aria-hidden="true"></i>Below your goal so far</p>
            <p>Your overall average is <strong><?= number_format($overallGPA, 2) ?></strong>. Your goal is <strong><?= number_format($targetGPA, 2) ?></strong>.</p>
            <p class="muted">Working out the grades you still need is coming in a later update.</p>
          </div>
          <?php endif; ?>

          <?php if ($hasGoal): ?>
          <details class="goal-edit">
            <summary class="btn btn-gray btn-sm">Change Goal</summary>
          <?php endif; ?>
            <form method="POST" class="goal-form">
              <input type="hidden" name="semester_id" value="<?= $currentSemId ?>">
              <div class="field">
                <label for="target_gpa">Goal average</label>
                <input class="input input-num" type="number" id="target_gpa" name="target_gpa" min="<?= $isHu ? '1' : '0' ?>" max="<?= $maxGPA ?>" step="0.01" inputmode="decimal" value="<?= $rulerGoal ?>" placeholder="e.g. 4.00" required aria-describedby="target-hint">
              </div>
              <button type="submit" name="set_target" class="btn btn-primary">Save Goal</button>
              <p class="hint" id="target-hint">From <?= $isHu ? '1.00' : '0.00' ?> to <?= number_format($maxGPA, 2) ?>, for the end of <?= h($currentSem['name']) ?>.</p>
            </form>
          <?php if ($hasGoal): ?>
          </details>
          <?php endif; ?>
        </div>
      </section>
      <?php endif; ?>

      <p class="summary-foot">
        <span>Failed courses are left out of the average, as the national rule says. <a class="unconfirmed" href="guide.html#rules">Check your TVSZ</a></span>
        <span>Shown to 2 decimals. <a class="unconfirmed" href="guide.html#rules">Check your TVSZ</a></span>
      </p>
      <?php endif; ?>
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
