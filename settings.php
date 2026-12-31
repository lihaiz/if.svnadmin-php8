<?php
include("include/config.inc.php");

/**
 * The configuration of the web application.
 * @global $cfgEngine IF_IniFile
 */
$cfgEngine = $appEngine->getConfig();

function normalizeLdapFilter($filter)
{
	$filter = trim((string)$filter);
	if ($filter === '') return '(objectClass=person)';
	$balance = substr_count($filter, '(') - substr_count($filter, ')');
	if ($balance > 0) {
		$filter .= str_repeat(')', $balance);
	}
	$balance = substr_count($filter, '(') - substr_count($filter, ')');
	if ($balance < 0) {
		$filter = str_repeat('(', -$balance) . $filter;
	}
	// Multiple adjacent clauses like "(a)(b)" -> wrap in (&(a)(b))
	if (substr($filter, 0, 2) !== '(&' && substr($filter, 0, 2) !== '(|' && substr($filter, 0, 2) !== '(!') {
		if (preg_match('/^\([^)]+\)\(/', $filter)) {
			$filter = '(&' . $filter . ')';
		}
	}
	return $filter;
}

/**
 * Indicates whether the "setadmin" page should be shown.
 * @global $show_setadmin bool
 */
$show_setadmin = false;

/**
 * Indicates whether an user with the administrator role exists.
 * @global $hasAdminDefined bool
 */
$hasAdminDefined = true;
if ($appEngine->isAclManagerActive())
{
	$hasAdminDefined = $appEngine->getAclManager()->hasAdminDefined();
}

/**
 * Indicates whether it is the first start of the application.
 * @global $isFirstStart bool
 */
$isFirstStart = ($cfgEngine->getValue("Common", "FirstStart") == "1") ? true : false;

$skip_auth = false;
if (!$isFirstStart && !$hasAdminDefined)
{
	$skip_auth = true;
	$show_setadmin = true;
}

if (!$hasAdminDefined || $isFirstStart)
{
	$skip_auth = true;
}

// Check auth?
if (!$skip_auth)
{
	$appEngine->checkUserAuthentication(true, ACL_MOD_SETTINGS, ACL_ACTION_CHANGE);
}

$appTR->loadModule("settings");

////////////////////////////////////////////////////////////////////////////////
// Check for third party libraries.
////////////////////////////////////////////////////////////////////////////////

$found_adLDAP = false;
if (defined("FOUND_LIBRARY_ADLDAP") && FOUND_LIBRARY_ADLDAP == TRUE)
{
	$found_adLDAP = true;
}

////////////////////////////////////////////////////////////////////////////////
// Fetch request parameters.
////////////////////////////////////////////////////////////////////////////////

$pUserViewProviderType = get_request_var("UserViewProviderType");
$pUserEditProviderType = get_request_var("UserEditProviderType");
$pGroupViewProviderType = get_request_var("GroupViewProviderType");
$pGroupEditProviderType = get_request_var("GroupEditProviderType");
$pRepositoryViewProviderType = get_request_var("RepositoryViewProviderType");
$pRepositoryEditProviderType = get_request_var("RepositoryEditProviderType");
$pSVNAuthFile = get_request_var("SVNAuthFile");
$pSVNUserFile = get_request_var("SVNUserFile");
$pSVNUserDigestFile = get_request_var("SVNUserDigestFile");
$pSVNDigestRealm = get_request_var("SVNDigestRealm");
$pSVNParentPath = get_request_var("SVNParentPath");
$pSvnExecutable = get_request_var("SvnExecutable");
$pSvnAdminExecutable = get_request_var("SvnAdminExecutable");
$pLdapHostAddress = get_request_var("LdapHostAddress");
$pLdapProtocolVersion = get_request_var("LdapProtocolVersion");
$pLdapBindDN = get_request_var("LdapBindDN");
$pLdapBindPassword = get_request_var("LdapBindPassword");
$pLdapUserBaseDn = get_request_var("LdapUserBaseDn");
$pLdapUserSearchFilter = get_request_var("LdapUserSearchFilter");
$pLdapUserAttributes = get_request_var("LdapUserAttributes");
$pLdapGroupBaseDn = get_request_var("LdapGroupBaseDn");
$pLdapGroupSearchFilter = get_request_var("LdapGroupSearchFilter");
$pLdapGroupAttributes = get_request_var("LdapGroupAttributes");
$pLdapGroupsToUserAttribute = get_request_var("LdapGroupsToUserAttribute");
$pLdapGroupsToUserAttributeValue = get_request_var("LdapGroupsToUserAttributeValue");
$pAdDomainName = get_request_var("AdDomainName");
$pAdDomainController = get_request_var("AdDomainController");
$pAdBindUser = get_request_var("AdBindUser");
$pAdBindPassword = get_request_var("AdBindPassword");
$pAdGroupFilter = get_request_var("AdGroupFilter");
$pAdGroupStrictMode = get_request_var("AdGroupStrictMode");
$pLdapBindPassword = (string)($pLdapBindPassword ?? '');
$pAdBindPassword = (string)($pAdBindPassword ?? '');
$pLdapBindDN = (string)($pLdapBindDN ?? '');
$pLdapUserSearchFilter = (string)($pLdapUserSearchFilter ?? '');
$pLdapGroupSearchFilter = (string)($pLdapGroupSearchFilter ?? '');
$pAuthStatus = get_request_var("AuthenticationStatus", "basic");
if (!in_array($pAuthStatus, array("basic", "off"), true)) {
	$pAuthStatus = "basic";
}
$pLdapUserFilter = get_request_var("LdapUserFilter", "");
$pLdapGroupFilter = get_request_var("LdapGroupFilter", "");
$pLdapUseStartTls = get_request_var("LdapUseStartTls") ? true : false;
$pLdapAllowAdFallback = get_request_var("LdapAllowAdFallback") ? true : false;
$pSyncApacheAuthz = get_request_var("SyncApacheAuthz") ? true : false;
// A. Keys that previously could only be edited in data/config.ini
$pLdapCacheEnabled = get_request_var('LdapCacheEnabled') ? 'true' : 'false';
$pLdapCacheFile = get_request_var('LdapCacheFile', './data/ldap.cache.json');
$pAutoRemoveUsers = get_request_var('AutoRemoveUsers') ? 'true' : 'false';
$pAutoRemoveGroups = get_request_var('AutoRemoveGroups') ? 'true' : 'false';
$pDisplayNameFormat = get_request_var('DisplayNameFormat', '');
$pRepositoryDeleteEnabled = get_request_var('RepositoryDeleteEnabled') ? 'true' : 'false';
$pRepositoryDumpEnabled = get_request_var('RepositoryDumpEnabled') ? 'true' : 'false';
$pAllowUpdateByGui = get_request_var('AllowUpdateByGui') ? 'true' : 'false';
$pHttpProxyAuth = get_request_var('HttpProxyAuth') ? 'true' : 'false';

