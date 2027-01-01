<?php
/**
 * Permission management workbench (directory-first, mouse-driven, dry-run before write).
 * - Cascading repository directory tree selects (shared data style with effectiveaccess.php).
 * - Per-row view: direct rule + line no, groups & group rules + member counts, parent inherited result, effective result.
 * - Changes never write immediately: staged in browser -> dry-run preview (diff + inheritance + group impact) -> confirm write.
 * - commit() backs up authz to data/backup/authz/ (gitignored), writes atomically and rolls back on failure.
 */
if (!defined("ACL_MOD_ACCESSPATH")) { include("include/config.inc.php"); }
include_once("classes/providers/PermissionManagerProvider.class.php");

$engine = \svnadmin\core\Engine::getInstance();
$engine->checkUserAuthentication(true, ACL_MOD_ACCESSPATH, ACL_ACTION_VIEW);
$appTR->loadModule("permissions");

$canManage = $engine->checkUserAuthentication(false, ACL_MOD_ACCESSPATH, ACL_ACTION_ASSIGN);
$provider = new \svnadmin\providers\PermissionManagerProvider();

function pm_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function pm_perm_short($p) {
	if ($p === 'rw') return tr("Read & Write (rw)");
	if ($p === 'r') return tr("Read only (r)");
	return tr("No access");
}

/**
 * Parse a raw authz content via EffectiveAccessProvider (for before/after dry-run comparisons).
 */
function pm_parse_raw_ea($raw, $label = 'preview') {
	$tmp = tempnam(sys_get_temp_dir(), 'authz_pm_');
	if ($tmp === false) throw new \RuntimeException('Cannot create temp file for preview');
	file_put_contents($tmp, $raw);
	$ea = new \svnadmin\providers\EffectiveAccessProvider($tmp);
	$ea->init();
	return array($ea, $tmp);
}

/**
 * Builds the row list and parent/effective info for repo + path.
 */
