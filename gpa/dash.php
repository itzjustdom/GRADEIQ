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
    $target = min($maxGPA, max(0, (float)($_POST['target_gpa'] ?? 0)));
    $_SESSION['target_gpa'] = $target;
    $semId = (int)($_POST['semester_id'] ?? 0);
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

$currentGPA   = calcGPA($subjects);
$targetGPA    = (float)($_SESSION['target_gpa'] ?? ($gradingSystem === 'hu_5' ? 4.0 : 3.5));
$totalCredits = array_sum(array_column($subjects, 'credits'));

// Edit mode
$editSubject = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare('SELECT * FROM subjects WHERE id = ? AND user_id = ?');
    $stmt->execute([(int)$_GET['edit'], $userId]);
    $editSubject = $stmt->fetch();
}

// ── HELPERS ──
function gradeClass(string $letter): string {

    $letter = strtolower($letter);

    // US grades
    if (str_starts_with($letter, 'a')) return 'grade-a';
    if (str_starts_with($letter, 'b')) return 'grade-b';
    if (str_starts_with($letter, 'c')) return 'grade-c';
    if (str_starts_with($letter, 'd')) return 'grade-d';

    // HU grades (IMPORTANT FIX)
    if (str_contains($letter, 'excellent') || str_contains($letter, 'jeles') || str_contains($letter, 'a')) return 'grade-a';
    if (str_contains($letter, 'good') || str_contains($letter, 'jó') || str_contains($letter, 'b')) return 'grade-b';
    if (str_contains($letter, 'average') || str_contains($letter, 'közepes') || str_contains($letter, 'b')) return 'grade-c';
    if (str_contains($letter, 'pass') || str_contains($letter, 'elégséges') || str_contains($letter, 'd')) return 'grade-d';

    return 'grade-f';
}

function barWidth(float $pct, string $system): float {
    return $system === 'hu_5' ? ($pct / 5) * 100 : $pct;
}

function isWarn(float $pct, string $system): bool {
    return $system === 'hu_5' ? $pct < 3 : $pct < 70;
}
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
  <link rel="stylesheet" href="dashstyle.css">
  <title>Dashboard — GradeIQ</title>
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
    <li><a href="settings.php"><i class="fa-solid fa-gear"></i> Settings</a></li>
  </ul>
  <div class="nav-user">
    <span><i class="fa-solid fa-user"></i> <?= htmlspecialchars($name) ?></span>
    <a href="logout.php" class="btn-logout">Log Out</a>
  </div>
</nav>

