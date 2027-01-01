<?php
namespace svnadmin\providers;

/**
 * Comment-preserving planner and atomic writer for the SVN authz file.
 * - Never writes "user=" when the user wants inheritance: remove rules explicitly.
 * - dryRun() computes exact before/after diff and line positions without touching disk.
 * - commit() backs up to data/backup/authz/ (gitignored), writes atomically preserving
 *   owner/group/mode, verifies readability via EffectiveAccessProvider, and rolls back on error.
 */
class PermissionManagerProvider
{
	private $authzFile;
	private $groups = array();

	public function __construct($authzFile = null)
	{
		if ($authzFile === null) {
			$authzFile = \svnadmin\core\Engine::getInstance()->getConfig()->getValue('Subversion', 'SVNAuthFile');
		}
		$this->authzFile = $authzFile;
		$this->reload();
	}

	public function reload()
	{
		if (!is_file($this->authzFile) || !is_readable($this->authzFile)) {
			throw new \RuntimeException('Authz file not readable: ' . $this->authzFile);
		}
		$this->groups = array();
		$section = null;
		foreach (file($this->authzFile, FILE_IGNORE_NEW_LINES) as $raw) {
			$line = trim($this->stripComment($raw));
			if ($line === '') continue;
			if ($line[0] === '[' && substr($line, -1) === ']') {
				$section = strtolower(trim(substr($line, 1, -1)));
				continue;
			}
			if ($section === 'groups' && ($eq = strpos($line, '=')) !== false) {
				$g = trim(substr($line, 0, $eq));
				$members = array();
				foreach (explode(',', substr($line, $eq + 1)) as $m) {
					$m = trim($m);
					if ($m !== '') $members[] = $m;
				}
				$this->groups[$g] = array_values(array_unique($members));
			}
		}
		return true;
	}

	public function getAuthzFile() { return $this->authzFile; }
	public function getGroups() { return $this->groups; }
	public function getGroupMembers($name) {
		return isset($this->groups[$name]) ? $this->groups[$name] : array();
	}

	public function getSections()
	{
		$out = array();
		$sectionKey = null;
		foreach (file($this->authzFile, FILE_IGNORE_NEW_LINES) as $i => $raw) {
			$line = trim($this->stripComment($raw));
			if ($line === '') continue;
			if ($line[0] === '[' && substr($line, -1) === ']') {
				$header = substr($line, 1, -1);
				$lower = strtolower(trim($header));
				if ($lower === 'groups' || $lower === 'aliases') {
					$sectionKey = null;
				} else {
					$repo = null; $p = $header;
					$c = strpos($header, ':');
					if ($c !== false) {
						$repo = trim(substr($header, 0, $c));
						$p = trim(substr($header, $c + 1));
					}
					$p = '/' . trim($p, '/');
					if ($p !== '/') $p = rtrim($p, '/');
					$sectionKey = count($out);
					$out[] = array('header' => $header, 'repo' => $repo, 'path' => $p, 'line' => $i + 1, 'rules' => array());
				}
				continue;
			}
			if ($sectionKey !== null && ($eq = strpos($line, '=')) !== false) {
				$k = trim(substr($line, 0, $eq));
				$v = strtolower(trim(substr($line, $eq + 1)));
				$perm = ($v === 'rw') ? 'rw' : ($v === 'r' ? 'r' : 'none');
				$out[$sectionKey]['rules'][] = array(
					'principal' => $k,
					'perm' => $perm,
					'value' => $v,
					'raw' => $line,
					'line' => $i + 1,
				);
			}
		}
		return $out;
	}

	public function sectionExists($header)
	{
		$lines = file($this->authzFile, FILE_IGNORE_NEW_LINES);
		return self::findSectionLineIndex($lines, $header) !== null;
	}

	public static function findSectionLineIndex(array $lines, $header)
	{
		$needle = '[' . trim($header) . ']';
		foreach ($lines as $i => $raw) {
			$t = trim(preg_replace('/\s+[;#].*$/', '', $raw));
			if ($t === $needle) return $i; // 0-based index; line number = +1
		}
		return null;
	}

	public function normalizeSectionHeader($header)
	{
		$header = trim($header);
		if (strpos($header, ':/') === false) {
			throw new \InvalidArgumentException('Invalid section header (expected repo:/path): ' . $header);
		}
		$parts = explode(':', $header, 2);
		$repo = trim($parts[0]);
		$p = '/' . trim($parts[1], '/');
		if ($p !== '/') $p = rtrim($p, '/');
		if (!preg_match('/^[A-Za-z0-9._-]+$/', $repo)) throw new \InvalidArgumentException('Invalid repo name');
		return $repo . ':' . $p;
	}

