<?php
include("include/config.inc.php");

$engine = \svnadmin\core\Engine::getInstance();
$engine->checkUserAuthentication(true, ACL_MOD_ACCESSPATH, ACL_ACTION_VIEW);
$appTR->loadModule("effectiveaccess");

/**
 * Human-readable one-sentence summary for an evaluate() result.
 */
function ea_summary_sentence($R, $isGroupTarget = false)
{
	$subject = $isGroupTarget ? $R['user'] : $R['user'];
	$where = $R['repo'] . ':' . $R['path'];
	$acc = $R['access'];
	$via = isset($R['via']) ? $R['via'] : array('type' => 'none');
	$vtype = $via['type'];
	$vhdr = '';
	if (!empty($R['path_hierarchy'])) {
		foreach ($R['path_hierarchy'] as $lv) {
			if ($lv['status'] === 'effective') { $vhdr = '[' . $lv['section_header'] . ']'; break; }
		}
	}
	$head = sprintf('%s @ %s', $subject, $where);

	if ($vtype === 'none') {
		if ($R['matched_section'] !== null) {
			$why = tr('Section [%0] matched this path, but contains no rule for this user or their groups; denied.', array($R['matched_section']['header']));
		} else {
			$why = tr('No authz section matches this repository path; default is no access.');
		}
		return $head . ' — ' . $why;
	}
	if ($acc === 'rw') $permTxt = tr('can read and write (rw)');
	elseif ($acc === 'r') $permTxt = tr('can read only (r)');
	else $permTxt = tr('has no access (none)');

	if ($vtype === 'wildcard') {
		$why = tr('granted by wildcard rule in %0: %1', array($vhdr, $via['raw']));
	} elseif ($vtype === 'group') {
		$why = tr('granted via group @%0 rule in %1: %2', array($via['group'], $vhdr, $via['raw']));
	} elseif ($vtype === 'exclude') {
		$why = tr('denied by exclusion rule in %0: %1', array($vhdr, $via['raw']));
	} else {
		$why = tr('granted by rule in %0: %1', array($vhdr, $via['raw']));
	}
	return $head . ' — ' . $permTxt . ' (' . $why . ')';
}

/**
 * Collect principals from active UserViewProvider / GroupViewProvider (fault-tolerant)
 * merged with authz file principals for mouse-only dropdowns and matrix.
 */
function ea_collect_directory_data($engine, $provider)
{
	$authz = $provider->listAllPrincipals();
	$adUsers = array();
	$adGroups = array();
	$dirError = null;

	if ($engine->isUserViewActive()) {
		try {
			foreach ((array)$engine->getUserViewProvider()->getUsers(false) as $u) {
				$n = (string)$u->getName();
				if ($n !== '' && $n !== '*') $adUsers[] = $n;
			}
		} catch (\Throwable $ex) {
			$dirError = $ex->getMessage();
		}
	}

	if ($engine->isGroupViewActive()) {
		try {
			$gp = $engine->getGroupViewProvider();
			foreach ((array)$gp->getGroups() as $g) {
				$gn = (string)$g->getName();
				$members = array();
				try {
					foreach ((array)$gp->getUsersOfGroup($g) as $m) {
						$mn = (string)$m->getName();
						if ($mn !== '') $members[] = $mn;
					}
				} catch (\Throwable $ex2) {}
				$members = array_values(array_unique($members));
				$adGroups[$gn] = array('members' => $members, 'member_count' => count($members));
			}
		} catch (\Throwable $ex) {
			if ($dirError === null) $dirError = $ex->getMessage();
		}
	}

	$userOrigins = array(); // name => array of labels
	foreach ($authz['users'] as $name => $tags) {
		$labels = array();
		foreach ($tags as $t) {
			if ($t === 'rule') $labels[] = tr('authz rule');
			elseif ($t === 'group_member') $labels[] = tr('authz group member');
			elseif ($t === 'negated') $labels[] = tr('exclusion ~');
			elseif ($t === 'wildcard') $labels[] = tr('wildcard *');
		}
		$userOrigins[$name] = $labels;
	}
	foreach ($adUsers as $u) {
		if (!isset($userOrigins[$u])) $userOrigins[$u] = array();
		array_unshift($userOrigins[$u], 'AD');
	}
	ksort($userOrigins);

	$groupInfo = array(); // groupName => info
	foreach ($authz['groups'] as $gn) {
		$cnt = isset($authz['group_members'][$gn]) ? count($authz['group_members'][$gn]) : 0;
		$hasAd = isset($adGroups[$gn]);
		$src = $hasAd ? 'authz+AD' : tr('authz file');
		$label = '@' . $gn . ' (' . $src . ', ' . tr('%0 members', array($cnt));
		if ($hasAd) $label .= ' / AD ' . $adGroups[$gn]['member_count'];
		$label .= ')';
		$groupInfo[$gn] = array(
			'name' => $gn,
			'count' => $cnt,
			'ad_count' => $hasAd ? $adGroups[$gn]['member_count'] : null,
			'label' => $label,
		);
	}
	foreach ($adGroups as $gn => $info) {
		if (!isset($groupInfo[$gn])) {
			$groupInfo[$gn] = array(
				'name' => $gn,
				'count' => $info['member_count'],
				'ad_count' => $info['member_count'],
				'label' => '@' . $gn . ' (AD, ' . $info['member_count'] . ' ' . tr('members') . ')',
			);
		}
	}
	ksort($groupInfo);

	$adUserGroupMap = array();
	foreach ($adGroups as $gn => $gi) {
		foreach ($gi['members'] as $m) {
			$adUserGroupMap[$m][] = $gn;
		}
	}
	return array(
		'userOrigins' => $userOrigins,
		'groupInfo' => $groupInfo,
		'adGroups' => $adGroups,
		'adUserGroupMap' => $adUserGroupMap,
		'dirError' => $dirError,
	);
}