////////////////////////////////////////////////////////////////////////////////
// Reset first start up value.
////////////////////////////////////////////////////////////////////////////////

if (check_request_var("firststart"))
{
  $cfgEngine->setValue("Common", "FirstStart", 1);
  $cfgEngine->saveToFile();

  header("Location: settings.php");
  exit(0);
}

////////////////////////////////////////////////////////////////////////////////
// Save values.
////////////////////////////////////////////////////////////////////////////////

if (check_request_var("save"))
{
	$cfgEngine->setValue("Engine:Providers", "UserViewProviderType", $pUserViewProviderType);
	$cfgEngine->setValue("Engine:Providers", "UserEditProviderType", $pUserEditProviderType);
	$cfgEngine->setValue("Engine:Providers", "GroupViewProviderType", $pGroupViewProviderType);
	$cfgEngine->setValue("Engine:Providers", "GroupEditProviderType", $pGroupEditProviderType);
	$cfgEngine->setValue("Engine:Providers", "RepositoryViewProviderType", $pRepositoryViewProviderType);
	$cfgEngine->setValue("Engine:Providers", "RepositoryEditProviderType", $pRepositoryEditProviderType);
	$cfgEngine->setValue("Subversion", "SVNAuthFile", $pSVNAuthFile);
	$cfgEngine->setValue("Users:passwd", "SVNUserFile", $pSVNUserFile);
	$cfgEngine->setValue("Users:digest", "SVNUserDigestFile", $pSVNUserDigestFile);
	$cfgEngine->setValue("Users:digest", "SVNDigestRealm", $pSVNDigestRealm);
	$cfgEngine->setValue("Repositories:svnclient", "SVNParentPath", $pSVNParentPath);
	$cfgEngine->setValue("Repositories:svnclient", "SvnExecutable", $pSvnExecutable);
	$cfgEngine->setValue("Repositories:svnclient", "SvnAdminExecutable", $pSvnAdminExecutable);
	$cfgEngine->setValue("Ldap", "HostAddress", $pLdapHostAddress);
	$cfgEngine->setValue("Ldap", "ProtocolVersion", $pLdapProtocolVersion);
	$cfgEngine->setValue("Ldap", "BindDN", $pLdapBindDN);
	// Ldap BindPassword handled below (blank = keep existing)
	$cfgEngine->setValue("Users:ldap", "BaseDN", $pLdapUserBaseDn);
	if ($pLdapUserSearchFilter !== '') $cfgEngine->setValue("Users:ldap", "SearchFilter", $pLdapUserSearchFilter);
	$cfgEngine->setValue("Users:ldap", "Attributes", $pLdapUserAttributes);
	$cfgEngine->setValue("Groups:ldap", "BaseDN", $pLdapGroupBaseDn);
	if ($pLdapGroupSearchFilter !== '') $cfgEngine->setValue("Groups:ldap", "SearchFilter", $pLdapGroupSearchFilter);
	$cfgEngine->setValue("Groups:ldap", "Attributes", $pLdapGroupAttributes);
	$cfgEngine->setValue("Groups:ldap", "GroupsToUserAttribute", $pLdapGroupsToUserAttribute);
	$cfgEngine->setValue("Groups:ldap", "GroupsToUserAttributeValue", $pLdapGroupsToUserAttributeValue);
	if ($found_adLDAP)
	{
		$cfgEngine->setValue('Ad', 'DomainName', $pAdDomainName);
		$cfgEngine->setValue('Ad', 'DomainController', $pAdDomainController);
		$cfgEngine->setValue('Ad', 'BindUser', $pAdBindUser);
		$cfgEngine->setValue('Groups:ad', 'Filter', $pAdGroupFilter);
		$cfgEngine->setValue('Groups:ad', 'StrictMode', $pAdGroupStrictMode ? 'true' : 'false');
	}
	// Always persist AD connection settings too (AdUserViewProvider reads Ldap / Users:ldap / Groups:ldap).
	$cfgEngine->setValue('Ad', 'DomainName', $pAdDomainName);
	$cfgEngine->setValue('Ad', 'DomainController', $pAdDomainController);
	$cfgEngine->setValue('Ad', 'BindUser', $pAdBindUser);
	$cfgEngine->setValue('Groups:ad', 'Filter', $pAdGroupFilter);
	$cfgEngine->setValue('Groups:ad', 'StrictMode', $pAdGroupStrictMode ? 'true' : 'false');

	// GUI configuration of third-party auth (blank password fields mean "keep existing stored password").
	$cfgEngine->setValue("Engine:Providers", "AuthenticationStatus", $pAuthStatus);
	$storedLdapPass = (string)$cfgEngine->getValue("Ldap", "BindPassword", "");
	$storedAdPass = (string)$cfgEngine->getValue("Ad", "BindPassword", "");
	$effectiveLdapPass = $pLdapBindPassword !== '' ? $pLdapBindPassword : ($storedLdapPass !== '' ? $storedLdapPass : $pAdBindPassword);
	$effectiveAdPass = $pAdBindPassword !== '' ? $pAdBindPassword : ($storedAdPass !== '' ? $storedAdPass : $pLdapBindPassword);
	$cfgEngine->setValue("Ldap", "BindPassword", $effectiveLdapPass);
	$cfgEngine->setValue("Ad", "BindPassword", $effectiveAdPass);

	if ($pLdapBindDN !== '') {
		$cfgEngine->setValue("Ldap", "BindDN", $pLdapBindDN);
	}
	elseif ($pUserViewProviderType === 'ad' && $pAdBindUser !== '') {
		$cfgEngine->setValue("Ldap", "BindDN", $pAdBindUser);
	}
	$cfgEngine->setValue("Ldap", "UseStartTLS", $pLdapUseStartTls ? 'true' : 'false');
	$cfgEngine->setValue("Subversion", "AuthzApacheSyncEnabled", $pSyncApacheAuthz ? 'true' : 'false');
	// Save section A keys (explicit booleans in getValueAsBoolean style)
	$cfgEngine->setValue('Ldap', 'CacheEnabled', $pLdapCacheEnabled);
	$cfgEngine->setValue('Ldap', 'CacheFile', $pLdapCacheFile !== '' ? $pLdapCacheFile : './data/ldap.cache.json');
	$cfgEngine->setValue('Update:ldap', 'AutoRemoveUsers', $pAutoRemoveUsers);
	$cfgEngine->setValue('Update:ldap', 'AutoRemoveGroups', $pAutoRemoveGroups);
	$cfgEngine->setValue('Users:ldap', 'DisplayNameFormat', $pDisplayNameFormat);
	$cfgEngine->setValue('GUI', 'RepositoryDeleteEnabled', $pRepositoryDeleteEnabled);
	$cfgEngine->setValue('GUI', 'RepositoryDumpEnabled', $pRepositoryDumpEnabled);
	$cfgEngine->setValue('GUI', 'AllowUpdateByGui', $pAllowUpdateByGui);
	$cfgEngine->setValue('Common', 'HttpProxyAuth', $pHttpProxyAuth);

	$cfgEngine->setValue("Common", "FirstStart", 0);

	// Save configuration now.
	try {
		$b = $cfgEngine->saveToFile();
		if (!$b) {
			throw new Exception("ERROR: " + tr("Could not save configuration. You should check the file permissions."));
		}

		if (!$hasAdminDefined) {
			header("Location: settings.php");
			exit(0);
		}

		$appEngine->addMessage(tr("Done."));
	}
	catch (\Throwable $except) {
		$appEngine->addException($except);
	}
}

