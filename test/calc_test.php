<?php
// GradeIQ calculation tests (GE-16)
// Run in the terminal: C:\xampp\php\php.exe test\calc_test.php
require __DIR__ . '/../gpa/bootstrap.php';

// $name says in plain words what the test checks; the ID in brackets links it to the docs
function check(string $name, float $expected, float $actual): void {
    $ok = abs($expected - $actual) < 0.005;
    echo ($ok ? 'PASS ' : 'FAIL ') . "$name: expected $expected, got $actual\n";
}

// HG-01 (= PLAN T-01): one course failed
$sem1 = [
    ['credits' => 5, 'grade_points' => 4],
    ['credits' => 4, 'grade_points' => 5],
    ['credits' => 6, 'grade_points' => 3],
    ['credits' => 3, 'grade_points' => 1],   // failed
];
check('Semester average leaves out one failed course (HG-01)', 3.87, calcGPA($sem1, 'hu_5'));

// HG-02: two courses failed
$sem2 = [
    ['credits' => 5, 'grade_points' => 4],
    ['credits' => 4, 'grade_points' => 5],
    ['credits' => 6, 'grade_points' => 1],   // failed
    ['credits' => 3, 'grade_points' => 1],   // failed
];
check('Semester average leaves out two failed courses (HG-02)', 4.44, calcGPA($sem2, 'hu_5'));

// HG-09: overall average across two semesters (never an average of averages)
$semA = [
    ['credits' => 5, 'grade_points' => 4],
    ['credits' => 5, 'grade_points' => 5],
];                                            // semester average 4.50
$semB = [
    ['credits' => 4, 'grade_points' => 3],
    ['credits' => 6, 'grade_points' => 1],    // failed
];                                            // semester average 3.00
check('Overall average adds up all semesters, not their averages (HG-09)', 4.07, calcGPA(array_merge($semA, $semB), 'hu_5'));

// HG-10: credits earned count passed courses only (a failed course earns none, D-02)
check('Credits earned skip one failed course (HG-10a)', 15, creditsEarned($sem1, 'hu_5'));                     // 5 + 4 + 6; the failed 3 earn nothing
check('Credits earned skip two failed courses (HG-10b)', 9,  creditsEarned($sem2, 'hu_5'));                    // 5 + 4
check('Credits earned add up all semesters (HG-10c)', 14, creditsEarned(array_merge($semA, $semB), 'hu_5'));   // 5 + 5 + 4

// Like check(), but for answers that aren't plain numbers (null, whole numbers):
// they must be exactly the same value AND the same type (===)
function checkSame(string $name, $expected, $actual): void {
    $ok = $expected === $actual;
    echo ($ok ? 'PASS ' : 'FAIL ') . "$name: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n";
}

// Like check(), but strict: the numbers must match exactly (up to tiny computer noise)
function checkExact(string $name, float $expected, float $actual): void {
    $ok = abs($expected - $actual) < 0.0000001;
    echo ($ok ? 'PASS ' : 'FAIL ') . "$name: expected $expected, got $actual\n";
}

// GE-08: the calculation keeps the exact value; rounding happens only on screen
$thirds = [
    ['credits' => 3, 'grade_points' => 5],
    ['credits' => 3, 'grade_points' => 4],
    ['credits' => 3, 'grade_points' => 4],
];                                            // 39 ÷ 9 = 4.3333…
checkExact('Average is kept exact, not rounded inside the calculation (GE-08)', 39 / 9, calcGPA($thirds, 'hu_5'));

// GE-07: nothing to average gives "no average" (null), never a fake 0.00
$onlyFailed = [
    ['credits' => 4, 'grade_points' => 1],   // failed
    ['credits' => 2, 'grade_points' => 1],   // failed
];
echo (calcGPA($onlyFailed, 'hu_5') === null ? 'PASS ' : 'FAIL ')
   . "Only failed courses give no average, not 0.00 (GE-07)\n";
echo (calcGPA([], 'hu_5') === null ? 'PASS ' : 'FAIL ')
   . "No courses at all give no average, not 0.00 (GE-07)\n";

// GE-04: a Hungarian grade must be exactly one of 1, 2, 3, 4, 5 (as typed in the form).
// validHuGrade() gives back the whole number, or null if the input isn't a real grade.
// While validHuGrade() doesn't exist yet, every test here reports FAIL instead of crashing.
$grade = fn($raw) => function_exists('validHuGrade') ? validHuGrade($raw) : 'validHuGrade() does not exist yet';
checkSame('Grade 3 is accepted as the whole number 3 (GE-04)', 3, $grade('3'));
checkSame('Grade 1 (failed) is accepted (GE-04)', 1, $grade('1'));
checkSame('Grade 4.5 is rejected: no half grades (GE-04)', null, $grade('4.5'));
checkSame('Grade 7 is rejected, not turned into 5 (GE-04)', null, $grade('7'));
checkSame('Grade 0 is rejected, not turned into a fail (GE-04)', null, $grade('0'));
checkSame('An empty grade is not a 1–5 grade (GE-04; it means "Not Yet", checked by isNotYetGrade)', null, $grade(''));
checkSame('Text instead of a grade is rejected (GE-04)', null, $grade('abc'));