	/**
	 * Builds a dry-run plan for a list of operations without writing to disk.
	 * Operation formats:
	 *  ['op' => 'set_rule', 'header' => 'repo:/p', 'principal' => 'it' or '@01', 'kind' => 'user'|'group', 'value' => 'rw'|'r'|'none'|'remove']
	 *  ['op' => 'set_group_members', 'group' => '01', 'members' => [...]]  (or add_member / remove_member)
	 *  ['op' => 'delete_group', 'group' => '01']
	 *  ['op' => 'copy_rules', 'src_header' => 'repo:/a', 'dst_header' => 'repo:/b']
	 *  ['op' => 'delete_section', 'header' => 'repo:/p']
	 *
	 * Returns array with diff summary, full after-content, per-principal impact notes.
	 */
	public function dryRun(array $operations)
	{
		$lines = file($this->authzFile, FILE_IGNORE_NEW_LINES);
		while (!empty($lines) && trim($lines[0]) === '') array_shift($lines); // avoid leading blank line on create
		$beforeLines = $lines;
		$notes = array();
		$targets = array();
		$groupBefore = $this->groups;

		foreach ($operations as $opSpec) {
			$type = $opSpec['op'];
			if ($type === 'set_rule') {
				$header = $this->normalizeSectionHeader($opSpec['header']);
				$principal = trim($opSpec['principal']);
				$value = $opSpec['value'];
				if ($principal === '') throw new \InvalidArgumentException('Principal must not be empty');
				if (!in_array($value, array('rw', 'r', 'none', 'remove'), true)) throw new \InvalidArgumentException('Invalid permission value');
				$kind = $opSpec['kind'] ?? 'user';
				if ($kind === 'group' && $principal[0] !== '@') $principal = '@' . $principal;
				$targets[] = $header;
				$lines = $this->applySingleRule($lines, $header, $principal, $value, $targets, false);
			}
			elseif ($type === 'add_member' || $type === 'remove_member' || $type === 'set_group_members') {
				$g = trim($opSpec['group']);
				if ($g === '' || preg_match('/[\[\]\r\n=,]/', $g)) throw new \InvalidArgumentException('Invalid group name');
				$cur = array();
				// Recompute current members from $lines
				foreach ($lines as $ln) {
					$t = trim($this->stripComment($ln));
					if ($t !== '' && $t[0] === '[') { $inGs = (strtoupper($t) === '[GROUPS]'); continue; }
					if (!empty($inGs) && strpos($t, '=') !== false) {
						$k = trim(substr($t, 0, strpos($t, '=')));
						if ($k === $g) {
							foreach (explode(',', substr($t, strpos($t, '=') + 1)) as $m) {
								$m = trim($m); if ($m !== '') $cur[] = $m;
							}
						}
					}
				}
				if ($type === 'set_group_members') {
					$cur = array_map('trim', (array)$opSpec['members']);
					$cur = array_values(array_filter(array_unique($cur), function ($x) { return $x !== ''; }));
				} elseif ($type === 'add_member') {
					$m = trim((string)$opSpec['member']);
					if ($m !== '' && !in_array($m, $cur, true)) $cur[] = $m;
				} elseif ($type === 'remove_member') {
					$m = trim((string)$opSpec['member']);
					$cur = array_values(array_filter($cur, function ($x) use ($m) { return $x !== $m; }));
				}
				$cur = array_values(array_unique($cur));
				$lines = $this->applyGroupLine($lines, $g, $cur);
			}
			elseif ($type === 'delete_group') {
				$g = trim($opSpec['group']);
				if ($g === '' || preg_match('/[\[\]\r\n=,]/', $g)) throw new \InvalidArgumentException('Invalid group name');
				$gsIdx = null;
				foreach ($lines as $i => $raw) {
					$t = trim($this->stripComment($raw));
					if ($t !== '' && $t[0] === '[' && strtoupper($t) === '[GROUPS]') { $gsIdx = $i; break; }
				}
				if ($gsIdx !== null) {
					for ($i = $gsIdx + 1; $i < count($lines); $i++) {
						$t = trim($this->stripComment($lines[$i]));
						if ($t !== '' && $t[0] === '[') break;
						if ($t !== '' && $t[0] !== '#' && strpos($t, '=') !== false && trim(substr($t, 0, strpos($t, '='))) === $g) {
							array_splice($lines, $i, 1);
							break;
						}
					}
				}
			}
			elseif ($type === 'copy_rules') {
				$src = $this->normalizeSectionHeader($opSpec['src_header']);
				$dst = $this->normalizeSectionHeader($opSpec['dst_header']);
				$curRules = array();
				$sIdx = self::findSectionLineIndex($lines, $src);
				if ($sIdx !== null) {
					[$ss, $se] = self::sectionBounds($lines, $sIdx);
					for ($i = $ss; $i < $se; $i++) {
						$t = trim($this->stripComment($lines[$i]));
						if ($t !== '' && $t[0] !== '#' && strpos($t, '=') !== false) {
							$curRules[trim(substr($t, 0, strpos($t, '=')))] = trim(substr($t, strpos($t, '=') + 1));
						}
					}
				}
				foreach ($curRules as $pr => $pv) {
					$lines = $this->applySingleRule($lines, $dst, $pr, $pv === 'rw' ? 'rw' : ($pv === 'r' ? 'r' : 'none'), $targets);
				}
			}
			elseif ($type === 'delete_section') {
				$header = $this->normalizeSectionHeader($opSpec['header']);
				$idx = self::findSectionLineIndex($lines, $header);
				if ($idx !== null) {
					[$start, $end] = self::sectionBounds($lines, $idx);
					while ($end > $idx + 1 && trim($lines[$end - 1]) === '') $end--;
					array_splice($lines, $idx, $end - $idx);
				}
				$targets[] = $header;
			}
			else {
				throw new \InvalidArgumentException('Unknown operation: ' . $type);
			}
		}

		// Compute diff lines (+ / -) and line numbers by comparing sequentially
		$diff = array();
		$nBefore = count($beforeLines);
		$nAfter = count($lines);
		// Simple LCS diff for exactness on small authz files
		$lcs = self::lcsTable($beforeLines, $lines);
		$i = 0; $j = 0;
		$lineNoBefore = 1; $lineNoAfter = 1;
		while ($i < $nBefore || $j < $nAfter) {
			if ($i < $nBefore && $j < $nAfter && $beforeLines[$i] === $lines[$j]) {
				$diff[] = array('type' => 'context', 'old_line' => $lineNoBefore, 'new_line' => $lineNoAfter, 'text' => '  ' . $beforeLines[$i]);
				$i++; $j++; $lineNoBefore++; $lineNoAfter++;
			} elseif ($j < $nAfter && ($i === $nBefore || $lcs[$i][$j + 1] >= $lcs[$i + 1][$j])) {
				$diff[] = array('type' => 'add', 'old_line' => null, 'new_line' => $lineNoAfter, 'text' => '+ ' . $lines[$j]);
				$j++; $lineNoAfter++;
			} else {
				$diff[] = array('type' => 'remove', 'old_line' => $lineNoBefore, 'new_line' => null, 'text' => '- ' . $beforeLines[$i]);
				$i++; $lineNoBefore++;
			}
		}

		// Compact context lines: keep up to 2 context lines around changed lines
		$keep = array();
		foreach ($diff as $idx => $d) {
			if ($d['type'] !== 'context') { $keep[$idx] = true; continue; }
			$near = false;
			for ($k = max(0, $idx - 2); $k <= min(count($diff) - 1, $idx + 2); $k++) {
				if ($diff[$k]['type'] !== 'context') { $near = true; break; }
			}
			if ($near) $keep[$idx] = true;
		}
		$compactDiff = array();
		$lastKept = -10;
		foreach ($diff as $idx => $d) {
			if (!isset($keep[$idx])) continue;
			if ($idx - $lastKept > 1) $compactDiff[] = array('type' => 'skip', 'text' => '...');
			$compactDiff[] = $d;
			$lastKept = $idx;
		}

		$changedCount = 0;
		foreach ($diff as $d) if ($d['type'] !== 'context') $changedCount++;

		// Compute target section position info
		$targetInfo = array();
		foreach (array_unique($targets) as $t) {
			$pos = self::findSectionLineIndex($lines, $t);
			$targetInfo[] = array(
				'header' => '[' . $t . ']',
				'section_line' => $pos !== null ? $pos + 1 : null,
				'is_new_section' => self::findSectionLineIndex($beforeLines, $t) === null,
			);
		}

		return array(
			'changed_lines' => $changedCount,
			'no_change' => ($changedCount === 0),
			'targets' => $targetInfo,
			'diff' => $compactDiff,
			'raw_after' => implode("\n", $lines) . "\n",
			'raw_before' => implode("\n", $beforeLines) . "\n",
			'groups_before' => $groupBefore,
		);
	}

