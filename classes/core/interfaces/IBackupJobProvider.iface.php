<?php
namespace svnadmin\core\interfaces;

interface IBackupJobProvider extends IProvider
{
	/**
	 * Lists all configured backup jobs (config stored in JSON, no DB).
	 */
	public function listJobs();

	public function getJob($jobId);

	public function saveJob(array $jobData);

	public function deleteJob($jobId);

	public function enableJob($jobId, $enabled);

	/**
	 * Executes a backup job now (hotcopy or dump), applies retention and records history.
	 */
	public function invokeJob($jobId);

	/**
	 * Checks and runs enabled jobs whose schedule is due (called by cron/cli or web scheduler tick).
	 */
	public function runDueJobs();

	/**
	 * Verifies a backup artifact (svnadmin verify for hotcopy, load-into-temp + svnlook for dump).
	 */
	public function testBackup($artifactPath, $type);

	/**
	 * Restores a backup into a NEW repository directory under SVNParentPath.
	 */
	public function restoreBackup($artifactPath, $type, $newRepoName);
}
