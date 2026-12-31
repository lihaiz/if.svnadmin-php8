<?php
/**
 * Common helpers for the VisualSVN-ported repository management pages.
 */
class AdminUiHelper
{
	public static function h($value)
	{
		return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}

	/**
	 * Returns list of repositories: array of ['name'=>..., 'pi'=>..., 'path'=>...]
	 */
	public static function getRepoOptions()
	{
		$engine = \svnadmin\core\Engine::getInstance();
		$ret = array();
		if ($engine->isRepositoryViewActive()) {
			try {
				$view = $engine->getRepositoryViewProvider();
				foreach ($view->getRepositoryParents() as $rp) {
					foreach ($view->getRepositoriesOfParent($rp) as $r) {
						$ret[] = array(
							'name' => $r->getName(),
							'pi' => $r->getParentIdentifier(),
							'encoded_pi' => $r->getEncodedParentIdentifier(),
						);
					}
				}
			} catch (\Throwable $e) {
				$engine->addException($e);
			}
		}
		if (empty($ret)) {
			$parent = $engine->getConfig()->getValue('Repositories:svnclient', 'SVNParentPath');
			foreach (glob(rtrim($parent, '/') . '/*', GLOB_ONLYDIR) ?: array() as $dir) {
				if (file_exists($dir . '/format')) {
					$ret[] = array('name' => basename($dir), 'pi' => null, 'encoded_pi' => '');
				}
			}
		}
		return $ret;
	}

	/**
	 * Guards admin-level operations (hooks, unlock, revprop write, backup, rename/pack).
	 */
	public static function requireAdmin()
	{
		$engine = \svnadmin\core\Engine::getInstance();
		$engine->checkUserAuthentication(true, ACL_MOD_SETTINGS, ACL_ACTION_CHANGE);
	}

	public static function canAdmin()
	{
		return HasAccess(ACL_MOD_SETTINGS, ACL_ACTION_CHANGE);
	}

	public static function formatBytes($bytes)
	{
		$bytes = (float)$bytes;
		$units = array('B', 'KB', 'MB', 'GB', 'TB');
		$i = 0;
		while ($bytes >= 1024 && $i < count($units) - 1) {
			$bytes /= 1024;
			$i++;
		}
		return ($i === 0 ? (string)(int)$bytes : number_format($bytes, 2)) . ' ' . $units[$i];
	}
}
