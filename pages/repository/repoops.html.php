<?php GlobalHeader(); $curRepo = GetValue('Repo'); $canManage = GetBoolValue('CanManage'); $M = GetValue('Measurement'); $R = GetValue('OpsResult'); ?>
<h1><?php Translate("Repository maintenance"); ?></h1>
<p class="hdesc"><?php Translate("Measure repository size and revisions, verify integrity, pack FSFS storage and rename repositories."); ?></p>

<div style="margin-bottom:12px;">
	<?php Translate("Select repository"); ?>:
	<?php foreach (GetArrayValue('Repos') as $rp) : ?>
		<a href="repoops.php?r=<?php print(AdminUiHelper::h(rawurlencode($rp['name']))); ?>" style="margin-right:8px; <?php if ($rp['name'] === $curRepo) print('font-weight:bold;text-decoration:underline;'); ?>"><?php print(AdminUiHelper::h($rp['name'])); ?></a>
	<?php endforeach; ?>
</div>

<?php if ($M !== null) : ?>
	<table class="datatable" style="max-width:720px;">
		<thead><tr><th colspan="2"><?php print(AdminUiHelper::h($M['name'])); ?> — <?php Translate("Repository metrics"); ?></th></tr></thead>
		<tbody>
			<tr><td width="220"><?php Translate("Disk path"); ?></td><td><code><?php print(AdminUiHelper::h($M['path'])); ?></code></td></tr>
			<tr><td><?php Translate("Disk size"); ?></td><td><?php print(AdminUiHelper::h($M['size_human'])); ?> (<?php print((int)$M['size_bytes']); ?> B)</td></tr>
			<tr><td><?php Translate("HEAD revision (youngest)"); ?></td><td>r<?php print((int)$M['youngest']); ?></td></tr>
			<tr><td>FSFS format</td><td><?php print(AdminUiHelper::h($M['fsfs_format'])); ?> (repo format <?php print(AdminUiHelper::h($M['repo_format'])); ?>)</td></tr>
			<tr><td><?php Translate("Revprops storage"); ?></td><td><?php print(AdminUiHelper::h($M['storage'])); ?></td></tr>
		</tbody>
	</table>

	<?php if ($canManage) : ?>
	<div style="margin:12px 0; display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
		<form method="POST" action="repoops.php?r=<?php print(AdminUiHelper::h(rawurlencode($M['name']))); ?>">
			<input type="hidden" name="ops_action" value="verify">
			<input type="hidden" name="repo" value="<?php print(AdminUiHelper::h($M['name'])); ?>">
			<button type="submit"><?php Translate("Verify repository (svnadmin verify)"); ?></button>
		</form>
		<form method="POST" action="repoops.php?r=<?php print(AdminUiHelper::h(rawurlencode($M['name']))); ?>">
			<input type="hidden" name="ops_action" value="pack">
			<input type="hidden" name="repo" value="<?php print(AdminUiHelper::h($M['name'])); ?>">
			<button type="submit"><?php Translate("Pack / optimize (svnadmin pack)"); ?></button>
		</form>
		<form method="POST" action="repoops.php?r=<?php print(AdminUiHelper::h(rawurlencode($M['name']))); ?>" onsubmit="return confirm('<?php Translate("Are you sure?"); ?>');">
			<input type="hidden" name="ops_action" value="rename">
			<input type="hidden" name="repo" value="<?php print(AdminUiHelper::h($M['name'])); ?>">
			<label><?php Translate("New name"); ?>: <input type="text" name="new_name" size="18" pattern="[A-Za-z0-9._-]+" required="required" /></label>
			<label><input type="checkbox" name="update_authz" value="1" checked="checked"> <?php Translate("Also rename authz sections"); ?></label>
			<button type="submit"><?php Translate("Rename"); ?></button>
		</form>
	</div>
	<?php endif; ?>
<?php endif; ?>

<?php if ($R !== null) : ?>
	<h2><?php Translate("Last operation output"); ?> (<?php print(AdminUiHelper::h($R['type'])); ?>)</h2>
	<?php if (isset($R['output'])) : ?>
		<pre class="datatable" style="padding:10px; white-space:pre-wrap;"><?php print(AdminUiHelper::h($R['output'])); ?></pre>
	<?php else : ?>
		<pre class="datatable" style="padding:10px;"><?php print(AdminUiHelper::h(print_r($R, true))); ?></pre>
	<?php endif; ?>
<?php endif; ?>

<?php GlobalFooter(); ?>