////////////////////////////////////////////////////////////////////////////////
// Do the tests. (Comes in with AJAX)
////////////////////////////////////////////////////////////////////////////////

if (check_request_var("dotest") && check_request_var("dotestsec"))
{
	// Turn off error reporting, we only want return JSON code.
	// Update: Do NOT turn it off. We probably could use register_shutdown_function()
	// for fatal functions but actually its enough that the "error" event on client
	// side dispaly the error output from this php script, if an error occurs.
	// (mostly ldap based..)
	//@error_reporting(0);
	ini_set("display_errors", "Off");

	$msgOk = null;
	$msgErr = null;
	$testSection = get_request_var("dotestsec");

	switch($testSection)
	{
		case "SVNAuthFile":
			if (file_exists($pSVNAuthFile))
				if (is_writable($pSVNAuthFile))
					$msgOk = $appTR->tr("Test passed.");
				else
					$msgErr = $appTR->tr("The file exists but is not writable.");
			else
				$msgErr = $appTR->tr("The file does not exist.");
			break;


		case "SVNUserFile":
			if (file_exists($pSVNUserFile))
				if (is_writable($pSVNUserFile))
					$msgOk = $appTR->tr("Test passed.");
				else
					$msgErr = $appTR->tr("The file exists but is not writable.");
			else
				$msgErr = $appTR->tr("The file does not exist.");
			break;


		case "SVNUserDigestFile":
			if (file_exists($pSVNUserDigestFile))
				if (is_writable($pSVNUserDigestFile))
					$msgOk = $appTR->tr("Test passed.");
				else
					$msgErr = $appTR->tr("The file exists but is not writable.");
			else
				$msgErr = $appTR->tr("The file does not exist.");
			break;


		case "SVNParentPath":
			if (file_exists($pSVNParentPath))
				if (is_writable($pSVNParentPath))
					$msgOk = $appTR->tr("Test passed.");
				else
					$msgErr = $appTR->tr("The folder exists but is not writable.");
			else
				$msgErr = $appTR->tr("The folder does not exist.");
			break;


		case "SvnExecutable":
			if (file_exists($pSvnExecutable))
				if (is_executable($pSvnExecutable))
					$msgOk = $appTR->tr("Test passed.");
				else
					$msgErr = $appTR->tr("The file exists but is not executable.");
			else
				$msgErr = $appTR->tr("The file does not exist.");
			break;


		case "SvnAdminExecutable":
			if (file_exists($pSvnAdminExecutable))
				if (is_executable($pSvnAdminExecutable))
					$msgOk = $appTR->tr("Test passed.");
				else
					$msgErr = $appTR->tr("The file exists but is not executable.");
			else
				$msgErr = $appTR->tr("The file does not exist.");
			break;


		case "LdapConnection":
			if (IF_AbstractLdapConnector::isLdapExtensionEnabled())
			{
				$connector = new IF_AbstractLdapConnector();
				if ($connector->connect($pLdapHostAddress, 0, $pLdapProtocolVersion))
				{
					if ($connector->bind($pLdapBindDN, $pLdapBindPassword))
						$msgOk = tr("Test passed.");
					else
						$msgErr = tr("Connection failed:")." ".$connector->error();
				}
				else
				{
					$msgErr = tr("Connection failed:")." ".$connector->error();
				}
			}
			else
			{
				$msgErr = tr("PHP LDAP extension is not available.");
			}
			break;


		case "LdapUser":
			if (IF_AbstractLdapConnector::isLdapExtensionEnabled())
			{
				include_once("./classes/providers/ldap/LdapUserViewProvider.class.php");

				$up = new \svnadmin\providers\ldap\LdapUserViewProvider();
				$up->setConnectionInformation($pLdapHostAddress, 0, $pLdapProtocolVersion, $pLdapBindDN, $pLdapBindPassword);
				$up->setUserViewInformation($pLdapUserBaseDn, $pLdapUserSearchFilter, $pLdapUserAttributes);

				if ($up->init() === true)
				{
					$users = $up->getUsers();
					$usersCount = count($users);

					$t = "Found ".$usersCount." users.<br>";

					$doComma = false;
					for ($i=0; $i<$usersCount; $i++)
					{
						if ($doComma)
							$t.= ", ";
						$doComma = true;
						$t.= $users[$i]->name;
					}
					$msgOk = $t;
				}
				else
				{
					$msgErr = tr("Connection failed:")." ".$up->error();
				}
			}
			else
			{
				$msgErr = tr("PHP LDAP extension is not available.");
			}
			break;


		case "LdapGroup":
			if (IF_AbstractLdapConnector::isLdapExtensionEnabled())
			{
				include_once("./classes/providers/ldap/LdapUserViewProvider.class.php");

				$up = new \svnadmin\providers\ldap\LdapUserViewProvider();
				$up->setConnectionInformation($pLdapHostAddress, 0, $pLdapProtocolVersion, $pLdapBindDN, $pLdapBindPassword);
				$up->setGroupViewInformation($pLdapGroupBaseDn, $pLdapGroupSearchFilter, $pLdapGroupAttributes, $pLdapGroupsToUserAttribute, $pLdapGroupsToUserAttributeValue);

				if ($up->init() === true)
				{
					$groups = $up->getGroups();
					$groupsCount = count($groups);

					$t = "Found ".$groupsCount." groups.<br>";

					$doComma = false;
					for ($i=0; $i<$groupsCount; $i++)
					{
						if ($doComma)
							$t.= ", ";
						$doComma = true;
						$t.= $groups[$i]->name;
					}
					$msgOk = $t;
				}
				else
				{
					$msgErr = tr("Connection failed:")." ".$up->error();
				}
			}
			else
			{
				$msgErr = tr("PHP LDAP extension is not available.");
			}
			break;

        case "AdDomainControllerDetect":
            if (IF_AbstractLdapConnector::isLdapExtensionEnabled() && $found_adLDAP)
            {
                $dcs = dns_get_record('_ldap._tcp.dc._msdcs.' . $pAdDomainName, DNS_SRV);
                if (is_array($dcs)) {
                    $msgOk = '';
                    foreach($dcs as $dc) {
                        $msgOk .= $dc['target'] . ',';
                    }
                    $msgOk = substr($msgOk, 0, -1);
                }
                if (!$dcs) {
                    $msgErr = tr('No Domain Controller found.');
                }
            }
            else
            {
                $msgErr = tr("PHP LDAP extension is not available.");
            }
            break;

        case 'AdConnection':
            if (IF_AbstractLdapConnector::isLdapExtensionEnabled() && $found_adLDAP)
            {
                try {
                    $adTestPass = ($pAdBindPassword !== '') ? $pAdBindPassword : (string)$cfgEngine->getValue('Ad', 'BindPassword', '');
                    $test = new adLDAP(array(
                        'domain_controllers' => array_values(array_filter(array_map('trim', explode(',', $pAdDomainController)))),
                        'admin_username' => $pAdBindUser,
                        'admin_password' => $adTestPass,
                        'base_dn' => null,
                        'account_suffix' => ($pAdDomainName !== '') ? '@' . $pAdDomainName : '',
                    ));
                    $msgOk = "OK, BaseDN is " . $test->findBaseDn();
                } catch (\Throwable $e) {
                    $msgErr = $e->getMessage();
                }
            }
            else
            {
                if (!IF_AbstractLdapConnector::isLdapExtensionEnabled()) {
                    $msgErr = tr("PHP LDAP extension is not available.");
                    break;
                }
                // Fallback AD connection test via native PHP LDAP (works without bundled adLDAP library)
                $dc = trim($pAdDomainController ?: $pLdapHostAddress);
                if (strpos($dc, 'ldap://') !== 0 && strpos($dc, 'ldaps://') !== 0) {
                    $dc = 'ldap://' . $dc;
                }
                $bindUser = $pAdBindUser ?: $pLdapBindDN;
                $bindPass = $pAdBindPassword !== '' ? $pAdBindPassword : $pLdapBindPassword;
                $c = new IF_AbstractLdapConnector();
                if ($c->connect($dc, 0, (int)($pLdapProtocolVersion ?: 3)) && $c->bind($bindUser, $bindPass)) {
                    $baseDn = $pLdapUserBaseDn ?: 'DC=' . str_replace('.', ',DC=', preg_replace('/^.*@/', '', $bindUser));
                    $msgOk = "AD/LDAP bind OK (" . $bindUser . ")";
                } else {
                    $msgErr = tr("Connection failed:") . " " . $c->error();
                }
            }
            break;

		case "AdLdapUser":
			if (!IF_AbstractLdapConnector::isLdapExtensionEnabled()) {
				$msgErr = tr("PHP LDAP extension is not available.");
				break;
			}
			include_once("./classes/providers/ad/AdUserViewProvider.class.php");
			$up = new \svnadmin\providers\ad\AdUserViewProvider();
			$dc = trim($pAdDomainController ?: $pLdapHostAddress);
			if ($dc === '') $dc = $pLdapHostAddress;
			$bindDn = $pLdapBindDN !== '' ? $pLdapBindDN : (string)$cfgEngine->getValue("Ldap", "BindDN", $pAdBindUser);
			$bindPw = $pLdapBindPassword !== '' ? $pLdapBindPassword : ($pAdBindPassword !== '' ? $pAdBindPassword : (string)$cfgEngine->getValue("Ldap", "BindPassword", $cfgEngine->getValue("Ad", "BindPassword", "")));
			$up->setConnectionInformation($dc, 0, (int)($pLdapProtocolVersion ?: 3), $bindDn, $bindPw);
			$baseDn = $pLdapUserBaseDn ?: ('DC=' . str_replace('.', ',DC=', substr($bindDn, strrpos($bindDn, '@') !== false ? strrpos($bindDn, '@') + 1 : 0)));
			$flt = normalizeLdapFilter($pLdapUserSearchFilter ?: '(objectCategory=person)(objectClass=user)');
			$up->setUserViewInformation($baseDn, $flt, $pLdapUserAttributes ?: 'sAMAccountName');
			if ($up->init() === true) {
				$users = $up->getUsers();
				$names = array();
				foreach (array_slice($users, 0, 15) as $u) $names[] = $u->name;
				$msgOk = "AD user search OK. Found " . count($users) . " users. Sample: " . implode(', ', $names);
			} else {
				$msgErr = tr("Connection failed:") . " " . $up->error();
			}
			break;

		case "TestUserLogin":
			$uName = trim((string)get_request_var("TestLoginUser", ""));
			$uPass = (string)get_request_var("TestLoginPass", "");
			if ($uName === '' || $uPass === '') {
				$msgErr = "Please enter a test username and password.";
				break;
			}
			$authOk = false;
			$authDetail = '';
			try {
				$storedLdapPw = (string)$cfgEngine->getValue("Ldap", "BindPassword", "");
				$storedAdPw = (string)$cfgEngine->getValue("Ad", "BindPassword", "");
				if ($pUserViewProviderType === 'ad' || $pUserViewProviderType === 'ldap') {
					if ($pUserViewProviderType === 'ad') {
						include_once("./classes/providers/ad/AdUserViewProvider.class.php");
						$up = new \svnadmin\providers\ad\AdUserViewProvider();
						$dc = trim($pAdDomainController ?: $pLdapHostAddress);
					} else {
						include_once("./classes/providers/ldap/LdapUserViewProvider.class.php");
						$up = new \svnadmin\providers\ldap\LdapUserViewProvider();
						$dc = trim($pLdapHostAddress);
					}
					$cfgLdapDn = (string)$cfgEngine->getValue("Ldap", "BindDN", "");
					$bindDn = $pLdapBindDN !== '' ? $pLdapBindDN : ($cfgLdapDn !== '' ? $cfgLdapDn : $pAdBindUser);
					$bindPw = $pLdapBindPassword !== '' ? $pLdapBindPassword : ($pAdBindPassword !== '' ? $pAdBindPassword : ($storedLdapPw !== '' ? $storedLdapPw : $storedAdPw));
					$pv = (int)($pLdapProtocolVersion ?: 3);
					$up->setConnectionInformation($dc, 0, $pv, $bindDn, $bindPw);
					$baseDn = $pLdapUserBaseDn ?: (string)$cfgEngine->getValue("Users:ldap", "BaseDN", "");
					$flt = normalizeLdapFilter($pLdapUserSearchFilter ?: (string)$cfgEngine->getValue("Users:ldap", "SearchFilter", '(objectClass=person)'));
					$attrs = $pLdapUserAttributes ?: (string)$cfgEngine->getValue("Users:ldap", "Attributes", 'sAMAccountName');
					$up->setUserViewInformation($baseDn, $flt, $attrs);
					if ($up->init() !== true) {
						$msgErr = tr("Connection failed:") . " " . $up->error();
						break;
					}
					$uObj = new \svnadmin\core\entities\User($uName, $uName);
					$authOk = $up->authenticate($uObj, $uPass);
					$authDetail = $authOk ? "OK: user '" . $uName . "' authenticated via AD/LDAP bind." : ("Authentication failed for '" . $uName . "' (bad password or user not found).");
				}
			} catch (\Throwable $e) {
				$authDetail = $e->getMessage();
			}
			if ($authOk) $msgOk = $authDetail; else $msgErr = $authDetail;
			break;

		default:
			$msgErr = "Invalid request.";
	}

	// Prepare data for JSON response.
	header("Content-Type: application/json");
	$json = new stdClass();
	$json->type = (empty($msgOk) ? "error" : "success");
	$json->message = (empty($msgOk) ? $msgErr : $msgOk);

	$php_error = error_get_last();
	if ($php_error !== null && error_reporting() !== 0 && in_array($php_error['type'], array(E_ERROR, E_PARSE), true))
	{
		$json->php_error = $php_error;
	}

	print(json_encode($json));
	exit(0);
}

