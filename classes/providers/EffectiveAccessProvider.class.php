<?php
/**
 * Effective access evaluator (equivalent to VisualSVN Get-SvnEffectiveAccess / Select-SvnAccessRule).
 * Pure PHP read-only parser of Subversion authz files, including nested groups,
 * aliases, repository-specific vs default sections, inheritance and explicit denial.
 */
namespace svnadmin\providers;

class EffectiveAccessProvider implements \svnadmin\core\interfaces\IEffectiveAccessProvider
{
	private static $m_instance = null;

	private $m_authFilePath = '';
	private $m_initialized = false;

	private $groups = array();
	private $aliases = array();
	private $sections = array(); // list of ['header'=>..., 'repo'=>string|null, 'path'=>string, 'line'=>int, 'rules'=>[ ['principal'=>, 'perm'=>, 'line'=>] ]]
	private $parseErrors = array();

	public static function getInstance()
	{
		if (self::$m_instance === null) {
			self::$m_instance = new self();
		}
		return self::$m_instance;
	}

	public function __construct($authFilePath = null)
	{
		if ($authFilePath !== null) {
			$this->m_authFilePath = $authFilePath;
		}
	}

	public function init()
	{
		if ($this->m_authFilePath === '') {
			$this->m_authFilePath = \svnadmin\core\Engine::getInstance()->getConfig()
				->getValue('Subversion', 'SVNAuthFile');
		}
		$this->parseFile($this->m_authFilePath);
		$this->m_initialized = true;
		return true;
	}

	public function getAuthFilePath()
	{
		return $this->m_authFilePath;
	}

	private function parseFile($file)
	{
		$this->groups = array();
		$this->aliases = array();
		$this->sections = array();
		$this->parseErrors = array();
		if (!$file || !is_file($file) || !is_readable($file)) {
			$this->parseErrors[] = "Cannot read authz file: $file";
			return;
		}
		$lines = file($file, FILE_IGNORE_NEW_LINES);
		$currentIdx = null;
		$sectionType = 'none';
		foreach ($lines as $idx => $raw) {
			$lineNo = $idx + 1;
			// Strip comments (# or ; at start or after whitespace)
			$line = preg_replace('/\s+[;#].*$/', '', $raw);
			$line = trim($line);
			if ($line === '' || $line[0] === '#' || $line[0] === ';') {
				continue;
			}
			if ($line[0] === '[' && substr($line, -1) === ']') {
				$header = substr($line, 1, -1);
				$lower = strtolower(trim($header));
				if ($lower === 'groups') {
					$sectionType = 'groups';
					$currentIdx = null;
					continue;
				}
				if ($lower === 'aliases') {
					$sectionType = 'aliases';
					$currentIdx = null;
					continue;
				}
				$sectionType = 'authz';
				$repo = null;
				$pathPart = $header;
				$colon = strpos($header, ':');
				if ($colon !== false) {
					$repo = trim(substr($header, 0, $colon));
					$pathPart = trim(substr($header, $colon + 1));
				}
				$pathPart = $this->normalizePath($pathPart);
				$this->sections[] = array(
					'header' => $header,
					'repo' => $repo,
					'path' => $pathPart,
					'line' => $lineNo,
					'rules' => array(),
				);
				$currentIdx = count($this->sections) - 1;
				continue;
			}
			$eq = strpos($line, '=');
			if ($eq === false) {
				$this->parseErrors[] = "Line $lineNo: ignored malformed line: $line";
				continue;
			}
			$key = trim(substr($line, 0, $eq));
			$val = trim(substr($line, $eq + 1));
			if ($sectionType === 'groups') {
				$members = array();
				foreach (explode(',', $val) as $m) {
					$m = trim($m);
					if ($m !== '') $members[] = $m;
				}
				$this->groups[$key] = $members;
			}
			elseif ($sectionType === 'aliases') {
				$this->aliases[$key] = $val;
			}
			elseif ($sectionType === 'authz' && $currentIdx !== null) {
				$this->sections[$currentIdx]['rules'][] = array(
					'principal' => $key,
					'perm' => $val,
					'line' => $lineNo,
					'raw' => $line,
				);
			}
		}
	}