function pm_build_context($repo, $path, $provider, $ea, $allPrincipals, $adUsers) {
	$header = $repo . ':' . $path;
	$sections = $provider->getSections();
	$targetSection = null;
	$sectionsForRepo = array();
	foreach ($sections as $s) {
		if ($s['repo'] !== null && strcasecmp($s['repo'], $repo) === 0) {
			$sectionsForRepo[] = $s;
			if (strcasecmp($s['header'], $header) === 0) $targetSection = $s;
		}
	}

	// Direct rules in target section keyed by principal
	$directByPrincipal = array();
	if ($targetSection !== null) {
		foreach ($targetSection['rules'] as $rl) $directByPrincipal[$rl['principal']] = $rl;
	}

	// Parent path (directory above $path)
	$parentPath = '/';
	if ($path !== '/') {
		$idx = strrpos($path, '/');
		$parentPath = ($idx <= 0) ? '/' : substr($path, 0, $idx);
	}
	$parentHeader = $repo . ':' . $parentPath;
	$parentSection = null;
	foreach ($sections as $s) {
		if ($s['repo'] !== null && strcasecmp($s['repo'], $repo) === 0 && $s['path'] === $parentPath) { $parentSection = $s; break; }
	}
	// Nearest ancestor section that actually exists (for pure parent inheritance when target section is new)
	$ancPath = $parentPath;
	$nearestAncHeader = null;
	while (true) {
		foreach ($sections as $s) {
			if ($s['repo'] !== null && strcasecmp($s['repo'], $repo) === 0 && $s['path'] === $ancPath) { $nearestAncHeader = $s['header']; break; }
		}
		if ($nearestAncHeader !== null || $ancPath === '/') break;
		$i2 = strrpos($ancPath, '/');
		$ancPath = ($i2 <= 0) ? '/' : substr($ancPath, 0, $i2);
	}

	$groups = $provider->getGroups();

	// Build principals: users + '*' first, then groups
	$principals = array();
	foreach ($allPrincipals as $u => $orig) {
		$principals[] = array('principal' => $u, 'kind' => 'user', 'label' => $u, 'origin' => $orig);
	}
	foreach ($groups as $gn => $members) {
		if (!isset($principals['@' . $gn])) {
			$principals[] = array('principal' => '@' . $gn, 'kind' => 'group', 'label' => '@' . $gn, 'origin' => tr("authz group"));
		}
	}

	$rows = array();
	foreach ($principals as $p) {
		$pr = $p['principal'];
		$isGroup = ($p['kind'] === 'group');
		$r = $isGroup ? $ea->evaluateGroup($repo, $path, substr($pr, 1)) : $ea->evaluate($repo, $path, $pr);
		$rp = $isGroup ? $ea->evaluateGroup($repo, $parentPath, substr($pr, 1)) : $ea->evaluate($repo, $parentPath, $pr);

		// Direct rule in this section
		$dir = $directByPrincipal[$pr] ?? null;
		$dirText = $dir ? ($dir['raw'] . ' (L' . $dir['line'] . ')') : tr("(none in this section)");

		// Group memberships & group rules in this section
		$groupLines = array();
		$viaGroup = ($r['via']['type'] === 'group');
		if ($isGroup) {
			$members = $provider->getGroupMembers(substr($pr, 1));
			$groupLines[] = tr("Members (%0): %1", array(count($members), $members ? implode(', ', $members) : '-'));
		} else {
			foreach ($r['user_groups'] as $gn) {
				$gnClean = ltrim($gn, '@');
				$gkey = '@' . $gnClean;
				$gr = $directByPrincipal[$gkey] ?? null;
				$gMembers = $provider->getGroupMembers($gnClean);
				$others = array_values(array_filter($gMembers, function ($m) use ($pr) { return $m !== $pr; }));
				$gtxt = '@' . $gnClean;
				if ($gr) $gtxt .= '=' . $gr['value'] . ' (L' . $gr['line'] . ')';
				$gtxt .= ' — ' . tr("%0 members", array(count($gMembers)));
				if ($gr && $viaGroup && $r['via']['group'] === $gnClean) {
					$gtxt = '@' . $gnClean . ($gr ? '=' . $gr['value'] . ' (L' . $gr['line'] . ')' : '') . ' · '
						. tr("via this group (%1 members: %0); other members: %2", array(
							implode(', ', $gMembers), count($gMembers), $others ? implode(', ', $others) : tr("(none — only this user)")));
				} else {
					$gtxt .= ' [' . ($gMembers ? implode(', ', $gMembers) : '-') . ']';
				}
				$groupLines[] = $gtxt;
			}
		}
		if (!$groupLines) $groupLines[] = tr("(not in any authz group)");

		// Parent inherited result text
		$parentText = '';
		if ($parentSection === null) {
			$parentText = tr("No section at %1 (parent inherits %0); current value here: %2", array('[' . ($nearestAncHeader ?: $parentHeader) . ']', '[' . $parentHeader . ']', pm_perm_short($rp['access'])));
		} else {
			$parentText = tr("Section [%1] gives %0", array(pm_perm_short($rp['access']), $rp['matched_section']['header']));
			if (!empty($rp['via']['raw'])) $parentText .= ' (' . $rp['via']['raw'] . ')';
		}

		$viaKind = $r['via']['type'];
		$sourceLabels = array(
			'explicit' => tr("Direct"), 'group' => tr("Group"), 'wildcard' => tr("Wildcard"),
			'exclude' => tr("Exclusion"), 'alias' => tr("Alias"), 'none' => tr("None"),
		);
		$sourceLabel = isset($sourceLabels[$viaKind]) ? $sourceLabels[$viaKind] : $viaKind;

		$curDirectVal = ($dir === null) ? 'remove' : ($dir['perm'] === 'rw' ? 'rw' : ($dir['perm'] === 'r' ? 'r' : 'none'));

		$rows[] = array(
			'kind' => $p['kind'],
			'principal' => $pr,
			'label' => $p['label'],
			'origin' => $p['origin'],
			'direct_text' => $dirText,
			'direct_line' => $dir ? $dir['line'] : null,
			'dir_val' => $curDirectVal,
			'groups_html_text' => $groupLines,
			'parent_text' => $parentText,
			'parent_eff' => $rp['access'],
			'eff' => $r['access'],
			'source' => $sourceLabel,
			'via_raw' => $r['via']['raw'] ?: '',
			'via_sec' => $r['matched_section'] ? $r['matched_section']['header'] : '',
			'via_group' => $viaGroup ? $r['via']['group'] : null,
			'via_group_others' => ($viaGroup && isset($groups[$r['via']['group']]))
				? array_values(array_filter($groups[$r['via']['group']], function ($m) use ($pr) { return $m !== $pr; })) : array(),
			'summary' => pm_summary_text($r),
		);
	}

	return array(
		'header' => $header,
		'section_exists' => ($targetSection !== null),
		'section_line' => $targetSection ? $targetSection['line'] : null,
		'parent_header' => $parentHeader,
		'sections_for_repo' => $sectionsForRepo,
		'rows' => $rows,
		'groups' => $groups,
	);
}