<div class="dashboard">

  <!-- Header -->
  <div class="dash-header">
    <div>
      <div class="dash-greeting">Welcome back, <?= htmlspecialchars($name) ?></div>
      <div class="dash-title">Your GPA Dashboard</div>
    </div>
    <div class="scale-badge">
      <?= $gradingSystem === 'hu_5' ? '🇭🇺 Hungarian 5.0 Scale' : '🇺🇸 US 4.0 Scale' ?>
    </div>
  </div>

  <!-- Semester Tabs -->
  <div class="semester-bar">
    <div class="semester-tabs">
      <?php foreach ($semesters as $sem): ?>
        <a href="?sem=<?= $sem['id'] ?>" class="sem-tab <?= $sem['id'] == $activeSemId ? 'active' : '' ?>">
          <?= htmlspecialchars($sem['name']) ?>
          <?php if (count($semesters) > 1): ?>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this semester and all its subjects?')">
              <input type="hidden" name="semester_id" value="<?= $sem['id'] ?>">
              <button type="submit" name="delete_semester" class="sem-del" title="Delete semester">
                <i class="fa-solid fa-xmark"></i>
              </button>
            </form>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
    <form method="POST" class="add-sem-form">
      <input type="text" name="sem_name" placeholder="Semester name..." class="sem-name-input">
      <button type="submit" name="add_semester" class="btn-add-sem">
        <i class="fa-solid fa-plus"></i> Add
      </button>
    </form>
  </div>

  <!-- Stats Row -->
  <div class="stats-row">
    <div class="stat-card">
      <div class="stat-label">Current GPA</div>
      <div class="stat-value <?= $currentGPA >= $targetGPA ? 'gpa-good' : 'gpa-warn' ?>">
        <?= number_format($currentGPA, 2) ?>
      </div>
      <div class="stat-sub"><?= $currentGPA >= $targetGPA ? '✓ On target' : '↑ Keep going' ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Target GPA</div>
      <div class="stat-value"><?= number_format($targetGPA, 2) ?></div>
      <div class="stat-sub">Max: <?= $maxGPA ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Subjects</div>
      <div class="stat-value"><?= count($subjects) ?></div>
      <div class="stat-sub">This semester</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Total Credits</div>
      <div class="stat-value"><?= $totalCredits ?><span class="unit">cr</span></div>
      <div class="stat-sub">Enrolled</div>
    </div>
  </div>

  <!-- Main Grid -->
  <div class="main-grid">

    <!-- LEFT: Subjects -->
    <div>
      <div class="card">
        <div class="card-top">
          <div class="card-heading">
            <i class="fa-solid fa-book-open"></i>
            Subjects — <?= htmlspecialchars($activeSemName) ?>
          </div>
        </div>
        <div class="rule"></div>

        <?php if (empty($subjects)): ?>
          <div class="empty-state">
            <i class="fa-solid fa-book-open"></i>
            No subjects yet. Add your first subject on the right.
          </div>
        <?php else: ?>
        <table class="subject-table">
          <thead>
            <tr>
              <th>Subject</th>
              <th>Credits</th>
              <th>Grade</th>
              <th>Progress</th>
              <th>GPA Pts</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($subjects as $s): ?>
            <tr>
              <td class="subject-name"><?= htmlspecialchars($s['name']) ?></td>
              <td><?= $s['credits'] ?></td>
              <td>
                <span class="grade-pill <?= gradeClass($s['letter_grade']) ?>">
                  <?= $s['letter_grade'] ?> — <?= number_format($s['grade_pct'], 1) ?><?= $unit ?>
                </span>
              </td>
              <td>
                <div class="progress-bar">
                  <div class="progress-fill" style="width:<?= barWidth($s['grade_pct'], $gradingSystem) ?>%;<?= isWarn($s['grade_pct'], $gradingSystem) ? 'background:linear-gradient(90deg,#fbbf24,#f59e0b)' : '' ?>"></div>
                </div>
              </td>
              <td style="color:#4295f5;font-weight:600;"><?= number_format($s['grade_points'], 1) ?></td>
              <td>
                <div class="action-btns">
                  <a href="?sem=<?= $activeSemId ?>&edit=<?= $s['id'] ?>" class="btn-icon" title="Edit">
                    <i class="fa-solid fa-pen"></i>
                  </a>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this subject?')">
                    <input type="hidden" name="subject_id" value="<?= $s['id'] ?>">
                    <input type="hidden" name="semester_id" value="<?= $activeSemId ?>">
                    <button type="submit" name="delete_subject" class="btn-icon del" title="Delete">
                      <i class="fa-solid fa-trash"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <!-- GPA Summary Row -->
        <?php
          $highestPct = max(array_column($subjects, 'grade_pct'));
          $lowestPct  = min(array_column($subjects, 'grade_pct'));
        ?>
        <div class="gpa-summary-row">
          <div class="gpa-summary-item">
            <span class="gpa-summary-label">Weighted GPA</span>
            <span class="gpa-summary-val"><?= number_format($currentGPA, 2) ?></span>
          </div>
          <div class="gpa-summary-item">
            <span class="gpa-summary-label">Total Credits</span>
            <span class="gpa-summary-val"><?= $totalCredits ?></span>
          </div>
          <div class="gpa-summary-item">
            <span class="gpa-summary-label">Highest Grade</span>
            <span class="gpa-summary-val">
              <?= number_format($highestPct, 1) ?><?= $unit ?>
            </span>
          </div>
          <div class="gpa-summary-item">
            <span class="gpa-summary-label">Lowest Grade</span>
            <span class="gpa-summary-val <?= isWarn($lowestPct, $gradingSystem) ? 'warn' : '' ?>">
              <?= number_format($lowestPct, 1) ?><?= $unit ?>
            </span>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- What You Need card -->
      <?php if (!empty($subjects)): ?>
      <div class="card">
        <div class="card-top">
          <div class="card-heading"><i class="fa-solid fa-circle-info"></i> What You Need</div>
        </div>
        <div class="rule"></div>
        <?php $gap = round($targetGPA - $currentGPA, 2); $remaining = 15; ?>
        <p class="card-text">
          Your current GPA is <strong style="color:#e8f4ff"><?= number_format($currentGPA,2) ?></strong>
          and your target is <strong style="color:#4295f5"><?= number_format($targetGPA,2) ?></strong>.
          <?php if ($currentGPA >= $targetGPA): ?>
            <strong style="color:#4ade80"> You've already hit your target — keep it up!</strong>
          <?php else: ?>
            You need to close a gap of <strong style="color:#fbbf24"><?= $gap ?> points</strong>.
            Based on <?= $remaining ?> remaining credits, you need approximately
            <strong style="color:#e8f4ff">
              <?= neededGrade($targetGPA, $subjects, $remaining, $gradingSystem) ?><?= $unit ?>
            </strong>
            average on your remaining exams.
          <?php endif; ?>
        </p>
        <div class="tip-row">
          <div class="tip-item">
            <div class="tip-label">Remaining Credits (assumed)</div>
            <div class="tip-val"><?= $remaining ?> cr</div>
          </div>
          <div class="tip-item">
            <div class="tip-label">Needed Average</div>
            <div class="tip-val <?= $currentGPA >= $targetGPA ? 'good' : '' ?>">
              <?= $currentGPA >= $targetGPA
                ? '✓ Done'
                : neededGrade($targetGPA, $subjects, $remaining, $gradingSystem).$unit ?>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- RIGHT: Sidebar -->
    <div>

      <!-- Add / Edit Subject -->
      <div class="card">
        <div class="card-top">
          <div class="card-heading">
            <i class="fa-solid fa-<?= $editSubject ? 'pen' : 'plus' ?>"></i>
            <?= $editSubject ? 'Edit Subject' : 'Add Subject' ?>
          </div>
          <?php if ($editSubject): ?>
            <a href="?sem=<?= $activeSemId ?>" class="cancel-edit">Cancel</a>
          <?php endif; ?>
        </div>
        <div class="rule"></div>
        <form method="POST">
          <input type="hidden" name="semester_id" value="<?= $activeSemId ?>">
          <?php if ($editSubject): ?>
            <input type="hidden" name="subject_id" value="<?= $editSubject['id'] ?>">
          <?php endif; ?>

          <div class="form-group">
            <label>Subject Name</label>
            <input type="text" name="sub_name" placeholder="e.g. Biology"
              value="<?= htmlspecialchars($editSubject['name'] ?? '') ?>" required>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Credits</label>
              <input type="number" name="credits"
                placeholder="<?= $defaultCredits ?>"
                min="1" max="10"
                value="<?= $editSubject['credits'] ?? $defaultCredits ?>" required>
            </div>
            <div class="form-group">
              <?php if ($gradingSystem === 'hu_5'): ?>
                <label>Grade (1–5)</label>
                <input type="number" name="grade_pct"
                  placeholder="e.g. 4" min="1" max="5" step="1"
                  value="<?= $editSubject['grade_pct'] ?? '' ?>" required>
              <?php else: ?>
                <label>Grade %</label>
                <input type="number" name="grade_pct"
                  placeholder="85" min="0" max="100" step="0.1"
                  value="<?= $editSubject['grade_pct'] ?? '' ?>" required>
              <?php endif; ?>
            </div>
          </div>

          <div class="grade-preview" id="gradePreview">
            <?php if ($editSubject): ?>
              <span class="grade-pill <?= gradeClass($editSubject['letter_grade']) ?>">
                <?= $editSubject['letter_grade'] ?>
              </span>
              <span class="preview-points"><?= number_format($editSubject['grade_points'],1) ?> pts</span>
            <?php else: ?>
              <span class="preview-placeholder">Enter a grade to preview</span>
            <?php endif; ?>
          </div>

          <button type="submit" name="<?= $editSubject ? 'edit_subject' : 'add_subject' ?>" class="btn-full">
            <i class="fa-solid fa-<?= $editSubject ? 'check' : 'plus' ?>"></i>
            <?= $editSubject ? 'Save Changes' : 'Add Subject' ?>
          </button>
        </form>
      </div>

      <!-- Target GPA -->
      <div class="card">
        <div class="card-top">
          <div class="card-heading"><i class="fa-solid fa-bullseye"></i> Target GPA</div>
        </div>
        <div class="rule"></div>
        <form method="POST">
          <input type="hidden" name="semester_id" value="<?= $activeSemId ?>">
          <div class="target-row">
            <input type="number" name="target_gpa"
              placeholder="e.g. <?= $gradingSystem === 'hu_5' ? '4.5' : '3.80' ?>"
              min="0" max="<?= $maxGPA ?>" step="0.01"
              value="<?= $targetGPA ?>">
            <button type="submit" name="set_target" class="btn-set">Set</button>
          </div>
        </form>
        <div class="target-result">
          <div class="target-result-label">You need on finals</div>
          <?php if (!empty($subjects)): ?>
            <div class="target-result-value <?= $currentGPA >= $targetGPA ? 'good' : '' ?>">
              <?= $currentGPA >= $targetGPA
                ? '✓ Already there!'
                : neededGrade($targetGPA, $subjects, 15, $gradingSystem).$unit ?>
            </div>
            <div class="target-result-sub">across remaining exams (~15cr assumed)</div>
          <?php else: ?>
            <div class="target-result-value" style="font-size:1rem;color:rgba(135,206,235,0.4);">
              Add subjects first
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Grade Reference -->
      <div class="card">
        <div class="card-top">
          <div class="card-heading"><i class="fa-solid fa-table"></i> Grade Reference</div>
        </div>
        <div class="rule"></div>
        <?php if ($gradingSystem === 'hu_5'): ?>
        <table class="ref-table">
          <thead><tr><th>Grade</th><th>Name</th><th>GPA Pts</th></tr></thead>
          <tbody>
            <tr><td><span class="grade-pill grade-a">5</span></td><td>Jeles — 