	/**
	 * Resolves all group names a principal belongs to (supports nested groups and &aliases).
	 */
	public function resolveGroupsOfUser($user, array $externalGroups = array())
	{
		$resolved = array();
		foreach ($externalGroups as $g) {
			$resolved[$g] = true;
		}
		$visitedUsers = array();
		$stack = array($user);
		// Also find group memberships of groups we already have from external (e.g. nested AD groups matching authz groups)
		$queue = array_merge(array('user:' . $user), array_map(function ($g) { return 'group:' . $g; }, array_keys($resolved)));
		$visited = array();
		while (!empty($queue)) {
			$item = array_shift($queue);
			if (isset($visited[$item])) continue;
			$visited[$item] = true;
			$type = strpos($item, 'group:') === 0 ? 'group' : 'user';
			$name = substr($item, strpos($item, ':') + 1);

			if ($type === 'group') {
				$resolved[$name] = true;
				if (isset($this->aliases[$name])) {
					$target = $this->aliases[$name];
					if (isset($this->groups[$target])) {
						$queue[] = 'group:' . $target;
					}
				}
				continue;
			}
			// Find groups containing this user (or whose alias matches)
			foreach ($this->groups as $gName => $members) {
				foreach ($members as $m) {
					if ($m === $name) {
						$queue[] = 'group:' . $gName;
					}
					elseif ($m !== '' && $m[0] === '&' && $this->matchesAlias(substr($m, 1), $name, array())) {
						$queue[] = 'group:' . $gName;
					}
				}
			}
		}
		return array_keys($resolved);
	}

	private function matchesAlias($aliasName, $user, array $seen)
	{
		if (isset($seen[$aliasName])) return false;
		$seen[$aliasName] = true;
		if (!isset($this->aliases[$aliasName])) return false;
		$val = $this->aliases[$aliasName];
		// Alias value can be a user, &otheralias, or @group
		if ($val === $user) return true;
		if ($val !== '' && $val[0] === '&') return $this->matchesAlias(substr($val, 1), $user, $seen);
		if ($val !== '' && $val[0] === '@') {
			$g = substr($val, 1);
			if (isset($this->groups[$g])) {
				foreach ($this->groups[$g] as $m) {
					if ($m === $user) return true;
					if ($m !== '' && $m[0] === '&' && $this->matchesAlias(substr($m, 1), $user, $seen)) return true;
				}
			}
		}
		return false;
	}

	public function listPrincipals()
	{
		if (!$this->m_initialized) $this->init();
		$users = array();
		$groups = array_keys($this->groups);
		foreach ($this->sections as $s) {
			foreach ($s['rules'] as $r) {
				$p = $r['principal'];
				if ($p === '' || $p[0] === '@' || $p === '*' || $p[0] === '~' || $p[0] === '&') continue;
				$users[$p] = true;
			}
		}
		$ul = array_keys($users);
		sort($ul);
		sort($groups);
		return array('users' => $ul, 'groups' => $groups);
	}