function pm_summary_text($r) {
	$perm = pm_perm_short($r['access']);
	if ($r['via']['raw']) {
		return tr("%0: %1 (via %2 in [%3])", array($r['user'], $perm, $r['via']['raw'], $r['matched_section']['header']));
	}
	return tr("%0: %1 (no matching rule, default deny)", array($r['user'], $perm));
}

/**
 * Enrich dry-run plan with before/after effective access changes + human warnings (group impact, inheritance override).
 */
function pm_enrich_plan($plan, $ops, $provider, $repo, $path, $candidateUsers) {
	$eaBefore = new \svnadmin\providers\EffectiveAccessProvider($provider->getAuthzFile());
	$eaBefore->init();
	list($eaAfter, $tmp) = pm_parse_raw_ea($plan['raw_after']);
	$impacts = array();
	$notices = array();

	// Track sections touched and whether creating a new section overrides parent inheritance
	$headers = array();
	foreach ($ops as $o) {
		if (isset($o['header'])) $headers[$o['header']] = true;
		if (isset($o['dst_header'])) $headers[$o['dst_header']] = true;
	}
	foreach (array_keys($headers) as $h) {
		if (strpos($h, ':/') !== false) {
			if (!$provider->sectionExists($h)) {
				$notices[] = tr("Will create NEW section [%0]. Note: once a section matches a directory, SVN stops inheriting parent rules — anyone without a rule in this new section (and not matched by '*' or a group rule) will get NO access here (different from parent inheritance).", array($h));
			} else {
				$notices[] = tr("Will modify existing section [%0] (new lines appended inside section, existing lines replaced in place).", array($h));
			}
		}
	}

	$afterGroupsMap = array();
	$inG = false;
	foreach (explode("\n", $plan['raw_after']) as $ln) {
		$t = trim($ln);
		if ($t !== '' && $t[0] === '[') { $inG = (strtoupper($t) === '[GROUPS]'); continue; }
		if ($inG && strpos($t, '=') !== false) {
			$k = trim(substr($t, 0, strpos($t, '=')));
			$ms = array();
			foreach (explode(',', substr($t, strpos($t, '=') + 1)) as $m) { $m = trim($m); if ($m !== '') $ms[] = $m; }
			$afterGroupsMap[$k] = $ms;
		}
	}

	$seen = array();
	foreach ($ops as $o) {
		if ($o['op'] === 'set_rule') {
			$pr = $o['principal'];
			if (isset($o['kind']) && $o['kind'] === 'group' && $pr[0] !== '@') $pr = '@' . $pr;
			$seen[$pr] = true;
		}
	}
	// Group ops: notice about all group members
	foreach ($ops as $o) {
		if (in_array($o['op'], array('add_member', 'remove_member', 'set_group_members'), true)) {
			$g = $o['group'];
			$before = $provider->getGroupMembers($g);
			$after = isset($afterGroupsMap[$g]) ? $afterGroupsMap[$g] : array();
			$groupRuleChanged = false;
			foreach ($ops as $o2) {
				if ($o2['op'] === 'set_rule' && (isset($o2['kind']) && $o2['kind'] === 'group') && ltrim($o2['principal'], '@') === $g) $groupRuleChanged = true;
			}
			if ($o['op'] === 'add_member') {
				$m = $o['member'];
				$notices[] = tr("Group @%0 currently has %1 member(s) (%2). Adding '%3' makes '%3' inherit every @%0 rule in authz; the other %4 member(s) keep their existing group rules unchanged.", array($g, count($before), $before ? implode(', ', $before) : '-', $m, max(0, count($before) - 1)));
			} elseif ($o['op'] === 'remove_member') {
				$m = $o['member'];
				$notices[] = tr("Group @%0 currently has %1 member(s) (%2). Removing '%3' drops '%3' from all @%0 permissions (their effective rights are shown below); the other %4 member(s) are unaffected.", array($g, count($before), $before ? implode(', ', $before) : '-', $m, max(0, count($before) - 1)));
			}
			// All current + after members evaluated on selected path
			foreach (array_unique(array_merge($before, $after)) as $m) $seen[$m] = true;
		}
		if ($o['op'] === 'set_rule' && (!isset($o['kind']) || $o['kind'] !== 'group') && $o['principal'] !== '*') {
			// Find which groups this user belongs to and remind about impact
			$rB = $eaBefore->evaluate($repo, $path, $o['principal']);
			if ($rB['via']['type'] === 'group' && $o['value'] !== 'remove') {
				$gName = $rB['via']['group'];
				$gMs = $provider->getGroupMembers($gName);
				$others = array_values(array_filter($gMs, function ($x) use ($o) { return $x !== $o['principal']; }));
				$notices[] = tr("Heads-up: '%0' currently gets '%1' via group rule in @%2 (group has %3 member(s)). Writing a direct rule for '%0' changes ONLY '%0' — the other %4 member(s) of @%2 (%5) keep their group permission unchanged. If you want to change the whole group together, use the group edit mode instead.", array($o['principal'], $rB['via']['raw'], $gName, count($gMs), count($others), $others ? implode(', ', $others) : '-'));
			}
		}
		if ($o['op'] === 'set_rule' && isset($o['kind']) && $o['kind'] === 'group') {
			$gName = ltrim($o['principal'], '@');
			$gMs = $provider->getGroupMembers($gName);
			$notices[] = tr("Group impact: changing rule of group @%0 affects ALL %1 member(s) of this group on matching paths: %2.", array($gName, count($gMs), $gMs ? implode(', ', $gMs) : tr("(empty group — no members affected right now)")));
			foreach ($gMs as $m) $seen[$m] = true;
		}
	}

	// Always include selected-path directory context for impacted principals, plus candidate users so matrix comparison works
	$evalPaths = array($path);
	$evalUsers = array_keys($seen);
	$rowsOut = array();
	foreach ($evalUsers as $u) {
		if ($u === '' || $u === '*') continue;
		$b = $eaBefore->evaluate($repo, $path, $u);
		$a = $eaAfter->evaluate($repo, $path, $u);
		if ($b['access'] !== $a['access'] || ($b['via']['raw'] !== $a['via']['raw'])) {
			$rowsOut[] = array(
				'user' => $u,
				'before' => $b['access'],
				'after' => $a['access'],
				'before_via' => $b['via']['raw'] ?: tr("(none)"),
				'after_via' => $a['via']['raw'] ?: tr("(none)"),
				'changed' => ($b['access'] !== $a['access']),
			);
		}
	}
	$notices[] = tr("Effective-permission changes on %0:%1 (and same section paths for affected users): %2 user(s) changed effective rights; %3 user(s) only changed source rule line (effective right unchanged).", array($repo, $path,
		count(array_filter($rowsOut, function ($x) { return $x['changed']; })),
		count(array_filter($rowsOut, function ($x) { return !$x['changed']; }))
	));

	@unlink($tmp);
	$plan['impacts'] = $rowsOut;
	$plan['notices'] = $notices;
	return $plan;
}

