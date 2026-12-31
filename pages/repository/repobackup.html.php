<?php GlobalHeader(); $canManage = GetBoolValue('CanManage'); ?>
<h1><?php Translate("Repository backup jobs"); ?></h1>
<p class="hdesc"><?php Translate("Schedule hotcopy or dump backups, set retention policy, run manually and verify or restore backups."); ?></p>
<p><small><?php Translate("Backup storage"); ?>: <code><?php print(AdminUiHelper::h(GetValue('BackupDir'))); ?></code></small></p>
<p><small>Cron: <code>* * * * * php /home/aiprj/ifsvnadmin/iF.SVNAdmin/cli.php --mode backup-jobs</code> <?php Translate("(or open this page periodically) runs due jobs."); ?></small></p>

<?php if ($canManage) : ?>
<h2><?php Translate("Create backup job"); ?></h2>
<form method="POST" action="repobackup.php" class="datatable" style="padding:10px; margin-bottom:14px;">
	<input type="hidden" name="job_action" value="save">
	<label><?php Translate("Job name"); ?>: <input type="text" name="name" size="20" required="required" /></label>
	&nbsp; <label><?php Translate("Repository"); ?>:
		<select name="repository">
			<?php foreach (GetArrayValue('Repos') as $rp) : ?>
				<option value="<?php print(AdminUiHelper::h($rp['name'])); ?>"><?php print(AdminUiHelper::h($rp['name'])); ?></option>
			<?php endforeach; ?>
		</select>
	</label>
	&nbsp; <label><?php Translate("Type"); ?>:
		<select name="type"><option value="dump">dump</option><option value="hotcopy">hotcopy</option></select>
	</label>
	&nbsp; <label><?php Translate("Interval (minutes, 0=manual)"); ?>: <input type="number" name="interval_minutes" value="0" min="0" style="width:60px;" /></label>
	&nbsp; <label><?php Translate("Keep last N backups"); ?>: <input type="number" name="retention_count" value="5" min="1" style="width:60px;" /></label>
	&nbsp; <label><input type="checkbox" name="enabled" value="1" checked="checked"> <?php Translate("Enabled"); ?></label>
	&nbsp; <input type="submit" value="<?php Translate("Save job"); ?>" />
</form>
<?php endif; ?>

<?php foreach (GetArrayValue('Jobs') as $job) : $isDump = ($job['type'] === 'dump'); ?>
	<h2><?php print(AdminUiHelper::h($job['name'])); ?> <small>[<?php print(AdminUiHelper::h($job['type'])); ?> — <?php print(AdminUiHelper::h($job['repository'])); ?>]</small></h2>
	<p>
		<?php Translate("Status"); ?>:
		<strong><?php print(!empty($job['enabled']) ? tr("Enabled") : tr("Disabled")); ?></strong> |
		<?php Translate("Interval"); ?>: <?php print((int)$job['interval_minutes']); ?> min |
		<?php Translate("Keep last N backups"); ?>: <?php print((int)$job['retention_count']); ?> |
		<?php Translate("Last run"); ?>: <?php print(AdminUiHelper::h($job['last_run'] ?: '-')); ?>
		<?php if ($job['last_status']) : ?>(<?php print(AdminUiHelper::h($job['last_status'])); ?>)<?php endif; ?> |
		<?php Translate("Next run"); ?>: <?php print(AdminUiHelper::h($job['next_run'] ?: '-')); ?>
	</p>
	<?php if ($canManage) : ?>
	<div style="margin-bottom:6px;">
		<form method="POST" action="repobackup.php" style="display:inline;">
			<input type="hidden" name="job_action" value="run">
			<input type="hidden" name="job_id" value="<?php print(AdminUiHelper::h($job['id'])); ?>">
			<button type="submit"><?php Translate("Run now"); ?></button>
		</form>
		<form method="POST" action="repobackup.php" style="display:inline;">
			<input type="hidden" name="job_action" value="toggle">
			<input type="hidden" name="job_id" value="<?php print(AdminUiHelper::h($job['id'])); ?>">
			<input type="hidden" name="enabled" value="<?php print($job['enabled'] ? '0' : '1'); ?>">
			<button type="submit"><?php print($job['enabled'] ? tr("Disable") : tr("Enable")); ?></button>
		</form>
		<form method="POST" action="repobackup.php" style="display:inline;" onsubmit="return confirm('<?php Translate("Are you sure?"); ?>');">
			<input type="hidden" name="job_action" value="delete">
			<input type="hidden" name="job_id" value="<?php print(AdminUiHelper::h($job['id'])); ?>">
			<button type="submit" class="delbtn"><?php Translate("Delete"); ?></button>
		</form>
	</div>
	<?php endif; ?>

	<?php if (!empty($job['history'])) : ?>
	<table class="datatable" style="margin-bottom:16px;">
		<thead><tr>
			<th width="160"><?php Translate("Time"); ?></th>
			<th width="90"><?php Translate("Result"); ?></th>
			<th><?php Translate("Backup artifact / message"); ?></th>
			<?php if ($canManage) : ?><th width="230"><?php Translate("Actions"); ?></th><?php endif; ?>
		</tr></thead>
		<tbody>
		<?php foreach ($job['history'] as $h) : ?>
			<tr>
				<td><?php print(AdminUiHelper::h($h['time'])); ?></td>
				<td><?php print($h['status'] === 'success' ? '<span style="color:#2e7d32;">OK</span>' : '<span style="color:#c62828;">FAIL</span>'); ?></td>
				<td>
					<?php if ($h['artifact']) : ?>
						<small><?php print(AdminUiHelper::h($h['artifact'])); ?> (<?php print(AdminUiHelper::formatBytes($h['size'])); ?>)</small>
					<?php else : ?>
						<?php print(AdminUiHelper::h($h['message'])); ?>
					<?php endif; ?>
				</td>
				<?php if ($canManage) : ?>
				<td>
					<?php if ($h['artifact'] && file_exists($h['artifact'])) : ?>
					<form method="POST" action="repobackup.php" style="display:inline;">
						<input type="hidden" name="job_action" value="verify">
						<input type="hidden" name="artifact" value="<?php print(AdminUiHelper::h($h['artifact'])); ?>">
						<input type="hidden" name="type" value="<?php print(AdminUiHelper::h($job['type'])); ?>">
						<button type="submit"><?php Translate("Verify backup"); ?></button>
					</form>
					<form method="POST" action="repobackup.php" style="display:inline;" onsubmit="var n=prompt('<?php Translate("New repository name"); ?>'); if(!n) return false; this.new_repo.value=n; return true;">
						<input type="hidden" name="job_action" value="restore">
						<input type="hidden" name="artifact" value="<?php print(AdminUiHelper::h($h['artifact'])); ?>">
						<input type="hidden" name="type" value="<?php print(AdminUiHelper::h($job['type'])); ?>">
						<input type="hidden" name="new_repo" value="">
						<button type="submit"><?php Translate("Restore as new repo"); ?></button>
					</form>
					<?php endif; ?>
				</td>
				<?php endif; ?>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
<?php endforeach; ?>

<?php GlobalFooter(); ?>
