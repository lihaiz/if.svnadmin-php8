<?php
namespace svnadmin\providers;

class RepositoryOpsProvider implements \svnadmin\core\interfaces\IRepositoryOpsProvider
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

	public function measure($repoName)
	{
		$path = \SvnCommandRunner::getRepositoryPath($repoName);
		$size = \svnadmin\providers\BackupJobProvider::dirSize($path);
		$youngest = \SvnCommandRunner::run('svnlook', array('youngest', $path));
		$format = is_file($path . '/db/format') ? trim((string)file_get_contents($path . '/db/format')) : '';
		$topFormat = is_file($path . '/format') ? trim((string)file_get_contents($path . '/format')) : '';
		$packed = is_dir($path . '/db/revprops/pack') ? 'packed' : 'unpacked';
		return array(
			'name' => $repoName,
			'path' => $path,
			'size_bytes' => $size,
			'size_human' => \AdminUiHelper::formatBytes($size),
			'youngest' => trim($youngest['stdout']) !== '' ? (int)trim($youngest['stdout']) : 0,
			'fsfs_format' => $format,
			'repo_format' => $topFormat,
			'storage' => $packed,
		);
	}

	public function testIntegrity($repoName)
	{
		$path = \SvnCommandRunner::getRepositoryPath($repoName);
		$res = \SvnCommandRunner::run('svnadmin', array('verify', $path), array('timeout' => 900));
		return array(
			'ok' => ($res['code'] === 0),
			'code' => $res['code'],
			'command' => $res['command'],
			'output' => trim($res['stdout'] . "\n" . $res['stderr']),
		);
	}

	public function optimize($repoName)
	{
		$path = \SvnCommandRunner::getRepositoryPath($repoName);
		$res = \SvnCommandRunner::run('svnadmin', array('pack', $path), array('timeout' => 900));
		return array(
			'ok' => ($res['code'] === 0),
			'code' => $res['code'],
			'command' => $res['command'],
			'output' => trim($res['stdout'] . "\n" . $res['stderr']),
		);
	}

	public function rename($oldName, $newName, $updateAuthz = true)
	{
		if (!preg_match('/^[A-Za-z0-9._-]+$/', $oldName) || !preg_match('/^[A-Za-z0-9._-]+$/', $newName)) {
			throw new \InvalidArgumentException('Repository names may only contain letters, digits, dot, underscore and hyphen');
		}
		if ($oldName === $newName) throw new \InvalidArgumentException('New name must differ from old name');

		$cfg = \svnadmin\core\Engine::getInstance()->getConfig();
		$parent = $cfg->getValue('Repositories:svnclient', 'SVNParentPath');
		$oldPath = rtrim($parent, '/') . '/' . $oldName;
		$newPath = rtrim($parent, '/') . '/' . $newName;

		if (!is_dir($oldPath)) throw new \RuntimeException('Source repository not found: ' . $oldPath);
		if (file_exists($newPath)) throw new \RuntimeException('Target repository name already exists: ' . $newPath);

		// Back up authz file before modifying section headers
		$authzFile = $cfg->getValue('Subversion', 'SVNAuthFile');
		$authzUpdated = 0;
		$authzBackup = null;
		if ($updateAuthz && $authzFile && is_file($authzFile) && is_writable($authzFile)) {
			$authzBackup = $authzFile . '.bak_' . date('Ymd_His');
			copy($authzFile, $authzBackup);
			$lines = file($authzFile, FILE_IGNORE_NEW_LINES);
			$pattern = '/^\s*\[' . preg_quote($oldName, '/') . ':(.+)\]\s*$/i';
			foreach ($lines as $i => $line) {
				if (preg_match($pattern, $line, $m)) {
					$lines[$i] = '[' . $newName . ':' . trim($m[1]) . ']';
					$authzUpdated++;
				}
			}
			// Move directory first, then write authz (or rollback if write fails)
			if (!@rename($oldPath, $newPath)) {
				throw new \RuntimeException('Failed to rename repository directory (permission or busy error)');
			}
			$tmp = $authzFile . '.tmp_' . uniqid();
			file_put_contents($tmp, implode("\n", $lines) . "\n", LOCK_EX);
			$chownOk = true;
			$st = stat($authzFile);
			if ($st && $st['uid'] !== fileowner($tmp)) {
				$chownOk = @chown($tmp, $st['uid']) && @chgrp($tmp, $st['gid']);
			}
			if (!rename($tmp, $authzFile)) {
				@unlink($tmp);
				// rollback directory
				rename($newPath, $oldPath);
				throw new \RuntimeException('Failed to update authz file; repository directory rename rolled back');
			}
		}
		else {
			if (!@rename($oldPath, $newPath)) {
				throw new \RuntimeException('Failed to rename repository directory');
			}
		}

		return array(
			'old_name' => $oldName,
			'new_name' => $newName,
			'old_path' => $oldPath,
			'new_path' => $newPath,
			'authz_updated' => $authzUpdated,
			'authz_backup' => $authzBackup,
		);
	}
}
