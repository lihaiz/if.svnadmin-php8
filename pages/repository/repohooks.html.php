<?php GlobalHeader(); $curRepo = GetValue('Repo'); $canManage = GetBoolValue('CanManage'); ?>
<h1><?php Translate("Repository hooks"); ?></h1>
<p class="hdesc"><?php Translate("View, edit, enable, disable and remove Subversion repository hook scripts."); ?></p>

<?php if (GetValue('Repo') !== null) : ?>
<div style="margin-bottom:12px;">
	<?php Translate("Select repository"); ?>:
	<?php foreach (GetArrayValue('Repos') as $rp) : ?>
		<a href="repohooks.php?r=<?php print(AdminUiHelper::h(rawurlencode($rp['name']))); ?>" style="margin-right:8px; <?php if ($rp['name'] === $curRepo) print('font-weight:bold;text-decoration:underline;'); ?>"><?php print(AdminUiHelper::h($rp['name'])); ?></a>
	<?php endforeach; ?>
	<?php if (AdminUiHelper::canAdmin()) : ?>
	<form method="POST" action="repohooks.php?r=<?php print(AdminUiHelper::h(rawurlencode($curRepo))); ?>" style="display:inline; margin-left:20px;">
		<input type="hidden" name="hook_action" value="enable_default_log">
		<input type="hidden" name="repo" value="<?php print(AdminUiHelper::h($curRepo)); ?>">
		<input type="submit" value="<?php Translate('Enable default pre-revprop-change'); ?>" title="<?php Translate('Allows editing svn:log and svn:author'); ?>">
	</form>
	<?php endif; ?>
</div>

<table class="datatable">
	<thead>
		<tr>
			<th><?php Translate("Hook name"); ?></th>
			<th width="120"><?php Translate("Status"); ?></th>
			<th width="140"><?php Translate("Size"); ?></th>
			<th><?php Translate("Last modified"); ?></th>
			<th width="280"><?php Translate("Actions"); ?></th>
		</tr>
	</thead>
	<tbody>
	<?php foreach (GetArrayValue('Hooks') as $h) : ?>
		<tr>
			<td><code><?php print(AdminUiHelper::h($h['name'])); ?></code></td>
			<td>
				<?php if ($h['active']) : ?>
					<span style="color:#2e7d32;font-weight:bold;"><?php Translate("Enabled"); ?></span>
				<?php elseif ($h['exists']) : ?>
					<span style="color:#c62828;"><?php Translate("Not executable"); ?></span>
				<?php else : ?>
					<span style="color:#777;"><?php Translate("Disabled"); ?></span>
				<?php endif; ?>
			</td>
			<td><?php print($h['exists'] ? (int)$h['size'] . ' B' : '-'); ?></td>
			<td><?php print(AdminUiHelper::h($h['modified'] ?: '-')); ?></td>
			<td>
				<a href="repohooks.php?r=<?php print(AdminUiHelper::h(rawurlencode($curRepo))); ?>&amp;edit=<?php print(AdminUiHelper::h($h['name'])); ?>"><?php Translate("View/Edit"); ?></a>
				<?php if ($canManage) : ?>
				<form method="POST" action="repohooks.php?r=<?php print(AdminUiHelper::h(rawurlencode($curRepo))); ?>" style="display:inline;">
					<input type="hidden" name="hook_action" value="toggle">
					<input type="hidden" name="repo" value="<?php print(AdminUiHelper::h($curRepo)); ?>">
					<input type="hidden" name="hook_name" value="<?php print(AdminUiHelper::h($h['name'])); ?>">
					<input type="hidden" name="enabled" value="<?php print($h['active'] ? '0' : '1'); ?>">
					<button type="submit"><?php print($h['active'] ? tr("Disable") : tr("Enable")); ?></button>
				</form>
				<form method="POST" action="repohooks.php?r=<?php print(AdminUiHelper::h(rawurlencode($curRepo))); ?>" style="display:inline;" onsubmit="return confirm('<?php Translate("Are you sure?"); ?>');">
					<input type="hidden" name="hook_action" value="delete">
					<input type="hidden" name="repo" value="<?php print(AdminUiHelper::h($curRepo)); ?>">
					<input type="hidden" name="hook_name" value="<?php print(AdminUiHelper::h($h['name'])); ?>">
					<button type="submit" class="delbtn"><?php Translate("Delete"); ?></button>
				</form>
				<?php endif; ?>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>

<?php $E = GetValue('EditHook'); if ($E !== null) : ?>
	<h2><?php print(AdminUiHelper::h($E['name'])); ?> (<?php print($E['active'] ? tr("Enabled") : tr("Disabled")); ?>)</h2>
	<form method="POST" action="repohooks.php?r=<?php print(AdminUiHelper::h(rawurlencode($curRepo))); ?>">
		<input type="hidden" name="hook_action" value="save">
		<input type="hidden" name="repo" value="<?php print(AdminUiHelper::h($curRepo)); ?>">
		<input type="hidden" name="hook_name" value="<?php print(AdminUiHelper::h($E['name'])); ?>">
		<p>
			<textarea name="content" rows="20" cols="100" style="width:100%;font-family:monospace;<?php if (!$canManage) print('background:#eee;'); ?>" <?php if (!$canManage) print('readonly="readonly"'); ?>><?php print(AdminUiHelper::h($E['content'] !== '' ? $E['content'] : $E['template_content'])); ?></textarea>
		</p>
		<?php if ($canManage) : ?>
			<p>
				<label><input type="checkbox" name="enabled" value="1" <?php if ($E['active']) print('checked="checked"'); ?>> <?php Translate("Enable hook after saving (chmod 0755)"); ?></label>
				&nbsp; <input type="submit" value="<?php Translate("Save hook"); ?>" class="savebtn">
			</p>
		<?php endif; ?>
	</form>
<?php endif; ?>
<?php endif; ?>

<?php GlobalFooter(); ?>
