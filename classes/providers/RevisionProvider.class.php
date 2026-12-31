<?php
namespace svnadmin\providers;

class RevisionProvider implements \svnadmin\core\interfaces\IRevisionProvider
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

	public function getYoungestRev($repoName)
	{
		$path = \SvnCommandRunner::getRepositoryPath($repoName);
		$res = \SvnCommandRunner::runChecked('svnlook', array('youngest', $path));
		return (int)trim($res['stdout']);
	}

	public function listRevisions($repoName, $limit = 50, $startRev = null)
	{
		$path = \SvnCommandRunner::getRepositoryPath($repoName);
		$youngest = $this->getYoungestRev($repoName);
		$limit = max(1, min(500, (int)$limit));
		if ($startRev !== null && $startRev !== '') {
			$from = min($youngest, max(0, (int)$startRev));
		}
		else {
			$from = $youngest;
		}
		$to = max(0, $from - $limit + 1);
		$out = array();
		if ($from >= 0) {
			for ($r = $from; $r >= $to; $r--) {
				$out[] = $this->getRevision($repoName, $r);
			}
		}
		return $out;
	}

	public function getRevision($repoName, $revision)
	{
		$revision = (int)$revision;
		$path = \SvnCommandRunner::getRepositoryPath($repoName);
		$url = 'file://' . $path;
		$infoRes = \SvnCommandRunner::run('svn', array('log', '--xml', '-r', (string)$revision, $url));
		$info = array('revision' => $revision, 'author' => '', 'date' => '', 'message' => '');
		if ($infoRes['code'] === 0) {
			$xml = @simplexml_load_string($infoRes['stdout']);
			if ($xml !== false && isset($xml->logentry)) {
				$info['author'] = (string)$xml->logentry->author;
				$info['date'] = (string)$xml->logentry->date;
				$info['message'] = (string)$xml->logentry->msg;
			}
		}
		else {
			throw new \RuntimeException(trim($infoRes['stderr'] ?: $infoRes['stdout']));
		}

		$changed = array();
		$chRes = \SvnCommandRunner::run('svnlook', array('changed', '-r', (string)$revision, $path));
		if ($chRes['code'] === 0) {
			foreach (preg_split('/\r?\n/', trim($chRes['stdout'])) as $line) {
				if (trim($line) === '') continue;
				$action = substr($line, 0, 2);
				$chPath = substr($line, 4);
				$changed[] = array('action' => trim($action), 'path' => $chPath);
			}
		}

		$revprops = array();
		$plRes = \SvnCommandRunner::run('svnlook', array('proplist', '--revprop', '-v', '-r', (string)$revision, $path));
		if ($plRes['code'] === 0) {
			$curProp = null;
			foreach (preg_split('/\r?\n/', $plRes['stdout']) as $line) {
				if (preg_match('/^Properties on /i', $line)) continue;
				if (preg_match('/^\s{2}(\S+)\s*$/', $line, $m)) {
					$curProp = $m[1];
					$revprops[$curProp] = '';
				}
				elseif ($curProp !== null && preg_match('/^\s{4}(.*)$/', $line, $m)) {
					$revprops[$curProp] .= ($revprops[$curProp] !== '' ? "\n" : '') . $m[1];
				}
			}
		}

		$info['changed_paths'] = $changed;
		$info['revprops'] = $revprops;
		return $info;
	}

	public function getRevprop($repoName, $revision, $propName)
	{
		if (!preg_match('/^[A-Za-z0-9._:-]+$/', $propName)) {
			throw new \InvalidArgumentException('Invalid revision property name');
		}
		$path = \SvnCommandRunner::getRepositoryPath($repoName);
		$res = \SvnCommandRunner::run('svnlook', array('propget', '--revprop', '-r', (string)(int)$revision, $path, $propName));
		return array('name' => $propName, 'exists' => ($res['code'] === 0), 'value' => ($res['code'] === 0 ? $res['stdout'] : ''));
	}

	private function preRevpropHookEnabled($repoPath)
	{
		$hook = $repoPath . '/hooks/pre-revprop-change';
		return (is_file($hook) && is_executable($hook));
	}

	public function setLogMessage($repoName, $revision, $message, $bypassHooks = false)
	{
		$path = \SvnCommandRunner::getRepositoryPath($repoName);
		$revision = (int)$revision;
		if ($message === '') {
			throw new \InvalidArgumentException('Log message must not be empty when set via svnadmin setlog (or provide a space).');
		}
		$tmp = tempnam(sys_get_temp_dir(), 'svnlog_');
		file_put_contents($tmp, $message, LOCK_EX);
		try {
			$args = array('setlog', '-r', (string)$revision, $path, $tmp);
			// Note: svnadmin setlog syntax is: svnadmin setlog REPOS_PATH -r REV FILE
			$args = array('setlog', $path, '-r', (string)$revision, $tmp);
			$usedHook = $this->preRevpropHookEnabled($path);
			if ($bypassHooks || !$usedHook) {
				$args[] = '--bypass-hooks';
			}
			$res = \SvnCommandRunner::runChecked('svnadmin', $args);
			return array(
				'ok' => true,
				'bypassed_hooks' => ($bypassHooks || !$usedHook),
				'used_hook' => ($usedHook && !$bypassHooks),
				'stdout' => $res['stdout'],
				'command' => $res['command'],
				'current_message' => $this->getRevision($repoName, $revision)['message'],
			);
		}
		finally {
			if (is_file($tmp)) unlink($tmp);
		}
	}

	public function setRevprop($repoName, $revision, $propName, $value, $useHooks = true, $bypassHooks = false)
	{
		if (!preg_match('/^[A-Za-z0-9._:-]+$/', $propName)) {
			throw new \InvalidArgumentException('Invalid revision property name');
		}
		$path = \SvnCommandRunner::getRepositoryPath($repoName);
		$revision = (int)$revision;
		$tmp = tempnam(sys_get_temp_dir(), 'svnrvp_');
		file_put_contents($tmp, (string)$value, LOCK_EX);
		try {
			if ($bypassHooks) {
				// svnadmin setrevprop uses --use-pre-revprop-change-hook by default is OFF unless flag passed
				$args = array('setrevprop', $path, '-r', (string)$revision, $propName, $tmp);
			}
			else {
				$args = array('setrevprop', '--use-pre-revprop-change-hook', $path, '-r', (string)$revision, $propName, $tmp);
				$useHooks = true;
			}
			$res = \SvnCommandRunner::runChecked('svnadmin', $args);
			return array('ok' => true, 'stdout' => $res['stdout'], 'command' => $res['command']);
		}
		finally {
			if (is_file($tmp)) unlink($tmp);
		}
	}
}