	public function evaluate($repoName, $path, $user, array $externalGroups = array())
	{
		if (!$this->m_initialized) $this->init();
		$normPath = $this->normalizePath($path);
		$normRepo = ($repoName !== null && $repoName !== '') ? $repoName : '';
		$user = (string)$user;
		$userGroups = $this->resolveGroupsOfUser($user, $externalGroups);
		$groupSet = array_fill_keys($userGroups, true);

		// Build candidate path prefixes from longest to root
		$prefixes = $this->getPathPrefixes($normPath);

		// Sections applicable to this repository: repo-specific and repo-agnostic (default)
		$specificSections = array();
		$genericSections = array();
		foreach ($this->sections as $s) {
			if ($s['repo'] !== null && $s['repo'] !== '') {
				if (strcasecmp($s['repo'], $normRepo) === 0) $specificSections[] = $s;
			}
			else {
				$genericSections[] = $s;
			}
		}

		// Find best matching section: longest path prefix; repo-specific preferred over generic at same path.
		$bestSection = null;
		$bestPathLen = -1;
		$bestSpecific = false;
		$matchedSectionsByPrefix = array();
		foreach ($prefixes as $prefix) {
			$specMatch = null;
			foreach ($specificSections as $s) {
				if ($s['path'] === $prefix) { $specMatch = $s; break; }
			}
			$genMatch = null;
			foreach ($genericSections as $s) {
				if ($s['path'] === $prefix) { $genMatch = $s; break; }
			}
			if ($specMatch !== null) {
				$matchedSectionsByPrefix[] = array('scope' => 'specific', 'section' => $specMatch, 'prefix' => $prefix);
				if ($bestSection === null || strlen($prefix) > $bestPathLen) {
					$bestSection = $specMatch;
					$bestPathLen = strlen($prefix);
					$bestSpecific = true;
				}
			}
			elseif ($genMatch !== null) {
				$matchedSectionsByPrefix[] = array('scope' => 'default', 'section' => $genMatch, 'prefix' => $prefix);
				if ($bestSection === null || strlen($prefix) > $bestPathLen) {
					$bestSection = $genMatch;
					$bestPathLen = strlen($prefix);
					$bestSpecific = false;
				}
			}
		}

		// Build per-level hierarchy from root ("/") down to deepest prefix, mirroring exact section resolution above.
		$pathHierarchy = array();
		$prefixesRootDown = array_reverse($prefixes); // '/' -> deepest
		foreach ($prefixesRootDown as $prefix) {
			$lvlSpec = null; $lvlGen = null;
			foreach ($specificSections as $s) { if ($s['path'] === $prefix) { $lvlSpec = $s; break; } }
			foreach ($genericSections as $s) { if ($s['path'] === $prefix) { $lvlGen = $s; break; } }
			$lvlSection = $lvlSpec !== null ? $lvlSpec : $lvlGen;
			$lvlScope = $lvlSpec !== null ? 'specific' : ($lvlGen !== null ? 'default' : null);
			$lvlRules = array();
			$lvlPerm = null;
			if ($lvlSection !== null) {
				$lvlChain = array();
				$lvlRule = $this->selectRuleInSection($lvlSection, $user, $userGroups, $groupSet, $lvlChain);
				foreach ($lvlSection['rules'] as $lr) {
					$rp = $lr['principal'];
					if ($rp === $user || $rp === '*' || $rp === '~' . $user ||
						($rp !== '' && $rp[0] === '@' && isset($groupSet[substr($rp, 1)])) ||
						($rp !== '' && ($rp[0] === '@' || $rp[0] === '&' || $rp[0] === '~'))) {
						$lvlRules[] = array('principal' => $rp, 'perm' => $lr['perm'], 'raw' => $lr['raw'], 'line' => $lr['line']);
					}
				}
				if ($lvlRule !== null) {
					$pv = strtolower(trim($lvlRule['perm']));
					$lvlPerm = ($pv === 'rw' || $pv === 'r') ? $pv : 'none';
				}
				elseif (!empty($lvlRules)) {
					// Rules mention user/group scope (~ exclusion or explicit group reference) but selected nothing
					$lvlPerm = 'none';
				}
				else {
					$lvlPerm = 'none'; // section matched but no rule -> deny
				}
				$pathHierarchy[] = array(
					'prefix' => $prefix,
					'section_header' => $lvlSection['header'],
					'section_line' => $lvlSection['line'],
					'scope' => $lvlScope,
					'rules' => $lvlRules,
					'perm' => $lvlPerm,
				);
			}
			else {
				$pathHierarchy[] = array(
					'prefix' => $prefix,
					'section_header' => null,
					'section_line' => null,
					'scope' => null,
					'rules' => array(),
					'perm' => 'none',
				);
			}
		}
		// Mark status relative to the winning matched section
		$effectivePrefix = null;
		if ($bestSection !== null) {
			// Deepest prefix that matched bestSection (could be its path or shorter if bestSection generic fallback - bestSection->path is prefix matched)
			foreach ($pathHierarchy as $idx => $ph) {
				if ($ph['section_header'] === $bestSection['header']) {
					$effectivePrefix = $ph['prefix']; // last one wins -> deepest matching prefix
				}
			}
		}
		foreach ($pathHierarchy as $idx => $ph) {
			if ($effectivePrefix !== null && $ph['prefix'] === $effectivePrefix) {
				$pathHierarchy[$idx]['status'] = 'effective';
			}
			elseif ($ph['section_header'] === null) {
				$pathHierarchy[$idx]['status'] = 'no_section';
			}
			else {
				$pathHierarchy[$idx]['status'] = 'shadowed';
			}
		}

		$chain = array();
		$selectedRule = null;
		$matchedSectionInfo = null;

		if ($bestSection !== null) {
			// Within the selected section, find the first matching principal rule in priority order:
			// 1. explicit username, 2. @group (first matching group by rule order; more permissive if multiple groups),
			// 3. &alias, 4. * (everyone). Explicit empty perm ('' or '0') means no access.
			$rule = $this->selectRuleInSection($bestSection, $user, $userGroups, $groupSet, $chain);
			if ($rule !== null) {
				$selectedRule = $rule;
				$matchedSectionInfo = array('header' => $bestSection['header'], 'line' => $bestSection['line']);
			}
			else {
				// Section matched but has no rule for this user/groups: do NOT fall back to parent (SVN stops at deepest section).
				$chain[] = array(
					'step' => 'section_no_rule',
					'header' => $bestSection['header'],
					'line' => $bestSection['line'],
					'detail' => 'Section matched path prefix but contains no rule for the user, their groups, or "*". Access denied (no inheritance past a matched section).',
				);
			}
		}
		else {
			$chain[] = array(
				'step' => 'no_section',
				'header' => null,
				'line' => null,
				'detail' => 'No authz section matches this repository/path (nor root / or default [/]). Default access in Subversion authz when no rule applies is: no access (deny).',
			);
		}

		$perm = 'none';
		if ($selectedRule !== null) {
			$val = strtolower(trim($selectedRule['perm']));
			if ($val === 'rw') $perm = 'rw';
			elseif ($val === 'r') $perm = 'r';
			else $perm = 'none';
		}

		$via = array('type' => 'none', 'principal' => null, 'group' => null, 'line' => null, 'raw' => null);
		if ($selectedRule !== null) {
			$sp = $selectedRule['principal'];
			if ($sp === '*') {
				$via = array('type' => 'wildcard', 'principal' => '*', 'group' => null, 'line' => $selectedRule['line'], 'raw' => $selectedRule['raw']);
			}
			elseif (isset($sp[0]) && $sp[0] === '@') {
				$gName = substr($sp, 1);
				$via = array('type' => 'group', 'principal' => $sp, 'group' => $gName, 'line' => $selectedRule['line'], 'raw' => $selectedRule['raw']);
			}
			elseif (isset($sp[0]) && $sp[0] === '&') {
				$via = array('type' => 'alias', 'principal' => $sp, 'group' => null, 'line' => $selectedRule['line'], 'raw' => $selectedRule['raw']);
			}
			elseif (isset($sp[0]) && $sp[0] === '~') {
				$via = array('type' => 'exclude', 'principal' => $sp, 'group' => null, 'line' => $selectedRule['line'], 'raw' => $selectedRule['raw']);
			}
			else {
				$via = array('type' => 'explicit', 'principal' => $sp, 'group' => null, 'line' => $selectedRule['line'], 'raw' => $selectedRule['raw']);
			}
		}
		return array(
			'repo' => $normRepo,
			'path' => $normPath,
			'user' => $user,
			'user_groups' => $userGroups,
			'access' => $perm, // 'rw', 'r', 'none'
			'can_read' => ($perm === 'r' || $perm === 'rw'),
			'can_write' => ($perm === 'rw'),
			'authz_file' => $this->m_authFilePath,
			'matched_section' => $matchedSectionInfo,
			'selected_rule' => $selectedRule,
			'chain' => $chain,
			'via' => $via,
			'path_hierarchy' => $pathHierarchy,
			'parse_errors' => $this->parseErrors,
		);
	}

