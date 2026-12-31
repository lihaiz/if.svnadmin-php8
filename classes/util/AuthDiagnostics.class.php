<?php
/**
 * Read-only authentication & directory diagnostics for the settings UI (B).
 * Never returns raw bind passwords.
 */
class AuthDiagnostics
{
	public static function collect($runLive = true)
	{
		$engine = \svnadmin\core\Engine::getInstance();
		$cfg = $engine->getConfig();

		$get = function ($s, $k, $d = null) use ($cfg) { return $cfg->getValue($s, $k, $d); };
		$getBool = function ($s, $k, $d = false) use ($cfg) { return $cfg->getValueAsBoolean($s, $k, $d); };

		$authStatus = (string)$get('Engine:Providers', 'AuthenticationStatus', 'off');
		$userView = (string)$get('Engine:Providers', 'UserViewProviderType', 'off');
		$userEdit = (string)$get('Engine:Providers', 'UserEditProviderType', 'off');
		$groupView = (string)$get('Engine:Providers', 'GroupViewProviderType', 'off');
		$groupEdit = (string)$get('Engine:Providers', 'GroupEditProviderType', 'off');

		// Effective bind chain explanation
		$chain = array();
		$ldapHost = (string)$get('Ldap', 'HostAddress', '');
		$ldapBindDn = (string)$get('Ldap', 'BindDN', '');
		$ldapBaseDn = (string)$get('Users:ldap', 'BaseDN', '');
		$grpBaseDn = (string)$get('Groups:ldap', 'BaseDN', '');

		$bindTarget = 'none';
		$chain['effective_source'] = $userView;
		$chain['adldap_library_present'] = (bool)(defined('FOUND_LIBRARY_ADLDAP') && FOUND_LIBRARY_ADLDAP);
		$chain['adldap_file_exists'] = is_file('src/adLDAP.php');
		$chain['explainer'] = array();

		if ($userView === 'ad' || $groupView === 'ad') {
			$bindTarget = 'ad_via_ldap_section';
			$chain['explainer'][] = 'UserViewProviderType=' . $userView . ' uses AdUserViewProvider.class.php. It connects directly via PHP ldap_connect() to [Ldap] HostAddress (' . $ldapHost . ') and binds with [Ldap] BindDN (' . $ldapBindDn . ').';
			$chain['explainer'][] = 'The [Ad] section (BindUser/BindPassword/DomainController) and legacy adLDAP library are NOT used by AdUserViewProvider (' . ($chain['adldap_file_exists'] ? 'src/adLDAP.php exists' : 'src/adLDAP.php missing, so old AD-only branch/test would not run') . ').';
		}
		elseif ($userView === 'ldap' || $groupView === 'ldap') {
			$bindTarget = 'ldap_section';
			$chain['explainer'][] = 'Provider ldap uses LdapUserViewProvider.class.php, connecting to [Ldap] HostAddress (' . $ldapHost . ') and binding with [Ldap] BindDN (' . $ldapBindDn . ').';
		}
		elseif ($userView === 'passwd') {
			$bindTarget = 'passwd_file';
			$chain['explainer'][] = 'Provider passwd authenticates against htpasswd file: ' . $get('Users:passwd', 'SVNUserFile', '(not set)');
		}
		else {
			$chain['explainer'][] = 'User view provider is off or unrecognized.';
		}

		// Masked bind DN for display is fine (DN is not password), password always masked
		$chain['host_address'] = $ldapHost;
		$chain['protocol_version'] = $get('Ldap', 'ProtocolVersion', '3');
		$chain['bind_dn'] = $ldapBindDn;
		$chain['bind_password_masked'] = '********' . ((string)$get('Ldap', 'BindPassword', '') === '' ? '(empty)' : '(configured)');
		$chain['users_base_dn'] = $ldapBaseDn;
		$chain['users_search_filter'] = (string)$get('Users:ldap', 'SearchFilter', '');
		$chain['groups_base_dn'] = $grpBaseDn;
		$chain['groups_search_filter'] = (string)$get('Groups:ldap', 'SearchFilter', '');
		$chain['apache_auth_note'] = 'Apache mod_dav_svn (/svn Location) authenticates separately using /etc/httpd/conf.d/subversion.conf (AuthLDAPURL / AuthLDAPBindDN / AuthzSVNAccessFile), not PHP config.ini.';

		// Cache diagnostics
		$cacheFile = (string)$get('Ldap', 'CacheFile', './data/ldap.cache.json');
		$cacheEnabled = $getBool('Ldap', 'CacheEnabled', false);
		$cacheUsedByActiveProvider = ($userView === 'ldap' || $groupView === 'ldap') && $cacheEnabled;
		$cacheInfo = array(
			'enabled' => $cacheEnabled,
			'used_by_active_provider' => $cacheUsedByActiveProvider,
			'note' => ($userView === 'ad' || $groupView === 'ad')
				? 'Ldap.CacheEnabled is only applied by LdapUserViewProvider branch in include/config.inc.php; AdUserViewProvider does not read the LDAP cache file.'
				: '',
			'file' => $cacheFile,
			'exists' => is_file($cacheFile),
			'size' => is_file($cacheFile) ? filesize($cacheFile) : 0,
			'mtime' => is_file($cacheFile) ? date('Y-m-d H:i:s', filemtime($cacheFile)) : null,
			'mtime_age_sec' => is_file($cacheFile) ? (time() - filemtime($cacheFile)) : null,
			'readable' => is_readable($cacheFile),
			'writable' => is_writable(dirname($cacheFile) ?: '.'),
		);

		$result = array(
			'auth_status' => $authStatus,
			'providers' => array(
				'UserViewProviderType' => $userView,
				'UserEditProviderType' => $userEdit,
				'GroupViewProviderType' => $groupView,
				'GroupEditProviderType' => $groupEdit,
			),
			'chain' => $chain,
			'cache' => $cacheInfo,
			'live' => null,
		);

		if ($runLive) {
			$result['live'] = self::runLiveProbe($ldapHost, (int)$get('Ldap', 'ProtocolVersion', 3), $ldapBindDn, (string)$get('Ldap', 'BindPassword', ''), $ldapBaseDn, $chain['users_search_filter'], (string)$get('Users:ldap', 'Attributes', 'sAMAccountName'), $grpBaseDn, $chain['groups_search_filter'], (string)$get('Groups:ldap', 'Attributes', 'cn'));
		}
		return $result;
	}

