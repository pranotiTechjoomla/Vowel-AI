<?php
defined('_JEXEC') or die;

$user_id = JFactory::getUser()->id;

$trackingPath  = JPATH_SITE . '/components/com_tjlms/helpers/tracking.php';
$mainClassPath = JPATH_SITE . '/components/com_tjlms/helpers/main.php';

if (!class_exists('comtjlmstrackingHelper')) {
    JLoader::register('comtjlmstrackingHelper', $trackingPath);
    JLoader::load('comtjlmstrackingHelper');
}
if (!class_exists('ComtjlmsHelper')) {
    JLoader::register('ComtjlmsHelper', $mainClassPath);
    JLoader::load('ComtjlmsHelper');
}

$tracker   = new comtjlmstrackingHelper;
$lmsHelper = new comtjlmsHelper;
$journeys  = ModUserCourseJourneyHelper::getUserCourses($user_id);

// ── Pre-process: decode courses, fetch track entries, compute stats
foreach ($journeys as $journey) {
    $courses = json_decode($journey->courses) ?: [];
    $tracks  = [];
    foreach ($courses as $c) {
        $cid = (int) $c->id;
        if ($cid) { $tracks[$cid] = $tracker->getCourseTrackEntry($cid, $user_id); }
    }
    $total = count($courses);
    $completed = $inProgress = 0;
    foreach ($tracks as $t) {
        if     ($t['status'] === 'C') { $completed++; }
        elseif ($t['status'] === 'I') { $inProgress++; }
    }
    $journey->_courses   = $courses;
    $journey->_tracks    = $tracks;
    $journey->_total     = $total;
    $journey->_completed = $completed;
    $journey->_progress  = $inProgress;
    $journey->_remaining = max(0, $total - $completed - $inProgress);
    $journey->_percent   = $total > 0 ? round(($completed / $total) * 100) : 0;
}
?>

<div class="ucj-wrap">
<?php if (empty($journeys)): ?>
    <div class="ucj-empty">
        <div class="ucj-empty-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none">
                <circle cx="32" cy="32" r="30" stroke="#c8d8e8" stroke-width="2"/>
                <path d="M22 32h20M32 22v20" stroke="#c8d8e8" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
        </div>
        <p class="ucj-empty-title">No journeys assigned yet</p>
        <p class="ucj-empty-sub">Your learning journeys will appear here once assigned by an administrator.</p>
    </div>
<?php else: ?>

<?php foreach ($journeys as $journey):
    $courses  = $journey->_courses;
    $tracks   = $journey->_tracks;
    $total    = $journey->_total;
    $percent  = $journey->_percent;

    // Smart row size: pick 3–5 that maximises last-row item count (most balanced)
    $rowSize = 5;
    if ($total > 5) {
        $bestLast = 0;
        foreach ([3, 4, 5] as $_rs) {
            $_rowCount = (int) ceil($total / $_rs);
            $_last     = $total - ($_rowCount - 1) * $_rs;
            if ($_last > $bestLast) { $bestLast = $_last; $rowSize = $_rs; }
        }
    }
    $rowCount = $total > 0 ? (int) ceil($total / $rowSize) : 0;
