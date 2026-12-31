<?php
/**
 * Shared helper for running svn / svnadmin / svnlook commands safely (no shell).
 */
class SvnCommandRunner
{
	public static function getBinary($name)
	{
		$cfg = \svnadmin\core\Engine::getInstance()->getConfig();
		$key = array(
			'svn' => 'SvnExecutable',
			'svnadmin' => 'SvnAdminExecutable',
			'svnlook' => 'SvnlookExecutable',
		);
		$cfgKey = isset($key[$name]) ? $key[$name] : 'SvnExecutable';
		$val = $cfg->getValue('Repositories:svnclient', $cfgKey);
		if ($val !== null && $val !== '') {
			return $val;
		}
		return '/usr/bin/' . $name;
	}

	/**
	 * Runs a binary with arguments using proc_open (bypasses shell escaping issues).
	 *
	 * @param string $binary Binary name or path (svn|svnadmin|svnlook)
	 * @param array $args Arguments
	 * @param array $options timeout (seconds), stdin (string)
	 * @return array{code: int, stdout: string, stderr: string, command: string}
	 */
	public static function run($binary, array $args = array(), array $options = array())
	{
		$binPath = self::getBinary($binary);
		$baseCmd = array($binPath);
		if ($binary === 'svn') {
			$baseCmd[] = '--non-interactive';
			$baseCmd[] = '--no-auth-cache';
		}
		$cmd = array_merge($baseCmd, $args);
		$env = array('PATH' => '/usr/local/bin:/usr/bin:/bin', 'HOME' => '/tmp', 'LC_ALL' => 'C.UTF-8');

		$desc = array(
			0 => array('pipe', 'r'),
			1 => array('pipe', 'w'),
			2 => array('pipe', 'w'),
		);
		$proc = proc_open($cmd, $desc, $pipes, null, $env);
		if (!is_resource($proc)) {
			return array('code' => -1, 'stdout' => '', 'stderr' => 'Unable to start process: ' . $binPath, 'command' => implode(' ', $cmd));
		}
		fclose($pipes[0]);

		$stdout = '';
		$stderr = '';
		$timeout = isset($options['timeout']) ? (int)$options['timeout'] : 120;
		$start = time();
		stream_set_blocking($pipes[1], false);
		stream_set_blocking($pipes[2], false);
		$done = false;
		while (!$done) {
			$outChunk = stream_get_contents($pipes[1]);
			$errChunk = stream_get_contents($pipes[2]);
			if ($outChunk !== false) $stdout .= $outChunk;
			if ($errChunk !== false) $stderr .= $errChunk;
			$status = proc_get_status($proc);
			if (!$status['running']) {
				$stdout .= stream_get_contents($pipes[1]);
				$stderr .= stream_get_contents($pipes[2]);
				$done = true;
				break;
			}
			if ((time() - $start) > $timeout) {
				proc_terminate($proc, 9);
				$stderr .= "\n[timeout after {$timeout}s]";
				$done = true;
				break;
			}
			usleep(50000);
		}
		fclose($pipes[1]);
		fclose($pipes[2]);
		$code = proc_close($proc);

		$prettyCmd = $binPath . ' ' . implode(' ', array_map('escapeshellarg', $args));
		return array('code' => (int)$code, 'stdout' => $stdout, 'stderr' => $stderr, 'command' => $prettyCmd);
	}

	/**
	 * Resolves local filesystem path of a repository by name under configured SVNParentPath.
	 */
	public static function getRepositoryPath($repoName, $parentIdentifier = null)
	{
		if ($repoName === null || !preg_match('/^[A-Za-z0-9._-]+$/', $repoName)) {
			throw new \InvalidArgumentException('Invalid repository name: ' . $repoName);
		}
		$cfg = \svnadmin\core\Engine::getInstance()->getConfig();
		$parent = $cfg->getValue('Repositories:svnclient', 'SVNParentPath');
		if ($parentIdentifier !== null && $parentIdentifier !== '') {
			$p = $cfg->getValue('Repositories:svnclient:' . $parentIdentifier, 'SVNParentPath');
			if ($p !== null) $parent = $p;
		}
		$path = rtrim($parent, '/') . '/' . $repoName;
		if (!is_dir($path) || !file_exists($path . '/format')) {
			throw new \RuntimeException('Repository not found: ' . $path);
		}
		return $path;
	}

	public static function runChecked($binary, array $args = array(), array $options = array())
	{
		$res = self::run($binary, $args, $options);
		if ($res['code'] !== 0) {
			throw new \RuntimeException(trim($res['stderr'] !== '' ? $res['stderr'] : $res['stdout']) . "\n(" . $res['command'] . ")");
		}
		return $res;
	}
}