////////////////////////////////////////////////////////////////////////////////
// Set administrator.
////////////////////////////////////////////////////////////////////////////////

if (check_request_var("setadmin") || $show_setadmin)
{
  // Assign the Administrator role.
  if (check_request_var("saveadmin"))
  {
    $selusers = get_request_var("selected_users");

    $oU = new \svnadmin\core\entities\User;
    $oU->name = $selusers[0];

    $oR = new \svnadmin\core\entities\Role;
    $oR->name = "Administrator";

    // Set selected user as Administrator.
	try {
		$b = $appEngine->getAclManager()->assignUserToRole($oU, $oR);
		if (!$b) {
			throw new Exception("ERROR: Can not assign user to role.");
		}

		$b = $appEngine->getAclManager()->save();
		if (!$b) {
			throw new Exception("ERROR: Can not save ACL changes.");
		}

		$appEngine->addMessage(tr("The user has been defined as admin. You can <a href=\"login.php\">login</a> now."));

      	header("Location: index.php");
		exit(0);
	}
	catch (\Throwable $except) {
		$appEngine->addException($except);
	}
  }

  // Display users, which can be defined as Administrator.
  if ($appEngine->isUserViewActive())
  {
    $users = $appEngine->getUserViewProvider()->getUsers(false);
    $usersCount = count($users);

    // If there are no users, we create one - if possible.
    if (empty($users))
    {
      if ($appEngine->isUserEditActive())
      {
        $u = new \svnadmin\core\entities\User();
        $u->name = "admin";
        $u->password = "admin";

        try {
        	if (!$appEngine->getUserEditProvider()->addUser($u)) {
        		throw new Exception("ERROR: Can not add user.");
        	}

        	if (!$appEngine->getUserEditProvider()->save()) {
        		throw new Exception("ERROR: Can not save changes.");
        	}
        }
        catch (\Throwable $e) {
        	$appEngine->addException($e);
        }

        $r = new \svnadmin\core\entities\Role;
        $r->name = "Administrator";

        try {
        	if (!$appEngine->getAclManager()->assignUserToRole($u, $r)) {
        		throw new Exception("ERROR: Can not assign Administrator role.");
        	}

        	if (!$appEngine->getAclManager()->save()) {
        		throw new Exception("ERROR: Can not save changes.");
        	}
        }
        catch (\Throwable $e) {
			$appEngine->addException($e);
        }

		SetValue("DefaultUserCreated", true);
      }
      else
      {
        // Display message. That no user edit provider is defined to create a
        // default admin user.
        SetValue("NoUserEditActive", true);
      }
    }
    // Display user selection.
    else
    {
      usort($users, array('\svnadmin\core\entities\User',"compare"));
      SetValue("UserList", $users);
      SetValue("ShowUserSelection", true);
    }
  }
  else
  {
  	$appEngine->addException(new Exception(tr("You have to define a user view provider.")));
  }

  ProcessTemplate("settings/setadmin.html.php");
  exit(0);
}