	public function evaluateGroup($repoName, $path, $groupName)
	{
		$r = $this->evaluate($repoName, $path, '@' . $groupName, array($groupName));
		$r['user'] = '@' . $groupName;
		return $r;
	}

	private function selectRuleInSection(array $section, $user, array $userGroups, array $groupSet, &$chain)
	{
		$rules = $section['rules'];
		// Collect matching rules with tier
		$tier1 = null; // explicit user
		$groupRules = array(); // @group rules
		$aliasRules = array(); // &alias rules
		$starRule = null; // * rule
		$tildeRule = null; // ~user negated user (SVN 1.8+ ~username / ~@group)

		foreach ($rules as $r) {
			$p = $r['principal'];
			if ($p === $user) {
				if ($tier1 === null) $tier1 = $r;
			}
			elseif ($p !== '' && $p[0] === '~') {
				$negTarget = substr($p, 1);
				$negMatch = ($negTarget === $user);
				if (!$negMatch && $negTarget !== '' && $negTarget[0] === '@') {
					$negMatch = isset($groupSet[substr($negTarget, 1)]);
				}
				// ~user without positive rules for user blocks matching from other sources; track it
				if ($negMatch && $tildeRule === null) $tildeRule = $r;
			}
			elseif ($p !== '' && $p[0] === '@') {
				if (isset($groupSet[substr($p, 1)])) $groupRules[] = $r;
			}
			elseif ($p !== '' && $p[0] === '&') {
				// Check if alias expands to user or user's group
				$aliasName = substr($p, 1);
				$match = $this->matchesAlias($aliasName, $user, array());
				if (!$match && isset($this->aliases[$aliasName])) {
					$val = $this->aliases[$aliasName];
					if ($val !== '' && $val[0] === '@' && isset($groupSet[substr($val, 1)])) $match = true;
				}
				if ($match) $aliasRules[] = $r;
			}
			elseif ($p === '*') {
				if ($starRule === null) $starRule = $r;
			}
		}

		$chain[] = array(
			'step' => 'matched_section',
			'header' => $section['header'],
			'line' => $section['line'],
			'detail' => sprintf('Matched section [%s] (line %d). Checked %d rule(s) in this section for user "%s" (member of groups: %s).',
				$section['header'], $section['line'], count($rules), $user,
				empty($userGroups) ? '(none)' : implode(', ', $userGroups)),
		);

		// If negated rule exists (~user) and user has no explicit rule: user excluded
		if ($tildeRule !== null && $tier1 === null) {
			$chain[] = array('step' => 'select', 'line' => $tildeRule['line'], 'detail' => 'Matched exclusion rule "' . $tildeRule['raw'] . '".');
			return $tildeRule;
		}

		if ($tier1 !== null) {
			$chain[] = array('step' => 'select', 'line' => $tier1['line'], 'detail' => 'Selected explicit user rule: "' . $tier1['raw'] . '" (explicit user rule takes precedence over group and * rules in the same section).');
			return $tier1;
		}

		// Among group rules: Subversion evaluates each matching group rule; if any matching group grants rw, user gets rw (most permissive among matching group rules at same level? Verified: yes, two groups r and rw gave rw).
		if (!empty($groupRules)) {
			$best = null;
			$bestPerm = -1; // 0 = none, 1 = r, 2 = rw
			foreach ($groupRules as $gr) {
				$val = strtolower(trim($gr['perm']));
				$pv = ($val === 'rw' ? 2 : ($val === 'r' ? 1 : 0));
				if ($pv > $bestPerm) { $bestPerm = $pv; $best = $gr; }
			}
			$all = array();
			foreach ($groupRules as $gr) $all[] = $gr['principal'] . '=' . $gr['perm'];
			$chain[] = array('step' => 'select', 'line' => $best['line'], 'detail' => 'Selected matching group rule "' . $best['raw'] . '" (matching group rules: ' . implode(', ', $all) . ').');
			return $best;
		}

		if (!empty($aliasRules)) {
			$best = $aliasRules[0];
			$chain[] = array('step' => 'select', 'line' => $best['line'], 'detail' => 'Selected matching alias rule: "' . $best['raw'] . '".');
			return $best;
		}

		if ($starRule !== null) {
			$chain[] = array('step' => 'select', 'line' => $starRule['line'], 'detail' => 'Selected wildcard rule "*": "' . $starRule['raw'] . '" (applies to all authenticated users).');
			return $starRule;
		}

		return null;
	}

