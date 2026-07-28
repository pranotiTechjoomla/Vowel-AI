<?php
/**
 * @package    Tjlms
 * @copyright  Copyright (C) 2009 - 2026 Techjoomla. All rights reserved.
 * @license    GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 */
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\HTML\HTMLHelper;

$config = $vars;

$base_url   = Uri::root() . 'index.php?option=com_tjlms&task=callSysPlgin'
	. '&plgType=' . $config['plgtype']
	. '&plgName=' . $config['plgname'];
$upload_url = $base_url . '&plgtask=' . $config['plgtask'] . '&mode=' . $config['mode'];
$remove_url = $base_url . '&plgtask=TjcertificateuploadRemoveCert';

$cfg          = isset($config['cfg']) ? $config['cfg'] : array();
$max_size     = isset($cfg['max_file_size']) ? (int) $cfg['max_file_size'] : 10;
$acc_types    = isset($cfg['accepted_file_types']) ? (array) $cfg['accepted_file_types'] : array('pdf', 'jpg', 'png');
$instructions = isset($cfg['instructions']) ? $cfg['instructions'] : '';
$is_preview   = ($config['mode'] === 'preview');
$lesson_id    = isset($config['lesson_id']) ? (int) $config['lesson_id'] : 0;
$attempt      = isset($config['attempt']) ? (int) $config['attempt'] : 1;
$uploaded     = isset($config['uploaded_cert']) ? $config['uploaded_cert'] : null;
$has_upload   = ($uploaded && !empty($uploaded['files']));

if ($has_upload)
{
	foreach ($uploaded['files'] as &$f)
	{
		$f['uploaded_at_fmt'] = HTMLHelper::date($f['uploaded_at'], 'd M Y, g:i A', true);
	}
	unset($f);
}

$accept_attr = implode(',', array_map(function ($t) { return '.' . $t; }, $acc_types));
$types_label = strtoupper(implode(', ', $acc_types));
$uid         = 'tjcertupload-' . $lesson_id;
?>
<style>
/* ── Scope all styles to this widget ───────────────────────── */
#<?php echo $uid; ?> {
	font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
	font-size: 14px;
	color: #1e293b;
	max-width: 640px;
	margin: 20px auto 0;
	line-height: 1.5;
}
#<?php echo $uid; ?> *, #<?php echo $uid; ?> *::before, #<?php echo $uid; ?> *::after {
	box-sizing: border-box;
}

/* ── Instructions panel ────────────────────────────────────── */
.tcu-instr {
	display: flex;
	gap: 12px;
	background: #eff6ff;
	border: 1px solid #bfdbfe;
	border-radius: 10px;
	padding: 16px;
	margin-bottom: 20px;
}
.tcu-instr-icon {
	flex-shrink: 0;
	width: 36px;
	height: 36px;
	background: #dbeafe;
	border-radius: 8px;
	display: flex;
	align-items: center;
	justify-content: center;
	color: #2563eb;
}
.tcu-instr-body h4 {
	margin: 0 0 4px;
	font-size: 13px;
	font-weight: 700;
	text-transform: uppercase;
	letter-spacing: .05em;
	color: #1d4ed8;
}
.tcu-instr-body p {
	margin: 0;
	font-size: 13px;
	color: #1e3a8a;
}