////////////////////////////////////////////////////////////////////////////////
// Form values.
////////////////////////////////////////////////////////////////////////////////

// Load template configuration. (Read only!)
$cfgTpl = new \IF_IniFile();
$cfgTpl->loadFromFile("data/config.tpl.ini");

// SVNAuthFile
$svnAuthFile = $cfgEngine->getValue("Subversion","SVNAuthFile");
$svnAuthFileEx = $cfgTpl->getValue("Subversion","SVNAuthFile");
SetValue("SVNAuthFile", $svnAuthFile);
SetValue("SVNAuthFileEx", $svnAuthFileEx);

// UserViewProviderType
$userViewProviderTypes = array("off", "passwd", "digest", "ldap");
array_push($userViewProviderTypes, "ad");
array_unshift($userViewProviderTypes, $cfgEngine->getValue("Engine:Providers","UserViewProviderType"));
SetValue("userViewProviderTypes", $userViewProviderTypes);

// UserEditProviderType
$userEditProviderTypes = array("off", "passwd", "digest");
array_unshift($userEditProviderTypes, $cfgEngine->getValue("Engine:Providers","UserEditProviderType"));
SetValue("userEditProviderTypes", $userEditProviderTypes);

// GroupViewProviderType
$groupViewProviderTypes = array("off", "svnauthfile", "ldap");
array_push($groupViewProviderTypes, "ad");
array_unshift($groupViewProviderTypes, $cfgEngine->getValue("Engine:Providers","GroupViewProviderType"));
SetValue("groupViewProviderTypes", $groupViewProviderTypes);

