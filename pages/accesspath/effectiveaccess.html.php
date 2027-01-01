<?php
GlobalHeader();
$viewMode = GetValue('ViewMode');
$curRepo = GetValue('Repo');
$curPath = GetValue('Path');
$curUser = GetValue('User');
$curGroup = GetValue('Group');
function ea_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<style type="text/css">
.ea-tabs { margin: 8px 0 14px 0; }
.ea-tab { display:inline-block; padding:8px 22px; margin-right:4px; border:1px solid #c5d0dc; border-bottom:none; border-radius:4px 4px 0 0; text-decoration:none !important; background:#eef2f6; color:#333 !important; font-weight:bold; }
.ea-tab-active { background:#fff !important; color:#1a5fb4 !important; border-top:3px solid #1a5fb4; }
.ea-toolbar { background:#fff; border:1px solid #d6dde6; padding:12px 14px; margin-bottom:14px; }
.ea-toolbar table td { padding:5px 8px 5px 0; vertical-align:middle; border:none; }
.ea-toolbar label { font-weight:bold; margin-right:4px; }
.ea-toolbar select { padding:4px 6px; font-size:13px; min-width:140px; max-width:360px; }
.ea-crumb-label { font-size:12px; color:#666; display:block; margin-bottom:2px; }
.ea-badges { display:inline-flex; gap:6px; align-items:center; }
.ea-badge { display:inline-block; padding:2px 9px; border-radius:10px; color:#fff; font-weight:bold; font-size:12px; }
.ea-rw { background:#2e7d32; }
.ea-r { background:#ef6c00; }
.ea-none { background:#c62828; }
.ea-pill { display:inline-block; padding:3px 10px; margin-left:8px; background:#f0f3f7; border-radius:4px; font-size:12px; }
.ea-summary-card { padding:14px 16px; margin-bottom:12px; background:#fff; border:1px solid #ddd; border-left:6px solid #999; }
.ea-border-rw { border-left-color:#2e7d32; background:#f6fbf6; }
.ea-border-r { border-left-color:#ef6c00; background:#fffbf5; }
.ea-border-none { border-left-color:#c62828; background:#fff7f7; }
.ea-summary-title { font-size:16px; font-weight:bold; margin-bottom:8px; line-height:1.5; }
.ea-block { background:#fff; border:1px solid #dde3ea; padding:10px 12px; margin-bottom:12px; }
.ea-block-title { font-weight:bold; margin-bottom:6px; }
.ea-tag { display:inline-block; background:#e3f2fd; padding:2px 8px; border-radius:3px; margin:2px 4px 2px 0; font-size:12px; }
.ea-tag-muted { background:#f0f0f0; }
.ea-chips a { display:inline-block; margin:3px 6px 3px 0; padding:5px 10px; border-radius:4px; text-decoration:none !important; border:1px solid #ccc; background:#fafafa; color:#222 !important; }
.ea-chip-rw { border-left:4px solid #2e7d32 !important; }
.ea-chip-r { border-left:4px solid #ef6c00 !important; }
.ea-chip-none { border-left:4px solid #c62828 !important; }
.ea-details { background:#fff; border:1px solid #dde3ea; padding:8px 12px; margin-bottom:14px; }
.ea-details summary { cursor:pointer; font-weight:bold; color:#1a5fb4; }
.ea-matrix-toolbar { background:#fff; border:1px solid #d6dde6; padding:10px 12px; margin-bottom:8px; }
.ea-matrix-toolbar select { padding:3px 6px; }
.ea-stat { display:inline-block; margin-right:10px; font-weight:bold; }
.ea-sep { color:#ccc; margin:0 10px; }
tr[data-mrow="1"]:hover td { background:#eef6ff; }
tr[data-mrow="1"][data-open="1"] td { background:#e3f2fd !important; }

#ea_loading { display:none; color:#1a5fb4; font-weight:bold; margin-left:10px; }
.ea-note { color:#666; font-size:12px; }
</style>

<h1><?php Translate("Effective access check"); ?></h1>
<p class="hdesc"><?php Translate("Select repository, path, user or group using the mouse only — results update automatically."); ?></p>

<div class="ea-tabs">
	<a href="javascript:void(0)" class="ea-tab <?php print($viewMode === 'bydir' ? 'ea-tab-active' : ''); ?>" data-view="bydir" id="ea_tab_bydir"><?php Translate('By directory (who has access)'); ?></a>
	<a href="javascript:void(0)" class="ea-tab <?php print($viewMode === 'byuser' ? 'ea-tab-active' : ''); ?>" data-view="byuser" id="ea_tab_byuser"><?php Translate('By person or group'); ?></a>
</div>

<div class="ea-toolbar">
	<table>
		<tr>
			<td><label for="ea_repo"><?php Translate("Repository"); ?></label></td>
			<td>
				<select id="ea_repo">
					<?php foreach (GetArrayValue('Repos') as $rp) : ?>
						<option value="<?php print(ea_e($rp['name'])); ?>" <?php if ($curRepo === $rp['name']) print('selected="selected"'); ?>><?php print(ea_e($rp['name'])); ?></option>
					<?php endforeach; ?>
					<?php if ($curRepo !== '' && !in_array($curRepo, array_map(function($x){return $x['name'];}, GetArrayValue('Repos')))) : ?>
						<option value="<?php print(ea_e($curRepo)); ?>" selected="selected"><?php print(ea_e($curRepo)); ?></option>
					<?php endif; ?>
				</select>
			</td>
			<td><span class="ea-crumb-label"><?php Translate('Path (pick level by level, files included)'); ?></span></td>
			<td id="ea_path_selects" colspan="3">
				<?php foreach (GetArrayValue('PathLevels') as $lv) : ?>
					<select class="ea-path-level" data-level="<?php print((int)$lv['level']); ?>" style="min-width:130px;margin-right:4px;">
						<?php foreach ($lv['options'] as $opt) : ?>
							<option value="<?php print(ea_e($opt['value'])); ?>" <?php if ($lv['selected'] === $opt['value']) print('selected="selected"'); ?>><?php print(ea_e($opt['label'])); ?></option>
						<?php endforeach; ?>
					</select>
				<?php endforeach; ?>
			</td>
		</tr>
		<tr id="ea_user_row" style="<?php print($viewMode === 'byuser' ? '' : 'display:none;'); ?>">
			<td><label for="ea_user"><?php Translate("User"); ?></label></td>
			<td>
				<select id="ea_user">
					<?php foreach (GetArrayValue('UserOrigins') as $uname => $origins) : ?>
						<option value="<?php print(ea_e($uname)); ?>" <?php if ($curUser === $uname && $curGroup === '') print('selected="selected"'); ?>>
							<?php print(ea_e($uname)); ?> — <?php print(ea_e(implode(' / ', $origins))); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</td>
			<td><label for="ea_group"><?php Translate("Group"); ?></label></td>
			<td>
				<select id="ea_group">
					<option value=""><?php Translate('-- No group (check user above) --'); ?></option>
					<?php foreach (GetArrayValue('GroupInfo') as $gn => $gi) : ?>
						<option value="<?php print(ea_e($gn)); ?>" <?php if ($curGroup === $gn) print('selected="selected"'); ?>><?php print(ea_e($gi['label'])); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
			<td colspan="2"><span class="ea-note"><?php Translate('Choose User OR Group (picking one clears the other automatically).'); ?></span></td>
		</tr>
	</table>
</div>

<div id="ea_loading"><?php Translate('Loading, please wait...'); ?></div>
<div id="ea_results">
	<?php include('pages/accesspath/effectiveaccess_results.html.php'); ?>
</div>

<p class="ea-note">authz: <?php print(ea_e(GetValue('AuthFile'))); ?> · <?php Translate('All queries are read-only.'); ?></p>

<script type="text/javascript">
(function () {
	var treeNodes = <?php print(GetValue('TreeJson')); ?>;
	var eaState = {
		view: '<?php print(ea_e($viewMode)); ?>',
		repo: '<?php print(ea_e($curRepo)); ?>',
		path: '<?php print(ea_e($curPath)); ?>',
		u: '<?php print(ea_e($curUser)); ?>',
		g: '<?php print(ea_e($curGroup)); ?>'
	};
	if (eaState.u === '' && eaState.g !== '') { /* group selected */ }

	function childrenOf(parentPath) {
		var out = [];
		for (var i = 0; i < treeNodes.length; i++) {
			var n = treeNodes[i];
			if (n.path === '/') continue;
			var idx = n.path.lastIndexOf('/');
			var par = idx <= 0 ? '/' : n.path.substring(0, idx);
			if (par === parentPath) out.push(n);
		}
		out.sort(function (a, b) {
			if (a.is_dir !== b.is_dir) return a.is_dir ? -1 : 1;
			return a.name > b.name ? 1 : (a.name < b.name ? -1 : 0);
		});
		return out;
	}

	function buildLevels(path) {
		var segs = (path === '/' || path === '') ? [] : path.substring(1).split('/');
		var levels = [];
		var opts0 = [{value: '/', label: '<?php Translate("Root directory (/)"); ?>'}];
		var c0 = childrenOf('/');
		for (var k = 0; k < c0.length; k++) {
			opts0.push({value: c0[k].path, label: c0[k].name + (c0[k].is_dir ? '' : ' (<?php Translate("file"); ?>)')});
		}
		levels.push({selected: segs.length ? '/' + segs[0] : '/', options: opts0});

		var parent = '/';
		for (var i = 0; i < segs.length; i++) {
			var parentPath = (parent === '/' ? '' : parent) + '/' + segs[i];
			var ch = childrenOf(parentPath);
			if (ch.length > 0) {
				var opts = [{value: parentPath, label: '<?php Translate("Stay on this directory"); ?> (' + parentPath + ')'}];
				for (var j = 0; j < ch.length; j++) {
					opts.push({value: ch[j].path, label: ch[j].name + (ch[j].is_dir ? '' : ' (<?php Translate("file"); ?>)')});
				}
				var nextVal = (i + 1 < segs.length) ? (parentPath + '/' + segs[i + 1]) : parentPath;
				levels.push({selected: nextVal, options: opts});
			}
			parent = parentPath;
		}
		return levels;
	}

	function renderPathSelects() {
		var levels = buildLevels(eaState.path);
		var html = '';
		for (var i = 0; i < levels.length; i++) {
			var lv = levels[i];
			html += '<select class="ea-path-level" data-level="' + (i + 1) + '" style="min-width:130px;margin-right:4px;margin-bottom:3px;">';
			for (var j = 0; j < lv.options.length; j++) {
				var sel = (lv.options[j].value === lv.selected) ? ' selected="selected"' : '';
				html += '<option value="' + escapeHtml(lv.options[j].value) + '"' + sel + '>' + escapeHtml(lv.options[j].label) + '</option>';
			}
			html += '</select>';
		}
		jQuery('#ea_path_selects').html(html);
	}

	function escapeHtml(s) {
		return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
	}

	function syncUrl() {
		if (window.history && window.history.replaceState) {
			var u = 'effectiveaccess.php?view=' + encodeURIComponent(eaState.view) + '&r=' + encodeURIComponent(eaState.repo) + '&p=' + encodeURIComponent(eaState.path) + '&u=' + encodeURIComponent(eaState.u) + '&g=' + encodeURIComponent(eaState.g);
			window.history.replaceState({}, '', u);
		}
	}

	function refreshResults() {
		syncUrl();
		jQuery('#ea_loading').show();
		jQuery.ajax({
			url: 'effectiveaccess.php',
			type: 'GET',
			dataType: 'json',
			data: {ajax: 1, view: eaState.view, r: eaState.repo, p: eaState.path, u: eaState.u, g: eaState.g},
			timeout: 20000,
			success: function (resp) {
				jQuery('#ea_loading').hide();
				if (resp && typeof resp.html !== 'undefined') {
					jQuery('#ea_results').html(resp.html);
					applyMatrixFilters();
				}
			},
			error: function () {
				jQuery('#ea_loading').hide();
			}
		});
	}

	function applyMatrixFilters() {
		var perm = jQuery('#ea_filter_perm').val() || 'all';
		var grp = jQuery('#ea_filter_group').val() || '';
		var typ = jQuery('#ea_filter_type').val() || 'all';
		jQuery('#ea_matrix_table tbody tr[data-mrow]').each(function () {
			var $tr = jQuery(this);
			var show = true;
			if (perm !== 'all' && $tr.attr('data-perm') !== perm) show = false;
			if (show && grp !== '') {
				var gs = ($tr.attr('data-groups') || '').split(',');
				if (jQuery.inArray(grp, gs) === -1) show = false;
			}
			if (show && typ !== 'all' && $tr.attr('data-kind') !== typ) show = false;
			$tr.toggle(show);
			var $d = $tr.next('tr.ea-mdetail');
			if (!show || $tr.attr('data-open') !== '1') $d.hide();
		});
	}

	jQuery('.ea-tab').live('click', function (e) {
		e.preventDefault();
		eaState.view = jQuery(this).attr('data-view');
		jQuery('.ea-tab').removeClass('ea-tab-active');
		jQuery(this).addClass('ea-tab-active');
		jQuery('#ea_user_row').toggle(eaState.view === 'byuser');
		if (eaState.view === 'byuser' && eaState.u === '' && eaState.g === '') {
			var firstU = jQuery('#ea_user option:first').val();
			if (firstU) { eaState.u = firstU; jQuery('#ea_user').val(firstU); }
		}
		refreshResults();
	});

	jQuery('#ea_repo').live('change', function () {
		eaState.repo = jQuery(this).val() || '';
		eaState.path = '/';
		jQuery('#ea_loading').show();
		jQuery.getJSON('effectiveaccess.php', {ajax: 'tree', r: eaState.repo}, function (resp) {
			if (resp && resp.nodes) treeNodes = resp.nodes;
			renderPathSelects();
			refreshResults();
		}).error(function () {
			jQuery('#ea_loading').hide();
			renderPathSelects();
		});
	});

	jQuery('#ea_path_selects select.ea-path-level').live('change', function () {
		var level = parseInt(jQuery(this).attr('data-level'), 10);
		var chosen = jQuery(this).val();
		// If a deeper dropdown already points inside this subtree, keep its deeper selection
		jQuery('#ea_path_selects select.ea-path-level').each(function () {
			var lv = parseInt(jQuery(this).attr('data-level'), 10);
			if (lv > level) {
				var v = jQuery(this).val();
				if (v && v !== chosen && (chosen === '/' || v.indexOf(chosen + '/') === 0)) chosen = v;
			}
		});
		eaState.path = chosen;
		renderPathSelects();
		refreshResults();
	});

	jQuery('#ea_user').live('change', function () {
		eaState.u = jQuery(this).val() || '';
		if (eaState.u !== '') {
			eaState.g = '';
			jQuery('#ea_group').val('');
		}
		refreshResults();
	});

	jQuery('#ea_group').live('change', function () {
		eaState.g = jQuery(this).val() || '';
		if (eaState.g !== '') {
			eaState.u = '';
			jQuery('#ea_user').val('');
		} else if (eaState.u === '') {
			var firstU = jQuery('#ea_user option:first').val();
			if (firstU) { eaState.u = firstU; jQuery('#ea_user').val(firstU); }
		}
		refreshResults();
	});

	jQuery('.ea-jump-path').live('click', function (e) {
		e.preventDefault();
		eaState.path = jQuery(this).attr('data-path');
		renderPathSelects();
		refreshResults();
	});

	jQuery('#ea_filter_perm, #ea_filter_group, #ea_filter_type').live('change', function () {
		applyMatrixFilters();
	});

	jQuery('tr[data-mrow]').live('click', function () {
		var $tr = jQuery(this);
		var $d = jQuery(this).next('tr[data-mdetail]');
		var isOpen = ($tr.attr('data-open') === '1');
		if (isOpen) { $tr.removeAttr('data-open'); $d.hide(); }
		else { $tr.attr('data-open', '1'); $d.show(); }
	});
})();
</script>

<?php GlobalFooter(); ?>
