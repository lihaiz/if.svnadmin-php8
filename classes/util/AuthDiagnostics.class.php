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
			$chain['explainer'][] = 'The [Ad] section (DomainName/DomainController/BindUser/BindPassword) drives the adLDAP library connection test and adLDAP probe below. Group/provider queries in AdUserViewProvider use [Groups:ldap] BaseDN + SearchFilter; [Groups:ad] Filter and StrictMode are stored for AD group filter configuration compatibility.';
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
		$result['adldap'] = self::runAdLdapProbe($cfg);
		return $result;
	}

	/**
	 * Live adLDAP library probe using the saved [Ad] settings (password never returned).
	 */
	public static function runAdLdapProbe($cfg, $runQueries = true)
	{
		$out = array(
			'library_loaded' => (bool)(defined('FOUND_LIBRARY_ADLDAP') && FOUND_LIBRARY_ADLDAP),
			'adldap_file_exists' => is_file('src/adLDAP.php'),
			'domain_name' => (string)$cfg->getValue('Ad', 'DomainName', ''),
			'domain_controller' => (string)$cfg->getValue('Ad', 'DomainController', ''),
			'bind_user' => (string)$cfg->getValue('Ad', 'BindUser', ''),
			'group_filter' => (string)$cfg->getValue('Groups:ad', 'Filter', ''),
			'strict_mode' => (bool)$cfg->getValueAsBoolean('Groups:ad', 'StrictMode', false),
			'construct_ok' => false,
			'base_dn' => null,
			'error' => '',
			'user_count' => null,
			'user_samples' => array(),
			'group_count' => null,
			'group_samples' => array(),
			'group_base' => (string)$cfg->getValue('Groups:ldap', 'BaseDN', ''),
			'group_ldap_filter' => (string)$cfg->getValue('Groups:ldap', 'SearchFilter', '(objectClass=group)'),
		);
		if (!$out['library_loaded'] || !class_exists('adLDAP')) {
			$out['error'] = 'adLDAP library not loaded (FOUND_LIBRARY_ADLDAP is false).';
			return $out;
		}
		$domain = trim($out['domain_name']);
		$dcs = array_values(array_filter(array_map('trim', explode(',', $out['domain_controller']))));
		if (!$dcs) $dcs = array($domain);
		try {
			$ad = new \adLDAP(array(
				'domain_controllers' => $dcs,
				'admin_username' => $out['bind_user'],
				'admin_password' => (string)$cfg->getValue('Ad', 'BindPassword', ''),
				'account_suffix' => $domain !== '' ? '@' . $domain : '',
				'base_dn' => null,
			));
			$out['construct_ok'] = (bool)$ad->getLdapBind();
			$out['base_dn'] = $ad->getBaseDn();
			if ($runQueries && $out['construct_ok']) {
				$conn = $ad->getLdapConnection();
				$userFilter = (string)$cfg->getValue('Users:ldap', 'SearchFilter', '(&(objectCategory=person)(objectClass=user))');
				$userBase = (string)$cfg->getValue('Users:ldap', 'BaseDN', $out['base_dn']);
				$srU = @ldap_search($conn, $userBase, $userFilter, array('sAMAccountName'));
				if ($srU !== false) {
					$eU = ldap_get_entries($conn, $srU);
					$out['user_count'] = (int)$eU['count'];
					for ($i = 0; $i < min(5, (int)$eU['count']); $i++) {
						$out['user_samples'][] = $eU[$i]['samaccountname'][0] ?? '';
					}
				}
				$gBase = $out['group_base'] !== '' ? $out['group_base'] : $out['base_dn'];
				$gFilter = $out['group_ldap_filter'] !== '' ? $out['group_ldap_filter'] : '(objectClass=group)';
				$srG = @ldap_search($conn, $gBase, $gFilter, array('cn'));
				if ($srG !== false) {
					$eG = ldap_get_entries($conn, $srG);
					$out['group_count'] = (int)$eG['count'];
					for ($i = 0; $i < min(5, (int)$eG['count']); $i++) {
						$out['group_samples'][] = $eG[$i]['cn'][0] ?? '';
					}
				}
			}
		} catch (\Throwable $e) {
			$out['error'] = get_class($e) . ': ' . $e->getMessage();
		}
		return $out;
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