?>
<div class="ucj-journey">

    <!-- ── Header ────────────────────────────────────────────────────── -->
    <div class="ucj-journey-header">
        <div class="ucj-journey-meta">
            <h3 class="ucj-journey-title"><?php echo htmlspecialchars($journey->title); ?></h3>
            <?php if (!empty($journey->description)): ?>
                <p class="ucj-journey-desc"
                   data-fulltext="<?php echo htmlspecialchars($journey->description); ?>">
                    <span class="ucj-desc-clamp"><?php echo htmlspecialchars($journey->description); ?></span>
                    <span class="ucj-desc-hint">&#9432; hover to read</span>
                </p>
            <?php endif; ?>
        </div>
        <div class="ucj-journey-stats">
            <div class="ucj-stat ucj-stat-done">
                <span class="ucj-stat-num"><?php echo $journey->_completed; ?></span>
                <span class="ucj-stat-lbl">Completed</span>
            </div>
            <div class="ucj-stat ucj-stat-prog">
                <span class="ucj-stat-num"><?php echo $journey->_progress; ?></span>
                <span class="ucj-stat-lbl">In&nbsp;Progress</span>
            </div>
            <div class="ucj-stat ucj-stat-rem">
                <span class="ucj-stat-num"><?php echo $journey->_remaining; ?></span>
                <span class="ucj-stat-lbl">Remaining</span>
            </div>
        </div>
    </div>

    <!-- ── Progress Bar ───────────────────────────────────────────────── -->
    <div class="ucj-progress-row">
        <div class="ucj-progress-bar" role="progressbar"
             aria-valuenow="<?php echo $percent; ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="ucj-progress-fill" style="width:<?php echo $percent; ?>%"></div>
        </div>
        <span class="ucj-progress-label">
            <?php echo $percent; ?>%&nbsp;
            <span class="ucj-progress-fraction">(<?php echo $journey->_completed; ?> / <?php echo $total; ?> courses)</span>
        </span>
    </div>

    <!-- ── Course Path ────────────────────────────────────────────────── -->
    <div class="ucj-path">
    <?php for ($row = 0; $row < $rowCount; $row++):
        $isReverse = ($row % 2 === 1);
        $rowStart  = $row * $rowSize;
        $rowItems  = array_slice($courses, $rowStart, $rowSize);
        $itemCount = count($rowItems);
    ?>
        <div class="ucj-path-row<?php echo $isReverse ? ' ucj-row-rev' : ''; ?>">

        <?php foreach ($rowItems as $colIdx => $course):
            $actualIdx   = $rowStart + $colIdx;
            $cid         = (int) $course->id;
            $track       = isset($tracks[$cid]) ? $tracks[$cid] : ['status' => ''];
            $prevCid     = $actualIdx > 0 ? (int) $courses[$actualIdx - 1]->id : 0;
            $prevTrack   = $prevCid && isset($tracks[$prevCid]) ? $tracks[$prevCid] : null;
            $isAccessible = ($actualIdx === 0)
                || ($track['status'] === 'C')
                || ($track['status'] === 'I')
                || ($prevTrack && $prevTrack['status'] === 'C');

            if      (!$isAccessible)          { $sk = 'locked'; }
            elseif  ($track['status'] === 'C') { $sk = 'completed'; }
            elseif  ($track['status'] === 'I') { $sk = 'progress'; }
            else                               { $sk = 'available'; }

            $labels    = ['completed' => 'Completed', 'progress' => 'In Progress',
                          'available' => 'Start Now', 'locked'   => 'Locked'];
            $courseUrl = $isAccessible
                ? $lmsHelper->tjlmsRoute('index.php?option=com_tjlms&view=course&id=' . $cid) : '';
            $isLastInRow = ($colIdx === $itemCount - 1);
        ?>
            <?php $cardTag = ($isAccessible && $courseUrl) ? 'a' : 'div'; ?>
            <?php $cardHref = ($isAccessible && $courseUrl) ? ' href="' . $courseUrl . '" target="_blank"' : ''; ?>
            <<?php echo $cardTag; ?><?php echo $cardHref; ?> class="ucj-step ucj-step-<?php echo $sk; ?>">
                <div class="ucj-step-badge ucj-badge-<?php echo $sk; ?>"><?php echo $labels[$sk]; ?></div>

                <div class="ucj-step-icon-wrap">
                    <?php if ($sk === 'completed'): ?>
                        <svg class="ucj-icon" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="11" fill="currentColor" opacity="0.15"/>
                            <path d="M7 12.5l3.5 3.5 6.5-7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    <?php elseif ($sk === 'progress'): ?>
                        <svg class="ucj-icon" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="11" fill="currentColor" opacity="0.15"/>
                            <circle cx="12" cy="12" r="7" stroke="currentColor" stroke-width="1.5" stroke-dasharray="22 22" stroke-linecap="round"/>
                            <path d="M12 8v4l2.5 2.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    <?php elseif ($sk === 'locked'): ?>
                        <svg class="ucj-icon" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="11" fill="currentColor" opacity="0.12"/>
                            <rect x="7" y="11" width="10" height="8" rx="2" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M9 11V8a3 3 0 0 1 6 0v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            <circle cx="12" cy="15" r="1.2" fill="currentColor"/>
                        </svg>
                    <?php else: ?>
                        <svg class="ucj-icon" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="11" fill="currentColor" opacity="0.15"/>
                            <path d="M10 8.5l6 3.5-6 3.5V8.5z" fill="currentColor"/>
                        </svg>
                    <?php endif; ?>
                </div>

                <div class="ucj-step-content">
                    <span class="ucj-step-num"><?php echo $actualIdx + 1; ?></span>
                    <span class="ucj-step-name"><?php echo htmlspecialchars($course->name); ?></span>
                </div>
            </<?php echo $cardTag; ?>><!-- .ucj-step -->

            <?php if (!$isLastInRow): ?>
            <div class="ucj-arrow <?php echo $isReverse ? 'ucj-arrow-l' : 'ucj-arrow-r'; ?>">
                <svg viewBox="0 0 44 20" fill="none">
                    <line x1="2" y1="10" x2="36" y2="10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    <path d="M29 4l8 6-8 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <?php endif; ?>

        <?php endforeach; ?>
        </div><!-- .ucj-path-row -->

        <?php if ($row < $rowCount - 1): ?>
        <div class="ucj-row-turn <?php echo $isReverse ? 'ucj-turn-left' : 'ucj-turn-right'; ?>">
            <?php if (!$isReverse): ?>
            <!-- Right-side turn: smooth cubic-bezier D-arc, filled arrowhead pointing left -->
            <svg class="ucj-turn-svg" viewBox="0 0 80 72" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M 20 6 C 74 6 74 60 20 60"
                      stroke="url(#ucj-grad-r)" stroke-width="3.5" stroke-linecap="round"/>
                <defs>
                    <linearGradient id="ucj-grad-r" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#039AFF"/>
                        <stop offset="100%" stop-color="#0A2F7B"/>
                    </linearGradient>
                </defs>
                <!-- Solid filled arrowhead pointing left at arc exit -->
                <polygon points="31,52 18,60 31,68" fill="#0A2F7B"/>
            </svg>
            <?php else: ?>
            <!-- Left-side turn: smooth cubic-bezier reverse-D arc, filled arrowhead pointing right -->
            <svg class="ucj-turn-svg" viewBox="0 0 80 72" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M 60 6 C 6 6 6 60 60 60"
                      stroke="url(#ucj-grad-l)" stroke-width="3.5" stroke-linecap="round"/>
                <defs>
                    <linearGradient id="ucj-grad-l" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#039AFF"/>
                        <stop offset="100%" stop-color="#0A2F7B"/>
                    </linearGradient>
                </defs>
                <!-- Solid filled arrowhead pointing right at arc exit -->
                <polygon points="49,52 62,60 49,68" fill="#0A2F7B"/>
            </svg>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    <?php endfor; ?>
    </div><!-- .ucj-path -->