lent</td><td>5.0</td></tr>
            <tr><td><span class="grade-pill grade-b">4</span></td><td>Jó — Good</td><td>4.0</td></tr>
            <tr><td><span class="grade-pill grade-c">3</span></td><td>Közepes — Average</td><td>3.0</td></tr>
            <tr><td><span class="grade-pill grade-d">2</span></td><td>Elégséges — Pass ✓</td><td>2.0</td></tr>
            <tr><td><span class="grade-pill grade-f">1</span></td><td>Elégtelen — Fail ✗</td><td>1.0</td></tr>
          </tbody>
        </table>
        <?php else: ?>
        <table class="ref-table">
          <thead><tr><th>Letter</th><th>Range</th><th>GPA Pts</th></tr></thead>
          <tbody>
            <tr><td><span class="grade-pill grade-a">A+</span></td><td>97–100%</td><td>4.0</td></tr>
            <tr><td><span class="grade-pill grade-a">A</span></td><td>93–96%</td><td>4.0</td></tr>
            <tr><td><span class="grade-pill grade-a">A-</span></td><td>90–92%</td><td>3.7</td></tr>
            <tr><td><span class="grade-pill grade-b">B+</span></td><td>87–89%</td><td>3.3</td></tr>
            <tr><td><span class="grade-pill grade-b">B</span></td><td>83–86%</td><td>3.0</td></tr>
            <tr><td><span class="grade-pill grade-b">B-</span></td><td>80–82%</td><td>2.7</td></tr>
            <tr><td><span class="grade-pill grade-c">C+</span></td><td>77–79%</td><td>2.3</td></tr>
            <tr><td><span class="grade-pill grade-c">C</span></td><td>73–76%</td><td>2.0</td></tr>
            <tr><td><span class="grade-pill grade-c">C-</span></td><td>70–72%</td><td>1.7</td></tr>
            <tr><td><span class="grade-pill grade-d">D</span></td><td>60–69%</td><td>1.0</td></tr>
            <tr><td><span class="grade-pill grade-f">F</span></td><td>0–59%</td><td>0.0</td></tr>
          </tbody>
        </table>
        <?php endif; ?>
      </div>

    </div><!-- end sidebar -->
  </div><!-- end main-grid -->