/* ── Requirement pills ─────────────────────────────────────── */
.tcu-pills {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
	margin-bottom: 22px;
}
.tcu-pill {
	display: inline-flex;
	align-items: center;
	gap: 5px;
	padding: 5px 12px;
	border-radius: 99px;
	font-size: 12px;
	font-weight: 600;
	border: 1px solid;
}
.tcu-pill-type { background: #f1f5f9; border-color: #cbd5e1; color: #475569; }
.tcu-pill-size { background: #fff7ed; border-color: #fed7aa; color: #c2410c; }
.tcu-pill-done { background: #f0fdf4; border-color: #86efac; color: #15803d; }

/* ── Submitted card ────────────────────────────────────────── */
.tcu-submitted {
	background: #fff;
	border: 1px solid #e2e8f0;
	border-radius: 12px;
	overflow: hidden;
	margin-bottom: 20px;
	box-shadow: 0 1px 3px rgba(0,0,0,.06);
}
.tcu-submitted-header {
	background: #f0fdf4;
	border-bottom: 1px solid #dcfce7;
	padding: 14px 18px;
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 10px;
}
.tcu-submitted-title {
	display: flex;
	align-items: center;
	gap: 8px;
	font-weight: 700;
	color: #15803d;
	font-size: 14px;
}
.tcu-submitted-body {
	padding: 4px 0;
}
.tcu-file-row {
	display: flex;
	align-items: center;
	gap: 10px;
	padding: 11px 18px;
	border-bottom: 1px solid #f1f5f9;
}
.tcu-file-row:last-child { border-bottom: none; }
.tcu-file-ext {
	width: 34px;
	height: 34px;
	border-radius: 7px;
	display: flex;
	align-items: center;
	justify-content: center;
	font-size: 10px;
	font-weight: 800;
	letter-spacing: .03em;
	flex-shrink: 0;
}
.tcu-ext-pdf  { background: #fef2f2; color: #dc2626; }
.tcu-ext-jpg, .tcu-ext-jpeg, .tcu-ext-png { background: #f5f3ff; color: #7c3aed; }
.tcu-ext-default { background: #eff6ff; color: #2563eb; }
.tcu-file-info { flex: 1; min-width: 0; }
.tcu-file-name {
	font-size: 13px;
	font-weight: 600;
	color: #1e293b;
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}
.tcu-file-date {
	font-size: 11px;
	color: #94a3b8;
	margin-top: 1px;
}
.tcu-replace-btn {
	font-size: 12px;
	font-weight: 600;
	color: #64748b;
	background: none;
	border: 1px solid #e2e8f0;
	border-radius: 6px;
	padding: 5px 12px;
	cursor: pointer;
	transition: all .15s;
	white-space: nowrap;
}
.tcu-replace-btn:hover { border-color: #94a3b8; color: #334155; background: #f8fafc; }

/* ── Upload zone ───────────────────────────────────────────── */
.tcu-zone {
	background: #fff;
	border: 2px dashed #cbd5e1;
	border-radius: 12px;
	padding: 40px 24px;
	text-align: center;
	cursor: pointer;
	position: relative;
	transition: border-color .2s, background .2s;
	margin-bottom: 16px;
}
.tcu-zone:hover, .tcu-zone.is-over {
	border-color: #3b82f6;
	background: #f8faff;
}
.tcu-zone input[type="file"] {
	position: absolute;
	inset: 0;
	opacity: 0;
	cursor: pointer;
	width: 100%;
	height: 100%;
}
.tcu-zone-icon {
	width: 56px;
	height: 56px;
	margin: 0 auto 14px;
	background: #eff6ff;
	border-radius: 14px;
	display: flex;
	align-items: center;
	justify-content: center;
	color: #3b82f6;
	transition: background .2s;
}
.tcu-zone:hover .tcu-zone-icon, .tcu-zone.is-over .tcu-zone-icon {
	background: #dbeafe;
}
.tcu-zone-title {
	font-size: 16px;
	font-weight: 700;
	color: #1e293b;
	margin-bottom: 6px;
}
.tcu-zone-sub {
	font-size: 13px;
	color: #94a3b8;
}
.tcu-zone-sub a, .tcu-zone-or-browse {
	color: #3b82f6;
	font-weight: 600;
	text-decoration: none;
}
.tcu-zone-constraints {
	display: inline-flex;
	gap: 16px;
	margin-top: 14px;
	padding: 7px 16px;
	background: #f8fafc;
	border-radius: 99px;
	border: 1px solid #e2e8f0;
	font-size: 11px;
	color: #64748b;
}
.tcu-zone-constraints span { display: flex; align-items: center; gap: 4px; }

/* ── Selected file chips ───────────────────────────────────── */
.tcu-selected {
	display: none;
	background: #fff;
	border: 1px solid #e2e8f0;
	border-radius: 10px;
	padding: 12px 16px;
	margin-bottom: 16px;
}
.tcu-selected-label {
	font-size: 11px;
	font-weight: 700;
	text-transform: uppercase;
	letter-spacing: .06em;
	color: #94a3b8;
	margin-bottom: 10px;
}
.tcu-chips { display: flex; flex-wrap: wrap; gap: 8px; }
.tcu-chip {
	display: inline-flex;
	align-items: center;
	gap: 7px;
	padding: 5px 10px;
	background: #f1f5f9;
	border: 1px solid #e2e8f0;
	border-radius: 8px;
	font-size: 12px;
	color: #334155;
	max-width: 220px;
}
.tcu-chip-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tcu-chip-size { color: #94a3b8; flex-shrink: 0; }

/* ── Submit button ─────────────────────────────────────────── */
.tcu-submit-row {
	display: flex;
	align-items: center;
	gap: 12px;
	flex-wrap: wrap;
}
.tcu-btn-submit {
	display: inline-flex;
	align-items: center;
	gap: 8px;
	padding: 11px 24px;
	background: #2563eb;
	color: #fff;
	font-size: 14px;
	font-weight: 700;
	border: none;
	border-radius: 9px;
	cursor: pointer;
	transition: background .15s, box-shadow .15s, transform .1s;
	box-shadow: 0 1px 3px rgba(37,99,235,.3);
}
.tcu-btn-submit:hover:not(:disabled) {
	background: #1d4ed8;
	box-shadow: 0 4px 12px rgba(37,99,235,.35);
}
.tcu-btn-submit:active:not(:disabled) { transform: scale(.98); }
.tcu-btn-submit:disabled { opacity: .5; cursor: not-allowed; box-shadow: none; }

/* ── Progress ──────────────────────────────────────────────── */
.tcu-progress {
	display: none;
	margin-top: 14px;
}
.tcu-progress-top {
	display: flex;
	justify-content: space-between;
	font-size: 12px;
	color: #64748b;
	margin-bottom: 6px;
}
.tcu-progress-track {
	height: 5px;
	background: #e2e8f0;
	border-radius: 99px;
	overflow: hidden;
}
.tcu-progress-fill {
	height: 100%;
	width: 0%;
	background: linear-gradient(90deg, #2563eb 0%, #60a5fa 100%);
	border-radius: 99px;
	transition: width .25s ease;
}

/* ── Feedback ──────────────────────────────────────────────── */
.tcu-notice {
	display: none;
	border-radius: 10px;
	padding: 14px 16px;
	margin-top: 16px;
	font-size: 13px;
	align-items: flex-start;
	gap: 10px;
}
.tcu-notice svg { flex-shrink: 0; margin-top: 1px; }
.tcu-notice-text { flex: 1; }
.tcu-notice-error   { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
.tcu-notice-success {
	background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
	border: 1px solid #86efac;
	color: #166534;
}
.tcu-notice-success .tcu-notice-title {
	font-weight: 700;
	font-size: 14px;
	margin-bottom: 2px;
}

/* ── Previously submitted collapsible ─────────────────────── */
.tcu-prev-wrap {
	margin-bottom: 18px;
}
.tcu-prev-toggle {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	background: none;
	border: 1px solid #e2e8f0;
	border-radius: 8px;
	padding: 7px 14px;
	font-size: 12px;
	font-weight: 600;
	color: #475569;
	cursor: pointer;
	transition: all .15s;
}
.tcu-prev-toggle:hover { background: #f8fafc; border-color: #cbd5e1; color: #334155; }
.tcu-prev-toggle[aria-expanded="true"] .tcu-chevron { transform: rotate(180deg); }
.tcu-chevron { transition: transform .2s; }
.tcu-prev-panel {
	margin-top: 10px;
	background: #fff;
	border: 1px solid #e2e8f0;
	border-radius: 10px;
	overflow: hidden;
}

/* ── Preview mode ──────────────────────────────────────────── */
.tcu-preview {
	display: flex;
	align-items: center;
	gap: 10px;
	padding: 14px 16px;
	background: #fffbeb;
	border: 1px solid #fde68a;
	border-radius: 10px;
	font-size: 13px;
	color: #92400e;
}

/* ── Remove file button ────────────────────────────────────── */
.tcu-remove-file-btn {
	background: none;
	border: 1px solid #fecaca;
	border-radius: 6px;
	color: #ef4444;
	cursor: pointer;
	display: flex;
	align-items: center;
	justify-content: center;
	width: 28px;
	height: 28px;
	flex-shrink: 0;
	transition: background .15s, border-color .15s, color .15s;
	padding: 0;
}
.tcu-remove-file-btn:hover:not(:disabled) {
	background: #fef2f2;
	border-color: #ef4444;
	color: #dc2626;
}
.tcu-remove-file-btn:disabled { opacity: .4; cursor: not-allowed; }
</style>

<div id="<?php echo $uid; ?>">

	<?php if ($instructions) : ?>
	<div class="tcu-instr">
		<div class="tcu-instr-icon">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
		</div>
		<div class="tcu-instr-body">
			<h4><?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_INSTRUCTIONS_HEADING'); ?></h4>
			<p><?php echo nl2br(htmlspecialchars($instructions, ENT_QUOTES)); ?></p>
		</div>
	</div>
	<?php endif; ?>

	<div class="tcu-pills">
		<span class="tcu-pill tcu-pill-type">
			<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
			<?php echo $types_label; ?>
		</span>
		<span class="tcu-pill tcu-pill-size">
			<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="21 15 21 21 3 21 3 15"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
			<?php echo Text::sprintf('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_MAX_SIZE_BADGE', $max_size); ?>
		</span>
		<?php if ($has_upload) : ?>
		<span class="tcu-pill tcu-pill-done">
			<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8"><polyline points="20 6 9 17 4 12"/></svg>
			<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_STATUS_SUBMITTED'); ?>
		</span>
		<?php endif; ?>
	</div>

	<?php if ($has_upload) : ?>
	<div class="tcu-submitted" id="<?php echo $uid; ?>-existing">
		<div class="tcu-submitted-header">
			<div class="tcu-submitted-title">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
				<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ALREADY_UPLOADED'); ?>
			</div>
			<button type="button" class="tcu-replace-btn tjcertupload-replace-link" data-uid="<?php echo $uid; ?>">
				<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_REPLACE_CERT'); ?>
			</button>
		</div>
		<div class="tcu-submitted-body">
			<?php foreach ($uploaded['files'] as $f) :
				$ext = strtolower(pathinfo($f['filename'], PATHINFO_EXTENSION));
				$extClass = in_array($ext, array('jpg','jpeg','png','pdf')) ? 'tcu-ext-' . $ext : 'tcu-ext-default';
			?>
			<div class="tcu-file-row" data-stored-as="<?php echo htmlspecialchars($f['stored_as'], ENT_QUOTES); ?>">
				<div class="tcu-file-ext <?php echo $extClass; ?>"><?php echo strtoupper($ext); ?></div>
				<div class="tcu-file-info">
					<div class="tcu-file-name"><?php echo htmlspecialchars($f['filename'], ENT_QUOTES); ?></div>
					<div class="tcu-file-date"><?php echo $f['uploaded_at_fmt']; ?></div>
				</div>
				<button type="button"
					class="tcu-remove-file-btn tjcertupload-remove-btn"
					data-uid="<?php echo $uid; ?>"
					data-stored-as="<?php echo htmlspecialchars($f['stored_as'], ENT_QUOTES); ?>"
					data-remove-url="<?php echo htmlspecialchars($remove_url, ENT_QUOTES); ?>"
					data-lesson-id="<?php echo $lesson_id; ?>"
					title="<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_REMOVE_FILE'); ?>">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
				</button>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endif; ?>

	<div id="<?php echo $uid; ?>-form" <?php echo $has_upload ? 'style="display:none;"' : ''; ?>>

		<?php if ($has_upload) : ?>
		<div class="tcu-prev-wrap">
			<button type="button" class="tcu-prev-toggle" id="<?php echo $uid; ?>-prev-toggle" aria-expanded="false">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
				<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_VIEW_PREVIOUS'); ?>
				<svg class="tcu-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
			</button>
			<div class="tcu-prev-panel" id="<?php echo $uid; ?>-prev-panel" style="display:none;">
				<?php foreach ($uploaded['files'] as $f) :
					$ext = strtolower(pathinfo($f['filename'], PATHINFO_EXTENSION));
					$extClass = in_array($ext, array('jpg','jpeg','png','pdf')) ? 'tcu-ext-' . $ext : 'tcu-ext-default';
				?>
				<div class="tcu-file-row" data-stored-as="<?php echo htmlspecialchars($f['stored_as'], ENT_QUOTES); ?>">
					<div class="tcu-file-ext <?php echo $extClass; ?>"><?php echo strtoupper($ext); ?></div>
					<div class="tcu-file-info">
						<div class="tcu-file-name"><?php echo htmlspecialchars($f['filename'], ENT_QUOTES); ?></div>
						<div class="tcu-file-date"><?php echo $f['uploaded_at_fmt']; ?></div>
					</div>
					<button type="button"
						class="tcu-remove-file-btn tjcertupload-remove-btn"
						data-uid="<?php echo $uid; ?>"
						data-stored-as="<?php echo htmlspecialchars($f['stored_as'], ENT_QUOTES); ?>"
						data-remove-url="<?php echo htmlspecialchars($remove_url, ENT_QUOTES); ?>"
						data-lesson-id="<?php echo $lesson_id; ?>"
						title="<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_REMOVE_FILE'); ?>">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
					</button>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>

		<?php if (!$is_preview) : ?>

		<div class="tcu-zone" id="<?php echo $uid; ?>-zone">
			<div class="tcu-zone-icon">
				<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
					<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
					<polyline points="17 8 12 3 7 8"/>
					<line x1="12" y1="3" x2="12" y2="15"/>
				</svg>
			</div>
			<div class="tcu-zone-title"><?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_DROP_TITLE'); ?></div>
			<div class="tcu-zone-sub">
				<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_DROP_OR'); ?>
				&nbsp;<span class="tcu-zone-or-browse"><?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_BROWSE'); ?></span>
			</div>
			<div class="tcu-zone-constraints">
				<span>
					<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
					<?php echo $types_label; ?>
				</span>
				<span>
					<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
					<?php echo Text::sprintf('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_MAX_SIZE_BADGE', $max_size); ?>
				</span>
			</div>
			<input type="file"
				id="<?php echo $uid; ?>-input"
				name="certificate_file[]"
				accept="<?php echo $accept_attr; ?>"
				multiple="multiple"
			/>
		</div>

		<div class="tcu-selected" id="<?php echo $uid; ?>-selected">
			<div class="tcu-selected-label" id="<?php echo $uid; ?>-sel-label"></div>
			<div class="tcu-chips" id="<?php echo $uid; ?>-chips"></div>
		</div>

		<div class="tcu-submit-row" id="<?php echo $uid; ?>-submit-row" style="display:none;">
			<button type="button"
				class="tcu-btn-submit tjcertupload-upload-btn"
				id="<?php echo $uid; ?>-btn"
				data-uid="<?php echo $uid; ?>"
				data-lesson-id="<?php echo $lesson_id; ?>"
				data-upload-url="<?php echo htmlspecialchars($upload_url, ENT_QUOTES); ?>"
				data-attempt="<?php echo $attempt; ?>"
				data-max-size="<?php echo $max_size; ?>"
				data-accepted-types="<?php echo htmlspecialchars(json_encode($acc_types), ENT_QUOTES); ?>"
			>
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
				<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_UPLOAD_BTN'); ?>
			</button>
		</div>

		<div class="tcu-progress" id="<?php echo $uid; ?>-progress">
			<div class="tcu-progress-top">
				<span><?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_UPLOADING'); ?></span>
				<span id="<?php echo $uid; ?>-pct">0%</span>
			</div>
			<div class="tcu-progress-track">
				<div class="tcu-progress-fill" id="<?php echo $uid; ?>-fill"></div>
			</div>
		</div>

		<div class="tcu-notice tcu-notice-error" id="<?php echo $uid; ?>-error">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
			<div class="tcu-notice-text" id="<?php echo $uid; ?>-error-text"></div>
		</div>

		<div class="tcu-notice tcu-notice-success" id="<?php echo $uid; ?>-success">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
			<div class="tcu-notice-text">
				<div class="tcu-notice-title"><?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_STATUS_SUBMITTED'); ?>!</div>
				<div id="<?php echo $uid; ?>-success-text"></div>
			</div>
		</div>

		<?php else : ?>
		<div class="tcu-preview">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
			<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_PREVIEW_NO_UPLOAD'); ?>
		</div>
		<?php endif; ?>

	</div>

</div>

<script type="text/javascript">
(function ($) {
	'use strict';
	$ = techjoomla.jQuery;

	var uid      = '<?php echo $uid; ?>';
	var maxMB    = <?php echo (int) $max_size; ?>;
	var accTypes = <?php echo json_encode($acc_types); ?>;

	var $zone      = $('#' + uid + '-zone');
	var $input     = $('#' + uid + '-input');
	var $selected  = $('#' + uid + '-selected');
	var $selLabel  = $('#' + uid + '-sel-label');
	var $chips     = $('#' + uid + '-chips');
	var $submitRow = $('#' + uid + '-submit-row');
	var $btn       = $('#' + uid + '-btn');
	var $progress  = $('#' + uid + '-progress');
	var $fill      = $('#' + uid + '-fill');
	var $pct       = $('#' + uid + '-pct');
	var $errBox    = $('#' + uid + '-error');
	var $errTxt    = $('#' + uid + '-error-text');
	var $okBox     = $('#' + uid + '-success');
	var $okTxt     = $('#' + uid + '-success-text');

	var _droppedFiles = null;

	function fmtSize(bytes) {
		if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
		if (bytes >= 1024) return (bytes / 1024).toFixed(0) + ' KB';
		return bytes + ' B';
	}

	function extClass(name) {
		var e = name.split('.').pop().toLowerCase();
		if (e === 'pdf') return 'tcu-ext-pdf';
		if (e === 'png') return 'tcu-ext-png';
		if (e === 'jpg' || e === 'jpeg') return 'tcu-ext-jpg';
		return 'tcu-ext-default';
	}

	function extLabel(name) { return name.split('.').pop().toUpperCase(); }

	function renderSelected(files) {
		$chips.empty();
		if (!files || !files.length) {
			$selected.hide();
			$submitRow.hide();
			return;
		}
		$selLabel.text(files.length + ' <?php echo addslashes(Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_CHOOSE_FILE')); ?>');
		for (var i = 0; i < files.length; i++) {
			var f = files[i];
			$chips.append(
				'<div class="tcu-chip">' +
				'<span class="tcu-file-ext ' + extClass(f.name) + '" style="width:26px;height:26px;font-size:9px;border-radius:5px;">' + extLabel(f.name) + '</span>' +
				'<span class="tcu-chip-name" title="' + f.name + '">' + f.name + '</span>' +
				'<span class="tcu-chip-size">' + fmtSize(f.size) + '</span>' +
				'</div>'
			);
		}
		$selected.show();
		$submitRow.show();
	}

	function clearNotices() { $errBox.hide(); $okBox.hide(); }

	function showError(msg) {
		$errTxt.text(msg);
		$errBox.css('display', 'flex');
		$okBox.hide();
	}

	function setProgress(pct) {
		$fill.css('width', pct + '%');
		$pct.text(pct + '%');
	}

	$(document).on('change', '#' + uid + '-input', function () {
		_droppedFiles = null;
		clearNotices();
		renderSelected(this.files);
	});

	$(document).on('dragover dragenter', '#' + uid + '-zone', function (e) {
		e.preventDefault();
		$zone.addClass('is-over');
	});
	$(document).on('dragleave', '#' + uid + '-zone', function () {
		$zone.removeClass('is-over');
	});

	$(document).on('drop', '#' + uid + '-zone', function (e) {
		e.preventDefault();
		$zone.removeClass('is-over');
		var dt = e.originalEvent.dataTransfer;
		if (dt && dt.files && dt.files.length) {
			_droppedFiles = dt.files;
			clearNotices();
			renderSelected(_droppedFiles);
		}
	});

	$(document).on('click', '.tjcertupload-replace-link', function (e) {
		e.preventDefault();
		var id = $(this).data('uid');
		$('#' + id + '-existing').slideUp(200);
		$('#' + id + '-form').slideDown(200);
	});

	$(document).on('click', '#' + uid + '-prev-toggle', function () {
		var $panel = $('#' + uid + '-prev-panel');
		var open   = $(this).attr('aria-expanded') === 'true';
		$(this).attr('aria-expanded', open ? 'false' : 'true');
		open ? $panel.slideUp(200) : $panel.slideDown(200);
	});

	$(document).on('click', '.tjcertupload-upload-btn', function () {
		var btn       = $(this);
		var lessonId  = btn.data('lesson-id');
		var uploadUrl = btn.data('upload-url');
		var attempt   = btn.data('attempt');
		var maxBytes  = maxMB * 1024 * 1024;
		var inputEl   = document.getElementById(uid + '-input');
		var files     = _droppedFiles || (inputEl && inputEl.files);

		clearNotices();

		if (!files || files.length === 0) {
			showError('<?php echo addslashes(Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_NO_FILE_SELECTED')); ?>');
			return;
		}

		var fd = new FormData;

		for (var i = 0; i < files.length; i++) {
			var file = files[i];
			var ext  = file.name.split('.').pop().toLowerCase();
			if (accTypes.indexOf(ext) === -1) {
				showError('<?php echo addslashes(Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_INVALID_TYPE_CLIENT')); ?> ' + accTypes.map(function (t) { return t.toUpperCase(); }).join(', '));
				return;
			}
			if (file.size > maxBytes) {
				showError('<?php echo addslashes(Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_FILE_TOO_LARGE_CLIENT')); ?> ' + maxMB + ' MB');
				return;
			}
			fd.append('certificate_file[]', file);
		}

		fd.append('lesson_id', lessonId);
		fd.append('attempt', attempt);

		btn.prop('disabled', true);
		$selected.hide();
		$submitRow.hide();
		$progress.show();
		setProgress(10);

		var timer = setInterval(function () {
			var cur = parseInt($fill.css('width')) / $fill.parent().width() * 100;
			if (cur < 80) setProgress(Math.min(cur + 5, 80));
		}, 200);

		$.ajax({
			url         : uploadUrl,
			type        : 'POST',
			data        : fd,
			processData : false,
			contentType : false,
			dataType    : 'json',
			success: function (res) {
				clearInterval(timer);
				setProgress(100);
				setTimeout(function () { $progress.hide(); setProgress(0); }, 500);
				btn.prop('disabled', false);

				if (res && res.success) {
					var msg = res.message || '<?php echo addslashes(Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_UPLOAD_SUCCESS')); ?>';
					$okTxt.text(msg);
					$okBox.css('display', 'flex');
					$zone.hide();

					if (res.autoplaylesson && res.lessonUrl) {
						setTimeout(function () { window.location.href = res.lessonUrl; }, 1800);
					}
				} else {
					showError((res && res.message) ? res.message : '<?php echo addslashes(Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_UPLOAD_FAILED')); ?>');
					$selected.show();
					$submitRow.show();
				}
			},
			error: function () {
				clearInterval(timer);
				$progress.hide();
				setProgress(0);
				btn.prop('disabled', false);
				showError('<?php echo addslashes(Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_UPLOAD_FAILED')); ?>');
				$selected.show();
				$submitRow.show();
			}
		});
	});

	// ── Remove a previously submitted file ─────────────────────
	$(document).on('click', '.tjcertupload-remove-btn', function (e) {
		e.preventDefault();
		var btn       = $(this);
		var storedAs  = btn.data('stored-as');
		var removeUrl = btn.data('remove-url');
		var lessonId  = btn.data('lesson-id');

		btn.prop('disabled', true);

		$.ajax({
			url         : removeUrl,
			type        : 'POST',
			data        : { lesson_id: lessonId, stored_as: storedAs },
			dataType    : 'json',
			success: function (res) {
				if (res && res.success) {
					// Remove every row that carries this stored_as across both sections
					$('.tcu-file-row[data-stored-as="' + storedAs + '"]').fadeOut(200, function () { $(this).remove(); });

					// If submitted card now has no files → hide it and show upload form
					setTimeout(function () {
						var remaining = $('#' + uid + '-existing .tcu-file-row').length;
						if (remaining === 0) {
							$('#' + uid + '-existing').slideUp(200);
							$('#' + uid + ' .tcu-pill-done').fadeOut(150);
							$('#' + uid + '-prev-panel').closest('.tcu-prev-wrap').slideUp(200);
							$('#' + uid + '-form').slideDown(200);
						}
					}, 250);
				} else {
					btn.prop('disabled', false);
					alert((res && res.message) ? res.message : '<?php echo addslashes(Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_REMOVE_FAILED')); ?>');
				}
			},
			error: function () {
				btn.prop('disabled', false);
				alert('<?php echo addslashes(Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_REMOVE_FAILED')); ?>');
			}
		});
	});

}(techjoomla.jQuery));
</script>
