<?php
namespace svnadmin\providers;

class LockProvider implements \svnadmin\core\interfaces\ILockProvider
{
	private static $m_instance = null;

	public static function getInstance()
	{
		if (self::$m_instance === null) self::$m_instance = new self();
		return self::$m_instance;
	}

	public function init()
	{
		return true;
	}

	public function listLocks($repoName, $pathInRepo = '/')
	{
		$path = \SvnCommandRunner::getRepositoryPath($repoName);
		$args = array('lslocks', $path);
		if ($pathInRepo !== null && $pathInRepo !== '' && $pathInRepo !== '/') {
			$norm = '/' . ltrim($pathInRepo, '/');
			$args[] = $norm;
		}
		$res = \SvnCommandRunner::run('svnadmin', $args);
		if ($res['code'] !== 0) {
			throw new \RuntimeException(trim($res['stderr'] ?: $res['stdout']));
		}
		return $this->parseLslocks($res['stdout']);
	}

	private function parseLslocks($text)
	{
		$locks = array();
		$blocks = preg_split('/\n\s*\n/', trim($text));
		foreach ($blocks as $block) {
			if (trim($block) === '') continue;
			$cur = array('path' => '', 'owner' => '', 'token' => '', 'created' => '', 'expires' => '', 'comment' => '', 'raw' => $block);
			$lines = explode("\n", $block);
			$inComment = false;
			foreach ($lines as $line) {
				if ($inComment) {
					$cur['comment'] .= ($cur['comment'] !== '' ? "\n" : '') . preg_replace('/^    /', '', $line);
					continue;
				}
				if (preg_match('/^Path:\s+(.*)$/', $line, $m)) {
					if ($cur['path'] !== '') {
						$locks[] = $cur;
						$cur = array('path' => '', 'owner' => '', 'token' => '', 'created' => '', 'expires' => '', 'comment' => '', 'raw' => $block);
					}
					$cur['path'] = trim($m[1]);
				}
				elseif (preg_match('/^UUID Token:\s+(.*)$/', $line, $m)) {
					$cur['token'] = trim($m[1]);
				}
				elseif (preg_match('/^Owner:\s+(.*)$/', $line, $m)) {
					$cur['owner'] = trim($m[1]);
				}
				elseif (preg_match('/^Created:\s+(.*)$/', $line, $m)) {
					$cur['created'] = trim($m[1]);
				}
				elseif (preg_match('/^Expires:\s*(.*)$/', $line, $m)) {
					$cur['expires'] = trim($m[1]);
				}
				elseif (preg_match('/^Comment \((\d+) lines?\):\s*(.*)$/', $line, $m)) {
					$inComment = true;
					if ($m[2] !== '') $cur['comment'] = $m[2];
				}
			}
			if ($cur['path'] !== '') {
				$cur['comment'] = trim($cur['comment']);
				$locks[] = $cur;
			}
		}
		return $locks;
	}

	public function removeLocks($repoName, array $pathsInRepo)
	{
		$path = \SvnCommandRunner::getRepositoryPath($repoName);
		$cleanPaths = array();
		foreach ($pathsInRepo as $p) {
			$p = trim((string)$p);
			if ($p === '') continue;
			if ($p[0] !== '/') $p = '/' . $p;
			if ($p === '/' || strpos($p, "\0") !== false || strpos($p, "\n") !== false) {
				throw new \InvalidArgumentException('Invalid lock path: ' . $p);
			}
			$cleanPaths[] = $p;
		}
		if (empty($cleanPaths)) {
			return array('removed' => 0, 'stdout' => '');
		}
		$args = array_merge(array('rmlocks', $path), $cleanPaths);
		$res = \SvnCommandRunner::runChecked('svnadmin', $args);
		if (trim($res['stderr']) !== '' && stripos($res['stderr'], 'Permission denied') !== false) {
			throw new \RuntimeException(trim($res['stderr']));
		}
		return array('removed' => count($cleanPaths), 'stdout' => $res['stdout'], 'command' => $res['command']);
	}
}
