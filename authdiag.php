<?php
include("include/config.inc.php");

$engine = \svnadmin\core\Engine::getInstance();
$engine->checkUserAuthentication(true, ACL_MOD_SETTINGS, ACL_ACTION_CHANGE);
$appTR->loadModule("authdiag");

$diag = AuthDiagnostics::collect(true);
SetValue('Diag', $diag);

// Formatted Apache config summary (never show AuthLDAPBindPassword raw)
$apacheConfPath = '/etc/httpd/conf.d/subversion.conf';
$apacheSummary = array('exists' => is_file($apacheConfPath), 'lines' => array());
if ($apacheSummary['exists']) {
	foreach (file($apacheConfPath, FILE_IGNORE_NEW_LINES) as $line) {
		if (stripos($line, 'Password') !== false) {
			$line = preg_replace('/(AuthLDAPBindPassword\s+)"?[^"]*"?.*/i', '$1"********"', $line);
		}
		$trim = trim($line);
		if ($trim !== '' && $trim[0] !== '#') $apacheSummary['lines'][] = $trim;
	}
}
SetValue('ApacheSummary', $apacheSummary);

ProcessTemplate('settings/authdiag.html.php');
?>
