<?php
$R = GetValue('Result');
$viewMode = GetValue('ViewMode');
function ea_perm_badge($access) {
	if ($access === 'rw') return '<span class="ea-badge ea-rw">' . htmlspecialchars(tr('Read & Write (rw)')) . '</span>';
	if ($access === 'r') return '<span class="ea-badge ea-r">' . htmlspecialchars(tr('Read only (r)')) . '</span>';
	return '<span class="ea-badge ea-none">' . htmlspecialchars(tr('No access')) . '</span>';
}
function ea_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>

<?php if ($viewMode === 'byuser') : ?>
	<?php if ($R !== null) : ?>
	<?php
		$via = isset($R['via']) ? $R['via'] : array('type' => 'none');
		$adMap = GetValue('AdUserGroupMap');
		$adGroupsOfUser = (!GetValue("ResultIsGroup") && isset($adMap[$R['user']])) ? $adMap[$R['user']] : array();
	?>
	<div class="ea-summary-card ea-border-<?php print(ea_h($R['access'])); ?>">
		<div class="ea-summary-title"><?php print(ea_h(GetValue('SummarySentence'))); ?></div>
		<div class="ea-perm-pills">
			<?php print(ea_perm_badge($R['access'])); ?>
			<span class="ea-pill"><?php Translate('Can read'); ?>：<?php print($R['can_read'] ? tr('Yes') : tr('No')); ?></span>
			<span class="ea-pill"><?php Translate('Can write'); ?>：<?php print($R['can_write'] ? tr('Yes') : tr('No')); ?></span>
		</div>
	</div>

	<?php $drill = GetArrayValue('DrillDown'); if (!empty($drill)) : ?>
	<div class="ea-block">
		<div class="ea-block-title"><?php Translate('Subdirectories and files at this level (click to jump)'); ?></div>
		<div class="ea-chips">
			<?php foreach ($drill as $ch) : ?>
				<a href="javascript:void(0)" class="ea-chip ea-chip-<?php print(ea_h($ch['access'])); ?> ea-jump-path" data-path="<?php print(ea_h($ch['path'])); ?>">
					<?php print($ch['is_dir'] ? '📁 ' : '📄 '); ?><?php print(ea_h($ch['name'])); ?>
					<small>[<?php print(ea_h($ch['access'])); ?>]</small>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endif; ?>

	<div class="ea-block">
		<div class="ea-block-title"><?php Translate('Group memberships'); ?></div>
		<div>
			<b>authz [groups]（SVN/Apache 实际生效依据）：</b>
			<?php if (!empty($R['user_groups'])) : ?>
				<?php foreach ($R['user_groups'] as $g) : ?><span class="ea-tag">@<?php print(ea_h($g)); ?></span><?php endforeach; ?>
			<?php else : ?>
				<small><?php Translate('No group memberships found in authz.'); ?></small>
			<?php endif; ?>
		</div>
		<?php if (!empty($adGroupsOfUser)) : ?>
		<div style="margin-top:4px;"><b>AD：</b><?php foreach ($adGroupsOfUser as $g) : ?><span class="ea-tag ea-tag-muted">@<?php print(ea_h($g)); ?></span><?php endforeach; ?></div>
		<?php endif; ?>
	</div>

	<div class="ea-block">
		<div class="ea-block-title"><?php Translate('Path inheritance levels (/ -> ... -> selected path)'); ?></div>
		<table class="datatable ea-hier-table">
			<thead>
				<tr>
					<th width="200"><?php Translate('Path level'); ?></th>
					<th width="200"><?php Translate('Section'); ?></th>
					<th width="130"><?php Translate('Status'); ?></th>
					<th><?php Translate('Rules at this level'); ?></th>
					<th width="100"><?php Translate('Level result'); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ($R['path_hierarchy'] as $lv) :
				$stLabel = tr('Effective (winning section)');
				$rowStyle = '';
				if ($lv['status'] === 'shadowed') { $stLabel = tr('Overridden by deeper section'); }
				elseif ($lv['status'] === 'no_section') { $stLabel = tr('No section at this level'); }
				else { $rowStyle = 'background:#e8f5e9;'; }
			?>
				<tr style="<?php print($rowStyle); ?>">
					<td><code><?php print(ea_h($lv['prefix'])); ?></code></td>
					<td><?php print($lv['section_header'] !== null ? '<code>[' . ea_h($lv['section_header']) . ']</code>' : '<span style="color:#888;">—</span>'); ?></td>
					<td><b><?php print(ea_h($stLabel)); ?></b></td>
					<td>
						<?php if (!empty($lv['rules'])) : ?>
							<?php foreach ($lv['rules'] as $rl) : ?><div><code><?php print(ea_h($rl['raw'])); ?></code> <small>(L<?php print((int)$rl['line']); ?>)</small></div><?php endforeach; ?>
						<?php elseif ($lv['section_header'] !== null) : ?>
							<small><?php Translate('Section has rules, none matching this principal'); ?></small>
						<?php else : ?>
							<small><?php Translate('Inherits from a parent section if one applies'); ?></small>
						<?php endif; ?>
					</td>
					<td><?php print(ea_perm_badge($lv['perm'])); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<details class="ea-details">
		<summary><?php Translate('Why? Full decision trace and rule details'); ?></summary>
		<div style="padding:8px 0;">
			<div><b><?php Translate('Winning rule'); ?>：</b>
				<?php if ($R['selected_rule'] !== null) : ?>
					<code><?php print(ea_h($R['selected_rule']['raw'])); ?></code> (L<?php print((int)$R['selected_rule']['line']); ?>)
				<?php else : ?>
					<?php Translate('No matching rule (default deny)'); ?>
				<?php endif; ?>
			</div>
			<table class="datatable" style="margin-top:8px;">
				<thead><tr><th width="40">#</th><th width="140"><?php Translate('Step'); ?></th><th width="160"><?php Translate('Location'); ?></th><th><?php Translate('Explanation'); ?></th></tr></thead>
				<tbody>
				<?php foreach ($R['chain'] as $i => $step) : ?>
					<tr>
						<td><?php print($i + 1); ?></td>
						<td><?php print(ea_h($step['step'])); ?></td>
						<td><?php print(ea_h(($step['header'] ? '[' . $step['header'] . '] ' : '') . ($step['line'] ? 'L' . $step['line'] : ''))); ?></td>
						<td><?php print(ea_h($step['detail'])); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if (!empty($R['parse_errors'])) : ?>
				<p style="color:#c62828;"><b>authz parse notes:</b> <?php print(ea_h(implode(' | ', $R['parse_errors']))); ?></p>
			<?php endif; ?>
		</div>
	</details>
	<?php else : ?>
		<div class="top-message top-message-info"><div class="top-message-content"><?php Translate('Please choose a user or group in the dropdowns above.'); ?></div></div>
	<?php endif; ?>