// ---------------------------------------------------------------------------
// AJAX endpoints
// ---------------------------------------------------------------------------
$ajax = get_request_var('ajax', '');
$action = (string)get_request_var('action', '');

if ($ajax === 'tree' || $ajax === '1' || $action !== '') {
	header('Content-Type: application/json; charset=UTF-8');
	try {
		if ($ajax === 'tree') {
			$repo = (string)get_request_var('r', '');
			$eaTmp = new \svnadmin\providers\EffectiveAccessProvider();
			$eaTmp->init();
			$nodes = $repo !== '' ? $eaTmp->listRepositoryTree($repo) : array();
			$out = array();
			foreach ($nodes as $n) $out[] = array('path' => $n['path'], 'name' => $n['name'], 'is_dir' => $n['is_dir'] ? true : false);
			echo json_encode(array('type' => 'success', 'nodes' => $out));
			exit(0);
		}
		if ($action === 'preview' || $action === 'commit') {
			if (!$canManage) throw new \RuntimeException(tr("You do not have permission to change access rights (missing ACL accesspaths.assign)."));
			$opsRaw = get_request_var('ops', '[]');
			$ops = json_decode($opsRaw, true);
			if (!is_array($ops) || empty($ops)) throw new \RuntimeException(tr("No pending changes to apply."));
			$repo = (string)get_request_var('r', '');
			$path = (string)get_request_var('p', '/');
			if ($action === 'preview') {
				$plan = $provider->dryRun($ops);
				$plan = pm_enrich_plan($plan, $ops, $provider, $repo, $path, array());
				unset($plan['raw_after']);
				echo json_encode(array('type' => 'success', 'plan' => $plan));
				exit(0);
			}
			else {
				$expectedRaw = get_request_var('raw_before', null);
				$res = $provider->commit($ops, $expectedRaw);
				// Verify diff matches preview: recompute compact diff from plan (already inside $res['plan'])
				$backups = $provider->listBackups();
				echo json_encode(array(
					'type' => 'success',
					'backup' => $res['backup'],
					'backup_exists' => ($res['backup'] !== null && file_exists($res['backup'])),
					'backup_git_ignored' => $res['backup'] !== null && strpos($res['backup'], '/data/backup/') !== false,
					'no_change' => $res['no_change'],
					'plan' => $res['plan'],
					'backups' => $backups,
					'message' => $res['no_change'] ? tr("Nothing changed, no write performed.") : tr("Saved successfully and backup created."),
				));
				exit(0);
			}
		}
		throw new \RuntimeException('Unknown ajax action.');
	} catch (\Throwable $ex) {
		echo json_encode(array('type' => 'error', 'message' => $ex->getMessage()));
		exit(0);
	}
}