// GroupEditProviderType
$groupEditProviderTypes = array("off", "svnauthfile");
array_unshift($groupEditProviderTypes, $cfgEngine->getValue("Engine:Providers","GroupEditProviderType"));
SetValue("groupEditProviderTypes", $groupEditProviderTypes);

// RepositoryViewProviderType
$repositoryViewProviderTypes = array("off", "svnclient");
array_unshift($repositoryViewProviderTypes, $cfgEngine->getValue("Engine:Providers","RepositoryViewProviderType"));
$appTemplate->addReplacement("repositoryViewProviderTypes", $repositoryViewProviderTypes);
SetValue("repositoryViewProviderTypes", $repositoryViewProviderTypes);

// RepositoryEditProviderType
$repositoryEditProviderTypes = array("off", "svnclient");
array_unshift($repositoryEditProviderTypes, $cfgEngine->getValue("Engine:Providers","RepositoryEditProviderType"));
SetValue("repositoryEditProviderTypes", $repositoryEditProviderTypes);

// Passwd file.
$svnUserFile = $cfgEngine->getValue("Users:passwd","SVNUserFile");
$svnUserFileEx = $cfgTpl->getValue("Users:passwd","SVNUserFile");
SetValue("SVNUserFile", $svnUserFile);
SetValue("SVNUserFileEx", $svnUserFileEx);

