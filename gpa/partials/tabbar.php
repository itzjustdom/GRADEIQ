<?php
/* PHONE TAB BAR — shared by dash.php, semesters.php, semester.php and
   settings.php (D-14): Dashboard · Semesters · Settings. Help lives in
   Settings and the sidebar. Needs $navPage (see sidebar.php). */
if (!function_exists('h')) { http_response_code(404); exit; }   // opened directly, not included by a page
$here = ' aria-current="page"';
?>
<nav class="tabbar liquid is-interactive" aria-label="GradeIQ">
  <a href="dash.php"<?= $navPage === 'dash' ? $here : '' ?>><i class="fa-solid fa-chart-simple" aria-hidden="true"></i>Dashboard</a>
  <a href="semesters.php"<?= in_array($navPage, ['semesters', 'semester'], true) ? $here : '' ?>><i class="fa-solid fa-layer-group" aria-hidden="true"></i>Semesters</a>
  <a href="settings.php"<?= $navPage === 'settings' ? $here : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i>Settings</a>
</nav>