// GE-05: course credits follow D-08: whole numbers 0–99; 31–99 need "Are you sure?"; anything else refused.
// validCourseCredits() gives back the whole number, or null if refused.
// creditsNeedConfirm() answers true for 31–99 (unusual), false otherwise.
// While they don't exist yet, these tests report FAIL instead of crashing.
$credits = fn($raw) => function_exists('validCourseCredits') ? validCourseCredits($raw) : 'validCourseCredits() does not exist yet';
$confirm = fn($c) => function_exists('creditsNeedConfirm') ? creditsNeedConfirm($c) : 'creditsNeedConfirm() does not exist yet';
checkSame('Credits 0 are accepted, for a course like PE (GE-05)', 0, $credits('0'));
checkSame('Normal credits are accepted (GE-05)', 6, $credits('6'));
checkSame('Credits 30 are accepted (GE-05)', 30, $credits('30'));
checkSame('Credits 30 are saved without asking (GE-05)', false, $confirm(30));
checkSame('Credits 31 are accepted (GE-05)', 31, $credits('31'));
checkSame('Credits 31 need "Are you sure?" (GE-05)', true, $confirm(31));
checkSame('Credits 99 are accepted (GE-05)', 99, $credits('99'));
checkSame('Credits 99 need "Are you sure?" (GE-05)', true, $confirm(99));
checkSame('Credits 100 are refused, not saved (GE-05; fixes F-20)', null, $credits('100'));
checkSame('Credits 2.5 are refused, not rounded down (GE-05)', null, $credits('2.5'));
checkSame('Negative credits are refused (GE-05)', null, $credits('-1'));
checkSame('Empty credits are refused (GE-05)', null, $credits(''));
checkSame('Text instead of credits is refused (GE-05)', null, $credits('abc'));

// GE-05: "Yes, 43 Credits" confirms 43 only. creditsConfirmed() answers true only when the
// confirmation names exactly the credits being saved (a changed number must be asked again).
$confirmed = fn($c, $raw) => function_exists('creditsConfirmed') ? creditsConfirmed($c, $raw) : 'creditsConfirmed() does not exist yet';
checkSame('Confirming 43 credits saves 43 (GE-05)', true, $confirmed(43, '43'));
checkSame('Confirming 43 does not save 44: asked again (GE-05)', false, $confirmed(44, '43'));
checkSame('A plain "yes" (1) does not confirm 43 (GE-05)', false, $confirmed(43, '1'));
checkSame('No confirmation does not confirm 43 (GE-05)', false, $confirmed(43, ''));

// GE-06: a 0-credit course (e.g. PE) counts as completed but changes no average and no credits.
// HG-03: the HG-01 semester plus a 0-credit course graded 5 must give exactly the same numbers.
$withPE = array_merge($sem1, [['credits' => 0, 'grade_points' => 5]]);
checkExact('A 0-credit course does not change the average (HG-03)', calcGPA($sem1, 'hu_5'), calcGPA($withPE, 'hu_5'));
checkSame('A 0-credit course does not change credits earned (HG-03)', creditsEarned($sem1, 'hu_5'), creditsEarned($withPE, 'hu_5'));
checkSame('A passed 0-credit course counts as completed, not failed (GE-06)', false, isFailed(['credits' => 0, 'grade_points' => 5], true));

// HG-05: with only 0-credit courses there is nothing to average: "No graded credits yet", never 0.00
$onlyZero = [
    ['credits' => 0, 'grade_points' => 5],
    ['credits' => 0, 'grade_points' => 4],
];
checkSame('Only 0-credit courses give no average, not 0.00 (HG-05)', null, calcGPA($onlyZero, 'hu_5'));
checkSame('Only 0-credit courses earn 0 credits (HG-05)', 0, creditsEarned($onlyZero, 'hu_5'));

// GE-04 part 2 ("Not Yet"): a course with no grade yet is IN PROGRESS. Its grade is empty (null).
// It never changes a Final number: not in the average, no credits earned, not failed.
// While the new functions don't exist yet, their tests report FAIL instead of crashing.
$notYet   = ['credits' => 6, 'grade_points' => null];   // 6 credits, no grade yet
$withProg = array_merge($sem1, [$notYet]);
$inProg   = fn($s) => function_exists('isInProgress') ? isInProgress($s) : 'isInProgress() does not exist yet';
$progCr   = fn($list) => function_exists('creditsInProgress') ? creditsInProgress($list) : 'creditsInProgress() does not exist yet';
checkExact('A course in progress does not change the average (GE-04)', calcGPA($sem1, 'hu_5'), calcGPA($withProg, 'hu_5'));
checkSame('A course in progress earns no credits yet (GE-04)', creditsEarned($sem1, 'hu_5'), creditsEarned($withProg, 'hu_5'));
checkSame('A course in progress is not failed (GE-04)', false, isFailed($notYet, true));
checkSame('A course with no grade counts as in progress (GE-04)', true, $inProg($notYet));
checkSame('A graded course does not count as in progress (GE-04)', false, $inProg(['credits' => 3, 'grade_points' => 1]));
checkSame('Credits in progress add up (6 + 4) (GE-04)', 10, $progCr([$notYet, ['credits' => 4, 'grade_points' => null], ['credits' => 5, 'grade_points' => 4]]));
checkSame('Only courses in progress give no average, not 0.00 (GE-04)', null, calcGPA([$notYet], 'hu_5'));

// GE-04 part 2: the form's "Not Yet" button sends an empty grade. isNotYetGrade() says whether the
// grade sent means "Not Yet" (true) or must be checked as a 1–5 grade (false).
$notYetSent = fn($raw) => function_exists('isNotYetGrade') ? isNotYetGrade($raw) : 'isNotYetGrade() does not exist yet';
checkSame('An empty grade means Not Yet (GE-04)', true, $notYetSent(''));
checkSame('A grade of only spaces means Not Yet (GE-04)', true, $notYetSent('  '));
checkSame('No grade sent at all means Not Yet (GE-04)', true, $notYetSent(null));
checkSame('Grade 4 is not Not Yet (GE-04)', false, $notYetSent('4'));
checkSame('Grade 0 is not Not Yet: it is a wrong grade and is refused (GE-04)', false, $notYetSent('0'));
