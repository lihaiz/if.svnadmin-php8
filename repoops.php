<?php
include("include/config.inc.php");

$engine = \svnadmin\core\Engine::getInstance();
$engine->checkUserAuthentication(true, ACL_MOD_REPO, ACL_ACTION_VIEW);
$appTR->loadModule("repoops");
$appTR->loadModule("actions");

$canManage = AdminUiHelper::canAdmin();
$provider = \svnadmin\providers\RepositoryOpsProvider::getInstance();

$opsResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!$canManage) {
		$engine->forwardError(ERROR_NO_ACCESS, array('m' => ACL_MOD_SETTINGS, 'a' => ACL_ACTION_CHANGE));
	}
	$act = get_request_var('ops_action', '');
	$repo = (string)get_request_var('repo', '');
	try {
		if ($act === 'verify') {
			$opsResult = array('type' => 'verify', 'repo' => $repo) + $provider->testIntegrity($repo);
			if ($opsResult['ok']) $engine->addMessage(tr('Repository integrity verification passed.'));
			else $engine->addException(new \Exception(tr('Repository verification failed') . ': ' . $opsResult['output']));
		}
		elseif ($act === 'pack') {
			$opsResult = array('type' => 'pack', 'repo' => $repo) + $provider->optimize($repo);
			if ($opsResult['ok']) $engine->addMessage(tr('Repository pack (optimize) completed.'));
			else $engine->addException(new \Exception(tr('Repository pack failed') . ': ' . $opsResult['output']));
		}
		elseif ($act === 'rename') {
			$opsResult = array('type' => 'rename') + $provider->rename(
				$repo,
				trim((string)get_request_var('new_name', '')),
				(get_request_var('update_authz') === '1')
			);
			$engine->addMessage(tr('Repository renamed to ') . $opsResult['new_name'] . tr(' (authz sections updated: ') . $opsResult['authz_updated'] . ')');
		}
	}
	catch (\Throwable $ex) {
		$engine->addException($ex);
	}
}

$varRepo = get_request_var('r', '');
$measurement = null;
if ($varRepo !== '') {
	try {
		$measurement = $provider->measure($varRepo);
	}
	catch (\Throwable $ex) {
		$engine->addException($ex);
	}
}

SetValue('Repo', $varRepo);
SetValue('Repos', AdminUiHelper::getRepoOptions());
SetValue('Measurement', $measurement);
SetValue('OpsResult', $opsResult);
SetValue('CanManage', $canManage);

ProcessTemplate('repository/repoops.html.php');
?>
