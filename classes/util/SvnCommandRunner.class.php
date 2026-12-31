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
		if (!empty($options['stdout_file'])) {
			$options['stdout_fp'] = fopen($options['stdout_file'], 'wb');
			if (!$options['stdout_fp']) {
				fclose($pipes[0]); fclose($pipes[1]); fclose($pipes[2]);
				proc_close($proc);
				return array('code' => -1, 'stdout' => '', 'stderr' => 'Cannot write stdout file: ' . $options['stdout_file'], 'command' => $binPath);
			}
		}
		stream_set_blocking($pipes[1], false);
		stream_set_blocking($pipes[2], false);
		$running = true;
		$exitCode = -1;
		$start = microtime(true);
		while ($running) {
			$read = array($pipes[1], $pipes[2]);
			$write = null;
			$except = null;
			@stream_select($read, $write, $except, 0, 50000);
			foreach ($read as $rpipe) {
				if ($rpipe === $pipes[1] && !empty($options['stdout_file'])) {
					$data = stream_get_contents($rpipe);
					if ($data !== false) $this_stdout_written = ($this_stdout_written ?? 0) + fwrite($options['stdout_fp'], $data);
				}
				else {
					$data = stream_get_contents($rpipe);
					if ($data !== false) {
						if ($rpipe === $pipes[1]) $stdout .= $data;
						else $stderr .= $data;
					}
				}
			}
			$status = proc_get_status($proc);
			if (!$status['running']) {
				$rest = stream_get_contents($pipes[1]);
				if ($rest !== false) {
					if (!empty($options['stdout_fp'])) fwrite($options['stdout_fp'], $rest);
					else $stdout .= $rest;
				}
				$stderr .= stream_get_contents($pipes[2]);
				$exitCode = $status['exitcode'];
				$running = false;
				break;
			}
			if ((microtime(true) - $start) > $timeout) {
				proc_terminate($proc, 9);
				$stderr .= "\n[timeout after {$timeout}s]";
				$exitCode = -9;
				break;
			}
		}
		fclose($pipes[1]);
		fclose($pipes[2]);
		if (!empty($options['stdout_fp'])) fclose($options['stdout_fp']);
		proc_close($proc);
		$code = $exitCode;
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
