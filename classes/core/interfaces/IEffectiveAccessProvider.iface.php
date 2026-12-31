<?php
namespace svnadmin\core\interfaces;

interface IEffectiveAccessProvider extends IProvider
{
	/**
	 * Evaluates effective read/write access of a user on a repository path.
	 *
	 * @param string $repoName Repository name
	 * @param string $path Repository internal path (e.g. /trunk/src)
	 * @param string $user Username
	 * @param array $externalGroups Optional group names from an external directory (AD/LDAP)
	 * @return array Evaluation result with access, canRead, canWrite and rule chain
	 */
	public function evaluate($repoName, $path, $user, array $externalGroups = array());

	/**
	 * Lists principals (users and groups) found in the authz file.
	 * @return array{users: array, groups: array}
	 */
	public function listPrincipals();
}
