<?php
namespace svnadmin\core\interfaces;

interface IRepositoryHookProvider extends IProvider
{
	/**
	 * Lists supported hooks for a repository with status and content.
	 */
	public function listHooks($repoName);

	/**
	 * Gets a single hook state, content and .tmpl presence.
	 */
	public function getHook($repoName, $hookName);

	/**
	 * Saves hook script content and optionally enables/disables it atomically.
	 */
	public function saveHook($repoName, $hookName, $content, $enabled);

	/**
	 * Enables an existing hook (or creates default allow-script if none).
	 */
	public function setEnabled($repoName, $hookName, $enabled);

	/**
	 * Deletes active hook script (keeps .tmpl template intact).
	 */
	public function deleteHook($repoName, $hookName);
}