/**
 * Builds breadcrumb-style cascading select levels from root to the given path.
 * Each level is one <select> whose option values are full paths.
 */
function ea_build_path_levels($treeNodes, $path)
{
	$levels = array();
	$segs = ($path === '/' || $path === '') ? array() : explode('/', trim($path, '/'));

	// Level 0: parent = '/' (root or its direct children)
	$options = array(array('value' => '/', 'label' => tr('Root directory (/)')));
	foreach (\svnadmin\providers\EffectiveAccessProvider::childrenOfPath($treeNodes, '/') as $n) {
		$tag = $n['is_dir'] ? '' : ' (' . tr('file') . ')';
		$options[] = array('value' => $n['path'], 'label' => $n['name'] . $tag);
	}
	$selected0 = isset($segs[0]) ? '/' . $segs[0] : '/';
	$levels[] = array('level' => 1, 'parent' => '/', 'selected' => $selected0, 'options' => $options);

	// Deeper levels: children of previous segment directory
	$parent = '/';
	for ($i = 0; $i < count($segs); $i++) {
		$parentPath = ($parent === '/' ? '' : $parent) . '/' . $segs[$i];
		// Only add deeper level if selected node at level i is a directory (or has children)
		$children = \svnadmin\providers\EffectiveAccessProvider::childrenOfPath($treeNodes, $parentPath);
		$nextSeg = isset($segs[$i + 1]) ? $segs[$i + 1] : null;
		if (!empty($children) || ($nextSeg !== null)) {
			$opts = array(array('value' => $parentPath, 'label' => tr('Stay on this directory') . ' (' . $parentPath . ')'));
			foreach ($children as $n) {
				$tag = $n['is_dir'] ? '' : ' (' . tr('file') . ')';
				$opts[] = array('value' => $n['path'], 'label' => $n['name'] . $tag);
			}
			$sel = $nextSeg !== null ? $parentPath . '/' . $nextSeg : $parentPath;
			$levels[] = array('level' => $i + 2, 'parent' => $parentPath, 'selected' => $sel, 'options' => $opts);
		}
		$parent = $parentPath;
	}
	return $levels;
}

$provider = new \svnadmin\providers\EffectiveAccessProvider();
$provider->init();

$repos = AdminUiHelper::getRepoOptions();
$varView = (string)get_request_var('view', 'bydir');
if (!in_array($varView, array('byuser', 'bydir'), true)) $varView = 'bydir';

$varRepo = (string)get_request_var('r', '');
if ($varRepo === '' && !empty($repos)) $varRepo = $repos[0]['name'];
$varPath = (string)get_request_var('p', '/');
if ($varPath === '') $varPath = '/';
$varUser = (string)get_request_var('u', '');
$varGroup = (string)get_request_var('g', '');

$treeNodes = array();
$treeError = null;
if ($varRepo !== '') {
	try {
		$treeNodes = $provider->listRepositoryTree($varRepo);
	} catch (\Throwable $ex) {
		$treeError = $ex->getMessage();
		$engine->addException($ex);
	}
}
if (get_request_var('ajax', '') === 'tree') {
	header('Content-Type: application/json; charset=UTF-8');
	$out = array();
	foreach ($treeNodes as $n) $out[] = array('path' => $n['path'], 'name' => $n['name'], 'is_dir' => $n['is_dir'] ? true : false);
	echo json_encode(array('type' => 'success', 'nodes' => $out));
	exit(0);
}
$pathLevels = ea_build_path_levels($treeNodes, $varPath);
$dirData = ea_collect_directory_data($engine, $provider);

