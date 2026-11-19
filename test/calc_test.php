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