	/**
	 * Commits operations atomically with a timestamped backup inside data/backup/authz/ (gitignored).
	 * Re-checks that plan is not stale (raw_before must match current file).
	 */
	public function commit(array $operations, $expectedRawBefore = null)
	{
		$plan = $this->dryRun($operations);
		if ($expectedRawBefore !== null && $plan['raw_before'] !== $expectedRawBefore) {
			throw new \RuntimeException('authz 文件在预览后被外部修改过，请重新预览后再确认写入。');
		}
		if ($plan['no_change']) {
			return array('backup' => null, 'no_change' => true, 'plan' => $plan, 'verify' => '未产生变化');
		}

		$dir = dirname($this->authzFile);
		$mode = fileperms($this->authzFile) & 0777;
		$owner = fileowner($this->authzFile);
		$group = filegroup($this->authzFile);

		$backupPath = self::backupAuthzNow($this->authzFile);

		// Atomic temp write in same dir
		$tmp = tempnam($dir, '.authz_tmp_');
		if ($tmp === false) throw new \RuntimeException('无法创建临时文件于 ' . $dir);
		try {
			if (file_put_contents($tmp, $plan['raw_after'], LOCK_EX) === false) {
				throw new \RuntimeException('写入临时文件失败');
			}
			@chmod($tmp, $mode ?: 0640);
			if ($owner !== false) @chown($tmp, $owner);
			if ($group !== false) @chgrp($tmp, $group);

			// Syntax check on temp
			$ea = new EffectiveAccessProvider($tmp);
			$ea->init();

			if (!rename($tmp, $this->authzFile)) {
				throw new \RuntimeException('替换 authz 文件失败');
			}
			// Post-write verification: reload via IF_SVNAuthFileC and EffectiveAccessProvider
			$verifyEa = new EffectiveAccessProvider($this->authzFile);
			$verifyEa->init();
			$afterFileContent = file_get_contents($this->authzFile);
			if ($afterFileContent !== $plan['raw_after']) {
				throw new \RuntimeException('写入后文件内容与预览不一致，已回滚');
			}
		} catch (\Throwable $ex) {
			@copy($backupPath, $this->authzFile);
			if (file_exists($tmp)) @unlink($tmp);
			throw $ex;
		} finally {
			if (file_exists($tmp)) @unlink($tmp);
		}
		$this->reload();
		return array(
			'backup' => $backupPath,
			'backup_relative' => basename(dirname($backupPath)) . '/' . basename($backupPath) . ' (位于 data/backup/authz/)',
			'no_change' => false,
			'plan' => $plan,
		);
	}


