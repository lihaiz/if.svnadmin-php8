<?php
namespace svnadmin\providers;

class RepositoryHookProvider implements \svnadmin\core\interfaces\IRepositoryHookProvider
{
	public const SUPPORTED_HOOKS = array(
		'pre-commit',
		'post-commit',
		'pre-revprop-change',
		'post-revprop-change',
		'start-commit',
		'pre-lock',
		'post-lock',
		'pre-unlock',
		'post-unlock',
	);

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

	private function validateHookName($hookName)
	{
		if (!in_array($hookName, self::SUPPORTED_HOOKS, true)) {
			throw new \InvalidArgumentException('Unsupported hook name: ' . $hookName);
		}
	}

	private function hooksDir($repoName)
	{
		$repoPath = \SvnCommandRunner::getRepositoryPath($repoName);
		$dir = $repoPath . '/hooks';
		if (!is_dir($dir) || !is_writable($dir)) {
			throw new \RuntimeException("Hooks directory not writable: $dir");
		}
		return $dir;
	}

	public function listHooks($repoName)
	{
		$ret = array();
		foreach (self::SUPPORTED_HOOKS as $h) {
			$ret[] = $this->getHook($repoName, $h);
		}
		return $ret;
	}

	public function getHook($repoName, $hookName)
	{
		$this->validateHookName($hookName);
		$dir = $this->hooksDir($repoName);
		$file = $dir . '/' . $hookName;
		$disabledFile = $dir . '/' . $hookName . '.disabled';
		$tmplFile = $dir . '/' . $hookName . '.tmpl';

		$active = false;
		$content = '';
		$size = 0;
		$modified = null;
		$source = 'none';
		if (is_file($file)) {
			$active = is_executable($file);
			$content = (string)file_get_contents($file);
			$size = filesize($file);
			$modified = date('Y-m-d H:i:s', filemtime($file));
			$source = $active ? 'active' : 'script_not_executable';
		}
		elseif (is_file($disabledFile)) {
			$content = (string)file_get_contents($disabledFile);
			$size = filesize($disabledFile);
			$modified = date('Y-m-d H:i:s', filemtime($disabledFile));
			$source = 'disabled_file';
		}
		elseif (is_file($tmplFile)) {
			$content = (string)file_get_contents($tmplFile);
			$source = 'template';
		}

		return array(
			'name' => $hookName,
			'active' => $active,
			'enabled' => $active,
			'exists' => is_file($file),
			'has_disabled' => is_file($disabledFile),
			'has_tmpl' => is_file($tmplFile),
			'source' => $source,
			'content' => $content,
			'template_content' => is_file($tmplFile) ? (string)file_get_contents($tmplFile) : "#!/bin/sh\nexit 0\n",
			'size' => $size,
			'modified' => $modified,
		);
	}

	private function writeFileAtomic($path, $content, $mode)
	{
		$dir = dirname($path);
		$tmp = tempnam($dir, '.hktmp_');
		if ($tmp === false || file_put_contents($tmp, $content, LOCK_EX) === false) {
			throw new \RuntimeException('Failed to write temporary hook file in ' . $dir);
		}
		chmod($tmp, $mode);
		@chown($tmp, function_exists('posix_getpwnam') && posix_getpwnam('apache') ? posix_getpwnam('apache')['uid'] : 48);
		if (!rename($tmp, $path)) {
			@unlink($tmp);
			throw new \RuntimeException('Failed to rename temporary hook to ' . $path);
		}
		chmod($path, $mode);
	}

	public function saveHook($repoName, $hookName, $content, $enabled)
	{
		$this->validateHookName($hookName);
		$dir = $this->hooksDir($repoName);
		$file = $dir . '/' . $hookName;
		$disabledFile = $dir . '/' . $hookName . '.disabled';

		if ($content === null) $content = '';
		if (strpos($content, "\n") !== false && substr($content, 0, 2) !== '#!') {
			$content = "#!/bin/sh\n" . $content;
		}
		// Normalize CRLF to LF for unix hooks
		$content = str_replace("\r\n", "\n", $content);

		// Clean disabled copy if present
		if (is_file($disabledFile)) {
			@unlink($disabledFile);
		}

		if ($enabled) {
			$this->writeFileAtomic($file, $content, 0755);
		}
		else {
			// Store as <name>.disabled (non-executable and ignored by Subversion).
			if (is_file($file)) @unlink($file);
			$this->writeFileAtomic($disabledFile, $content, 0644);
		}
		return $this->getHook($repoName, $hookName);
	}

	public function setEnabled($repoName, $hookName, $enabled)
	{
		$this->validateHookName($hookName);
		$dir = $this->hooksDir($repoName);
		$existing = $this->getHook($repoName, $hookName);
		$content = $existing['exists'] || $existing['has_disabled'] ? $existing['content'] : $existing['template_content'];
		return $this->saveHook($repoName, $hookName, $content, $enabled);
	}

	public function deleteHook($repoName, $hookName)
	{
		$this->validateHookName($hookName);
		$dir = $this->hooksDir($repoName);
		foreach (array($dir . '/' . $hookName, $dir . '/' . $hookName . '.disabled') as $f) {
			if (is_file($f) && !@unlink($f)) {
				throw new \RuntimeException('Could not delete hook file: ' . $f);
			}
		}
		return true;
	}
}
