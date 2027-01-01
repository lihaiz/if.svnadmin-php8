<?php
GlobalHeader();
$tab = GetValue('Tab');
function pm_tpl_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<style type="text/css">
.pm-tabs { margin: 8px 0 12px 0; }
.pm-tab { display:inline-block; padding:8px 22px; margin-right:4px; border:1px solid #c5d0dc; border-bottom:none; border-radius:4px 4px 0 0; text-decoration:none !important; background:#eef2f6; color:#333 !important; font-weight:bold; cursor:pointer; }
.pm-tab-active { background:#fff !important; color:#1a5fb4 !important; border-top:3px solid #1a5fb4; }
.pm-guide { background:#eef6ff; border:1px solid #cfe3ff; border-left:5px solid #1a5fb4; padding:10px 14px; margin-bottom:12px; line-height:1.65; }
.pm-card { background:#fff; border:1px solid #dde3ea; padding:12px 14px; margin-bottom:12px; }
.pm-step-title { font-weight:bold; font-size:14px; margin-bottom:8px; }
.pm-row select { padding:4px 8px; font-size:13px; margin:2px 4px 4px 0; max-width:340px; }
.pm-hint { color:#666; font-size:12px; margin:4px 0 10px 0; line-height:1.5; }
.pm-badge { display:inline-block; font-size:12px; padding:2px 8px; border-radius:10px; margin-left:6px; color:#fff; }
.pm-ok { background:#2e7d32; }
.pm-warn { background:#ef6c00; }
.pm-btn { padding:5px 12px; border:1px solid #c3ccd8; background:#f7f9fb; border-radius:4px; cursor:pointer; font-size:12px; color:#222; }
.pm-btn:hover { background:#e9f2fc; }
.pm-btn-primary { background:#1a5fb4; color:#fff; border-color:#1a5fb4; }
.pm-btn-primary:hover { background:#174d91; }
.pm-btn-danger { background:#fff0f0; color:#c62828; border-color:#e6b3b3; }
.pm-btn:disabled { opacity:0.5; cursor:not-allowed; }
.pm-bulk-bar { background:#f6f8fa; padding:10px 12px; margin-bottom:10px; border:1px solid #e4e8ee; border-radius:4px; }
.pm-inline-sel { padding:3px 5px; font-size:12px; min-width:112px; }
.pm-inline-sel.pm-staged { outline:2px solid #ef6c00; background:#fff8e1; }
.ea-badge { display:inline-block; padding:2px 8px; border-radius:10px; color:#fff; font-weight:bold; font-size:12px; }
.ea-rw { background:#2e7d32; }
.ea-r { background:#ef6c00; }
.ea-none { background:#c62828; }
.pm-src-tag { display:inline-block; font-size:11px; padding:1px 6px; border-radius:3px; background:#eceff1; color:#37474f; margin-left:4px; }
.pm-src-explicit { background:#e3f2fd; color:#1565c0; }
.pm-src-group { background:#f3e5f5; color:#6a1b9a; }
.pm-src-wildcard { background:#e8f5e9; color:#2e7d32; }
tr[data-prow]:hover td { background:#f4f9ff !important; }
tr[data-prow] td { vertical-align:top; padding:8px 6px; line-height:1.55; }
.pm-gline { font-size:12px; color:#37474f; }
.pm-gline-hit { color:#6a1b9a; font-weight:bold; }
.pm-diff-box { font-family:monospace; font-size:12px; background:#1e1e1e; color:#eee; padding:10px 12px; border-radius:4px; overflow-x:auto; max-height:420px; overflow-y:auto; }
.pm-diff-add { color:#7ee787; white-space:pre; }
.pm-diff-remove { color:#ff7b72; white-space:pre; }
.pm-diff-context { color:#c9d1d9; white-space:pre; }
.pm-notice-item { background:#fff8e1; border-left:4px solid #ef6c00; padding:8px 10px; margin-bottom:6px; font-size:13px; line-height:1.6; }
.pm-impact-table td, .pm-impact-table th { padding:4px 8px; font-size:12px; }
.pm-pending-bar { position:sticky; bottom:0; z-index:500; background:#fff8e1; border:2px solid #ef6c00; border-radius:6px; padding:10px 14px; margin-top:12px; box-shadow:0 -2px 10px rgba(0,0,0,0.08); display:none; }
.pm-preview-box { background:#fff; border:2px solid #1a5fb4; border-radius:6px; padding:14px 16px; margin-top:12px; }
.pm-toast { position:fixed; top:14px; right:18px; z-index:9999; padding:10px 18px; border-radius:5px; color:#fff; font-weight:bold; box-shadow:0 3px 10px rgba(0,0,0,0.18); display:none; max-width:520px; }
.pm-cols { display:flex; gap:14px; align-items:flex-start; }
.pm-col-left { width:32%; min-width:240px; }
.pm-col-right { flex:1; }
.pm-group-item { display:flex; justify-content:space-between; padding:9px 10px; border:1px solid #e3e7ed; border-radius:4px; margin-bottom:5px; cursor:pointer; background:#fafbfc; }
.pm-group-item:hover { background:#eef6ff; }
.pm-group-active { background:#e3f2fd !important; border-color:#1a5fb4 !important; }
.pm-user-chip { display:inline-block; padding:6px 12px; margin:4px 5px 0 0; border-radius:16px; border:1px solid #cbd3de; background:#f3f5f7; color:#333; cursor:pointer; font-size:13px; }
.pm-chip-on { background:#2e7d32; color:#fff !important; border-color:#2e7d32; }
.pm-chip-staged-in { background:#e8f5e9; border:2px solid #2e7d32; }
.pm-chip-staged-out { background:#ffebee; border:2px solid #c62828; text-decoration:line-through; }
.pm-mode-banner { background:#f3e5f5; border-left:4px solid #6a1b9a; padding:8px 12px; margin:8px 0; font-size:13px; }
</style>

<h1><?php Translate("Permission management"); ?></h1>
<p class="hdesc"><?php Translate("Mouse-only permission workbench: pick repository and directory, preview exact diff and group impact before any write."); ?></p>

<div class="pm-tabs">
	<span class="pm-tab <?php print($tab === 'rules' ? 'pm-tab-active' : ''); ?>" data-tab="rules" id="pm_tab_rules"><?php Translate('Directory access rules'); ?></span>
	<span class="pm-tab <?php print($tab === 'groups' ? 'pm-tab-active' : ''); ?>" data-tab="groups" id="pm_tab_groups"><?php Translate('Group members (add user to group)'); ?></span>
</div>

<div class="pm-guide">
	<b><?php Translate('Quick guide'); ?>：</b>
	1) <?php Translate('Pick repository and click path dropdowns level by level (no typing).'); ?>
	2) <?php Translate('Change the inline dropdown on a row (or check multiple rows and batch-set) — nothing is written yet.'); ?>
	3) <?php Translate("Click Preview diff to see exact lines added/modified/removed, inheritance warnings and affected group members. Only clicking Confirm write saves the file and creates a backup."); ?>
</div>

<div id="pm_toast" class="pm-toast"></div>
<div id="pm_content">
	<?php include('pages/permission/permissions_content.html.php'); ?>
</div>

<div id="pm_pending_bar" class="pm-pending-bar">
	<b id="pm_pending_text"></b>
	<button type="button" class="pm-btn pm-btn-primary" id="pm_do_preview" style="margin-left:12px;"><?php Translate('Preview diff'); ?></button>
	<button type="button" class="pm-btn" id="pm_clear_pending"><?php Translate('Clear pending changes'); ?></button>
	<span id="pm_pending_list" style="display:block;font-size:12px;color:#555;margin-top:6px;"></span>
</div>

<div id="pm_preview_panel" class="pm-preview-box" style="display:none;"></div>

<p style="color:#777;font-size:12px;margin-top:14px;">
	<?php Translate('Authz file'); ?>: <code><?php print(pm_tpl_h(GetValue('AuthFile'))); ?></code> ·
	<?php Translate('Every write automatically backs up authz to data/backup/authz/ (not tracked by git) and verifies after writing.'); ?>
</p>

<script type="text/javascript">
(function () {
	var curTab = '<?php print(pm_tpl_h($tab)); ?>';
	var curRepo = '<?php print(pm_tpl_h(GetValue('Repo'))); ?>';
	var curPath = '<?php print(pm_tpl_h(GetValue('Path'))); ?>';
	// staged map: key -> {opSpec, label, value}
	var staged = {};
	var lastPreview = null;

	function h(s) {
		return String(s === null || s === undefined ? '' : s)
			.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
	}
	function showToast(msg, ok) {
		var $t = jQuery('#pm_toast');
		$t.stop(true, true).css('background', ok === false ? '#c62828' : '#2e7d32').text(msg).show();
		setTimeout(function () { $t.fadeOut(300); }, 3500);
	}
	function syncUrl() {
		if (window.history && window.history.replaceState) {
			var u = 'permissions.php?tab=' + encodeURIComponent(curTab) + '&r=' + encodeURIComponent(curRepo) + '&p=' + encodeURIComponent(curPath);
			if (curTab === 'groups') u += '&group=' + encodeURIComponent(jQuery('#pm_cur_group_val').val() || '');
			window.history.replaceState({}, '', u);
		}
	}

	function reloadContent(extra) {
		var params = {ajax: 'render', tab: curTab, r: curRepo, p: curPath, section: curRepo + ':' + curPath};
		if (curTab === 'groups') params.group = (extra && extra.group) || jQuery('#pm_cur_group_val').val() || '';
		if (extra && extra.group) params.group = extra.group;
		jQuery.getJSON('permissions.php', params, function (resp) {
			if (resp && resp.html !== undefined) {
				jQuery('#pm_content').html(resp.html);
				markStagedControls();
				syncUrl();
			}
		});
	}

	function valLabel(v) {
		if (v === 'rw') return '读写(rw)';
		if (v === 'r') return '只读(r)';
		if (v === 'none') return '无权限(空值)';
		return '跟随上级(删行)';
	}

	function updatePendingBar() {
		var keys = [];
		for (var k in staged) if (staged.hasOwnProperty(k)) keys.push(k);
		if (keys.length === 0) {
			jQuery('#pm_pending_bar').hide();
			return;
		}
		jQuery('#pm_pending_bar').show();
		jQuery('#pm_pending_text').text('待提交变更 ' + keys.length + ' 项（尚未写入 authz）');
		var html = '';
		for (var i = 0; i < keys.length; i++) {
			html += '<div>• ' + h(staged[keys[i]].label) + '</div>';
		}
		jQuery('#pm_pending_list').html(html);
	}

	function markStagedControls() {
		jQuery('.pm-inline-sel').each(function () {
			var $s = jQuery(this);
			var key = $s.attr('data-key');
			$s.removeClass('pm-staged');
			if (staged[key]) {
				$s.addClass('pm-staged');
				$s.val(staged[key].op.value);
			} else {
				$s.val($s.attr('data-orig'));
			}
		});
	}

	function stageRule(header, principal, kind, val, labelHint) {
		var op = {op: 'set_rule', header: header, principal: principal, kind: kind, value: val};
		var key = 'rule:' + header + '|' + (kind === 'group' ? '@' : '') + principal.replace(/^@/, '');
		var what = kind === 'group' ? ('组规则 ' + (principal[0] === '@' ? principal : '@' + principal)) : ('用户直连规则 ' + principal);
		staged[key] = {op: op, label: '[' + header + '] ' + what + ' → ' + valLabel(val) + (labelHint ? ' (' + labelHint + ')' : '')};
		updatePendingBar();
	}

	jQuery('.pm-tab').live('click', function () {
		curTab = jQuery(this).attr('data-tab');
		jQuery('.pm-tab').removeClass('pm-tab-active');
		jQuery(this).addClass('pm-tab-active');
		jQuery('#pm_preview_panel').hide();
		reloadContent();
	});

	jQuery('#pm_repo').live('change', function () {
		curRepo = jQuery(this).val() || '';
		curPath = '/';
		jQuery('#pm_loading').show();
		jQuery.getJSON('permissions.php', {ajax: 'tree', r: curRepo}, function (resp) {
			if (resp && resp.nodes) window.pmTreeNodes = resp.nodes;
			jQuery('#pm_loading').hide();
			reloadContent();
		}).error(function () {
			jQuery('#pm_loading').hide();
			reloadContent();
		});
	});

	jQuery('#pm_path_selects select.pm-path-level').live('change', function () {
		var level = parseInt(jQuery(this).attr('data-level'), 10);
		var chosen = jQuery(this).val();
		// Keep deeper chosen path if deeper select already picked inside this subtree
		jQuery('#pm_path_selects select.pm-path-level').each(function () {
			var lv = parseInt(jQuery(this).attr('data-level'), 10);
			if (lv > level) {
				var v = jQuery(this).val();
				if (v && v !== chosen && (chosen === '/' || v.indexOf(chosen + '/') === 0)) chosen = v;
			}
		});
		curPath = chosen;
		reloadContent();
	});

	jQuery('#pm_section_pick').live('change', function () {
		var hdr = jQuery(this).val();
		if (!hdr) return;
		var idx = hdr.indexOf(':');
		curRepo = hdr.substring(0, idx);
		curPath = hdr.substring(idx + 1) || '/';
		reloadContent();
	});

	// Filter dropdowns (mouse-only)
	jQuery('#pm_filter_perm, #pm_filter_src, #pm_filter_type').live('change', function () {
		applyFilters();
	});

	function applyFilters() {
		var fp = jQuery('#pm_filter_perm').val() || 'all';
		var fs = jQuery('#pm_filter_src').val() || 'all';
		var ft = jQuery('#pm_filter_type').val() || 'all';
		jQuery('tr[data-prow]').each(function () {
			var $tr = jQuery(this);
			var ok = true;
			if (fp !== 'all' && $tr.attr('data-eff') !== fp) ok = false;
			if (ok && fs !== 'all' && $tr.attr('data-source') !== fs) ok = false;
			if (ok && ft !== 'all' && $tr.attr('data-kind') !== ft) ok = false;
			$tr.toggle(ok);
		});
	}

	// Inline select -> stage direct rule (or group rule if row kind is group)
	jQuery('.pm-inline-sel').live('change', function () {
		var $s = jQuery(this);
		var header = $s.attr('data-header');
		var pr = $s.attr('data-principal');
		var kind = $s.attr('data-kind');
		var orig = $s.attr('data-orig');
		var val = $s.val();
		var key = $s.attr('data-key');
		if (val === orig && !staged[key]) { delete staged[key]; }
		else if (val === orig) { delete staged[key]; }
		else {
			var op = {op: 'set_rule', header: header, principal: pr, kind: kind, value: val};
			var what = kind === 'group' ? ('组规则 ' + pr) : ('用户直连规则 ' + pr);
			staged[key] = {op: op, label: '[' + header + '] ' + what + ' → ' + valLabel(val)};
		}
		updatePendingBar();
		markStagedControls();
	});

	jQuery('#pm_check_all').live('click', function () {
		var c = jQuery(this).is(':checked');
		jQuery('tr[data-prow]:visible .pm-row-check').each(function () { jQuery(this).attr('checked', c); });
	});

	jQuery('#pm_stage_bulk').live('click', function () {
		var val = jQuery('#pm_bulk_val').val();
		var header = jQuery('#pm_current_header_val').val();
		var count = 0;
		jQuery('tr[data-prow]:visible .pm-row-check:checked').each(function () {
			var pr = jQuery(this).val();
			var kind = jQuery(this).attr('data-kind');
			stageRule(header, pr, kind, val, '批量');
			count++;
		});
		if (!count) { showToast('请先勾选要批量修改的行', false); return; }
		markStagedControls();
		showToast('已把 ' + count + ' 项加入待提交列表（尚未写盘）', true);
	});

	jQuery('#pm_stage_copy').live('click', function () {
		var src = jQuery('#pm_copy_src').val();
		if (!src) { showToast('请选择要复制来源的规则段', false); return; }
		var dst = jQuery('#pm_current_header_val').val();
		staged['copy:' + src + '->' + dst] = {op: {op: 'copy_rules', src_header: src, dst_header: dst}, label: '复制 [' + src + '] 的规则到 [' + dst + ']（覆盖同名项）'};
		updatePendingBar();
	});

	jQuery('#pm_stage_delete_section').live('click', function () {
		var header = jQuery('#pm_current_header_val').val();
		staged['del:' + header] = {op: {op: 'delete_section', header: header}, label: '删除整个规则段 [' + header + ']（权限回退到上级继承）'};
		updatePendingBar();
	});

	// Group tab interactions
	jQuery('.pm-group-item').live('click', function () {
		curTab = 'groups';
		jQuery('#pm_preview_panel').hide();
		reloadContent({group: jQuery(this).attr('data-group')});
	});

	jQuery('.pm-user-chip').live('click', function () {
		var $c = jQuery(this);
		var g = $c.attr('data-group');
		var m = $c.attr('data-member');
		var inGroup = $c.attr('data-in') === '1';
		var key = 'gm:' + g + ':' + m;
		// Determine target desired state based on current staged or original
		var curIn = staged[key] ? (staged[key].op.op === 'add_member') : inGroup;
		var nextIn = !curIn;
		if (nextIn === inGroup) {
			delete staged[key];
		} else {
			staged[key] = {
				op: {op: nextIn ? 'add_member' : 'remove_member', group: g, member: m},
				label: (nextIn ? '把用户 ' : '把用户 ') + m + (nextIn ? ' 加进组 @' : ' 从组 @') + g + (nextIn ? '' : ' 中移出')
			};
		}
		refreshChipStates();
		updatePendingBar();
	});

	function refreshChipStates() {
		jQuery('.pm-user-chip').each(function () {
			var $c = jQuery(this);
			var key = 'gm:' + $c.attr('data-group') + ':' + $c.attr('data-member');
			$c.removeClass('pm-chip-staged-in pm-chip-staged-out');
			if (staged[key]) {
				$c.addClass(staged[key].op.op === 'add_member' ? 'pm-chip-staged-in' : 'pm-chip-staged-out');
			}
		});
	}

	jQuery('#pm_stage_group_rule').live('click', function () {
		var g = jQuery('#pm_cur_group_val').val();
		var header = jQuery('#pm_group_rule_section').val();
		var val = jQuery('#pm_group_rule_val').val();
		if (!header) return;
		stageRule(header, '@' + g, 'group', val, '修改组规则会影响该组所有成员');
		showToast('已把组规则修改加入待提交列表', true);
	});

	jQuery('#pm_stage_new_group').live('click', function () {
		var g = jQuery('#pm_new_group_sel').val();
		if (!g) { showToast('请先在下拉里选一个预设新组名', false); return; }
		staged['newg:' + g] = {op: {op: 'set_group_members', group: g, members: []}, label: '新建空组 @' + g};
		updatePendingBar();
	});

	// Preview
	jQuery('#pm_do_preview').live('click', function () {
		var ops = [];
		for (var k in staged) if (staged.hasOwnProperty(k)) ops.push(staged[k].op);
		if (!ops.length) return;
		jQuery('#pm_preview_panel').show().html('<p>正在计算 dry-run 差异预览，请稍候...</p>');
		jQuery.ajax({
			url: 'permissions.php',
			type: 'POST',
			dataType: 'json',
			data: {ajax: '1', action: 'preview', ops: JSON.stringify(ops), r: curRepo, p: curPath},
			timeout: 30000,
			success: function (resp) {
				if (resp.type !== 'success') {
					jQuery('#pm_preview_panel').html('<div class="pm-notice-item">预览失败：' + h(resp.message) + '</div>');
					return;
				}
				lastPreview = resp.plan;
				renderPreview(resp.plan);
			},
			error: function () {
				jQuery('#pm_preview_panel').html('<div class="pm-notice-item">预览请求失败，请重试。</div>');
			}
		});
	});

	function renderPreview(plan) {
		var html = '<h3 style="margin-top:0;">Dry-run 差异预览（尚未写盘）</h3>';
		if (plan.no_change) {
			html += '<p>这些操作不会产生任何文件变化。</p><button type="button" class="pm-btn" id="pm_cancel_preview">关闭</button>';
			jQuery('#pm_preview_panel').html(html);
			return;
		}
		html += '<div style="margin-bottom:10px;"><b>目标规则段：</b>';
		if (!plan.targets.length) html += ' <code>[groups]</code>';
		for (var t = 0; t < plan.targets.length; t++) {
			var tg = plan.targets[t];
			html += ' <span class="pm-badge ' + (tg.is_new_section ? 'pm-warn' : 'pm-ok') + '">' + h(tg.header) +
				' — 第 ' + (tg.section_line || '?') + ' 行' + (tg.is_new_section ? '（新建段）' : '') + '</span>';
		}
		html += '</div>';

		if (plan.notices && plan.notices.length) {
			html += '<div style="margin-bottom:10px;"><b>影响范围与继承提示：</b>';
			for (var n = 0; n < plan.notices.length; n++) {
				html += '<div class="pm-notice-item">' + h(plan.notices[n]) + '</div>';
			}
			html += '</div>';
		}

		html += '<div><b>authz 行级差异（共变更 ' + plan.changed_lines + ' 行）：</b></div><div class="pm-diff-box">';
		for (var d = 0; d < plan.diff.length; d++) {
			var ln = plan.diff[d];
			var cls = ln.type === 'add' ? 'pm-diff-add' : (ln.type === 'remove' ? 'pm-diff-remove' : 'pm-diff-context');
			var pos = ln.new_line ? ('新L' + ln.new_line) : ('旧L' + ln.old_line);
			html += '<div class="' + cls + '">' + (ln.type === 'skip' ? '  ...' : (pos + '  ' + h(ln.text))) + '</div>';
		}
		html += '</div>';

		if (plan.impacts && plan.impacts.length) {
			html += '<div style="margin-top:10px;"><b>相关用户生效权限变化（当前目录 ' + h(curRepo + ':' + curPath) + '）：</b></div>';
			html += '<table class="datatable pm-impact-table" style="margin-top:6px;"><thead><tr><th>用户</th><th>修改前</th><th>修改后</th><th>规则来源变化</th></tr></thead><tbody>';
			for (var i = 0; i < plan.impacts.length; i++) {
				var im = plan.impacts[i];
				html += '<tr><td>' + h(im.user) + '</td><td>' + h(im.before) + '</td><td><b>' + h(im.after) + '</b></td><td><code>' + h(im.before_via) + '</code> → <code>' + h(im.after_via) + '</code></td></tr>';
			}
			html += '</tbody></table>';
		}

		html += '<div style="margin-top:12px;"><button type="button" class="pm-btn pm-btn-primary" id="pm_confirm_write">确认写入（自动备份后落盘）</button> <button type="button" class="pm-btn" id="pm_cancel_preview">取消预览（保留待提交项）</button></div>';
		jQuery('#pm_preview_panel').html(html);
		jQuery('#pm_preview_panel')[0].scrollIntoView(true);
	}

	jQuery('#pm_cancel_preview').live('click', function () {
		jQuery('#pm_preview_panel').hide();
	});

	jQuery('#pm_clear_pending').live('click', function () {
		staged = {};
		jQuery('#pm_preview_panel').hide();
		updatePendingBar();
		markStagedControls();
		refreshChipStates();
	});

	jQuery('#pm_confirm_write').live('click', function () {
		if (!lastPreview) return;
		var ops = [];
		for (var k in staged) if (staged.hasOwnProperty(k)) ops.push(staged[k].op);
		var $btn = jQuery(this);
		$btn.attr('disabled', 'disabled').text('正在写入...');
		jQuery.ajax({
			url: 'permissions.php',
			type: 'POST',
			dataType: 'json',
			data: {ajax: '1', action: 'commit', ops: JSON.stringify(ops), raw_before: lastPreview.raw_before, r: curRepo, p: curPath},
			timeout: 30000,
			success: function (resp) {
				if (resp.type === 'success') {
					staged = {};
					updatePendingBar();
					markStagedControls();
					refreshChipStates();
					reloadContent();
					var html = '<h3 style="margin-top:0;">写入完成</h3>';
					if (resp.backup) {
						html += '<p class="pm-notice-item" style="background:#e8f5e9;border-left-color:#2e7d32;">已写入并自动备份。备份文件：<code id="pm_last_backup_path">' + h(resp.backup) + '</code>（已存在: ' + (resp.backup_exists ? '是' : '否') + '，git 已忽略: ' + (resp.backup_git_ignored ? '是' : '否') + '）</p>';
					} else {
						html += '<p>无实际文件变化，未执行写入。</p>';
					}
					html += '<div><b>本次实际落盘 diff：</b></div><div class="pm-diff-box" id="pm_committed_diff">';
					for (var i = 0; i < resp.plan.diff.length; i++) {
						var ln = resp.plan.diff[i];
						if (ln.type === 'skip') continue;
						var cls = ln.type === 'add' ? 'pm-diff-add' : (ln.type === 'remove' ? 'pm-diff-remove' : 'pm-diff-context');
						var pos = ln.type === 'add' ? ('新L' + ln.new_line + '  ') : (ln.type === 'remove' ? ('旧L' + ln.old_line + '  ') : '');
						html += '<div class="' + cls + '" data-dtype="' + ln.type + '">' + pos + h(ln.text) + '</div>';
					}
					html += '</div><p><button type="button" class="pm-btn" id="pm_cancel_preview">关闭</button></p>';
					jQuery('#pm_preview_panel').show().html(html);
					lastPreview = null;
					showToast(resp.message || '写入成功', true);
				} else {
					$btn.removeAttr('disabled').text('确认写入（自动备份后落盘）');
					showToast(resp.message || '写入失败（已回滚）', false);
				}
			},
			error: function () {
				$btn.removeAttr('disabled').text('确认写入（自动备份后落盘）');
				showToast('写入请求失败', false);
			}
		});
	});
})();
</script>
<?php GlobalFooter(); ?>
