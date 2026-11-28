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

// The grade sent by the add or edit form.
// Hungarian scale (GE-04, 20 Nov 2026): exactly 1–5, or null = refused, never quietly changed.
// Hidden US scale (D-04): unchanged, a percentage kept within 0–100.
function postedGrade(string $gradingSystem): ?float {
    if ($gradingSystem === 'hu_5') {
        $g = validHuGrade($_POST['grade_pct'] ?? '');
        return $g === null ? null : (float)$g;
    }
    return min(100, max(0, (float)($_POST['grade_pct'] ?? 0)));
}

// GE-04 part 2 (20 Nov 2026): did the student pick "Not Yet"? Hungarian scale only;
// the hidden US scale keeps its required % box. A Not Yet course is saved with an
// empty grade (grade_pct, letter_grade and grade_points all NULL) = in progress.
function postedNotYet(string $gradingSystem): bool {
    return $gradingSystem === 'hu_5' && isNotYetGrade($_POST['grade_pct'] ?? '');
}

// GE-05 (D-08): 31–99 credits are saved only after "Are you sure?".
// The first time, nothing is saved: what the student typed is kept in the session
// for ONE page load, and the page shows the question with the form refilled.
// "Yes, N Credits" sends the same form again with confirm_credits=N; it only counts
// when N matches the credits sent (creditsConfirmed), so a changed number is asked again.
function holdForCreditCheck(string $form, int $semId, int $subId, string $subName, int $credits): void {
    $_SESSION['credit_check'] = [
        'form'        => $form,                  // 'add' or 'edit'
        'semester_id' => $semId,
        'subject_id'  => $subId,                 // 0 when adding
        'sub_name'    => $subName,
        'credits'     => $credits,
        'grade_pct'   => (string)($_POST['grade_pct'] ?? ''),
    ];
}

// Add subject
if (isset($_POST['add_subject'])) {
    $semId   = (int)$_POST['semester_id'];
    $subName = trim($_POST['sub_name'] ?? '');
    $credits = validCourseCredits($_POST['credits'] ?? '');   // GE-05: whole number 0–99, else null
    $notYet  = postedNotYet($gradingSystem);                  // GE-04 part 2: Not Yet = in progress
    $pct     = $notYet ? null : postedGrade($gradingSystem);
    $back    = courseReturnUrl($db, $userId, $semId);
    if ((!$notYet && $pct === null) || $credits === null) {   // GE-04 / GE-05: not a real grade or credits, so nothing is saved
        header('Location: ' . $back);
        exit;
    }
    if (creditsNeedConfirm($credits) && !creditsConfirmed($credits, $_POST['confirm_credits'] ?? '') && $subName !== '') {
        holdForCreditCheck('add', $semId, 0, $subName, $credits);   // GE-05: ask first
        header('Location: ' . $back . '#add-course');
        exit;
    }
    $points  = $notYet ? null : percentToPoints($pct, $gradingSystem);   // Not Yet: all three stay empty
    $letter  = $notYet ? null : percentToLetter($pct, $gradingSystem);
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
    $credits = validCourseCredits($_POST['credits'] ?? '');   // GE-05: whole number 0–99, else null
    $notYet  = postedNotYet($gradingSystem);                  // GE-04 part 2 / D-16: a grade can go back to Not Yet
    $pct     = $notYet ? null : postedGrade($gradingSystem);
    $gradeOk = $notYet || $pct !== null;
    $back    = courseReturnUrl($db, $userId, $semId);
    // GE-05: 31–99 credits, not yet confirmed: reopen this course's edit row with the question
    if ($subName !== '' && $gradeOk && $credits !== null
        && creditsNeedConfirm($credits) && !creditsConfirmed($credits, $_POST['confirm_credits'] ?? '')) {
        holdForCreditCheck('edit', $semId, $subId, $subName, $credits);
        $sep = strpos($back, '?') === false ? '?' : '&';
        header('Location: ' . $back . $sep . 'edit=' . $subId . '#subject-form');
        exit;
    }
    // New 2026-11-19 (F-19): a blank name is not saved; the course keeps its old name.
    // New 2026-11-20 (GE-04, GE-05): a grade that isn't 1–5, or credits that aren't 0–99, are not saved either.
    // New 2026-11-20 (GE-04 part 2): Not Yet saves the grade as empty (in progress).
    if ($subName !== '' && $gradeOk && $credits !== null) {
        $points  = $notYet ? null : percentToPoints($pct, $gradingSystem);
        $letter  = $notYet ? null : percentToLetter($pct, $gradingSystem);
        $stmt = $db->prepare('UPDATE subjects SET name=?,credits=?,grade_pct=?,letter_grade=?,grade_points=? WHERE id=? AND user_id=?');
        $stmt->execute([$subName, $credits, $pct, $letter, $points, $subId, $userId]);
    }
    header('Location: ' . $back);
    exit;
}