// Digest.
$svnUserDigestFile = $cfgEngine->getValue("Users:digest","SVNUserDigestFile");
$svnUserDigestFileEx = $cfgTpl->getValue("Users:digest","SVNUserDigestFile");
$svnDigestRealm = $cfgEngine->getValue("Users:digest","SVNDigestRealm");
$svnDigestRealmEx = $cfgTpl->getValue("Users:digest","SVNDigestRealm");
SetValue("SVNUserDigestFile", $svnUserDigestFile);
SetValue("SVNUserDigestFileEx", $svnUserDigestFileEx);
SetValue("SVNDigestRealm", $svnDigestRealm);
SetValue("SVNDigestRealmEx", $svnDigestRealmEx);

// Repositories:svnclient
$svnParentPath = $cfgEngine->getValue("Repositories:svnclient","SVNParentPath");
$svnParentPathEx = $cfgTpl->getValue("Repositories:svnclient","SVNParentPath");
$svnExecutable = $cfgEngine->getValue("Repositories:svnclient","SvnExecutable");
$svnExecutableEx = $cfgTpl->getValue("Repositories:svnclient","SvnExecutable");
$svnAdminExecutable = $cfgEngine->getValue("Repositories:svnclient","SvnAdminExecutable");
$svnAdminExecutableEx = $cfgTpl->getValue("Repositories:svnclient","SvnAdminExecutable");
SetValue("SVNParentPath", $svnParentPath);
SetValue("SVNParentPathEx", $svnParentPathEx);
SetValue("SvnExecutable", $svnExecutable);
SetValue("SvnExecutableEx", $svnExecutableEx);
SetValue("SvnAdminExecutable", $svnAdminExecutable);
SetValue("SvnAdminExecutableEx", $svnAdminExecutableEx);

// LDAP connection.
$ldapHostAddress = $cfgEngine->getValue("Ldap","HostAddress");
$ldapHostAddressEx = $cfgTpl->getValue("Ldap","HostAddress");
$ldapProtocolVersion = $cfgEngine->getValue("Ldap","ProtocolVersion");
$ldapProtocolVersionEx = $cfgTpl->getValue("Ldap","ProtocolVersion");
$ldapBindDN = $cfgEngine->getValue("Ldap","BindDN");
$ldapBindDNEx = $cfgTpl->getValue("Ldap","BindDN");
$ldapBindPassword = $cfgEngine->getValue("Ldap","BindPassword");
$ldapBindPasswordEx = $cfgTpl->getValue("Ldap","BindPassword");
SetValue("LdapHostAddress", $ldapHostAddress);
SetValue("LdapHostAddressEx", $ldapHostAddressEx);
SetValue("LdapProtocolVersion", $ldapProtocolVersion);
SetValue("LdapProtocolVersionEx", $ldapProtocolVersionEx);
SetValue("LdapBindDN", $ldapBindDN);
SetValue("LdapBindDNEx", $ldapBindDNEx);
SetValue("LdapBindPassword", $ldapBindPassword);
SetValue("LdapBindPasswordEx", $ldapBindPasswordEx);

// LDAP user provider information.
$ldapUserBaseDn = $cfgEngine->getValue("Users:ldap","BaseDN");
$ldapUserBaseDnEx = $cfgTpl->getValue("Users:ldap","BaseDN");
$ldapUserSearchFilter = $cfgEngine->getValue("Users:ldap","SearchFilter");
$ldapUserSearchFilterEx = $cfgTpl->getValue("Users:ldap","SearchFilter");
$ldapUserAttributes = $cfgEngine->getValue("Users:ldap","Attributes");
$ldapUserAttributesEx = $cfgTpl->getValue("Users:ldap","Attributes");
SetValue("LdapUserBaseDn", $ldapUserBaseDn);
SetValue("LdapUserBaseDnEx", $ldapUserBaseDnEx);
SetValue("LdapUserSearchFilter", $ldapUserSearchFilter);
SetValue("LdapUserSearchFilterEx", $ldapUserSearchFilterEx);
SetValue("LdapUserAttributes", $ldapUserAttributes);
SetValue("LdapUserAttributesEx", $ldapUserAttributesEx);