	/**
	 * Returns all principals appearing in authz rules, groups, aliases, wildcards and negated users,
	 * plus explicit group members. Used to populate mouse-only dropdowns.
	 */
	public function listAllPrincipals()
	{
		if (!$this->m_initialized) $this->init();
		$userMap = array(); // name => tags array
		$groupNames = array_keys($this->groups);
		foreach ($this->groups as $gName => $members) {
			foreach ($members as $m) {
				if ($m === '' || $m[0] === '@' || $m[0] === '&' || $m[0] === '*') continue;
				if (!isset($userMap[$m])) $userMap[$m] = array('group_member');
				elseif (!in_array('group_member', $userMap[$m], true)) $userMap[$m][] = 'group_member';
			}
		}
		foreach ($this->sections as $s) {
			foreach ($s['rules'] as $r) {
				$p = $r['principal'];
				if ($p === '') continue;
				if ($p === '*') {
					if (!isset($userMap['*'])) $userMap['*'] = array('wildcard');
					continue;
				}
				if ($p[0] === '~') {
					$nm = substr($p, 1);
					if ($nm !== '' && $nm[0] !== '@' && $nm[0] !== '&') {
						if (!isset($userMap[$nm])) $userMap[$nm] = array('negated');
						elseif (!in_array('negated', $userMap[$nm], true)) $userMap[$nm][] = 'negated';
					}
					continue;
				}
				if ($p[0] === '@' || $p[0] === '&') continue;
				if (!isset($userMap[$p])) $userMap[$p] = array('rule');
				elseif (!in_array('rule', $userMap[$p], true)) $userMap[$p][] = 'rule';
			}
		}
		$aliases = array_keys($this->aliases);
		sort($groupNames);
		ksort($userMap);
		return array(
			'users' => $userMap, // name => origin tags (rule / group_member / negated / wildcard)
			'groups' => $groupNames,
			'group_members' => $this->groups,
			'aliases' => $aliases,
		);
	}