<?php else : /* bydir matrix */ ?>
	<?php $counts = GetValue('MatrixCounts'); ?>
	<div class="ea-matrix-toolbar">
		<span class="ea-stat">rw: <b><?php print((int)$counts['rw']); ?></b></span>
		<span class="ea-stat">r: <b><?php print((int)$counts['r']); ?></b></span>
		<span class="ea-stat">none: <b><?php print((int)$counts['none']); ?></b></span>
		<span class="ea-sep">|</span>
		<label><?php Translate('Permission filter'); ?>：
			<select id="ea_filter_perm" class="ea-instant">
				<option value="all"><?php Translate('All permissions'); ?></option>
				<option value="rw"><?php Translate('Only Read & Write (rw)'); ?></option>
				<option value="r"><?php Translate('Only Read only (r)'); ?></option>
				<option value="none"><?php Translate('Only No access'); ?></option>
			</select>
		</label>
		&nbsp;
		<label><?php Translate('Group filter'); ?>：
			<select id="ea_filter_group" class="ea-instant">
				<option value=""><?php Translate('All groups'); ?></option>
				<?php foreach (GetArrayValue('GroupInfo') as $gn => $gi) : ?>
					<option value="<?php print(ea_h($gn)); ?>"><?php print(ea_h($gi['label'])); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		&nbsp;
		<label><?php Translate('Type filter'); ?>：
			<select id="ea_filter_type" class="ea-instant">
				<option value="all"><?php Translate('Users and groups'); ?></option>
				<option value="user"><?php Translate('Users only'); ?></option>
				<option value="group"><?php Translate('Groups only'); ?></option>
			</select>
		</label>
		<span style="float:right;color:#666;font-size:12px;"><?php Translate('Click a row to expand its decision explanation'); ?></span>
	</div>

	<table class="datatable ea-matrix-table" id="ea_matrix_table">
		<thead>
			<tr>
				<th width="200"><?php Translate('User / Group'); ?></th>
				<th width="180"><?php Translate('Source'); ?></th>
				<th width="130"><?php Translate('Effective permission'); ?></th>
				<th width="170"><?php Translate('Via'); ?></th>
				<th><?php Translate('Rule / group detail'); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach (GetArrayValue('MatrixRows') as $idx => $row) :
			$rr = $row['result'];
			$via = $rr['via'];
			if ($via['type'] === 'wildcard') $viaLabel = tr('wildcard *');
			elseif ($via['type'] === 'group') $viaLabel = '@' . $via['group'];
			elseif ($via['type'] === 'explicit') $viaLabel = tr('explicit user');
			elseif ($via['type'] === 'exclude') $viaLabel = tr('exclusion ~');
			elseif ($via['type'] === 'alias') $viaLabel = tr('alias');
			else $viaLabel = tr('no rule');
			$ruleText = $via['raw'] !== null ? $via['raw'] : tr('No matching rule');
		?>
			<tr data-mrow="1" data-permrow="<?php print(ea_h($rr['access'])); ?>"
				data-kind="<?php print(ea_h($row['kind'])); ?>"
				data-perm="<?php print(ea_h($rr['access'])); ?>"
				data-groups="<?php print(ea_h(implode(',', $row['groups']))); ?>"
				data-idx="<?php print($idx); ?>"
				style="cursor:pointer;">
				<td><b><?php print($row['kind'] === 'group' ? '' : '👤 '); ?><?php print(ea_h($row['label'])); ?></b></td>
				<td><small><?php print(ea_h($row['origin'])); ?></small></td>
				<td><?php print(ea_perm_badge($rr['access'])); ?></td>
				<td><b><?php print(ea_h($viaLabel)); ?></b></td>
				<td><code><?php print(ea_h($ruleText)); ?></code> <?php if ($via['line'] !== null) : ?><small>L<?php print((int)$via['line']); ?></small><?php endif; ?></td>
			</tr>
			<tr id="ea_mdetail_<?php print($idx); ?>" data-mdetail="1" data-groups="<?php print(ea_h(implode(',', $row['groups']))); ?>" data-kind="<?php print(ea_h($row['kind'])); ?>" data-perm="<?php print(ea_h($rr['access'])); ?>" style="display:none;background:#fafafa;">
				<td colspan="5" style="padding:10px 16px;">
					<div style="font-weight:bold;margin-bottom:6px;"><?php print(ea_h($row['sentence'])); ?></div>
					<table class="datatable" style="margin:6px 0;background:#fff;">
						<thead><tr><th width="180"><?php Translate('Path level'); ?></th><th width="200"><?php Translate('Section'); ?></th><th><?php Translate('Rules at this level'); ?></th><th width="90"><?php Translate('Level result'); ?></th></tr></thead>
						<tbody>
						<?php foreach ($rr['path_hierarchy'] as $lv) : ?>
							<tr style="<?php print($lv['status'] === 'effective' ? 'background:#e8f5e9;' : ''); ?>">
								<td><code><?php print(ea_h($lv['prefix'])); ?></code><?php print($lv['status'] === 'effective' ? ' ✓' : ''); ?></td>
								<td><?php print($lv['section_header'] !== null ? '[' . ea_h($lv['section_header']) . ']' : '—'); ?></td>
								<td><?php if (!empty($lv['rules'])) : foreach ($lv['rules'] as $rl) : ?><code><?php print(ea_h($rl['raw'])); ?></code> &nbsp;<?php endforeach; else : ?><small><?php Translate('No rule for this principal at this level'); ?></small><?php endif; ?></td>
								<td><?php print(ea_h($lv['perm'])); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<details class="ea-details">
						<summary><?php Translate('Why? Full decision trace and rule details'); ?></summary>
						<ul style="margin:6px 0;padding-left:20px;">
						<?php foreach ($rr['chain'] as $step) : ?>
							<li><code><?php print(ea_h($step['step'])); ?></code> <?php print(ea_h(($step['header'] ? '[' . $step['header'] . '] ' : '') . ($step['line'] ? 'L' . $step['line'] . ' ' : '') . $step['detail'])); ?></li>
						<?php endforeach; ?>
						</ul>
					</details>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>
