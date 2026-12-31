<?php
include("include/config.inc.php");

$engine = \svnadmin\core\Engine::getInstance();
$engine->checkUserAuthentication(true, ACL_MOD_REPO, ACL_ACTION_VIEW);
$appTR->loadModule("repolocks");
$appTR->loadModule("actions");

$canManage = AdminUiHelper::canAdmin();
$provider = \svnadmin\providers\LockProvider::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && get_request_var('lock_action') === 'remove') {
	if (!$canManage) {
		$engine->forwardError(ERROR_NO_ACCESS, array('m' => ACL_MOD_SETTINGS, 'a' => ACL_ACTION_CHANGE));
	}
	$repo = get_request_var('repo', '');
	$selected = get_request_var('selected_paths');
	$allPaths = get_request_var('all_paths');
	try {
		$toRemove = array();
		if ($allPaths !== null) {
			$toRemove = explode("\n", $allPaths);
		}
		elseif (is_array($selected)) {
			$toRemove = $selected;
		}
		$res = $provider->removeLocks($repo, $toRemove);
		$engine->addMessage(tr('Force unlocked ') . (int)$res['removed'] . tr(' lock(s).'));
	}
	catch (\Throwable $ex) {
		$engine->addException($ex);
	}
}

$varRepo = get_request_var('r', '');
$repos = AdminUiHelper::getRepoOptions();
if ($varRepo === '' && !empty($repos)) $varRepo = $repos[0]['name'];

$locks = array();
if ($varRepo !== '') {
	try {
		$locks = $provider->listLocks($varRepo);
	}
	catch (\Throwable $ex) {
		$engine->addException($ex);
	}
}

SetValue('Repo', $varRepo);
SetValue('Repos', $repos);
SetValue('Locks', $locks);
SetValue('CanManage', $canManage);

ProcessTemplate('repository/repolocks.html.php');
?>