	/**
	 * Copies authz into data/backup/authz/ with a timestamp before external edits (e.g. legacy actions).
	 */
	public static function backupAuthzNow($authzFile = null)
	{
		$engine = \svnadmin\core\Engine::getInstance();
		if ($authzFile === null) {
			$authzFile = $engine->getConfig()->getValue('Subversion', 'SVNAuthFile');
		}
		$backupDir = $engine->getConfig()->getValue('Common', 'BackupFolder', './data/backup/');
		$backupDir = rtrim($backupDir, '/') . '/authz';
		if (!is_dir($backupDir) && !@mkdir($backupDir, 0750, true)) {
			throw new \RuntimeException('无法创建备份目录: ' . $backupDir);
		}
		$stamp = date('Ymd_His');
		$backupPath = $backupDir . '/authz.' . $stamp . '.bak';
		$n = 0;
		while (file_exists($backupPath)) {
			$n++;
			$backupPath = $backupDir . '/authz.' . $stamp . '_' . $n . '.bak';
		}
		if (!@copy($authzFile, $backupPath)) {
			throw new \RuntimeException('无法写入备份文件: ' . $backupPath);
		}
		@chmod($backupPath, 0640);
		return $backupPath;
	}

	public function listBackups()
	{
		$cfg = \svnadmin\core\Engine::getInstance()->getConfig();
		$dir = rtrim($cfg->getValue('Common', 'BackupFolder', './data/backup/'), '/') . '/authz';
		$out = array();
		if (is_dir($dir)) {
			$files = glob($dir . '/authz.*.bak') ?: array();
			rsort($files);
			foreach (array_slice($files, 0, 8) as $f) {
				$out[] = array(
					'path' => $f,
					'file' => basename($f),
					'size' => filesize($f),
					'mtime' => date('Y-m-d H:i:s', filemtime($f)),
				);
			}
		}
		return $out;
	}