	/**
	 * Lists all nodes (directories and files) of a repository via `svnlook tree --full-paths`.
	 * Returns array of ['path' => '/...', 'name' => '...', 'is_dir' => bool] including root ('/').
	 */
	public function listRepositoryTree($repoName, $parentIdentifier = null)
	{
		$repoPath = \SvnCommandRunner::getRepositoryPath($repoName, $parentIdentifier);
		$res = \SvnCommandRunner::runChecked('svnlook', array('tree', '--full-paths', $repoPath));
		$nodes = array(array('path' => '/', 'name' => '/', 'is_dir' => true));
		foreach (preg_split('/\r?\n/', $res['stdout']) as $line) {
			$line = trim($line);
			if ($line === '' || $line === '/') continue;
			$isDir = (substr($line, -1) === '/');
			$clean = '/' . ltrim($line, '/');
			$clean = rtrim($clean, '/');
			if ($clean === '') $clean = '/';
			$pos = strrpos($clean, '/');
			$name = $pos !== false ? substr($clean, $pos + 1) : $clean;
			$nodes[] = array('path' => $clean, 'name' => $name, 'is_dir' => $isDir);
		}
		usort($nodes, function ($a, $b) {
			if ($a['path'] === '/') return -1;
			if ($b['path'] === '/') return 1;
			return strcmp($a['path'], $b['path']);
		});
		return $nodes;
	}

	/**
	 * Returns direct child nodes of $parentPath within a flat tree node list.
	 */
	public static function childrenOfPath(array $nodes, $parentPath)
	{
		$parentPath = $parentPath === '' ? '/' : $parentPath;
		$children = array();
		foreach ($nodes as $n) {
			if ($n['path'] === '/') continue;
			$parent = ($n['name'] === $n['path']) ? '/' : substr($n['path'], 0, strrpos($n['path'], '/'));
			if ($parent === '') $parent = '/';
			if ($parent === $parentPath) {
				$children[] = $n;
			}
		}
		usort($children, function ($a, $b) {
			if ($a['is_dir'] !== $b['is_dir']) return $a['is_dir'] ? -1 : 1;
			return strcmp($a['name'], $b['name']);
		});
		return $children;
	}

	private function normalizePath($path)
	{
		$path = trim((string)$path);
		if ($path === '' || $path === '/') return '/';
		// Strip repository name if passed like "repo:/a/b"
		if (strpos($path, ':/') !== false) {
			$path = substr($path, strpos($path, ':') + 1);
		}
		if ($path[0] !== '/') $path = '/' . $path;
		$path = preg_replace('#/+#', '/', $path);
		$path = rtrim($path, '/');
		return $path === '' ? '/' : $path;
	}

	private function getPathPrefixes($normPath)
	{
		$prefixes = array();
		if ($normPath === '/') {
			return array('/');
		}
		$parts = explode('/', trim($normPath, '/'));
		$cur = '';
		foreach ($parts as $p) {
			$cur .= '/' . $p;
			$prefixes[] = $cur;
		}
		$prefixes[] = '/';
		return array_reverse($prefixes);
	}
}
