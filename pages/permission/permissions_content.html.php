<?php
if (!function_exists('pm_c_h')) { function pm_c_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('pm_c_perm')) { function pm_c_perm($p) {
	if ($p === 'rw') return tr('Read & Write (rw)');
	if ($p === 'r') return tr('Read only (r)');
	return tr('No access');
} }
$canManage = GetValue('CanManage');
$tab = GetValue('Tab');
$curRepo = GetValue('Repo');
$curPath = GetValue('Path');
$ctx = GetValue('Ctx');
?>

<?php if (!$canManage) : ?>
	<div class="pm-card" style="border-left:4px solid #ef6c00;"><?php Translate('You currently have view permission only (missing ACL accesspaths.assign). Editing controls are disabled.'); ?></div>
<?php endif; ?>

<?php if ($tab === 'rules') : ?>
<div class="pm-card">
	<div class="pm-step-title">1. <?php Translate('Pick repository and directory level by level'); ?></div>
	<div class="pm-row">
		<label><b><?php Translate('Repository'); ?>：</b>
			<select id="pm_repo">
				<?php foreach (GetArrayValue('Repos') as $rp) : ?>
					<option value="<?php print(pm_c_h($rp['name'])); ?>" <?php if ($curRepo === $rp['name']) print('selected="selected"'); ?>><?php print(pm_c_h($rp['name'])); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		&nbsp; <b><?php Translate('Path'); ?>：</b>
		<span id="pm_path_selects">
			<?php foreach (GetArrayValue('PathLevels') as $lv) : ?>
				<select class="pm-path-level" data-level="<?php print((int)$lv['level']); ?>">
					<?php foreach ($lv['options'] as $opt) : ?>
						<option value="<?php print(pm_c_h($opt['value'])); ?>" <?php if ($lv['selected'] === $opt['value']) print('selected="selected"'); ?>><?php print(pm_c_h($opt['label'])); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endforeach; ?>
		</span>
		<span id="pm_loading" style="display:none;color:#1a5fb4;font-weight:bold;margin-left:8px;"><?php Translate('Loading, please wait...'); ?></span>
		&nbsp;
		<label><b><?php Translate('Or jump to existing section'); ?>：</b>
			<select id="pm_section_pick">
				<?php
				$inList = false;
				foreach ($ctx['sections_for_repo'] as $s) if (strcasecmp($s['header'], $ctx['header']) === 0) $inList = true;
				if (!$inList) : ?>
					<option value="<?php print(pm_c_h($ctx['header'])); ?>" selected="selected">[<?php print(pm_c_h($ctx['header'])); ?>] (<?php Translate('new section, not yet created'); ?>)</option>
				<?php endif; ?>
				<?php foreach ($ctx['sections_for_repo'] as $s) : ?>
					<option value="<?php print(pm_c_h($s['header'])); ?>" <?php if (strcasecmp($ctx['header'], $s['header']) === 0) print('selected="selected"'); ?>>
						[<?php print(pm_c_h($s['header'])); ?>] (L<?php print((int)$s['line']); ?>, <?php print(count($s['rules'])); ?> <?php Translate('rules'); ?>)
					</option>
				<?php endforeach; ?>
			</select>
		</label>
	</div>
	<div class="pm-hint"><?php Translate('Tip: switching repository or directory updates the table immediately without reloading the whole page. Files can also be selected to view/set file-level permissions.'); ?></div>
</div>

<input type="hidden" id="pm_current_header_val" value="<?php print(pm_c_h($ctx['header'])); ?>">