</div><!-- end dashboard -->

<footer>
  <a href="index.html" class="footer-logo">Grade<span>IQ</span> <i class="fa-solid fa-user-graduate"></i></a>
  <span class="footer-copy">© 2025 GradeIQ. All rights reserved.</span>
</footer>

<script>
const gradingSystem = '<?= $gradingSystem ?>';
const pctInput = document.querySelector('input[name="grade_pct"]');
const preview  = document.getElementById('gradePreview');

if (pctInput && preview) {
  pctInput.addEventListener('input', function() {
    const val = parseFloat(this.value);
    if (isNaN(val) || this.value === '') {
      preview.innerHTML = '<span class="preview-placeholder">Enter a grade to preview</span>';
      return;
    }
    const { letter, points, cls } = getGrade(val, gradingSystem);
    preview.innerHTML = `<span class="grade-pill ${cls}">${letter}</span><span class="preview-points">${points.toFixed(1)} pts</span>`;
  });
}

function getGrade(val, system) {
  if (system === 'hu_5') {
    if (val >= 5) return { letter:'Jeles (5)',    points:5.0, cls:'grade-a' };
    if (val >= 4) return { letter:'Jó (4)',        points:4.0, cls:'grade-b' };
    if (val >= 3) return { letter:'Közepes (3)',   points:3.0, cls:'grade-c' };
    if (val >= 2) return { letter:'Elégséges (2)', points:2.0, cls:'grade-d' };
    return             { letter:'Elégtelen (1)',  points:1.0, cls:'grade-f' };
  }
  const map = [
    [97,'A+',4.0,'grade-a'],[93,'A',4.0,'grade-a'],[90,'A-',3.7,'grade-a'],
    [87,'B+',3.3,'grade-b'],[83,'B',3.0,'grade-b'],[80,'B-',2.7,'grade-b'],
    [77,'C+',2.3,'grade-c'],[73,'C',2.0,'grade-c'],[70,'C-',1.7,'grade-c'],
    [67,'D+',1.3,'grade-d'],[60,'D',1.0,'grade-d'],[0,'F',0.0,'grade-f'],
  ];
  for (const [min, letter, points, cls] of map) {
    if (val >= min) return { letter, points, cls };
  }
  return { letter:'F', points:0.0, cls:'grade-f' };
}
</script>

</body>
</html>