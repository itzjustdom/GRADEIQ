<?php
// GradeIQ calculation tests (GE-16)
// Run in the terminal: C:\xampp\php\php.exe test\calc_test.php
require __DIR__ . '/../gpa/bootstrap.php';

function check(string $id, float $expected, float $actual): void {
    $ok = abs($expected - $actual) < 0.005;
    echo ($ok ? 'PASS ' : 'FAIL ') . "$id: expected $expected, got $actual\n";
}

// HG-01 (= PLAN T-01): one course failed
$sem1 = [
    ['credits' => 5, 'grade_points' => 4],
    ['credits' => 4, 'grade_points' => 5],
    ['credits' => 6, 'grade_points' => 3],
    ['credits' => 3, 'grade_points' => 1],   // failed
];
check('HG-01', 3.87, calcGPA($sem1, 'hu_5'));

// HG-02: two courses failed
$sem2 = [
    ['credits' => 5, 'grade_points' => 4],
    ['credits' => 4, 'grade_points' => 5],
    ['credits' => 6, 'grade_points' => 1],   // failed
    ['credits' => 3, 'grade_points' => 1],   // failed
];
check('HG-02', 4.44, calcGPA($sem2, 'hu_5'));

// HG-09: overall average across two semesters (never an average of averages)
$semA = [
    ['credits' => 5, 'grade_points' => 4],
    ['credits' => 5, 'grade_points' => 5],
];                                            // semester average 4.50
$semB = [
    ['credits' => 4, 'grade_points' => 3],
    ['credits' => 6, 'grade_points' => 1],    // failed
];                                            // semester average 3.00
check('HG-09', 4.07, calcGPA(array_merge($semA, $semB), 'hu_5'));
