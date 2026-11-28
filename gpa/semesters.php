<?php
require_once 'config.php';
requireLogin();

$db     = getDB();
$userId = $_SESSION['user_id'];
$name   = $_SESSION['username'];

$stmt = $db->prepare('SELECT grading_system FROM users WHERE id = ?');
$stmt->execute([$userId]);
$gradingSystem = $stmt->fetch()['grading_system'] ?? 'us_4';
$isHu          = $gradingSystem === 'hu_5';

// ── HANDLE: add semester (moved here from dash.php on 2026-11-19, D-14) ──
// The design's academic year, half and kind fields (D-13) come with Grade
// Engine phase 3; until then the name is what the student types.
if (isset($_POST['add_semester'])) {
    $semName = trim($_POST['sem_name'] ?? '');
    if ($semName === '') {                       // New 2026-11-19 (F-18): a blank name is not added
        header('Location: semesters.php');
        exit;
    }
    $stmt = $db->prepare('INSERT INTO semesters (user_id, name) VALUES (?, ?)');
    $stmt->execute([$userId, $semName]);
    header('Location: semester.php?id=' . (int)$db->lastInsertId());
    exit;
}

// ── LOAD DATA ──
$semesters    = userSemesters($db, $userId);       // newest first
$currentSemId = currentSemesterId($semesters);

// Each semester's numbers, from its courses
$stmt = $db->prepare('SELECT * FROM subjects WHERE user_id = ?');
$stmt->execute([$userId]);
$bySem = [];
foreach ($stmt->fetchAll() as $c) $bySem[(int)$c['semester_id']][] = $c;

function semNumbers(array $courses, string $gs): array {
    $earned = creditsEarned($courses, $gs);
    $taken  = array_sum(array_column($courses, 'credits'));
    // GE-04 part 2: only real failures (taken − earned would count courses in progress as failed)
    $failed = array_sum(array_column(array_filter($courses, fn($c) => isFailed($c, $gs === 'hu_5')), 'credits'));
    return [
        'count'  => count($courses),
        'avg'    => calcGPA($courses, $gs),
        'earned' => $earned,
        'failed' => $failed,
        'prog'   => creditsInProgress($courses),
        'taken'  => $taken,
    ];
}

