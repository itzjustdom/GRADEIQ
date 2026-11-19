<?php
session_start(['cookie_httponly' => true]);

// ── D-04 SWITCH: US 4.0 scale ──
// false = hidden: Settings offers only Hungarian 1–5 and new accounts start on it.
// true  = shown again: Settings offers both scales and new accounts start on US.
// This is the only line you need to change. The US code stays in the files.
const SHOW_US_SCALE = false;

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8',
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $e) {
            die('Database connection failed: ' . $e->getMessage());
        }
    }
    return $pdo;
}

function percentToPoints(float $pct, string $system = 'us_4'): float {
    if ($system === 'hu_5') {
        // Hungary: grade is entered as 1-5 directly, not percentage
        if ($pct >= 5) return 5.0;
        if ($pct >= 4) return 4.0;
        if ($pct >= 3) return 3.0;
        if ($pct >= 2) return 2.0;
        return 1.0;
    }
    // US 4.0 scale
    if ($pct >= 97) return 4.0;
    if ($pct >= 93) return 4.0;
    if ($pct >= 90) return 3.7;
    if ($pct >= 87) return 3.3;
    if ($pct >= 83) return 3.0;
    if ($pct >= 80) return 2.7;
    if ($pct >= 77) return 2.3;
    if ($pct >= 73) return 2.0;
    if ($pct >= 70) return 1.7;
    if ($pct >= 67) return 1.3;
    if ($pct >= 60) return 1.0;
    return 0.0;
}


function percentToLetter(float $pct, string $system = 'us_4'): string {
   if ($system === 'hu_5') {
        if ($pct >= 5) return 'A ';
        if ($pct >= 4) return 'B ';
        if ($pct >= 3) return 'C ';
        if ($pct >= 2) return 'D ';
        return 'Fail (1)';
    }


    if ($pct >= 97) return 'A+';
    if ($pct >= 93) return 'A';
    if ($pct >= 90) return 'A-';
    if ($pct >= 87) return 'B+';
    if ($pct >= 83) return 'B';
    if ($pct >= 80) return 'B-';
    if ($pct >= 77) return 'C+';
    if ($pct >= 73) return 'C';
    if ($pct >= 70) return 'C-';
    if ($pct >= 67) return 'D+';
    if ($pct >= 60) return 'D';
    return 'F';
}

function calcGPA(array $subjects, string $gradingSystem): float {
    $totalPoints = 0; $totalCredits = 0;
    foreach ($subjects as $s) {
        if($gradingSystem === 'hu_5' && $s['grade_points'] <= 1) continue;
        $totalPoints  += $s['grade_points'] * $s['credits'];
        $totalCredits += $s['credits'];
    }
    return $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0.0;
}

// Credits earned: credits of passed courses only (a failed course earns none, D-02).
// Hungarian scale: grade 2–5 passes. Hidden US scale: anything above 0 (F) passes.
function creditsEarned(array $subjects, string $gradingSystem): int {
    $earned = 0;
    foreach ($subjects as $s) {
        $passed = $gradingSystem === 'hu_5' ? $s['grade_points'] > 1 : $s['grade_points'] > 0;
        if ($passed) $earned += (int)$s['credits'];
    }
    return $earned;
}

// Escape text for HTML (course and semester names, username). Shared by every page.
function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// Hungarian word for a 1–5 grade
function huWord(int $g): string {
    return [5 => 'jeles', 4 => 'jó', 3 => 'közepes', 2 => 'elégséges', 1 => 'elégtelen'][$g] ?? '';
}

// A failed course: 1 (elégtelen) on the Hungarian scale, F on the hidden US scale
function isFailed(array $s, bool $isHu): bool {
    return $isHu ? (int)$s['grade_points'] <= 1 : trim((string)$s['letter_grade']) === 'F';
}

// The grade field in the add and edit rows: 5–1 buttons (Hungarian) or a % box (old US accounts).
// No "Not Yet" yet: an empty grade would be saved as a fail (Grade Engine phase 4, GE-04).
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

// The student's semesters, newest first (the sidebar order of D-14).
// Interim until D-13 adds academic year + half: newest = created last.
function userSemesters(PDO $db, int $userId): array {
    $stmt = $db->prepare('SELECT * FROM semesters WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// The current semester's id. Interim until D-13's "Make Current":
// the newest semester. 0 when the student has none.
function currentSemesterId(array $semesters): int {
    return empty($semesters) ? 0 : (int)$semesters[0]['id'];
}

function neededGrade(float $targetGPA, array $subjects, int $remainingCredits, $system = 'us_4'): ?float {
    $currentPoints = 0; $currentCredits = 0;
    foreach ($subjects as $s) {
        $currentPoints  += $s['grade_points'] * $s['credits'];
        $currentCredits += $s['credits'];
    }
    if ($remainingCredits <= 0) return null;
    $totalCredits = $currentCredits + $remainingCredits;
    $neededPoints = ($targetGPA * $totalCredits - $currentPoints) / $remainingCredits;
if ($system === 'hu_5') {
        return round(min(max($neededPoints, 1), 5), 2);
    }

    return round(min(max($neededPoints * 25, 0), 100), 1);
}

function requireLogin() {
    if (empty($_SESSION['user_id'])) {
        header('Location: auth.php');
        exit;
    }
}

function requireGuest() {
    if (!empty($_SESSION['user_id'])){
        header('Location: dash.php');
        exit;
    }
}

?>