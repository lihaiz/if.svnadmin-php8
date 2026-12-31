<?php
include("include/config.inc.php");

$engine = \svnadmin\core\Engine::getInstance();
$engine->checkUserAuthentication(true, ACL_MOD_REPO, ACL_ACTION_VIEW);
$appTR->loadModule("repohooks");
$appTR->loadModule("actions");

$canManage = AdminUiHelper::canAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!$canManage) {
		$engine->forwardError(ERROR_NO_ACCESS, array('m' => ACL_MOD_SETTINGS, 'a' => ACL_ACTION_CHANGE));
	}
	$action = get_request_var('hook_action', 'save');
	$repoName = get_request_var('repo', '');
	$hookName = get_request_var('hook_name', '');
	$prov = \svnadmin\providers\RepositoryHookProvider::getInstance();
	try {
		if ($action === 'save') {
			$prov->saveHook($repoName, $hookName, (string)get_request_var('content', ''), get_request_var('enabled') === '1');
			$engine->addMessage(tr('Hook saved.'));
		}
		elseif ($action === 'toggle') {
			$prov->setEnabled($repoName, $hookName, get_request_var('enabled') === '1');
			$engine->addMessage(tr('Hook state updated.'));
		}
		elseif ($action === 'delete') {
			$prov->deleteHook($repoName, $hookName);
			$engine->addMessage(tr('Hook deleted.'));
		}
		elseif ($action === 'enable_default_log') {
			// Creates a standard pre-revprop-change hook allowing log & author changes
			$content = "#!/bin/sh\n# Allow changing svn:log and svn:author revision properties.\nREPOS=\"\$1\"\nREV=\"\$2\"\nUSER=\"\$3\"\nPROPNAME=\"\$4\"\nACTION=\"\$5\"\nif [ \"\$PROPNAME\" = \"svn:log\" ] || [ \"\$PROPNAME\" = \"svn:author\" ]; then\n  exit 0\nfi\nexit 1\n";
			$prov->saveHook($repoName, 'pre-revprop-change', $content, true);
			$engine->addMessage(tr('Default pre-revprop-change hook enabled.'));
		}
	}
	catch (\Throwable $ex) {
		$engine->addException($ex);
	}
}

$varRepo = get_request_var('r', '');
$editHook = get_request_var('edit', '');
$hooks = array();
$editHookData = null;
$repoOptions = AdminUiHelper::getRepoOptions();

if ($varRepo === '' && !empty($repoOptions)) {
	$varRepo = $repoOptions[0]['name'];
}

$provider = \svnadmin\providers\RepositoryHookProvider::getInstance();
if ($varRepo !== '') {
	try {
		$hooks = $provider->listHooks($varRepo);
		if ($editHook !== '' && in_array($editHook, \svnadmin\providers\RepositoryHookProvider::SUPPORTED_HOOKS, true)) {
			$editHookData = $provider->getHook($varRepo, $editHook);
		}
	}
	catch (\Throwable $ex) {
		$engine->addException($ex);
	}
}

SetValue('Repo', $varRepo);
SetValue('Repos', $repoOptions);
SetValue('Hooks', $hooks);
SetValue('EditHook', $editHookData);
SetValue('CanManage', $canManage);

ProcessTemplate('repository/repohooks.html.php');
?>