	private function applySingleRule(array $lines, $header, $principal, $value, array &$targets, $normalize = true)
	{
		$targets[] = $header;
		$idx = self::findSectionLineIndex($lines, $header);
		if ($idx === null) {
			while (!empty($lines) && trim($lines[count($lines) - 1]) === '') array_pop($lines);
			$lines[] = '';
			$lines[] = '[' . $header . ']';
			$idx = count($lines) - 1;
		}
		[$start, $end] = self::sectionBounds($lines, $idx);
		$foundLines = array();
		for ($i = $start; $i < $end; $i++) {
			$t = trim($this->stripComment($lines[$i]));
			if ($t === '' || $t[0] === '#' || $t[0] === ';' || strpos($t, '=') === false) continue;
			$k = trim(substr($t, 0, strpos($t, '=')));
			if (strcasecmp($k, $principal) === 0) $foundLines[] = $i;
		}
		if ($value === 'remove') {
			for ($j = count($foundLines) - 1; $j >= 0; $j--) array_splice($lines, $foundLines[$j], 1);
		} else {
			$writeVal = ($value === 'rw' || $value === 'r') ? $value : '';
			$newline = $principal . '=' . $writeVal;
			if (!empty($foundLines)) {
				$lines[$foundLines[0]] = $newline;
				for ($j = count($foundLines) - 1; $j >= 1; $j--) array_splice($lines, $foundLines[$j], 1);
			} else {
				[$start2, $end2] = self::sectionBounds($lines, $idx);
				$insertAt = $start2;
				for ($i = $start2; $i < $end2; $i++) {
					$t = trim($this->stripComment($lines[$i]));
					if ($t !== '' && $t[0] !== '#') $insertAt = $i + 1;
				}
				array_splice($lines, $insertAt, 0, array($newline));
			}
		}
		return $lines;
	}

	private function applyGroupLine(array $lines, $group, array $clean)
	{
		$gsIdx = null;
		foreach ($lines as $i => $raw) {
			$t = trim($this->stripComment($raw));
			if ($t !== '' && $t[0] === '[') {
				if (strtoupper($t) === '[GROUPS]') { $gsIdx = $i; break; }
			}
		}
		$found = null;
		if ($gsIdx !== null) {
			for ($i = $gsIdx + 1; $i < count($lines); $i++) {
				$t = trim($this->stripComment($lines[$i]));
				if ($t !== '' && $t[0] === '[') break;
				if ($t === '' || $t[0] === '#' || strpos($t, '=') === false) continue;
				if (trim(substr($t, 0, strpos($t, '='))) === $group) { $found = $i; break; }
			}
		}
		$newLine = $group . '=' . implode(',', $clean);
		if ($found !== null) {
			$lines[$found] = $newLine;
		} else {
			if ($gsIdx === null) {
				while (!empty($lines) && trim($lines[count($lines) - 1]) === '') array_pop($lines);
				$lines[] = '';
				$lines[] = '[groups]';
				$gsIdx = count($lines) - 1;
			}
			$insertAt = $gsIdx + 1;
			for ($i = $gsIdx + 1; $i < count($lines); $i++) {
				$t = trim($this->stripComment($lines[$i]));
				if ($t !== '' && $t[0] === '[') break;
				if ($t !== '') $insertAt = $i + 1;
			}
			array_splice($lines, $insertAt, 0, array($newLine));
		}
		return $lines;
	}

	private static function sectionBounds(array $lines, $idx)
	{
		$start = $idx + 1;
		$end = count($lines);
		for ($i = $start; $i < count($lines); $i++) {
			$t = trim(preg_replace('/\s+[;#].*$/', '', $lines[$i]));
			if ($t !== '' && $t[0] === '[') { $end = $i; break; }
		}
		return array($start, $end);
	}

	private function stripComment($line)
	{
		return preg_replace('/\s+[;#].*$/', '', (string)$line);
	}

	private static function lcsTable(array $a, array $b)
	{
		$n = count($a); $m = count($b);
		$tbl = array_fill(0, $n + 1, null);
		for ($i = 0; $i <= $n; $i++) $tbl[$i] = array_fill(0, $m + 1, 0);
		for ($i = $n - 1; $i >= 0; $i--) {
			for ($j = $m - 1; $j >= 0; $j--) {
				if ($a[$i] === $b[$j]) $tbl[$i][$j] = $tbl[$i + 1][$j + 1] + 1;
				else $tbl[$i][$j] = max($tbl[$i + 1][$j], $tbl[$i][$j + 1]);
			}
		}
		return $tbl;
	}
}