</div><!-- .ucj-journey -->
<?php endforeach; ?>

<?php endif; ?>
</div><!-- .ucj-wrap -->

<style>
/* ════════════════════════════════════════════════════════════════════
   User Course Journey — compact, professional LMS design
   #0A2F7B deep · #039AFF brand · #0f172a text
   ════════════════════════════════════════════════════════════════════ */

.ucj-wrap {
  display: flex;
  flex-direction: column;
  gap: 14px;
  font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
  color: #0f172a;
  font-size: 13px;
  line-height: 1.5;
  box-sizing: border-box;
}
.ucj-wrap *, .ucj-wrap *::before, .ucj-wrap *::after { box-sizing: inherit; }

/* ── Empty state ─────────────────────────────────────────────────── */
.ucj-empty {
  text-align: center; padding: 44px 24px;
  background: #f8fafc; border: 2px dashed #e2e8f0; border-radius: 12px;
}
.ucj-empty-icon svg { width: 52px; height: 52px; display: block; margin: 0 auto 12px; }
.ucj-empty-title { font-size: 14px; font-weight: 600; color: #334155; margin: 0 0 4px; }
.ucj-empty-sub   { font-size: 12px; color: #64748b; margin: 0; }

/* ── Journey card ────────────────────────────────────────────────── */
.ucj-journey {
  background: #fff;
  border: 1px solid #dde4ee;
  border-radius: 13px;
  box-shadow: 0 1px 8px rgba(10,47,123,0.06), 0 4px 20px rgba(10,47,123,0.04);
  overflow: hidden;
}

/* ── Header ──────────────────────────────────────────────────────── */
.ucj-journey-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  background: linear-gradient(128deg, #0A2F7B 0%, #0369c7 52%, #039AFF 100%);
  padding: 12px 16px;
}
.ucj-journey-meta { flex: 1; min-width: 0; }
.ucj-journey-title {
  font-size: 14px !important;
  font-weight: 700;
  color: #fff;
  margin: 0 0 2px;
  line-height: 1.25;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ucj-journey-desc { margin: 0; display: flex; align-items: center; gap: 5px; cursor: help; }
.ucj-desc-clamp {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
  font-size: 11.5px;
  color: rgba(255,255,255,0.65);
  line-height: 1.4;
  flex: 1; min-width: 0;
}
.ucj-desc-hint {
  font-size: 10px;
  color: rgba(255,255,255,0.35);
  white-space: nowrap; flex-shrink: 0; user-select: none;
}

/* ── Stats pills ─────────────────────────────────────────────────── */
.ucj-journey-stats { display: flex; gap: 6px; flex-shrink: 0; align-items: center; }
.ucj-stat {
  display: flex; flex-direction: column; align-items: center;
  background: rgba(255,255,255,0.11);
  border: 1px solid rgba(255,255,255,0.16);
  border-radius: 8px;
  padding: 4px 10px;
  min-width: 46px;
}
.ucj-stat-num { font-size: 15px; font-weight: 700; color: #fff; line-height: 1; }
.ucj-stat-lbl { font-size: 8.5px; color: rgba(255,255,255,0.6); margin-top: 2px; white-space: nowrap; }
.ucj-stat-done .ucj-stat-num { color: #6ee7b7; }
.ucj-stat-prog .ucj-stat-num { color: #fde68a; }
.ucj-stat-rem  .ucj-stat-num { color: rgba(255,255,255,0.5); }

/* ── Progress bar ────────────────────────────────────────────────── */
.ucj-progress-row {
  display: flex; align-items: center; gap: 10px;
  padding: 7px 16px 8px;
  background: #f8fafc;
  border-bottom: 1px solid #eaeff7;
}
.ucj-progress-bar {
  flex: 1; height: 5px;
  background: #e2e8f0; border-radius: 99px; overflow: hidden;
}
.ucj-progress-fill {
  height: 100%;
  background: linear-gradient(90deg, #0A2F7B, #039AFF);
  border-radius: 99px; transition: width 0.7s ease; min-width: 3px;
}
.ucj-progress-label { font-size: 11px; font-weight: 600; color: #0A2F7B; white-space: nowrap; }
.ucj-progress-fraction { font-weight: 400; color: #64748b; }

/* ── Course path ─────────────────────────────────────────────────── */
.ucj-path { padding: 14px 14px 12px; }

.ucj-path-row { display: flex; align-items: stretch; width: 100%; }
.ucj-row-rev  { flex-direction: row-reverse; }

/* ── Row-turn connector ──────────────────────────────────────────── */
.ucj-row-turn { position: relative; width: 100%; height: 56px; }
.ucj-turn-svg { position: absolute; top: 0; width: 68px; height: 56px; overflow: visible; }
.ucj-turn-right .ucj-turn-svg { right: 0; }
.ucj-turn-left  .ucj-turn-svg { left:  0; }

/* ── Horizontal arrow ────────────────────────────────────────────── */
.ucj-arrow {
  flex-shrink: 0; width: 24px;
  display: flex; align-items: center; justify-content: center;
  color: #60a5fa;
}
.ucj-arrow svg { width: 24px; height: 12px; display: block; }
.ucj-arrow-l svg { transform: scaleX(-1); }

/* ── Step card ───────────────────────────────────────────────────── */
.ucj-step {
  flex: 1; min-width: 0;
  min-height: 92px;
  border-radius: 10px;
  display: flex; flex-direction: column;
  align-items: center; justify-content: flex-start;
  padding: 8px 6px 7px; gap: 3px;
  position: relative;
  transition: transform 0.16s ease, box-shadow 0.16s ease;
  text-align: center; overflow: hidden;
}

/* Themes — lighter, subtler gradients */
.ucj-step-completed {
  background: linear-gradient(160deg, #f0fdf4, #dcfce7);
  border: 1px solid #86efac; color: #166534;
  box-shadow: 0 1px 4px rgba(22,101,52,0.08);
}
.ucj-step-progress {
  background: linear-gradient(160deg, #fffbeb, #fef9c3);
  border: 1px solid #fde047; color: #713f12;
  box-shadow: 0 1px 4px rgba(113,63,18,0.08);
}
.ucj-step-available {
  background: linear-gradient(160deg, #f0f9ff, #e0f2fe);
  border: 1px solid #7dd3fc; color: #0c4a6e;
  box-shadow: 0 1px 4px rgba(12,74,110,0.08);
}
.ucj-step-locked {
  background: #f8fafc; border: 1px solid #e2e8f0; color: #94a3b8;
}

/* Make <a> card tags look like block cards, not links */
a.ucj-step {
  text-decoration: none;
  color: inherit;
  cursor: pointer;
}

/* Hover */
.ucj-step-completed:hover,
.ucj-step-progress:hover,
.ucj-step-available:hover {
  transform: translateY(-3px);
  box-shadow: 0 7px 18px rgba(10,47,123,0.13);
  z-index: 2;
}

/* ── Badge ───────────────────────────────────────────────────────── */
.ucj-step-badge {
  font-size: 7.5px; font-weight: 800;
  text-transform: uppercase; letter-spacing: 0.06em;
  border-radius: 99px; padding: 2px 6px;
  white-space: nowrap; flex-shrink: 0;
}
.ucj-badge-completed { background: #166534; color: #dcfce7; }
.ucj-badge-progress  { background: #713f12; color: #fef9c3; }
.ucj-badge-available { background: #0c4a6e; color: #e0f2fe; }
.ucj-badge-locked    { background: #e2e8f0; color: #64748b; }

/* ── Icon ────────────────────────────────────────────────────────── */
.ucj-step-icon-wrap { display: flex; justify-content: center; flex-shrink: 0; }
.ucj-icon { width: 26px; height: 26px; }
.ucj-step-completed .ucj-icon { color: #16a34a; }
.ucj-step-progress  .ucj-icon { color: #d97706; }
.ucj-step-available .ucj-icon { color: #0284c7; }
.ucj-step-locked    .ucj-icon { color: #94a3b8; }

/* ── Name + number ───────────────────────────────────────────────── */
.ucj-step-content {
  display: flex; flex-direction: column; align-items: center;
  gap: 1px; width: 100%;
}
.ucj-step-num { font-size: 9px; font-weight: 600; opacity: 0.48; }
.ucj-step-name {
  font-size: 11px; font-weight: 600; line-height: 1.3;
  word-break: break-word;
  display: -webkit-box; -webkit-line-clamp: 2;
  -webkit-box-orient: vertical; overflow: hidden;
}
/* locked cards get not-allowed cursor */
.ucj-step-locked { cursor: not-allowed; }

/* ══════════════════════════════════════════════════════════════════
   RESPONSIVE
   ══════════════════════════════════════════════════════════════════ */

@media (max-width: 768px) {
  .ucj-journey-header { padding: 10px 13px; }
  .ucj-stat { min-width: 40px; padding: 3px 8px; }
  .ucj-stat-num { font-size: 13px; }
  .ucj-progress-row { padding: 6px 13px 7px; }
  .ucj-path { padding: 11px 10px 10px; }
  .ucj-step { min-height: 82px; }
  .ucj-icon { width: 22px; height: 22px; }
  .ucj-arrow { width: 18px; }
  .ucj-arrow svg { width: 18px; }
  .ucj-turn-svg { width: 56px; }
}

@media (max-width: 600px) {
  .ucj-journey-header {
    flex-direction: column; align-items: flex-start;
    gap: 9px; padding: 11px 13px 10px;
  }
  .ucj-journey-title { font-size: 13px !important; white-space: normal; }
  .ucj-desc-clamp { -webkit-line-clamp: 2; }
  .ucj-desc-hint  { display: none; }
  .ucj-journey-stats { width: 100%; gap: 6px; }
  .ucj-stat { flex: 1; min-width: 0; padding: 4px 6px; }
  .ucj-stat-num { font-size: 13px; }
  .ucj-stat-lbl { font-size: 8px; }

  .ucj-path { padding: 11px 9px 10px; }

  .ucj-path-row,
  .ucj-path-row.ucj-row-rev {
    flex-direction: column !important;
    align-items: stretch; width: 100%;
  }

  /* Horizontal strip cards on mobile */
  .ucj-step {
    flex-direction: row; align-items: center;
    justify-content: flex-start;
    max-width: 100%; min-height: 50px;
    padding: 8px 11px; gap: 9px;
    text-align: left; border-radius: 9px;
  }
  .ucj-step-badge { position: absolute; top: 6px; right: 9px; margin: 0; font-size: 7px; }
  .ucj-step-icon-wrap { margin: 0; flex-shrink: 0; }
  .ucj-icon { width: 24px; height: 24px; }
  .ucj-step-content {
    flex-direction: row; align-items: center;
    gap: 5px; flex: 1; min-width: 0; text-align: left;
  }
  .ucj-step-num  { font-size: 10px; flex-shrink: 0; }
  .ucj-step-name { font-size: 12px; -webkit-line-clamp: 1; flex: 1; min-width: 0; }

  .ucj-arrow {
    align-self: center; width: 16px; height: 22px;
    transform: rotate(90deg); margin: 1px 0;
  }
  .ucj-arrow svg { width: 28px; height: 12px; }
  .ucj-arrow-l svg, .ucj-arrow-r svg { transform: none !important; }
  .ucj-row-turn { display: none; }
}

@media (max-width: 400px) {
  .ucj-step { padding: 7px 9px; min-height: 46px; }
  .ucj-step-name { font-size: 11.5px; }
}
</style>

<script>
/* ── Floating description tooltip (JS — escapes all overflow/z-index constraints) ── */
(function () {
    if (window._ucjTipInit) { return; }
    window._ucjTipInit = true;

    var tip = document.createElement('div');
    tip.id  = 'ucj-float-tip';
    tip.style.cssText = [
        'position:fixed',
        'z-index:999999',
        'pointer-events:auto',
        'max-width:320px',
        'width:max-content',
        'max-height:180px',
        'overflow-y:auto',
        'background:linear-gradient(160deg,#0d1f4a 0%,#0a2f7b 100%)',
        'color:#e2e8f0',
        'font-size:12.5px',
        'line-height:1.7',
        'padding:12px 15px',
        'border-radius:10px',
        'box-shadow:0 8px 28px rgba(0,0,0,0.38),0 0 0 1px rgba(3,154,255,0.25)',
        'border:1px solid rgba(3,154,255,0.22)',
        'word-break:break-word',
        'white-space:normal',
        'opacity:0',
        'transition:opacity 0.16s ease,transform 0.16s ease',
        'transform:translateY(6px)',
        'display:none',
        'scrollbar-width:thin',
        'scrollbar-color:rgba(3,154,255,0.4) transparent'
    ].join(';');
    document.body.appendChild(tip);

    /* Webkit scrollbar style injected once */
    if (!document.getElementById('ucj-tip-style')) {
        var s = document.createElement('style');
        s.id = 'ucj-tip-style';
        s.textContent = '#ucj-float-tip::-webkit-scrollbar{width:4px}'
            + '#ucj-float-tip::-webkit-scrollbar-track{background:transparent}'
            + '#ucj-float-tip::-webkit-scrollbar-thumb{background:rgba(3,154,255,0.45);border-radius:99px}';
        document.head.appendChild(s);
    }

    var hideTimer = null;

    function show(el, e) {
        var text = el.getAttribute('data-fulltext');
        if (!text) { return; }
        clearTimeout(hideTimer);
        tip.textContent = text;
        tip.style.display = 'block';
        position(e);
        tip.offsetHeight; /* force reflow so transition fires */
        tip.style.opacity   = '1';
        tip.style.transform = 'translateY(0)';
    }
    function scheduleHide() {
        clearTimeout(hideTimer);
        hideTimer = setTimeout(function () {
            tip.style.opacity   = '0';
            tip.style.transform = 'translateY(6px)';
            setTimeout(function () {
                if (tip.style.opacity === '0') { tip.style.display = 'none'; }
            }, 180);
        }, 180); /* grace period — lets mouse travel from text to tooltip */
    }

    /* Keep tooltip visible while mouse is over it */
    tip.addEventListener('mouseenter', function () { clearTimeout(hideTimer); });
    tip.addEventListener('mouseleave', function () { scheduleHide(); });

    function position(e) {
        var tw  = Math.min(320, window.innerWidth - 24);
        var th  = tip.offsetHeight || 100;
        var gap = 12;
        var x   = e.clientX + gap;
        var y   = e.clientY + gap + 6;

        /* Flip left if overflows right edge */
        if (x + tw > window.innerWidth - 8) { x = e.clientX - tw - gap; }
        /* Flip above cursor if overflows bottom */
        if (y + th > window.innerHeight - 8) { y = e.clientY - th - gap; }
        /* Clamp to viewport */
        if (x < 8) { x = 8; }
        if (y < 8) { y = 8; }

        tip.style.left     = x + 'px';
        tip.style.top      = y + 'px';
        tip.style.maxWidth = tw + 'px';
    }

    function attachToAll() {
        document.querySelectorAll('.ucj-journey-desc').forEach(function (el) {
            if (el._ucjTipBound) { return; }
            el._ucjTipBound = true;
            el.addEventListener('mouseenter', function (e) { show(el, e); });
            el.addEventListener('mousemove',  function (e) { position(e); });
            el.addEventListener('mouseleave', function ()  { scheduleHide(); });
        });
    }

    /* Run now and after any future DOM mutations (lazy-loaded modules) */
    attachToAll();
    if (window.MutationObserver) {
        new MutationObserver(attachToAll).observe(document.body, { childList: true, subtree: true });
    }
}());
</script>
