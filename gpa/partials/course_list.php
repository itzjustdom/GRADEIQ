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
     $listCheck      what course_actions.php held for "Are you sure?" (31–99 credits, GE-05),
                     read once from the session by the page; null when there's nothing to ask
     $isHu, $defaultCredits
   Editing always happens on the semester page: "Edit Course" links there,
   also from the Dashboard (HANDOFF.md, step 1). */
if (!function_exists('h')) { http_response_code(404); exit; }   // opened directly, not included by a page

$semUrl   = 'semester.php?id=' . (int)$listSemId;
$backUrl  = $listBack === 'semester' ? $semUrl : 'dash.php';

// GE-04 part 2: two groups, as in the design: courses in progress first (they still need a grade),
// then graded ones. List-only names, because an included file shares the page's variables.
$listProg   = array_values(array_filter($listCourses, fn($c) => isInProgress($c)));
$listGraded = array_values(array_filter($listCourses, fn($c) => !isInProgress($c)));

// GE-05: the held values belong to this list's add row, or to the course being edited
$chk       = $listCheck ?? null;
$addCheck  = ($chk && $chk['form'] === 'add' && (int)$chk['semester_id'] === (int)$listSemId) ? $chk : null;
$editCheck = ($chk && $chk['form'] === 'edit' && $listEditId && (int)$chk['subject_id'] === $listEditId) ? $chk : null;
?>
          <?php foreach ([['In progress', $listProg], ['Graded', $listGraded]] as [$listGroupName, $listGroup]):
                  if (!$listGroup) continue; ?>
          <h3 class="list-h"><?= $listGroupName ?> · <?= count($listGroup) ?></h3>
          <ul>
            <?php foreach ($listGroup as $c):
              $cid    = (int)$c['id'];
              $prog   = isInProgress($c);                       // GE-04 part 2: no grade yet
              $failed = isFailed($c, $isHu);
              $grade  = $prog ? null : (int)$c['grade_points'];
            ?>
            <?php if ($listEditId === $cid): ?>
            <!-- Editing this course (semester.php?id=…&edit=…#subject-form): the row opens in place -->
            <li class="row is-editing" id="subject-form">
              <div class="row-name"><b>Edit <?= h($c['name']) ?></b></div>
              <form method="POST" class="row-act" aria-label="Edit <?= h($c['name']) ?>">
                <input type="hidden" name="back" value="<?= h($listBack) ?>">
                <input type="hidden" name="semester_id" value="<?= (int)$listSemId ?>">
                <input type="hidden" name="subject_id" value="<?= $cid ?>">
                <?php /* GE-05: after "Are you sure?", the row is refilled with what was typed */ ?>
                <div class="add-form">
                  <div class="field"><label for="ed-sub_name">Course name</label><input class="input" type="text" id="ed-sub_name" name="sub_name" required maxlength="100" value="<?= h($editCheck ? $editCheck['sub_name'] : $c['name']) ?>"></div>
                  <div class="field"><label for="ed-credits">Credits</label><input class="input input-num" type="number" id="ed-credits" name="credits" min="0" max="99" step="1" inputmode="numeric" value="<?= $editCheck ? (int)$editCheck['credits'] : (int)$c['credits'] ?>" required<?= $editCheck ? ' aria-describedby="credit-check"' : '' ?>></div>
                  <?= gradeField('ed', $isHu, $editCheck ? $editCheck['grade_pct'] : ($isHu ? $grade : $c['grade_pct'])) ?>
                  <div class="edit-actions">
                    <a class="btn btn-gray" href="<?= $semUrl ?>">Cancel</a>
                    <button type="submit" name="edit_subject" class="btn btn-primary">Save Changes</button>
                    <p class="edit-note">If you retook it, enter the latest result. <a class="unconfirmed" href="guide.html#rules">Check your TVSZ</a></p>
                  </div>
                </div>
                <?php if ($editCheck): ?>
                <!-- GE-05 (D-08): 31–99 credits are saved only after this check -->
                <div class="credit-check" id="credit-check" role="alert">
                  <p><strong><?= (int)$editCheck['credits'] ?> credits is a lot for one course.</strong> Most courses have 1 to 30. Is that right?</p>
                  <div class="edit-actions">
                    <a class="btn btn-gray btn-sm" href="#ed-credits">Change Credits</a>
                    <?php /* One button sends one name, so edit_subject rides along as a hidden field.
                             "Save Changes" above doesn't send confirm_credits, so a still-unusual number is checked again. */ ?>
                    <input type="hidden" name="edit_subject" value="1">
                    <button type="submit" name="confirm_credits" value="<?= (int)$editCheck['credits'] ?>" class="btn btn-primary btn-sm">Yes, <?= (int)$editCheck['credits'] ?> Credits</button>
                  </div>
                </div>
                <?php endif; ?>
              </form>
            </li>
            <?php else: ?>
            <li class="row">
              <div class="row-name"><b><?= h($c['name']) ?></b><span><?= (int)$c['credits'] ?> <?= (int)$c['credits'] === 1 ? 'credit' : 'credits' ?></span></div>
              <div class="row-state">
                <?php if ($prog): ?>
                <span class="status status-progress"><i class="fa-regular fa-clock" aria-hidden="true"></i>In progress</span>
                <?php elseif ($failed): ?>
                <span class="status status-failed"><i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>Failed<span class="retake">Still to pass · 0 credits earned</span></span>
                <?php else: ?>
                <span class="status status-done"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Completed</span>
                <?php endif; ?>
              </div>
              <?php if ($prog && $isHu): ?>
              <?php /* GE-04 part 2: enter the grade right in the row (design: dash.html "Enter grade for …").
                       It sends the edit form with the course's own name and credits. confirm_credits repeats
                       the saved credits, so a 31–99 course already confirmed isn't asked again. */ ?>
              <form method="POST" class="row-act grade-form" aria-label="Enter grade for <?= h($c['name']) ?>">
                <input type="hidden" name="back" value="<?= h($listBack) ?>">
                <input type="hidden" name="semester_id" value="<?= (int)$listSemId ?>">
                <input type="hidden" name="subject_id" value="<?= $cid ?>">
                <input type="hidden" name="sub_name" value="<?= h($c['name']) ?>">
                <input type="hidden" name="credits" value="<?= (int)$c['credits'] ?>">
                <input type="hidden" name="confirm_credits" value="<?= (int)$c['credits'] ?>">
                <fieldset class="seg">
                  <legend class="sr-only">Grade for <?= h($c['name']) ?></legend>
                  <?php foreach ([5, 4, 3, 2, 1] as $g): $qid = 'q' . $cid . '-g' . $g; ?>
                  <input type="radio" name="grade_pct" id="<?= $qid ?>" value="<?= $g ?>"<?= $g === 5 ? ' required' : '' ?>><label for="<?= $qid ?>" title="<?= huWord($g) ?><?= $g === 1 ? ': failed' : '' ?>"><?= $g ?><span class="sr-only"> <?= huWord($g) ?><?= $g === 1 ? ', failed' : '' ?></span></label>
                  <?php endforeach; ?>
                </fieldset>
                <button type="submit" name="edit_subject" class="btn btn-primary btn-sm">Save</button>
              </form>
              <?php else: ?>
              <div class="row-act">
                <?php if ($prog): ?>
                <?php /* hidden US scale: no in-row grade entry; use Edit Course */ ?>
                <?php elseif ($isHu): ?>
                <span class="grade<?= $failed ? ' is-failed' : '' ?>"><b><?= $grade ?></b><span lang="hu"><?= huWord($grade) ?></span></span>
                <?php else: ?>
                <span class="grade<?= $failed ? ' is-failed' : '' ?>"><b><?= h(trim($c['letter_grade'])) ?></b><span><?= number_format((float)$c['grade_pct'], 1) ?>%</span></span>
                <?php endif; ?>
              </div>
              <?php endif; ?>
              <details class="pop row-more">
                <summary class="icon-btn" aria-label="More for <?= h($c['name']) ?>"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></summary>
                <div class="liquid pop-panel">
                  <a class="menu-item" href="<?= $semUrl ?>&amp;edit=<?= $cid ?>#subject-form"><i class="fa-solid fa-pen" aria-hidden="true"></i>Edit Course</a>
                  <hr class="menu-sep">
                  <details class="pop confirm">
                    <summary class="menu-item is-destructive"><i class="fa-solid fa-trash" aria-hidden="true"></i>Delete Course…</summary>
                    <div class="confirm-box">
                      <p>Delete <strong><?= h($c['name']) ?></strong>? <?= $prog ? 'Use this if you dropped the course.' : ($failed ? 'It also leaves "Still to pass".' : 'Its grade and credits leave your averages.') ?> You can't undo this.</p>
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
          <?php endforeach; ?>

          <?php if ($listShowAdd && !$listEditId): ?>
          <div class="add-row" id="add-course">
            <form method="POST" class="add-form" aria-labelledby="add-h">
              <h3 class="sr-only" id="add-h">Add a course to <?= h($listSemName) ?></h3>
              <input type="hidden" name="back" value="<?= h($listBack) ?>">
              <input type="hidden" name="semester_id" value="<?= (int)$listSemId ?>">
              <div class="field">
                <label for="add-sub_name">New course</label>
                <input class="input" type="text" id="add-sub_name" name="sub_name" required maxlength="100" autocomplete="off" placeholder="Course name" value="<?= $addCheck ? h($addCheck['sub_name']) : '' ?>">
              </div>
              <div class="field">
                <label for="add-credits">Credits</label>
                <input class="input input-num" type="number" id="add-credits" name="credits" min="0" max="99" step="1" inputmode="numeric" value="<?= $addCheck ? (int)$addCheck['credits'] : (int)$defaultCredits ?>" required<?= $addCheck ? ' aria-describedby="credit-check"' : '' ?>>
              </div>
              <?= gradeField('add', $isHu, $addCheck ? $addCheck['grade_pct'] : null) ?>
              <button type="submit" name="add_subject" class="btn btn-primary">Add Course</button>
              <?php if ($addCheck): ?>
              <!-- GE-05 (D-08): 31–99 credits are saved only after this check -->
              <div class="credit-check" id="credit-check" role="alert">
                <p><strong><?= (int)$addCheck['credits'] ?> credits is a lot for one course.</strong> Most courses have 1 to 30. Is that right?</p>
                <div class="edit-actions">
                  <a class="btn btn-gray btn-sm" href="#add-credits">Change Credits</a>
                  <input type="hidden" name="add_subject" value="1">
                  <button type="submit" name="confirm_credits" value="<?= (int)$addCheck['credits'] ?>" class="btn btn-primary btn-sm">Yes, <?= (int)$addCheck['credits'] ?> Credits</button>
                </div>
              </div>
              <?php endif; ?>
            </form>
          </div>
          <?php endif; ?>
