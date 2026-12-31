<?php GlobalHeader(); $R = GetValue('Result'); $principals = GetValue('Principals'); ?>

<h1><?php Translate("Effective access check"); ?></h1>
<p class="hdesc"><?php Translate("Check which permission a user or group effectively gets on a repository path, and which authz rule decided it."); ?></p>
<p><small>authz: <?php print(AdminUiHelper::h(GetValue('AuthFile'))); ?></small></p>

<form method="GET" action="effectiveaccess.php" class="datatable" style="padding:10px; margin-bottom:14px;">
	<label><?php Translate("Repository"); ?>:
		<select name="r" id="ea_repo">
			<?php foreach (GetArrayValue('Repos') as $rp) : ?>
				<option value="<?php print(AdminUiHelper::h($rp['name'])); ?>" <?php if (GetValue('Repo') === $rp['name']) print('selected="selected"'); ?>><?php print(AdminUiHelper::h($rp['name'])); ?></option>
			<?php endforeach; ?>
			<?php if (GetValue('Repo') !== '' && !in_array(GetValue('Repo'), array_map(function($x){return $x['name'];}, GetArrayValue('Repos')))) : ?>
				<option value="<?php print(AdminUiHelper::h(GetValue('Repo'))); ?>" selected="selected"><?php print(AdminUiHelper::h(GetValue('Repo'))); ?></option>
			<?php endif; ?>
		</select>
	</label>
	&nbsp; <label><?php Translate("Path"); ?>: <input type="text" name="p" value="<?php print(AdminUiHelper::h(GetValue('Path'))); ?>" size="25" placeholder="/trunk/src" /></label>
	&nbsp; <label><?php Translate("User"); ?>:
		<input type="text" name="u" value="<?php print(AdminUiHelper::h(GetValue('User'))); ?>" list="ea_users" size="14" />
	</label>
	&nbsp; <label><?php Translate("Group"); ?>: <input type="text" name="g" value="<?php print(AdminUiHelper::h(GetValue('Group'))); ?>" size="12" placeholder="(optional)" /></label>
	&nbsp; <input type="submit" value="<?php Translate("Check access"); ?>" />
	<datalist id="ea_users">
		<?php foreach ($principals['users'] as $u) : ?><option value="<?php print(AdminUiHelper::h($u)); ?>"></option><?php endforeach; ?>
	</datalist>
</form>

<?php if ($R !== null) : ?>
	<?php
		$accessLabel = $R['access'] === 'rw' ? tr("Read / Write (rw)") : ($R['access'] === 'r' ? tr("Read only (r)") : tr("No access"));
		$color = $R['access'] === 'rw' ? '#2e7d32' : ($R['access'] === 'r' ? '#ef6c00' : '#c62828');
	?>
	<div class="top-message top-message-info" style="border-left:6px solid <?php print($color); ?>;">
		<div class="top-message-content" style="font-size:15px;">
			<strong><?php Translate("User"); ?> <?php print(AdminUiHelper::h($R['user'])); ?></strong>
			<?php Translate("on"); ?> <strong><?php print(AdminUiHelper::h($R['repo'] . ':' . $R['path'])); ?></strong>:
			<strong style="color:<?php print($color); ?>; font-size:18px;"><?php print(AdminUiHelper::h($accessLabel)); ?></strong>
			&nbsp; (<?php Translate("Can read"); ?>: <?php print($R['can_read'] ? tr("Yes") : tr("No")); ?>,
			<?php Translate("Can write"); ?>: <?php print($R['can_write'] ? tr("Yes") : tr("No")); ?>)
		</div>
	</div>

	<h2><?php Translate("User group memberships (from authz)") ?></h2>
	<p><?php print(!empty($R['user_groups']) ? AdminUiHelper::h(implode(', ', array_map(function($g){ return '@' . $g; }, $R['user_groups']))) : tr("No group memberships found in authz.")); ?></p>

	<h2><?php Translate("Decision rule chain"); ?></h2>
	<table class="datatable">
		<thead>
			<tr>
				<th width="40">#</th>
				<th width="200"><?php Translate("Step"); ?></th>
				<th width="160"><?php Translate("Location"); ?></th>
				<th><?php Translate("Explanation"); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ($R['chain'] as $i => $step) : ?>
			<tr>
				<td><?php print($i + 1); ?></td>
				<td><?php print(AdminUiHelper::h($step['step'])); ?></td>
				<td><?php print(AdminUiHelper::h(($step['header'] ? '[' . $step['header'] . ']' : '') . ($step['line'] ? ' L' . $step['line'] : ''))); ?></td>
				<td><?php print(AdminUiHelper::h($step['detail'])); ?></td>
			</tr>
		<?php endforeach; ?>
		<?php if ($R['selected_rule'] !== null) : ?>
			<tr style="font-weight:bold;">
				<td></td>
				<td><?php Translate("Winning rule"); ?></td>
				<td>L<?php print((int)$R['selected_rule']['line']); ?></td>
				<td><code><?php print(AdminUiHelper::h($R['selected_rule']['raw'])); ?></code></td>
			</tr>
		<?php endif; ?>
		</tbody>
	</table>
<?php endif; ?>

<?php if (!empty($principals['groups'])) : ?>
	<h2><?php Translate("Defined groups in authz"); ?></h2>
	<p><?php print(AdminUiHelper::h(implode(', ', array_map(function($g){ return '@' . $g; }, $principals['groups'])))); ?></p>
<?php endif; ?>

<?php GlobalFooter(); ?>
