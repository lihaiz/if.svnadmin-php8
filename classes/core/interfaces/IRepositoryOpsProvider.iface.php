<?php
namespace svnadmin\core\interfaces;

interface IRepositoryOpsProvider extends IProvider
{
	/**
	 * Measures repository disk size, HEAD revision, file count and FSFS format info.
	 */
	public function measure($repoName);

	/**
	 * Runs svnadmin verify on the repository.
	 */
	public function testIntegrity($repoName);

	/**
	 * Runs svnadmin pack on the repository.
	 */
	public function optimize($repoName);

	/**
	 * Renames repository directory within SVNParentPath and optionally updates authz section names.
	 */
	public function rename($oldName, $newName, $updateAuthz = true);
}