	private static function runLiveProbe($host, $port, $bindDn, $bindPw, $userBase, $userFilter, $userAttr, $grpBase, $grpFilter, $grpAttr)
	{
		$out = array(
			'connect_ok' => false,
			'bind_ok' => false,
			'connect_error' => '',
			'bind_error' => '',
			'errno' => null,
			'user_search' => null,
			'group_search' => null,
		);
		if (!function_exists('ldap_connect')) {
			$out['connect_error'] = 'PHP ldap extension is not loaded.';
			return $out;
		}
		$c = new IF_AbstractLdapConnector();
		$connOk = $c->connect($host, 0, $port > 0 ? $port : 3);
		$out['connect_ok'] = (bool)$connOk;
		$out['connect_error'] = $connOk ? '' : $c->error();
		if (!$connOk) return $out;

		$bindOk = $c->bind($bindDn, $bindPw);
		$out['bind_ok'] = (bool)$bindOk;
		$out['bind_error'] = $bindOk ? '' : ($c->error() . ' (errno=' . $c->errno() . ')');
		$out['errno'] = $c->errno();

		if (!$bindOk) {
			return $out;
		}

		// Run user search directly via ldap_search to count real results and show samples
		$out['user_search'] = self::searchSummary($c->connection, $userBase, $userFilter ?: '(objectClass=person)', $userAttr ?: 'sAMAccountName', 8);
		$out['group_search'] = self::searchSummary($c->connection, $grpBase ?: $userBase, $grpFilter ?: '(objectClass=group)', $grpAttr ?: 'cn', 8);
		return $out;
	}

	private static function searchSummary($conn, $base, $filter, $attr, $sampleLimit)
	{
		$attrList = array_values(array_unique(array_filter(array($attr, 'cn', 'sAMAccountName', 'userPrincipalName'))));
		$sr = @ldap_search($conn, $base, $filter, $attrList, 0, 500);
		if (!$sr) {
			return array('ok' => false, 'error' => ldap_error($conn), 'count' => 0, 'samples' => array());
		}
		$entries = ldap_get_entries($conn, $sr);
		$count = isset($entries['count']) ? (int)$entries['count'] : 0;
		$samples = array();
		for ($i = 0; $i < min($sampleLimit, $count); $i++) {
			$e = $entries[$i];
			$label = $e['dn'];
			$lowAttr = strtolower($attr);
			if (isset($e[$lowAttr][0])) $label = $e[$lowAttr][0];
			elseif (isset($e['cn'][0])) $label = $e['cn'][0];
			elseif (isset($e['samaccountname'][0])) $label = $e['samaccountname'][0];
			$samples[] = $label;
		}
		return array('ok' => true, 'error' => '', 'count' => $count, 'samples' => $samples, 'base' => $base, 'filter' => $filter);
	}
}