$result = null;
$resultIsGroup = false;
$resultAdGroups = array();
$matrixRows = array();
$drillDown = array();

if ($varView === 'byuser') {
	if ($varUser === '' && $varGroup === '') {
		$keys = array_keys($dirData['userOrigins']);
		if (!empty($keys)) $varUser = $keys[0];
	}
	try {
		if ($varUser !== '') {
			// Pure authz semantics: groups resolved from authz [groups], same as mod_authz_svn.
			$result = $provider->evaluate($varRepo, $varPath, $varUser);
			foreach ($dirData['groupInfo'] as $gn => $gi) {
				if ($gi['ad_count'] !== null && in_array($varUser, array(), true)) {}
			}
		} elseif ($varGroup !== '') {
			$resultIsGroup = true;
			$result = $provider->evaluateGroup($varRepo, $varPath, $varGroup);
		}
	} catch (\Throwable $ex) {
		$engine->addException($ex);
	}

	if ($result !== null) {
		$children = \svnadmin\providers\EffectiveAccessProvider::childrenOfPath($treeNodes, $varPath);
		foreach ($children as $ch) {
			try {
				$r = $resultIsGroup
					? $provider->evaluateGroup($varRepo, $ch['path'], $varGroup)
					: $provider->evaluate($varRepo, $ch['path'], $varUser);
				$drillDown[] = array('path' => $ch['path'], 'name' => $ch['name'], 'is_dir' => $ch['is_dir'], 'access' => $r['access']);
			} catch (\Throwable $ex) {}
		}
	}
}
else {
	$matrixCounts = array('rw' => 0, 'r' => 0, 'none' => 0);
	foreach ($dirData['userOrigins'] as $uname => $origins) {
		try {
			$r = $provider->evaluate($varRepo, $varPath, $uname);
			$matrixCounts[$r['access']]++;
			$matrixRows[] = array(
				'kind' => 'user',
				'key' => 'u:' . $uname,
				'label' => $uname,
				'origin' => implode(' / ', $origins),
				'groups' => (array)$r['user_groups'],
				'result' => $r,
				'sentence' => ea_summary_sentence($r, false),
			);
		} catch (\Throwable $ex) {}
	}
	foreach ($dirData['groupInfo'] as $gn => $gInfo) {
		try {
			$r = $provider->evaluateGroup($varRepo, $varPath, $gn);
			$matrixCounts[$r['access']]++;
			$matrixRows[] = array(
				'kind' => 'group',
				'key' => 'g:' . $gn,
				'label' => '@' . $gn,
				'origin' => tr('Group') . ' (' . ($gInfo['ad_count'] !== null ? 'authz+AD' : tr('authz file')) . ', ' . $gInfo['count'] . ')',
				'groups' => array($gn),
				'result' => $r,
				'sentence' => ea_summary_sentence($r, true),
			);
		} catch (\Throwable $ex) {}
	}
	SetValue('MatrixCounts', $matrixCounts);
}

$isAjax = (get_request_var('ajax', '') === '1');

SetValue('ViewMode', $varView);
SetValue('Repos', $repos);
SetValue('PathLevels', $pathLevels);
SetValue('UserOrigins', $dirData['userOrigins']);
SetValue('GroupInfo', $dirData['groupInfo']);
SetValue('AdUserGroupMap', $dirData['adUserGroupMap']);
SetValue('DirError', $dirData['dirError']);
SetValue('AuthFile', $provider->getAuthFilePath());
SetValue('Repo', $varRepo);
SetValue('Path', $varPath);
SetValue('User', $varUser);
SetValue('Group', $varGroup);
SetValue('Result', $result);
SetValue('ResultIsGroup', $resultIsGroup);
SetValue('DrillDown', $drillDown);
SetValue('MatrixRows', $matrixRows);
SetValue('TreeError', $treeError);
SetValue('TreeJson', json_encode(array_map(function($n){ return array('path'=>$n['path'], 'name'=>$n['name'], 'is_dir'=>$n['is_dir'] ? true : false); }, $treeNodes)));
SetValue('SummarySentence', $result !== null ? ea_summary_sentence($result, $resultIsGroup) : '');

if ($isAjax) {
	header('Content-Type: application/json; charset=UTF-8');
	ob_start();
	include('pages/accesspath/effectiveaccess_results.html.php');
	$html = ob_get_clean();
	echo json_encode(array('type' => 'success', 'html' => $html));
	exit(0);
}

ProcessTemplate('accesspath/effectiveaccess.html.php');