<div class="pm-card">
	<div class="pm-step-title">
		<?php Translate('Current target section'); ?>：[<b><?php print(pm_c_h($ctx['header'])); ?></b>]
		<?php if (!$ctx['section_exists']) : ?>
			<span class="pm-badge pm-warn"><?php Translate('Section does not exist yet — first rule write will create it'); ?></span>
		<?php else : ?>
			<span class="pm-badge pm-ok"><?php Translate('Section exists at line %0', array((int)$ctx['section_line'])); ?></span>
		<?php endif; ?>
		<?php if (!$ctx['section_exists'] || $curPath !== '/') : ?>
			<span style="font-weight:normal;font-size:12px;color:#555;margin-left:10px;"><?php Translate('Effective rights below are computed on selected path %0', array($curPath)); ?></span>
		<?php endif; ?>
	</div>

	<?php if ($canManage) : ?>
	<div class="pm-bulk-bar">
		<b><?php Translate('Filter (mouse-only)'); ?>：</b>
		<select id="pm_filter_perm">
			<option value="all"><?php Translate('All effective permissions'); ?></option>
			<option value="rw"><?php Translate('Effective: Read & Write (rw)'); ?></option>
			<option value="r"><?php Translate('Effective: Read only (r)'); ?></option>
			<option value="none"><?php Translate('Effective: No access'); ?></option>
		</select>
		<select id="pm_filter_src">
			<option value="all"><?php Translate('All sources'); ?></option>
			<option value="Direct"><?php Translate('Source: Direct'); ?></option>
			<option value="Group"><?php Translate('Source: Group'); ?></option>
			<option value="Wildcard"><?php Translate('Source: Wildcard'); ?></option>
			<option value="Exclusion"><?php Translate('Source: Exclusion'); ?></option>
			<option value="None"><?php Translate('Source: None'); ?></option>
		</select>
		<select id="pm_filter_type">
			<option value="all"><?php Translate('Users and groups'); ?></option>
			<option value="user"><?php Translate('Users only'); ?></option>
			<option value="group"><?php Translate('Groups only'); ?></option>
		</select>

		<span style="display:inline-block;width:18px;"></span>
		<b><?php Translate('Batch for checked rows'); ?>：</b>
		<select id="pm_bulk_val">
			<option value="rw"><?php Translate('Set rw (direct rule)'); ?></option>
			<option value="r"><?php Translate('Set r (direct rule)'); ?></option>
			<option value="none"><?php Translate('Set deny (empty value)'); ?></option>
			<option value="remove"><?php Translate('Remove direct rule (inherit parent)'); ?></option>
		</select>
		<button type="button" class="pm-btn" id="pm_stage_bulk"><?php Translate('Add to pending list'); ?></button>

		<span style="display:inline-block;width:18px;"></span>
		<select id="pm_copy_src">
			<option value=""><?php Translate('Copy rules from section...'); ?></option>
			<?php foreach (GetArrayValue('AllSectionsCopy') ?: array() as $cs) : if (strcasecmp($cs['header'], $ctx['header']) === 0) continue; ?>
				<option value="<?php print(pm_c_h($cs['header'])); ?>">[<?php print(pm_c_h($cs['header'])); ?>]</option>
			<?php endforeach; ?>
			<?php foreach ($ctx['sections_for_repo'] as $cs) : if (strcasecmp($cs['header'], $ctx['header']) === 0) continue; ?>
				<option value="<?php print(pm_c_h($cs['header'])); ?>">[<?php print(pm_c_h($cs['header'])); ?>]</option>
			<?php endforeach; ?>
		</select>
		<button type="button" class="pm-btn" id="pm_stage_copy"><?php Translate('Add copy to pending list'); ?></button>
		<?php if ($ctx['section_exists']) : ?>
			<button type="button" class="pm-btn pm-btn-danger" id="pm_stage_delete_section" style="margin-left:8px;"><?php Translate('Delete this whole section'); ?></button>
		<?php endif; ?>
	</div>
	<?php endif; ?>

	<div class="pm-mode-banner">
		<b><?php Translate('Write mode: user direct rules'); ?></b> —
		<?php Translate('The dropdown in "Edit direct rule" writes only the explicit user/group line in this section (or removes it to follow parent). To add a user into an authz group instead, switch to the "Group members" tab above — no accidental direct-rule spam.'); ?>
	</div>

	<table class="datatable pm-matrix" id="pm_matrix">
		<thead>
			<tr>
				<?php if ($canManage) : ?><th width="32"><input type="checkbox" id="pm_check_all"></th><?php endif; ?>
				<th width="140"><?php Translate('User / Group'); ?></th>
				<th width="215"><?php Translate('Direct rule in this section'); ?></th>
				<th width="245"><?php Translate('Groups & group rules'); ?></th>
				<th width="205"><?php Translate('Inherited from parent level'); ?></th>
				<th width="210"><?php Translate('Effective permission at selected path'); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ($ctx['rows'] as $row) :
			$dir = $row['dir_val'];
			$key = 'rule:' . $ctx['header'] . '|' . ($row['kind'] === 'group' ? '@' : '') . ltrim($row['principal'], '@');
			$srcClass = 'pm-src-tag';
			if ($row['source'] === tr('Direct')) $srcClass .= ' pm-src-explicit';
			elseif ($row['source'] === tr('Group')) $srcClass .= ' pm-src-group';
			elseif ($row['source'] === tr('Wildcard')) $srcClass .= ' pm-src-wildcard';
		?>
			<tr data-prow="1" data-kind="<?php print(pm_c_h($row['kind'])); ?>" data-eff="<?php print(pm_c_h($row['eff'])); ?>" data-source="<?php print(pm_c_h($row['source'])); ?>">
				<?php if ($canManage) : ?>
				<td><input type="checkbox" class="pm-row-check" data-kind="<?php print(pm_c_h($row['kind'])); ?>" value="<?php print(pm_c_h(ltrim($row['principal'], '@'))); ?>"></td>
				<?php endif; ?>
				<td>
					<b><?php print(pm_c_h($row['label'])); ?></b><br>
					<small style="color:#666;"><?php print(pm_c_h($row['origin'])); ?></small>
				</td>
				<td>
					<div><code><?php print(pm_c_h($row['direct_text'])); ?></code></div>
					<?php if ($canManage) : ?>
					<select class="pm-inline-sel" data-key="<?php print(pm_c_h($key)); ?>" data-header="<?php print(pm_c_h($ctx['header'])); ?>" data-principal="<?php print(pm_c_h(ltrim($row['principal'], '@') === $row['principal'] ? $row['principal'] : substr($row['principal'], 1))); ?>" data-kind="<?php print(pm_c_h($row['kind'])); ?>" data-orig="<?php print(pm_c_h($dir)); ?>">
						<option value="remove" <?php if ($dir === 'remove') print('selected="selected"'); ?>><?php Translate('Follow parent (remove line)'); ?></option>
						<option value="rw" <?php if ($dir === 'rw') print('selected="selected"'); ?>><?php Translate('Direct: rw'); ?></option>
						<option value="r" <?php if ($dir === 'r') print('selected="selected"'); ?>><?php Translate('Direct: r'); ?></option>
						<option value="none" <?php if ($dir === 'none') print('selected="selected"'); ?>><?php Translate('Direct: deny (empty)'); ?></option>
					</select>
					<?php endif; ?>
				</td>
				<td>
					<?php foreach ($row['groups_html_text'] as $gline) :
						$isHit = ($row['via_group'] !== null && mb_strpos($gline, '@' . $row['via_group']) === 0);
					?>
						<div class="pm-gline <?php print($isHit ? 'pm-gline-hit' : ''); ?>"><?php print(pm_c_h($gline)); ?></div>
					<?php endforeach; ?>
				</td>
				<td><small><?php print(pm_c_h($row['parent_text'])); ?></small></td>
				<td>
					<span class="ea-badge ea-<?php print(pm_c_h($row['eff'])); ?>"><?php print(pm_c_h(pm_c_perm($row['eff']))); ?></span>
					<span class="<?php print($srcClass); ?>"><?php print(pm_c_h($row['source'])); ?></span><br>
					<small><?php if ($row['via_raw'] !== '') : ?><code><?php print(pm_c_h($row['via_raw'])); ?></code> @ [<?php print(pm_c_h($row['via_sec'])); ?>]<?php else : ?><?php Translate('No matching rule (default deny)'); ?><?php endif; ?></small>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>

