<?php
namespace svnadmin\core\interfaces;

interface IRevisionProvider extends IProvider
{
	/**
	 * Gets revision history entries (revision, author, date, message, changed paths, revprops).
	 */
	public function listRevisions($repoName, $limit = 50, $startRev = null);

	/**
	 * Gets details of a single revision (including custom revprops).
	 */
	public function getRevision($repoName, $revision);

	/**
	 * Updates svn:log (or custom revprop via setRevprop). Uses pre-revprop-change hook unless bypassHooks.
	 */
	public function setLogMessage($repoName, $revision, $message, $bypassHooks = false);

	public function setRevprop($repoName, $revision, $propName, $value, $useHooks = true, $bypassHooks = false);

	public function getRevprop($repoName, $revision, $propName);
}
