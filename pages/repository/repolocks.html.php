<?php GlobalHeader(); $curRepo = GetValue('Repo'); $canManage = GetBoolValue('CanManage'); $locks = GetArrayValue('Locks'); ?>
<h1><?php Translate("Repository locks"); ?></h1>
<p class="hdesc"><?php Translate("List active Subversion repository locks and force-unlock selected items."); ?></p>

<div style="margin-bottom:12px;">
	<?php Translate("Select repository"); ?>:
	<?php foreach (GetArrayValue('Repos') as $rp) : ?>
		<a href="repolocks.php?r=<?php print(AdminUiHelper::h(rawurlencode($rp['name']))); ?>" style="margin-right:8px; <?php if ($rp['name'] === $curRepo) print('font-weight:bold;text-decoration:underline;'); ?>"><?php print(AdminUiHelper::h($rp['name'])); ?></a>
	<?php endforeach; ?>
</div>

<?php if ($canManage && !empty($locks)) : ?>
<form method="POST" action="repolocks.php?r=<?php print(AdminUiHelper::h(rawurlencode($curRepo))); ?>" onsubmit="return confirm('<?php Translate("Are you sure?"); ?>');">
	<input type="hidden" name="lock_action" value="remove">
	<input type="hidden" name="repo" value="<?php print(AdminUiHelper::h($curRepo)); ?>">
<?php endif; ?>

<table class="datatable">
	<thead>
		<tr>
			<?php if ($canManage) : ?><th width="30"></th><?php endif; ?>
			<th><?php Translate("Locked path"); ?></th>
			<th width="150"><?php Translate("Owner"); ?></th>
			<th width="240"><?php Translate("Created"); ?></th>
			<th width="220"><?php Translate("Token"); ?></th>
		</tr>
	</thead>
	<tbody>
	<?php if (empty($locks)) : ?>
		<tr><td colspan="<?php print($canManage ? 5 : 4); ?>" style="text-align:center;"><?php Translate("No active locks in this repository."); ?></td></tr>
	<?php else : ?>
		<?php foreach ($locks as $l) : ?>
		<tr>
			<?php if ($canManage) : ?>
			<td><input type="checkbox" name="selected_paths[]" value="<?php print(AdminUiHelper::h($l['path'])); ?>" checked="checked"></td>
			<?php endif; ?>
			<td><code><?php print(AdminUiHelper::h($l['path'])); ?></code><?php if ($l['comment'] !== '') : ?><br><small><?php print(AdminUiHelper::h($l['comment'])); ?></small><?php endif; ?></td>
			<td><?php print(AdminUiHelper::h($l['owner'])); ?></td>
			<td><?php print(AdminUiHelper::h($l['created'])); ?></td>
			<td><small><?php print(AdminUiHelper::h($l['token'])); ?></small></td>
		</tr>
		<?php endforeach; ?>
	<?php endif; ?>
	</tbody>
</table>

<?php if ($canManage && !empty($locks)) : ?>
	<p>
		<button type="submit" class="delbtn"><?php Translate("Force unlock selected"); ?></button>
	</p>
</form>
<?php endif; ?>

<?php GlobalFooter(); ?>
