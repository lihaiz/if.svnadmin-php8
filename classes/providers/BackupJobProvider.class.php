<?php
namespace svnadmin\providers;

class BackupJobProvider implements \svnadmin\core\interfaces\IBackupJobProvider
{
	private static $m_instance = null;

	private $jobsFile;
	private $backupDir;

	public static function getInstance()
	{
		if (self::$m_instance === null) self::$m_instance = new self();
		return self::$m_instance;
	}

	public function __construct()
	{
		$base = dirname(__DIR__, 2);
		$this->jobsFile = $base . '/data/backup-jobs.json';
		$this->backupDir = $base . '/data/backup';
	}

	public function init()
	{
		if (!is_dir($this->backupDir)) {
			@mkdir($this->backupDir, 0750, true);
		}
		return true;
	}

	public function getBackupDir()
	{
		$this->init();
		return $this->backupDir;
	}

	private function loadAll()
	{
		if (!is_file($this->jobsFile)) return array();
		$raw = file_get_contents($this->jobsFile);
		$data = json_decode($raw, true);
		return is_array($data) ? $data : array();
	}

	private function saveAll(array $jobs)
	{
		$this->init();
		$tmp = tempnam(dirname($this->jobsFile), '.bkj_');
		file_put_contents($tmp, json_encode($jobs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
		@chown($tmp, function_exists('posix_getpwnam') && posix_getpwnam('apache') ? posix_getpwnam('apache')['uid'] : 48);
		chmod($tmp, 0640);
		if (!rename($tmp, $this->jobsFile)) {
			@unlink($tmp);
			throw new \RuntimeException('Could not save backup jobs file');
		}
	}

	public function listJobs()
	{
		return array_values($this->loadAll());
	}

	public function getJob($jobId)
	{
		$jobs = $this->loadAll();
		return isset($jobs[$jobId]) ? $jobs[$jobId] : null;
	}

	public function saveJob(array $jobData)
	{
		$name = trim($jobData['name'] ?? '');
		$repo = trim($jobData['repository'] ?? '');
		$type = $jobData['type'] ?? 'dump';
		if ($name === '') throw new \InvalidArgumentException('Backup job name is required');
		if (!preg_match('/^[A-Za-z0-9._-]+$/', $repo)) throw new \InvalidArgumentException('Invalid repository name');
		if (!in_array($type, array('dump', 'hotcopy'), true)) throw new \InvalidArgumentException('Type must be dump or hotcopy');
		\SvnCommandRunner::getRepositoryPath($repo);

		$interval = max(0, (int)($jobData['interval_minutes'] ?? 0));
		$retention = max(1, min(100, (int)($jobData['retention_count'] ?? 5)));
		$id = isset($jobData['id']) && $jobData['id'] !== '' ? $jobData['id'] : null;
		$jobs = $this->loadAll();
		if ($id === null) {
			$id = substr(md5(uniqid((string)mt_rand(), true)), 0, 10);
			$history = array();
			$created = date('Y-m-d H:i:s');
		}
		else {
			if (!isset($jobs[$id])) throw new \RuntimeException('Backup job not found');
			$history = $jobs[$id]['history'] ?? array();
			$created = $jobs[$id]['created'] ?? date('Y-m-d H:i:s');
		}
		$enabled = !empty($jobData['enabled']);
		$nextRun = ($enabled && $interval > 0) ? time() + $interval * 60 : null;

		$job = array(
			'id' => $id,
			'name' => $name,
			'repository' => $repo,
			'type' => $type,
			'interval_minutes' => $interval,
			'retention_count' => $retention,
			'enabled' => $enabled,
			'created' => $created,
			'last_run' => $jobs[$id]['last_run'] ?? null,
			'last_status' => $jobs[$id]['last_status'] ?? null,
			'next_run' => $nextRun !== null ? date('Y-m-d H:i:s', $nextRun) : null,
			'next_run_ts' => $nextRun,
			'history' => $history,
		);
		$jobs[$id] = $job;
		$this->saveAll($jobs);
		return $job;
	}

	public function deleteJob($jobId)
	{
		$jobs = $this->loadAll();
		if (isset($jobs[$jobId])) {
			unset($jobs[$jobId]);
			$this->saveAll($jobs);
		}
		return true;
	}

	public function enableJob($jobId, $enabled)
	{
		$job = $this->getJob($jobId);
		if ($job === null) throw new \RuntimeException('Backup job not found');
		$job['enabled'] = (bool)$enabled;
		$interval = (int)$job['interval_minutes'];
		$job['next_run_ts'] = ($enabled && $interval > 0) ? time() + $interval * 60 : null;
		$job['next_run'] = $job['next_run_ts'] !== null ? date('Y-m-d H:i:s', $job['next_run_ts']) : null;
		$jobs = $this->loadAll();
		$jobs[$jobId] = $job;
		$this->saveAll($jobs);
		return $job;
	}

	public function invokeJob($jobId)
	{
		$jobs = $this->loadAll();
		if (!isset($jobs[$jobId])) throw new \RuntimeException('Backup job not found');
		$job = $jobs[$jobId];
		$repo = $job['repository'];
		$repoPath = \SvnCommandRunner::getRepositoryPath($repo);
		$jobDir = $this->getBackupDir() . '/' . $repo;
		if (!is_dir($jobDir)) @mkdir($jobDir, 0750, true);

		$ts = date('Ymd_His');
		$entry = array('time' => date('Y-m-d H:i:s'), 'status' => 'failed', 'artifact' => '', 'size' => 0, 'message' => '');

		try {
			if ($job['type'] === 'hotcopy') {
				$dest = $jobDir . '/' . $repo . '_hotcopy_' . $ts;
				$res = \SvnCommandRunner::run('svnadmin', array('hotcopy', $repoPath, $dest), array('timeout' => 600));
				if ($res['code'] !== 0 || !is_dir($dest)) {
					throw new \RuntimeException(trim($res['stderr'] ?: $res['stdout']));
				}
				$entry['artifact'] = $dest;
				$entry['size'] = self::dirSize($dest);
				$entry['status'] = 'success';
				$entry['message'] = trim($res['stdout'] . ' ' . $res['stderr']) ?: 'Hotcopy completed';
			}
			else {
				$dest = $jobDir . '/' . $repo . '_dump_' . $ts . '.svndump';
				$res = \SvnCommandRunner::run('svnadmin', array('dump', '-q', $repoPath), array('timeout' => 600, 'stdout_file' => $dest));
				// Verify file non-empty and has SVN dump header
				$head = file_get_contents($dest, false, null, 0, 32);
				if ($res['code'] !== 0 || strpos($head, 'SVN-fs-dump-format-version:') === false) {
					throw new \RuntimeException(trim($res['stderr'] ?: 'Dump failed (invalid dump output)'));
				}
				$entry['artifact'] = $dest;
				$entry['size'] = filesize($dest);
				$entry['status'] = 'success';
				$entry['message'] = 'Dump completed';
			}

			// Apply retention policy (remove oldest beyond retention_count)
			$prefix = $repo . ($job['type'] === 'hotcopy' ? '_hotcopy_' : '_dump_');
			$existing = glob($jobDir . '/' . $prefix . '*') ?: array();
			usort($existing, function ($a, $b) { return strcmp($b, $a); }); // newest name first (timestamped)
			$keep = (int)$job['retention_count'];
			$deleted = 0;
			for ($i = $keep; $i < count($existing); $i++) {
				// Never delete just-created artifact
				if ($existing[$i] === $entry['artifact']) continue;
				self::removeRecursive($existing[$i]);
				$deleted++;
			}
			if ($deleted > 0) $entry['message'] .= " (retention: removed $deleted old backup(s))";
		}
		catch (\Throwable $e) {
			$entry['status'] = 'failed';
			$entry['message'] = $e->getMessage();
		}

		$jobs = $this->loadAll();
		$jobs[$jobId]['last_run'] = $entry['time'];
		$jobs[$jobId]['last_status'] = $entry['status'];
		if (!empty($jobs[$jobId]['enabled']) && (int)$jobs[$jobId]['interval_minutes'] > 0) {
			$jobs[$jobId]['next_run_ts'] = time() + (int)$jobs[$jobId]['interval_minutes'] * 60;
			$jobs[$jobId]['next_run'] = date('Y-m-d H:i:s', $jobs[$jobId]['next_run_ts']);
		}
		array_unshift($jobs[$jobId]['history'], $entry);
		$jobs[$jobId]['history'] = array_slice($jobs[$jobId]['history'], 0, 20);
		$this->saveAll($jobs);

		return array('entry' => $entry, 'job' => $jobs[$jobId]);
	}

	public function runDueJobs()
	{
		$ran = array();
		foreach ($this->listJobs() as $job) {
			if (!empty($job['enabled']) && !empty($job['next_run_ts']) && $job['next_run_ts'] <= time()) {
				$ran[] = array('job_id' => $job['id'], 'name' => $job['name']) + $this->invokeJob($job['id']);
			}
		}
		return $ran;
	}

	public function testBackup($artifactPath, $type)
	{
		if (!file_exists($artifactPath)) throw new \RuntimeException('Backup artifact not found: ' . $artifactPath);
		if ($type === 'hotcopy') {
			if (!is_dir($artifactPath)) throw new \InvalidArgumentException('Hotcopy backup must be a directory');
			$res = \SvnCommandRunner::run('svnadmin', array('verify', $artifactPath), array('timeout' => 600));
			$look = \SvnCommandRunner::run('svnlook', array('youngest', $artifactPath));
			return array(
				'ok' => ($res['code'] === 0),
				'method' => 'svnadmin verify + svnlook youngest',
				'youngest' => trim($look['stdout']),
				'output' => trim($res['stdout'] . "\n" . $res['stderr']),
			);
		}
		// Dump verification: load into temporary repository using svnadmin load, then check svnlook youngest
		$tmpRepo = sys_get_temp_dir() . '/ifsvn_verify_' . bin2hex(random_bytes(4));
		try {
			$create = \SvnCommandRunner::run('svnadmin', array('create', $tmpRepo));
			if ($create['code'] !== 0) throw new \RuntimeException($create['stderr']);
			$load = self::loadDumpIntoRepo($artifactPath, $tmpRepo);
			$look = \SvnCommandRunner::run('svnlook', array('youngest', $tmpRepo));
			return array(
				'ok' => ($load['code'] === 0),
				'method' => 'svnadmin load into temp repo + svnlook youngest',
				'youngest' => trim($look['stdout']),
				'output' => trim($load['stderr'] ?: $load['stdout']),
			);
		}
		finally {
			self::removeRecursive($tmpRepo);
		}
	}

	public function restoreBackup($artifactPath, $type, $newRepoName)
	{
		if (!preg_match('/^[A-Za-z0-9._-]+$/', $newRepoName)) throw new \InvalidArgumentException('Invalid target repository name');
		$cfg = \svnadmin\core\Engine::getInstance()->getConfig();
		$parent = $cfg->getValue('Repositories:svnclient', 'SVNParentPath');
		$dest = rtrim($parent, '/') . '/' . $newRepoName;
		if (file_exists($dest)) throw new \RuntimeException('Target repository already exists: ' . $dest);

		if ($type === 'hotcopy') {
			$res = \SvnCommandRunner::run('svnadmin', array('hotcopy', $artifactPath, $dest), array('timeout' => 600));
			if ($res['code'] !== 0) throw new \RuntimeException($res['stderr']);
		}
		else {
			$create = \SvnCommandRunner::run('svnadmin', array('create', $dest));
			if ($create['code'] !== 0) throw new \RuntimeException($create['stderr']);
			$load = self::loadDumpIntoRepo($artifactPath, $dest);
			if ($load['code'] !== 0) throw new \RuntimeException($load['stderr']);
		}
		$look = \SvnCommandRunner::run('svnlook', array('youngest', $dest));
		return array('repository' => $newRepoName, 'path' => $dest, 'youngest' => trim($look['stdout']));
	}

	private static function loadDumpIntoRepo($dumpFile, $targetRepoPath)
	{
		$bin = \SvnCommandRunner::getBinary('svnadmin');
		$cmd = array($bin, 'load', '-q', $targetRepoPath);
		$desc = array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w'));
		$proc = proc_open($cmd, $desc, $pipes, null, array('PATH' => '/usr/bin:/bin', 'HOME' => '/tmp'));
		if (!is_resource($proc)) return array('code' => -1, 'stdout' => '', 'stderr' => 'proc_open failed');
		$inFp = fopen($dumpFile, 'rb');
		while (!feof($inFp)) {
			$chunk = fread($inFp, 65536);
			if ($chunk === false || $chunk === '') break;
			$len = strlen($chunk);
			$written = 0;
			while ($written < $len) {
				$n = fwrite($pipes[0], substr($chunk, $written));
				if ($n === false || $n === 0) break 2;
				$written += $n;
			}
		}
		fclose($inFp);
		fclose($pipes[0]);
		$out = stream_get_contents($pipes[1]);
		$err = stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		$code = proc_close($proc);
		return array('code' => $code, 'stdout' => $out, 'stderr' => $err);
	}

	public static function dirSize($dir)
	{
		$size = 0;
		if (!is_dir($dir)) return 0;
		$it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
		foreach ($it as $file) {
			if ($file->isFile()) $size += $file->getSize();
		}
		return $size;
	}

	public static function removeRecursive($path)
	{
		if (is_link($path) || is_file($path)) {
			@unlink($path);
			return;
		}
		if (!is_dir($path)) return;
		$entries = scandir($path);
		foreach ($entries as $e) {
			if ($e === '.' || $e === '..') continue;
			self::removeRecursive($path . '/' . $e);
		}
		@rmdir($path);
	}
}