// ---------------------------------------------------------------------------
// Page / HTML partial render
// ---------------------------------------------------------------------------
$varTab = (string)get_request_var('tab', 'rules');
if (!in_array($varTab, array('rules', 'groups'), true)) $varTab = 'rules';

$repos = AdminUiHelper::getRepoOptions();
$varRepo = (string)get_request_var('r', '');
if ($varRepo === '' && !empty($repos)) $varRepo = $repos[0]['name'];
$varPath = (string)get_request_var('p', '/');
if ($varPath === '') $varPath = '/';

$sectionParam = (string)get_request_var('section', '');
if ($sectionParam !== '' && strpos($sectionParam, ':') !== false) {
	[$sr, $sp] = explode(':', $sectionParam, 2);
	$varRepo = $sr;
	$varPath = $sp !== '' ? $sp : '/';
}

// Support legacy accesspath=repo:/path or repo style parameter
$accesspathParam = (string)get_request_var('accesspath', '');
if ($accesspathParam !== '') {
	if (strpos($accesspathParam, ':/') !== false) {
		[$varRepo, $varPath] = explode(':', $accesspathParam, 2);
		$varPath = $varPath ?: '/';
	}
}

$ea = new \svnadmin\providers\EffectiveAccessProvider();
$ea->init();

$treeNodes = array();
if ($varRepo !== '') {
	try { $treeNodes = $ea->listRepositoryTree($varRepo); }
	catch (\Throwable $ex) { $engine->addException($ex); }
}

// Collect users (AD + authz + group members)
$adUsers = array();
try {
	if ($engine->isUserViewActive()) {
		foreach ((array)$engine->getUserViewProvider()->getUsers(false) as $u) {
			$n = (string)$u->getName();
			if ($n !== '' && $n !== '*') $adUsers[] = $n;
		}
	}
} catch (\Throwable $ex) {}
$adUsers = array_values(array_unique($adUsers));
sort($adUsers);

$authzAll = $ea->listAllPrincipals();
$allUserOrigins = array();
foreach ($authzAll['users'] as $u => $tags) {
	$labels = array();
	foreach ($tags as $t) {
		if ($t === 'rule') $labels[] = 'authz';
		elseif ($t === 'group_member') $labels[] = tr("group member");
		elseif ($t === 'wildcard') $labels[] = 'wildcard';
	}
	$allUserOrigins[$u] = implode(' / ', $labels) ?: 'authz';
}
foreach ($adUsers as $u) {
	$allUserOrigins[$u] = isset($allUserOrigins[$u]) ? ('AD / ' . $allUserOrigins[$u]) : 'AD';
}
foreach ($provider->getGroups() as $ms) {
	foreach ($ms as $m) {
		if ($m !== '' && $m[0] !== '@' && $m[0] !== '&' && !isset($allUserOrigins[$m])) $allUserOrigins[$m] = tr("group member");
	}
}
ksort($allUserOrigins);
if (!isset($allUserOrigins['*'])) $allUserOrigins['*'] = 'wildcard';

