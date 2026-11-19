<?php
/* COURSE ROWS — shared by dash.php (current semester) and semester.php
   (D-14: "both pages print the same course rows"). Design: baseuigpa,
   css/10-grades.css §4–5.

   The page sets before including it:
     $listCourses    the semester's courses (rows from `subjects`)
     $listSemId      the semester's id
     $listSemName    the semester's name (for the add row's hidden heading)
     $listBack       'dash' or 'semester': where the forms return after saving
     $listEditId     the id of the course being edited (semester page, ?edit=), else 0
     $listShowAdd    true to show the "add a course" row
     $isHu, $defaultCredits
   Editing always happens on the semester page: "Edit Course" links there,
   also from the Dashboard (HANDOFF.md, step 1). */
if (!function_exists('h')) { http_response_code(404); exit; }   // opened directly, not included by a page

$semUrl   = 'semester.php?id=' . (int)$listSemId;
$backUrl  = $listBack === 'semester' ? $semUrl : 'dash.php';
$graded   = count($listCourses);
?>
          <?php if ($graded): ?>
          <h3 class="list-h">Graded · <?= $graded ?></h3>
          <ul>
            <?php /* list-only variable names: an included file shares the page's variables */ ?>
            <?php foreach ($listCourses as $c):
              $cid    = (int)$c['id'];
              $failed = isFailed($c, $isHu);
              $grade  = (int)$c['grade_points'];
            ?>
            <?php if ($listEditId === $cid): ?>
            <!-- Editing this course (semester.php?id=…&edit=…#subject-form): the row opens in place -->
            <li class="row is-editing" id="subject-form">
              <div class="row-name"><b>Edit <?= h($c['name']) ?></b></div>
              <form method="POST" class="row-act" aria-label="Edit <?= h($c['name']) ?>">
                <input type="hidden" name="back" value="<?= h($listBack) ?>">
                <input type="hidden" name="semester_id" value="<?= (int)$listSemId ?>">
                <input type="hidden" name="subject_id" value="<?= $cid ?>">
                <div class="add-form">
                  <div class="field"><label for="ed-sub_name">Course name</label><input class="input" type="text" id="ed-sub_name" name="sub_name" required maxlength="100" value="<?= h($c['name']) ?>"></div>
                  <div class="field"><label for="ed-credits">Credits</label><input class="input input-num" type="number" id="ed-credits" name="credits" min="1" max="30" step="1" inputmode="numeric" value="<?= (int)$c['credits'] ?>" required></div>
                  <?= gradeField('ed', $isHu, $isHu ? $grade : $c['grade_pct']) ?>
                  <div class="edit-actions">
                    <a class="btn btn-gray" href="<?= $semUrl ?>">Cancel</a>
                    <button type="submit" name="edit_subject" class="btn btn-primary">Save Changes</button>
                    <p class="edit-note">If you retook it, enter the latest result. <a class="unconfirmed" href="guide.html#rules">Check your TVSZ</a></p>
                  </div>
                </div>
              </form>
            </li>
            <?php else: ?>
            <li class="row">
              <div class="row-name"><b><?= h($c['name']) ?></b><span><?= (int)$c['credits'] ?> <?= (int)$c['credits'] === 1 ? 'credit' : 'credits' ?></span></div>
              <div class="row-state">
                <?php if ($failed): ?>
                <span class="status status-failed"><i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>Failed<span class="retake">Still to pass · 0 credits earned</span></span>
                <?php else: ?>
                <span class="status status-done"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Completed</span>
                <?php endif; ?>
              </div>
              <div class="row-act">
                <?php if ($isHu): ?>
                <span class="grade<?= $failed ? ' is-failed' : '' ?>"><b><?= $grade ?></b><span lang="hu"><?= huWord($grade) ?></span></span>
                <?php else: ?>
                <span class="grade<?= $failed ? ' is-failed' : '' ?>"><b><?= h(trim($c['letter_grade'])) ?></b><span><?= number_format((float)$c['grade_pct'], 1) ?>%</span></span>
                <?php endif; ?>
              </div>
              <details class="pop row-more">
                <summary class="icon-btn" aria-label="More for <?= h($c['name']) ?>"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></summary>
                <div class="liquid pop-panel">
                  <a class="menu-item" href="<?= $semUrl ?>&amp;edit=<?= $cid ?>#subject-form"><i class="fa-solid fa-pen" aria-hidden="true"></i>Edit Course</a>
                  <hr class="menu-sep">
                  <details class="pop confirm">
                    <summary class="menu-item is-destructive"><i class="fa-solid fa-trash" aria-hidden="true"></i>Delete Course…</summary>
                    <div class="confirm-box">
                      <p>Delete <strong><?= h($c['name']) ?></strong>? <?= $failed ? 'It also leaves "Still to pass".' : 'Its grade and credits leave your averages.' ?> You can't undo this.</p>
                      <form method="POST" class="confirm-actions">
                        <input type="hidden" name="back" value="<?= h($listBack) ?>">
                        <input type="hidden" name="subject_id" value="<?= $cid ?>">
                        <input type="hidden" name="semester_id" value="<?= (int)$listSemId ?>">
                        <a class="btn btn-gray btn-sm" href="<?= $backUrl ?>" data-close>Keep Course</a>
                        <button type="submit" name="delete_subject" class="btn btn-destructive btn-sm">Delete Course</button>
                      </form>
                    </div>
                  </details>
                </div>
              </details>
            </li>
            <?php endif; ?>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>

          <?php if ($listShowAdd && !$listEditId): ?>
          <div class="add-row" id="add-course">
            <form method="POST" class="add-form" aria-labelledby="add-h">
              <h3 class="sr-only" id="add-h">Add a course to <?= h($listSemName) ?></h3>
              <input type="hidden" name="back" value="<?= h($listBack) ?>">
              <input type="hidden" name="semester_id" value="<?= (int)$listSemId ?>">
              <div class="field">
                <label for="add-sub_name">New course</label>
                <input class="input" type="text" id="add-sub_name" name="sub_name" required maxlength="100" autocomplete="off" placeholder="Course name">
              </div>
              <div class="field">
                <label for="add-credits">Credits</label>
                <input class="input input-num" type="number" id="add-credits" name="credits" min="1" max="30" step="1" inputmode="numeric" value="<?= (int)$defaultCredits ?>" required>
              </div>
              <?= gradeField('add', $isHu) ?>
              <button type="submit" name="add_subject" class="btn btn-primary">Add Course</button>
            </form>
          </div>
          <?php endif; ?>
