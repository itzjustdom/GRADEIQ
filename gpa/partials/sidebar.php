<?php
/* SIDEBAR (tablet and desktop) — shared by dash.php, semesters.php,
   semester.php and settings.php (D-14). Design: baseuigpa, 09-app-layout.css §2.

   The page sets these before including it:
     $semesters    the student's semesters, newest first (userSemesters())
     $currentSemId the current semester's id (currentSemesterId())
     $navPage      'dash' | 'semesters' | 'semester' | 'settings'
     $openSemId    on semester.php: the semester shown; elsewhere 0
     $navName      the username shown at the bottom

   Owner's tweak (15 Nov 2026): Log Out is a small grey button, not a link. */
if (!function_exists('h')) { http_response_code(404); exit; }   // opened directly, not included by a page
$openSemId = $openSemId ?? 0;
$here = ' aria-current="page"';
?>
  <nav class="sidebar liquid is-thick" aria-label="GradeIQ">
    <div class="sb-brand"><a class="wordmark" href="dash.php">Grade<span>IQ</span></a></div>
    <div class="sb-group">
      <a class="sb-link" href="dash.php"<?= $navPage === 'dash' ? $here : '' ?>><i class="fa-solid fa-chart-simple" aria-hidden="true"></i>Dashboard</a>
      <a class="sb-link" href="settings.php"<?= $navPage === 'settings' ? $here : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i>Settings</a>
      <a class="sb-link" href="guide.html"><i class="fa-solid fa-circle-question" aria-hidden="true"></i>Help</a>
    </div>
    <div class="sb-group">
      <h2 class="sb-h"><a href="semesters.php" id="sb-sem-h"<?= $navPage === 'semesters' ? $here : '' ?>>Semesters</a></h2>
      <ul aria-labelledby="sb-sem-h">
        <?php /* own variable names ($sbSem, $sbId): an included file shares the page's
                 variables, so reusing e.g. $sem would overwrite the page's own $sem */ ?>
        <?php foreach ($semesters as $sbSem): $sbId = (int)$sbSem['id']; ?>
        <li><a class="sb-link" href="semester.php?id=<?= $sbId ?>"<?= $sbId === (int)$openSemId ? $here : '' ?>><?= h($sbSem['name']) ?><?php if ($sbId === (int)$currentSemId): ?> <span class="sb-meta">Current</span><?php endif; ?></a></li>
        <?php endforeach; ?>
      </ul>
      <a class="sb-link is-add" href="semesters.php#add-semester"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add Semester</a>
    </div>
    <div class="sb-who"><i class="fa-solid fa-circle-user" aria-hidden="true"></i><span><?= h($navName) ?></span><a class="btn btn-gray btn-sm" href="logout.php">Log Out</a></div>
  </nav>