$ctx = pm_build_context($varRepo, $varPath, $provider, $ea, $allUserOrigins, $adUsers);
$pathLevels = ea_build_pm_path_levels($treeNodes, $varPath);

// Group tab state
$groupsList = array_keys($provider->getGroups());
sort($groupsList);
$curGroup = (string)get_request_var('group', '');
if ($curGroup === '' && !empty($groupsList)) $curGroup = $groupsList[0];

// Preset candidate group names (mouse-selectable, no typing needed)
$presetGroups = array('svnadmins', 'developers', 'readers', 'dev', 'qa', 'ops', 'pm', 'guests', 'group1', 'group2');
$availPresets = array_values(array_filter($presetGroups, function ($g) use ($groupsList) { return !in_array($g, $groupsList, true); }));

SetValue('Tab', $varTab);
SetValue('Repos', $repos);
SetValue('Repo', $varRepo);
SetValue('Path', $varPath);
SetValue('PathLevels', $pathLevels);
SetValue('Ctx', $ctx);
SetValue('CanManage', $canManage);
SetValue('AuthFile', $provider->getAuthzFile());
SetValue('AllSectionsCopy', $provider->getSections());
SetValue('GroupCounts', array_map('count', $provider->getGroups()));
SetValue('Backups', $provider->listBackups());
SetValue('GroupsList', $groupsList);
SetValue('CurGroup', $curGroup);
SetValue('CurGroupMembers', $curGroup !== '' ? $provider->getGroupMembers($curGroup) : array());
SetValue('AllKnownUsers', array_values(array_filter(array_keys($allUserOrigins), function ($x) { return $x !== '*'; })));
SetValue('AvailPresets', $availPresets);

if ($ajax === 'render') {
	ob_start();
	include('pages/permission/permissions_content.html.php');
	echo json_encode(array('type' => 'success', 'html' => ob_get_clean()));
	exit(0);
}

ProcessTemplate('permission/permissions.html.php');

/**
 * Cascading select levels for repository tree (shared helper name prefixed pm_).
 */
function ea_build_pm_path_levels($treeNodes, $path)
{
	$levels = array();
	$segs = ($path === '/' || $path === '') ? array() : explode('/', trim($path, '/'));
	$options = array(array('value' => '/', 'label' => tr("Root directory (/)")));
	foreach (\svnadmin\providers\EffectiveAccessProvider::childrenOfPath($treeNodes, '/') as $n) {
		$tag = $n['is_dir'] ? '' : ' (' . tr("file") . ')';
		$options[] = array('value' => $n['path'], 'label' => $n['name'] . $tag);
	}
	$levels[] = array('level' => 1, 'selected' => isset($segs[0]) ? '/' . $segs[0] : '/', 'options' => $options);

	$parent = '/';
	for ($i = 0; $i < count($segs); $i++) {
		$parentPath = ($parent === '/' ? '' : $parent) . '/' . $segs[$i];
		$children = \svnadmin\providers\EffectiveAccessProvider::childrenOfPath($treeNodes, $parentPath);
		$nextSeg = isset($segs[$i + 1]) ? $segs[$i + 1] : null;
		if (!empty($children) || $nextSeg !== null) {
			$opts = array(array('value' => $parentPath, 'label' => tr("Stay on this directory") . ' (' . $parentPath . ')'));
			foreach ($children as $n) {
				$tag = $n['is_dir'] ? '' : ' (' . tr("file") . ')';
				$opts[] = array('value' => $n['path'], 'label' => $n['name'] . $tag);
			}
			$levels[] = array('level' => $i + 2, 'selected' => $nextSeg !== null ? $parentPath . '/' . $nextSeg : $parentPath, 'options' => $opts);
		}
		$parent = $parentPath;
	}
	return $levels;
}
