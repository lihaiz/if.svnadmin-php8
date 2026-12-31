<?php
include("include/config.inc.php");

$engine = \svnadmin\core\Engine::getInstance();
$engine->checkUserAuthentication(true, ACL_MOD_REPO, ACL_ACTION_VIEW);
$appTR->loadModule("reporevisions");
$appTR->loadModule("actions");

$canManage = AdminUiHelper::canAdmin();
$provider = \svnadmin\providers\RevisionProvider::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!$canManage) {
		$engine->forwardError(ERROR_NO_ACCESS, array('m' => ACL_MOD_SETTINGS, 'a' => ACL_ACTION_CHANGE));
	}
	$repo = get_request_var('repo', '');
	$rev = (int)get_request_var('rev', 0);
	$action = get_request_var('rev_action', 'setlog');
	try {
		if ($action === 'setlog') {
			$bypass = (get_request_var('bypass_hooks') === '1');
			$r = $provider->setLogMessage($repo, $rev, (string)get_request_var('message', ''), $bypass);
			if ($r['used_hook']) {
				$engine->addMessage(tr('Log message updated via pre-revprop-change hook.'));
			}
			else {
				$engine->addMessage(tr('Log message updated (hooks bypassed because pre-revprop-change hook is not enabled or bypass was requested).'));
			}
		}
		elseif ($action === 'setrevprop') {
			$propName = trim((string)get_request_var('prop_name', ''));
			$val = (string)get_request_var('prop_value', '');
			$useHooks = (get_request_var('use_hooks', '1') === '1');
			$provider->setRevprop($repo, $rev, $propName, $val, $useHooks, !$useHooks);
			$engine->addMessage(tr('Revision property saved.'));
		}
	}
	catch (\Throwable $ex) {
		$engine->addException($ex);
	}
}

$varRepo = get_request_var('r', '');
$limit = (int)(get_request_var('limit', 20) ?: 20);
$startRev = get_request_var('from', null);
$selectedRev = get_request_var('rev', null);

$repos = AdminUiHelper::getRepoOptions();
if ($varRepo === '' && !empty($repos)) $varRepo = $repos[0]['name'];

$revisions = array();
$revDetail = null;
if ($varRepo !== '') {
	try {
		$revisions = $provider->listRevisions($varRepo, $limit, $startRev);
		if ($selectedRev !== null && $selectedRev !== '') {
			$revDetail = $provider->getRevision($varRepo, (int)$selectedRev);
		}
		elseif (!empty($revisions)) {
			$revDetail = $revisions[0];
		}
	}
	catch (\Throwable $ex) {
		$engine->addException($ex);
	}
}

SetValue('Repo', $varRepo);
SetValue('Repos', $repos);
SetValue('Limit', $limit);
SetValue('Revisions', $revisions);
SetValue('RevDetail', $revDetail);
SetValue('CanManage', $canManage);

ProcessTemplate('repository/reporevisions.html.php');
?>
