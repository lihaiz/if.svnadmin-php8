<?php
include("include/config.inc.php");

$engine = \svnadmin\core\Engine::getInstance();
$engine->checkUserAuthentication(true, ACL_MOD_REPO, ACL_ACTION_VIEW);
$appTR->loadModule("repobackup");
$appTR->loadModule("actions");

$canManage = AdminUiHelper::canAdmin();
$provider = \svnadmin\providers\BackupJobProvider::getInstance();

// Also run due scheduled jobs on page view (plus cron CLI support via cli.php --mode backup-jobs)
if ($canManage) {
	try { $provider->runDueJobs(); } catch (\Throwable $e) { /* non-fatal */ }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!$canManage) {
		$engine->forwardError(ERROR_NO_ACCESS, array('m' => ACL_MOD_SETTINGS, 'a' => ACL_ACTION_CHANGE));
	}
	$act = get_request_var('job_action', '');
	try {
		if ($act === 'save') {
			$provider->saveJob(array(
				'id' => get_request_var('job_id', null) ?: null,
				'name' => (string)get_request_var('name', ''),
				'repository' => (string)get_request_var('repository', ''),
				'type' => (string)get_request_var('type', 'dump'),
				'interval_minutes' => (int)get_request_var('interval_minutes', 0),
				'retention_count' => (int)get_request_var('retention_count', 5),
				'enabled' => (get_request_var('enabled') === '1'),
			));
			$engine->addMessage(tr('Backup job saved.'));
		}
		elseif ($act === 'run') {
			$r = $provider->invokeJob(get_request_var('job_id', ''));
			if ($r['entry']['status'] === 'success') {
				$engine->addMessage(tr('Backup job executed successfully: ') . $r['entry']['artifact']);
			}
			else {
				$engine->addException(new \Exception('Backup failed: ' . $r['entry']['message']));
			}
		}
		elseif ($act === 'toggle') {
			$provider->enableJob(get_request_var('job_id', ''), get_request_var('enabled') === '1');
			$engine->addMessage(tr('Backup job state updated.'));
		}
		elseif ($act === 'delete') {
			$provider->deleteJob(get_request_var('job_id', ''));
			$engine->addMessage(tr('Backup job deleted.'));
		}
		elseif ($act === 'verify') {
			$res = $provider->testBackup((string)get_request_var('artifact', ''), (string)get_request_var('type', 'dump'));
			if ($res['ok']) {
				$engine->addMessage(tr('Backup verification passed') . ' (' . $res['method'] . ', HEAD r' . $res['youngest'] . ')');
			}
			else {
				$engine->addException(new \Exception(tr('Backup verification failed') . ': ' . $res['output']));
			}
		}
		elseif ($act === 'restore') {
			$r = $provider->restoreBackup((string)get_request_var('artifact', ''), (string)get_request_var('type', 'dump'), (string)get_request_var('new_repo', ''));
			$engine->addMessage(tr('Repository restored') . ': ' . $r['repository'] . ' (r' . $r['youngest'] . ')');
		}
	}
	catch (\Throwable $ex) {
		$engine->addException($ex);
	}
}

$jobs = array();
try {
	$jobs = $provider->listJobs();
}
catch (\Throwable $ex) {
	$engine->addException($ex);
}

SetValue('Repos', AdminUiHelper::getRepoOptions());
SetValue('Jobs', $jobs);
SetValue('BackupDir', $provider->getBackupDir());
SetValue('CanManage', $canManage);

ProcessTemplate('repository/repobackup.html.php');
?>