$navPage = 'semesters';
$navName = $name;
?>
<!doctype html>
<!--
  SEMESTERS (semesters.php), new page from the 19 Nov design (semesters.html, D-14)
  ─────────────────────────────────────────────────────────────
  Every semester, and where to add one.
  Structure
    .shell > nav.sidebar (partials/sidebar.php) + .main               css/09-app-layout.css
      main.page
        .page-h            "Semesters" + Add Semester (pop-up; bottom sheet on phones)
        Current Semester   .sem-current: its numbers + credits bar     css/10b-semesters.css
        Earlier Semesters  .sem-row per semester, newest first        css/10b-semesters.css
    nav.tabbar (partials/tabbar.php)  phones only
  Not here yet (Grade Engine phase 3, D-13): academic year + half, grouping
  by year, totals semesters, "Make Current".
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
  <title>Semesters — GradeIQ</title>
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
      <div class="page-h">
        <h1 id="list-h">Semesters</h1>
        <div class="page-h-end">
          <!-- Add Semester: a pop-up on wide screens, a bottom sheet on phones.
               The sidebar's "+ Add Semester" (#add-semester) opens it (enhance.js §10). -->
          <details class="pop" id="add-semester">
            <summary class="btn btn-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add Semester</summary>
            <div class="liquid pop-panel is-form is-wide is-sheet">
              <form method="POST" class="addsem" aria-labelledby="add-h">
                <h2 id="add-h">Add a Semester</h2>
                <div class="field">
                  <label for="add-name">Name</label>
                  <input class="input" type="text" id="add-name" name="sem_name" required maxlength="60" placeholder="e.g. 2026/27 autumn" aria-describedby="add-name-hint">
                  <p class="hint" id="add-name-hint">Your newest semester is your current one.</p>
                </div>
                <div class="actions">
                  <a class="btn btn-gray" href="semesters.php" data-close>Cancel</a>
                  <button type="submit" name="add_semester" class="btn btn-primary">Add Semester</button>
                </div>
              </form>
            </div>
          </details>
        </div>
      </div>

      <?php if (!$semesters): ?>
      <p class="notice"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span><strong>No semesters yet.</strong> Add the semester you're taking now, then its courses. <a href="#add-semester">Add Semester</a></span></p>

      <?php else:
        $cur  = $semesters[0];
        $curN = semNumbers($bySem[$currentSemId] ?? [], $gradingSystem);
        $earlier = array_slice($semesters, 1);
      ?>
      <section aria-labelledby="cur-sem-h">
        <div class="section-h"><h2 id="cur-sem-h">Current Semester</h2></div>
        <div class="card card-pad sem-current">
          <div class="sem-current-top">
            <p class="eyebrow">Courses · <?= $curN['count'] ? $curN['count'] . ($curN['count'] === 1 ? ' course' : ' courses') : 'No courses yet' ?></p>
            <h3><a class="stretch" href="semester.php?id=<?= $currentSemId ?>"><?= h($cur['name']) ?></a></h3>
            <?php if (!$curN['count']): ?><span class="tag tag-optional">Empty</span><?php endif; ?>
            <span class="chev" aria-hidden="true">Open</span>
          </div>
          <?php if ($curN['count']): ?>
          <dl class="summary-figs">
            <div class="sfig"><dt>Semester average</dt><dd class="fig"><?= $curN['earned'] ? number_format($curN['avg'], 2) : '<span class="fig-empty">None yet</span>' ?></dd></div>
            <div class="sfig"><dt>Credits earned</dt><dd class="fig"><?= (int)$curN['earned'] ?></dd></div>
            <div class="sfig is-bad"><dt>Failed this semester</dt><dd class="fig"><?= (int)$curN['failed'] ?><small>cr</small></dd></div>
          </dl>
          <div class="cbar" role="img" aria-label="<?= (int)$curN['taken'] ?> credits: <?= (int)$curN['earned'] ?> earned, <?= (int)$curN['failed'] ?> failed"><?php if ($curN['earned']): ?><i class="is-earned" style="--n:<?= (int)$curN['earned'] ?>"></i><?php endif; ?><?php if ($curN['failed']): ?><i class="is-failed" style="--n:<?= (int)$curN['failed'] ?>"></i><?php endif; ?></div>
          <ul class="cbar-key" aria-hidden="true">
            <li class="is-earned"><i class="fa-solid fa-circle-check"></i><b><?= (int)$curN['earned'] ?></b> earned</li>
            <?php if ($curN['failed']): ?><li class="is-failed"><i class="fa-solid fa-circle-xmark"></i><b><?= (int)$curN['failed'] ?></b> failed</li><?php endif; ?>
          </ul>
          <?php endif; ?>
        </div>
      </section>

      <?php if ($earlier): ?>
      <section class="section" aria-labelledby="earlier-h">
        <div class="section-h"><h2 id="earlier-h">Earlier Semesters</h2><p><?= count($earlier) ?> <?= count($earlier) === 1 ? 'semester' : 'semesters' ?></p></div>
        <ul class="card">
          <?php foreach ($earlier as $sem): $n = semNumbers($bySem[(int)$sem['id']] ?? [], $gradingSystem); ?>
          <li><a class="sem-row" href="semester.php?id=<?= (int)$sem['id'] ?>">
            <span class="sem-row-name"><b><?= h($sem['name']) ?></b><span>Courses · <?= $n['count'] ? $n['count'] . ($n['count'] === 1 ? ' course' : ' courses') : 'No courses' ?></span></span>
            <span class="sem-row-nums"><span>Average <b><?= $n['earned'] ? number_format($n['avg'], 2) : '–' ?></b></span><span>Earned <b><?= (int)$n['earned'] ?></b></span><span>Failed <b><?= (int)$n['failed'] ?></b></span></span>
            <i class="fa-solid fa-chevron-right sem-row-go" aria-hidden="true"></i>
          </a></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php else: ?>
      <p class="notice"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i><span><strong>Started in a later year?</strong> Add each finished semester and its courses, so your overall average includes them. <a href="#add-semester">Add Semester</a></span></p>
      <?php endif; ?>
      <?php endif; ?>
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
