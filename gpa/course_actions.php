<?php
/* COURSE FORMS — shared by dash.php and semester.php (D-14: both pages
   show the same course rows). Moved here from dash.php on 2026-11-19;
   the logic is unchanged except where marked.

   The page sets before including it: $db, $userId, $gradingSystem, $defaultCredits.
   Every form sends a hidden "back" field: 'semester' returns to that
   semester's page, anything else to the Dashboard (a fixed list, so a
   tampered value can't send the browser anywhere else).
   Every handler ends with a redirect (Post/Redirect/Get, F-34). */
if (!isset($db, $userId)) { http_response_code(404); exit; }   // opened directly, not included by a page

// Where to go after saving: the semester page (only for the student's own semester) or the Dashboard
function courseReturnUrl(PDO $db, int $userId, int $semId): string {
    if (($_POST['back'] ?? '') === 'semester' && $semId) {
        $stmt = $db->prepare('SELECT id FROM semesters WHERE id = ? AND user_id = ?');
        $stmt->execute([$semId, $userId]);
        if ($stmt->fetch()) return 'semester.php?id=' . $semId;
    }
    return 'dash.php';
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
    $stmt = $db->prepare('SELECT id FROM semesters WHERE id = ? AND user_id = ?');
    $stmt->execute([$semId, $userId]);
    $ownSemester = $stmt->fetch();
    if ($subName !== '' && $ownSemester) {
        $stmt = $db->prepare('INSERT INTO subjects (user_id,semester_id,name,credits,grade_pct,letter_grade,grade_points) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([$userId, $semId, $subName, $credits, $pct, $letter, $points]);
    }
    header('Location: ' . courseReturnUrl($db, $userId, $semId));
    exit;
}

// Delete subject
if (isset($_POST['delete_subject'])) {
    $semId = (int)$_POST['semester_id'];
    $subId = (int)$_POST['subject_id'];
    $db->prepare('DELETE FROM subjects WHERE id = ? AND user_id = ?')->execute([$subId, $userId]);
    header('Location: ' . courseReturnUrl($db, $userId, $semId));
    exit;
}

// Edit subject
if (isset($_POST['edit_subject'])) {
    $semId   = (int)$_POST['semester_id'];
    $subId   = (int)$_POST['subject_id'];
    $subName = trim($_POST['sub_name'] ?? '');
    $credits = max(1, (int)($_POST['credits'] ?? $defaultCredits));
    $pct     = $gradingSystem === 'hu_5'
               ? min(5, max(1, (float)($_POST['grade_pct'] ?? 1)))
               : min(100, max(0, (float)($_POST['grade_pct'] ?? 0)));
    $points  = percentToPoints($pct, $gradingSystem);
    $letter  = percentToLetter($pct, $gradingSystem);
    // New 2026-11-19 (F-19): a blank name is not saved; the course keeps its old name
    if ($subName !== '') {
        $stmt = $db->prepare('UPDATE subjects SET name=?,credits=?,grade_pct=?,letter_grade=?,grade_points=? WHERE id=? AND user_id=?');
        $stmt->execute([$subName, $credits, $pct, $letter, $points, $subId, $userId]);
    }
    header('Location: ' . courseReturnUrl($db, $userId, $semId));
    exit;
}
