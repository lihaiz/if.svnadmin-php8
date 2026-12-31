<?php GlobalHeader(); $curRepo = GetValue('Repo'); $canManage = GetBoolValue('CanManage'); $D = GetValue('RevDetail'); ?>
<h1><?php Translate("Revision history"); ?></h1>
<p class="hdesc"><?php Translate("Browse repository revision history and edit log messages or revision properties (revprop)."); ?></p>

<div style="margin-bottom:12px;">
	<?php Translate("Select repository"); ?>:
	<?php foreach (GetArrayValue('Repos') as $rp) : ?>
		<a href="reporevisions.php?r=<?php print(AdminUiHelper::h(rawurlencode($rp['name']))); ?>" style="margin-right:8px; <?php if ($rp['name'] === $curRepo) print('font-weight:bold;text-decoration:underline;'); ?>"><?php print(AdminUiHelper::h($rp['name'])); ?></a>
	<?php endforeach; ?>
</div>

<div style="display:flex; gap:18px; align-items:flex-start;">
<div style="flex:1.2; min-width:0;">
<table class="datatable">
	<thead>
		<tr>
			<th width="55"><?php Translate("Rev"); ?></th>
			<th width="110"><?php Translate("Author"); ?></th>
			<th width="170"><?php Translate("Date"); ?></th>
			<th><?php Translate("Log message"); ?></th>
		</tr>
	</thead>
	<tbody>
	<?php foreach (GetArrayValue('Revisions') as $r) : ?>
		<tr style="<?php if ($D && $D['revision'] === $r['revision']) print('background:#eef5ff;'); ?>">
			<td><a href="reporevisions.php?r=<?php print(AdminUiHelper::h(rawurlencode($curRepo))); ?>&amp;rev=<?php print((int)$r['revision']); ?>">r<?php print((int)$r['revision']); ?></a></td>
			<td><?php print(AdminUiHelper::h($r['author'])); ?></td>
			<td><small><?php print(AdminUiHelper::h($r['date'])); ?></small></td>
			<td><?php print(AdminUiHelper::h(mb_substr($r['message'], 0, 80))); ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
</div>

<?php if ($D !== null) : ?>
<div style="flex:1; min-width:0;">
<h2>r<?php print((int)$D['revision']); ?> — <?php Translate("Revision details"); ?></h2>
<p><strong><?php Translate("Author"); ?>:</strong> <?php print(AdminUiHelper::h($D['author'])); ?> &nbsp; <strong><?php Translate("Date"); ?>:</strong> <?php print(AdminUiHelper::h($D['date'])); ?></p>

<p><strong><?php Translate("Changed paths"); ?> (<?php print(count($D['changed_paths'])); ?>):</strong></p>
<ul>
	<?php foreach ($D['changed_paths'] as $cp) : ?>
		<li><code><?php print(AdminUiHelper::h($cp['action'] . ' ' . $cp['path'])); ?></code></li>
	<?php endforeach; ?>
</ul>

<h3><?php Translate("Edit log message (svn:log)"); ?></h3>
<form method="POST" action="reporevisions.php?r=<?php print(AdminUiHelper::h(rawurlencode($curRepo))); ?>&amp;rev=<?php print((int)$D['revision']); ?>">
	<input type="hidden" name="rev_action" value="setlog">
	<input type="hidden" name="repo" value="<?php print(AdminUiHelper::h($curRepo)); ?>">
	<input type="hidden" name="rev" value="<?php print((int)$D['revision']); ?>">
	<textarea name="message" rows="4" cols="50" style="width:100%;" <?php if (!$canManage) print('readonly="readonly"'); ?>><?php print(AdminUiHelper::h($D['message'])); ?></textarea>
	<?php if ($canManage) : ?>
	<p>
		<label><input type="checkbox" name="bypass_hooks" value="1"> <?php Translate("Bypass hooks (--bypass-hooks, only use if no pre-revprop-change hook)"); ?></label>
		&nbsp; <input type="submit" value="<?php Translate("Save log"); ?>">
	</p>
	<?php endif; ?>
</form>

<h3><?php Translate("Set custom revision property"); ?></h3>
<form method="POST" action="reporevisions.php?r=<?php print(AdminUiHelper::h(rawurlencode($curRepo))); ?>&amp;rev=<?php print((int)$D['revision']); ?>">
	<input type="hidden" name="rev_action" value="setrevprop">
	<input type="hidden" name="repo" value="<?php print(AdminUiHelper::h($curRepo)); ?>">
	<input type="hidden" name="rev" value="<?php print((int)$D['revision']); ?>">
	<p>
		<?php Translate("Property name"); ?>: <input type="text" name="prop_name" value="custom:reviewed" size="20" <?php if (!$canManage) print('readonly="readonly"'); ?>>
	</p>
	<p>
		<textarea name="prop_value" rows="3" cols="50" style="width:100%;" <?php if (!$canManage) print('readonly="readonly"'); ?>><?php print(AdminUiHelper::h(isset($D['revprops']['custom:reviewed']) ? $D['revprops']['custom:reviewed'] : '')); ?></textarea>
	</p>
	<?php if ($canManage) : ?>
	<p>
		<label><input type="checkbox" name="use_hooks" value="1" checked="checked"> <?php Translate("Run revprop hooks"); ?></label>
		&nbsp; <input type="submit" value="<?php Translate("Save revprop"); ?>">
	</p>
	<?php endif; ?>
</form>

<?php if (!empty($D['revprops'])) : ?>
<p><strong><?php Translate("Current revprops"); ?>:</strong></p>
<ul>
	<?php foreach ($D['revprops'] as $k => $v) : ?>
		<li><code><?php print(AdminUiHelper::h($k)); ?></code> = <?php print(AdminUiHelper::h(trim($v))); ?></li>
	<?php endforeach; ?>
</ul>
<?php endif; ?>
</div>
<?php endif; ?>
</div>
<?php GlobalFooter(); ?>