// LDAP group provider information.
$ldapGroupBaseDn = $cfgEngine->getValue("Groups:ldap","BaseDN");
$ldapGroupBaseDnEx = $cfgTpl->getValue("Groups:ldap","BaseDN");
$ldapGroupSearchFilter = $cfgEngine->getValue("Groups:ldap","SearchFilter");
$ldapGroupSearchFilterEx = $cfgTpl->getValue("Groups:ldap","SearchFilter");
$ldapGroupAttributes = $cfgEngine->getValue("Groups:ldap","Attributes");
$ldapGroupAttributesEx = $cfgTpl->getValue("Groups:ldap","Attributes");
$ldapGroupsToUserAttribute = $cfgEngine->getValue("Groups:ldap","GroupsToUserAttribute");
$ldapGroupsToUserAttributeEx = $cfgTpl->getValue("Groups:ldap","GroupsToUserAttribute");
$ldapGroupsToUserAttributeValue = $cfgEngine->getValue("Groups:ldap","GroupsToUserAttributeValue");
$ldapGroupsToUserAttributeValueEx = $cfgTpl->getValue("Groups:ldap","GroupsToUserAttributeValue");
SetValue("LdapGroupBaseDn", $ldapGroupBaseDn);
SetValue("LdapGroupBaseDnEx", $ldapGroupBaseDnEx);
SetValue("LdapGroupSearchFilter", $ldapGroupSearchFilter);
SetValue("LdapGroupSearchFilterEx", $ldapGroupSearchFilterEx);
SetValue("LdapGroupAttributes", $ldapGroupAttributes);
SetValue("LdapGroupAttributesEx", $ldapGroupAttributesEx);
SetValue("LdapGroupsToUserAttribute", $ldapGroupsToUserAttribute);
SetValue("LdapGroupsToUserAttributeEx", $ldapGroupsToUserAttributeEx);
SetValue("LdapGroupsToUserAttributeValue", $ldapGroupsToUserAttributeValue);
SetValue("LdapGroupsToUserAttributeValueEx", $ldapGroupsToUserAttributeValueEx);

// AD connection
if (defined("FOUND_LIBRARY_ADLDAP") && FOUND_LIBRARY_ADLDAP == TRUE)
{
	$adDomainName = $cfg->getValue('Ad', 'DomainName');
	$adBindUser   = $cfg->getValue('Ad', 'BindUser');
	$adBindPassword = $cfg->getValue('Ad', 'BindPassword');
	$adDomainController = $cfg->getValue('Ad', 'DomainController');
	$adGroupFilter = $cfg->getValue('Groups:ad', 'Filter');
	$adGroupStrictMode = $cfg->getValueAsBoolean('Groups:ad', 'StrictMode');
	SetValue('AdDomainName', $adDomainName);
	SetValue('AdBindUser', $adBindUser);
	SetValue('AdBindPassword', $adBindPassword);
	SetValue('AdDomainController', $adDomainController);
	SetValue('AdGroupFilter', $adGroupFilter);
	SetValue('AdGroupStrictMode', $adGroupStrictMode);
	SetValue('FOUND_LIBRARY_ADLDAP', TRUE);
}
else
{
	SetValue('FOUND_LIBRARY_ADLDAP', FALSE);
}

SetValue('AdDomainNameEx', 'example.com');
SetValue('AdDomainControllerEx', 'dc1.example.com,ldap://dc2.example.com');
SetValue('AdBindUserEx', 'CN=Administrator,CN=Users,DC=example,DC=com');
SetValue('AdBindPasswordEx', '');
SetValue('AdGroupFilterEx', '(objectClass=group)');
SetValue('AuthStatus', $cfgEngine->getValue('Engine:Providers', 'AuthenticationStatus', 'basic'));
// Section A values (actual config values, not examples)
SetValue('LdapCacheEnabled', $cfgEngine->getValueAsBoolean('Ldap', 'CacheEnabled', false));
SetValue('LdapCacheFile', $cfgEngine->getValue('Ldap', 'CacheFile', './data/ldap.cache.json'));
SetValue('AutoRemoveUsers', $cfgEngine->getValueAsBoolean('Update:ldap', 'AutoRemoveUsers', true));
SetValue('AutoRemoveGroups', $cfgEngine->getValueAsBoolean('Update:ldap', 'AutoRemoveGroups', true));
SetValue('DisplayNameFormat', (string)$cfgEngine->getValue('Users:ldap', 'DisplayNameFormat', ''));
SetValue('RepositoryDeleteEnabled', $cfgEngine->getValueAsBoolean('GUI', 'RepositoryDeleteEnabled', false));
SetValue('RepositoryDumpEnabled', $cfgEngine->getValueAsBoolean('GUI', 'RepositoryDumpEnabled', false));
SetValue('AllowUpdateByGui', $cfgEngine->getValueAsBoolean('GUI', 'AllowUpdateByGui', true));
SetValue('HttpProxyAuth', $cfgEngine->getValueAsBoolean('Common', 'HttpProxyAuth', false));
SetValue('LdapUseStartTls', $cfgEngine->getValueAsBoolean('Ldap', 'UseStartTLS', false));
SetValue('LdapAllowAdFallback', $cfgEngine->getValueAsBoolean('Ldap', 'AllowAdFallback', true));
SetValue('SyncApacheAuthz', $cfgEngine->getValueAsBoolean('Subversion', 'AuthzApacheSyncEnabled', true));
// Never render stored bind passwords into HTML; blank input means "keep unchanged"
SetValue('LdapBindPassword', '');
SetValue('AdBindPassword', '');

// Process template.
ProcessTemplate("settings/backend.html.php");
?>