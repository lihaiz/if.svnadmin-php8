<?php
include("include/config.inc.php");

$engine = \svnadmin\core\Engine::getInstance();
$engine->checkUserAuthentication(true, ACL_MOD_ACCESSPATH, ACL_ACTION_VIEW);
$appTR->loadModule("effectiveaccess");

$provider = new \svnadmin\providers\EffectiveAccessProvider();
$provider->init();

$varRepo = get_request_var('r', '');
$varPath = get_request_var('p', '/');
$varUser = get_request_var('u', '');
$varGroup = get_request_var('g', '');

$result = null;
$comparison = array();
$principals = $provider->listPrincipals();

// External group memberships (optional, from active group provider when user was found)
$externalGroups = array();
if ($varUser !== '' && $engine->isGroupViewActive()) {
	try {
		$uObj = new \svnadmin\core\entities\User($varUser, $varUser);
		$groups = $engine->getGroupViewProvider()->getGroups();
		foreach ((array)$groups as $g) {
			// Avoid LDAP calls that can hang on invalid bind credentials
			if (!empty($g->members) && is_array($g->members)) {
				foreach ($g->members as $m) {
					if ($m === $varUser || $m->name === $varUser) $externalGroups[] = $g->name;
				}
			}
		}
	} catch (\Throwable $e) {
		// Ignore group provider errors; authz [groups] are always evaluated.
	}
}

if ($varRepo !== '' && $varUser !== '') {
	try {
		$result = $provider->evaluate($varRepo, $varPath, $varUser, $externalGroups);
	} catch (\Throwable $ex) {
		$engine->addException($ex);
	}
}
elseif ($varRepo !== '' && $varGroup !== '') {
	// Group effective access: synthetic member of only that group
	try {
		// Evaluate a virtual principal that belongs to the group via temporary lookup
		$result = $provider->evaluateGroup($varRepo, $varPath, $varGroup);
	} catch (\Throwable $ex) {
		$engine->addException($ex);
	}
}

SetValue('Repos', AdminUiHelper::getRepoOptions());
SetValue('Principals', $principals);
SetValue('AuthFile', $provider->getAuthFilePath());
SetValue('Repo', $varRepo);
SetValue('Path', $varPath);
SetValue('User', $varUser);
SetValue('Group', $varGroup);
SetValue('Result', $result);
SetValue('CanWrite', AdminUiHelper::canAdmin());

ProcessTemplate('accesspath/effectiveaccess.html.php');
?>
