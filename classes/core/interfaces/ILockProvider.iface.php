<?php
namespace svnadmin\core\interfaces;

interface ILockProvider extends IProvider
{
	/**
	 * Lists active locks in repository (path, owner, token, created, comment).
	 */
	public function listLocks($repoName, $pathInRepo = '/');

	/**
	 * Force-removes locks for given repository paths.
	 */
	public function removeLocks($repoName, array $pathsInRepo);
}