<?php else : /* groups tab */ ?>
<?php
$curGroup = GetValue('CurGroup');
$curMembers = GetArrayValue('CurGroupMembers');
$gList = GetArrayValue('GroupsList');
$allUsers = GetArrayValue('AllKnownUsers');
?>
<input type="hidden" id="pm_cur_group_val" value="<?php print(pm_c_h($curGroup)); ?>">
<div class="pm-cols">
	<div class="pm-col-left pm-card">
		<div class="pm-step-title"><?php Translate('Authz groups (click to select)'); ?></div>
		<p class="pm-hint"><?php Translate('Groups live in [groups] of authz and are referenced as @group in rules.'); ?></p>
		<?php foreach ($gList as $g) : ?>
			<div class="pm-group-item <?php print($g === $curGroup ? 'pm-group-active' : ''); ?>" data-group="<?php print(pm_c_h($g)); ?>">
				<span><b>@<?php print(pm_c_h($g)); ?></b></span>
				<span><?php print((int)(isset(GetValue('GroupCounts')[$g]) ? GetValue('GroupCounts')[$g] : 0)); ?> <?php Translate('members'); ?></span>
			</div>
		<?php endforeach; ?>
		<?php if (empty($gList)) : ?><p><small><?php Translate('No groups in authz yet.'); ?></small></p><?php endif; ?>

		<?php if ($canManage) : ?>
		<div style="margin-top:12px;border-top:1px dashed #ccc;padding-top:10px;">
			<label><b><?php Translate('Create new group (choose preset name)'); ?>：</b></label><br>
			<select id="pm_new_group_sel" style="margin:6px 0;width:100%;">
				<option value=""><?php Translate('-- choose a preset group name --'); ?></option>
				<?php foreach (GetArrayValue('AvailPresets') as $preset) : ?>
					<option value="<?php print(pm_c_h($preset)); ?>">@<?php print(pm_c_h($preset)); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="button" class="pm-btn" id="pm_stage_new_group"><?php Translate('Add create-group to pending'); ?></button>
		</div>
		<?php endif; ?>
	</div>

	<div class="pm-col-right pm-card">
		<?php if ($curGroup !== '') : $cnt = count($curMembers); ?>
			<div class="pm-step-title">@<?php print(pm_c_h($curGroup)); ?> — <?php Translate('Current members'); ?> (<span id="pm_group_member_cnt"><?php print((int)$cnt); ?></span>): <?php print(pm_c_h($curMembers ? implode(', ', $curMembers) : '-')); ?></div>
			<div class="pm-mode-banner">
				<b><?php Translate('Write mode: group membership (add user to group / remove user from group)'); ?></b> —
				<?php Translate('Click a user below to toggle membership (staged in pending list, previewed before write). Unlike direct rules, adding a member lets that user inherit ALL rules of this group. Other members of the group are NOT affected by adding/removing someone.'); ?>
			</div>
			<div style="margin:8px 0;">
				<?php foreach ($allUsers as $u) : $in = in_array($u, $curMembers, true); ?>
					<?php if ($canManage) : ?>
					<button type="button" class="pm-user-chip <?php print($in ? 'pm-chip-on' : ''); ?>" data-group="<?php print(pm_c_h($curGroup)); ?>" data-member="<?php print(pm_c_h($u)); ?>" data-in="<?php print($in ? '1' : '0'); ?>">
						<?php print($in ? '✔ ' : '+ '); ?><?php print(pm_c_h($u)); ?>
					</button>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>

			<?php if ($canManage) : ?>
			<div class="pm-card" style="background:#fafbfc;margin-top:14px;">
				<div class="pm-step-title"><?php Translate('Modify group rule (affects ALL %0 members of this group)', array((int)$cnt)); ?></div>
				<div class="pm-row">
					<select id="pm_group_rule_section">
						<?php foreach ($ctx['sections_for_repo'] as $s) : ?>
							<option value="<?php print(pm_c_h($s['header'])); ?>">[<?php print(pm_c_h($s['header'])); ?>] (L<?php print((int)$s['line']); ?>)</option>
						<?php endforeach; ?>
					</select>
					<select id="pm_group_rule_val">
						<option value="rw"><?php Translate('Group rule: rw'); ?></option>
						<option value="r" selected="selected"><?php Translate('Group rule: r'); ?></option>
						<option value="none"><?php Translate('Group rule: deny (empty)'); ?></option>
						<option value="remove"><?php Translate('Group rule: remove line'); ?></option>
					</select>
					<button type="button" class="pm-btn" id="pm_stage_group_rule"><?php Translate('Add group rule to pending'); ?></button>
				</div>
				<p class="pm-hint"><?php Translate('The dry-run preview explicitly lists how many members (and who) will be affected by a group rule change.'); ?></p>
			</div>
			<?php endif; ?>
		<?php else : ?>
			<p><?php Translate('Choose a group on the left.'); ?></p>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>

<?php $backups = GetArrayValue('Backups'); if (!empty($backups)) : ?>
<div class="pm-card">
	<div class="pm-step-title"><?php Translate('Recent authz backups (data/backup/authz/, git-ignored)'); ?></div>
	<?php foreach ($backups as $b) : ?>
		<div><small><code><?php print(pm_c_h($b['file'])); ?></code> — <?php print((int)$b['size']); ?> bytes, <?php print(pm_c_h($b['mtime'])); ?></small></div>
	<?php endforeach; ?>
</div>
<?php endif; ?>
