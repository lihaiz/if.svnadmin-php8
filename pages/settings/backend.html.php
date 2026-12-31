<?php GlobalHeader(); ?>

<script type="text/javascript">
$(document).ready(function(){

  updateSettingsSelection();
  $("select").change(updateSettingsSelection);

  $('#SVNAuthFileTest').click(function(){
    testSettings("SVNAuthFile", {SVNAuthFile: $("#SVNAuthFile").val()}, "#SVNAuthFileTestResult");
  });

  $('#SVNUserFileTest').click(function(){
    testSettings("SVNUserFile", {SVNUserFile: $("#SVNUserFile").val()}, "#SVNUserFileTestResult");
  });

  $('#SVNUserDigestFileTest').click(function(){
    testSettings("SVNUserDigestFile", {SVNUserDigestFile: $("#SVNUserDigestFile").val()}, "#SVNUserDigestFileTestResult");
  });

  $('#SVNParentPathTest').click(function(){
    testSettings("SVNParentPath", {SVNParentPath: $("#SVNParentPath").val()}, "#SVNParentPathTestResult");
  });

  $('#SvnExecutableTest').click(function(){
    testSettings("SvnExecutable", {SvnExecutable: $("#SvnExecutable").val()}, "#SvnExecutableTestResult");
  });

  $('#SvnAdminExecutableTest').click(function(){
    testSettings("SvnAdminExecutable", {SvnAdminExecutable: $("#SvnAdminExecutable").val()}, "#SvnAdminExecutableTestResult");
  });

  $('#LdapConnectTest').click(function(){
    testSettings("LdapConnection",
    {LdapHostAddress: $("#LdapHostAddress").val(), LdapProtocolVersion: $("#LdapProtocolVersion").val(),
     LdapBindDN: $("#LdapBindDN").val(), LdapBindPassword: $("#LdapBindPassword").val()},
    "#LdapConnectTestResult");
  });

  $('#LdapUserTest').click(function(){
    testSettings("LdapUser",
    {LdapHostAddress: $("#LdapHostAddress").val(), LdapProtocolVersion: $("#LdapProtocolVersion").val(),
     LdapBindDN: $("#LdapBindDN").val(), LdapBindPassword: $("#LdapBindPassword").val(),
     LdapUserBaseDn: $("#LdapUserBaseDn").val(), LdapUserSearchFilter: $("#LdapUserSearchFilter").val(),
     LdapUserAttributes: $("#LdapUserAttributes").val()},
    "#LdapUserTestResult");
  });

  $('#LdapGroupTest').click(function(){
    testSettings("LdapGroup",
    {LdapHostAddress: $("#LdapHostAddress").val(), LdapProtocolVersion: $("#LdapProtocolVersion").val(),
     LdapBindDN: $("#LdapBindDN").val(), LdapBindPassword: $("#LdapBindPassword").val(),
     LdapGroupBaseDn: $("#LdapGroupBaseDn").val(), LdapGroupSearchFilter: $("#LdapGroupSearchFilter").val(),
     LdapGroupAttributes: $("#LdapGroupAttributes").val(), LdapGroupsToUserAttribute: $("#LdapGroupsToUserAttribute").val(),
     LdapGroupsToUserAttributeValue: $("#LdapGroupsToUserAttributeValue").val()},
    "#LdapGroupTestResult");
  });

  $('#AuthStatus').change(updateSettingsSelection);
  $('#AutoRemoveUsers, #AutoRemoveGroups').change(function(){
    if ($(this).is(':checked') && !confirm($('#AutoRemoveWarningText').text())) {
      $(this).prop('checked', false);
    }
  });
  $('#AdLdapUserTest').click(function(){
    testSettings("AdLdapUser", {
      AdDomainController: $("#AdDomainController").val(),
      LdapHostAddress: $("#LdapHostAddress").val(),
      LdapProtocolVersion: $("#LdapProtocolVersion").val() || "3",
      LdapBindDN: $("#LdapBindDN").val() || $("#AdBindUser").val(),
      LdapBindPassword: $("#LdapBindPassword").val(),
      AdBindUser: $("#AdBindUser").val(),
      AdBindPassword: $("#AdBindPassword").val(),
      LdapUserBaseDn: $("#LdapUserBaseDn").val(),
      LdapUserSearchFilter: $("#LdapUserSearchFilter").val(),
      LdapUserAttributes: $("#LdapUserAttributes").val()
    }, "#AdLdapUserTestResult");
  });
  $('#TestUserLoginBtn').click(function(){
    testSettings("TestUserLogin", {
      TestLoginUser: $("#TestLoginUser").val(),
      TestLoginPass: $("#TestLoginPass").val(),
      UserViewProviderType: $("#UserViewProviderType").val(),
      AdDomainController: $("#AdDomainController").val(),
      LdapHostAddress: $("#LdapHostAddress").val(),
      LdapProtocolVersion: $("#LdapProtocolVersion").val() || "3",
      LdapBindDN: $("#LdapBindDN").val() || $("#AdBindUser").val(),
      LdapBindPassword: $("#LdapBindPassword").val(),
      AdBindUser: $("#AdBindUser").val(),
      AdBindPassword: $("#AdBindPassword").val(),
      LdapUserBaseDn: $("#LdapUserBaseDn").val(),
      LdapUserSearchFilter: $("#LdapUserSearchFilter").val(),
      LdapUserAttributes: $("#LdapUserAttributes").val()
    }, "#TestUserLoginResult");
  });

<?php if (true): ?>
  $('#AdDomainControllerDetect').click(function(){
      getSettings("AdDomainControllerDetect", {AdDomainName: $("#AdDomainName").val()}, "#AdDomainController");
  });

  $('#AdConnectionTest').click(function() {
    testSettings("AdConnection",
        {AdDomainController: $("#AdDomainController").val(),
         AdBindUser: $("#AdBindUser").val(), AdBindPassword: $("#AdBindPassword").val()},
        "#AdConnectionTestResult");
  });
<?php endif; ?>

});
</script>

<h1><?php Translate("Settings"); ?></h1>
<form method="post" action="settings.php?save=1">

<!-- Basics -->
<table class="datatable settings" id="tbl_basic">
  <colgroup>
    <col width="50%">
    <col width="50%">
  </colgroup>
  <thead>
    <tr>
      <th colspan="2"><?php Translate("Subversion authorization"); ?></th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><?php Translate("Subversion authorization file"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("SVNAuthFileEx"); ?></small></td>
      <td>
        <input type="text" name="SVNAuthFile" id="SVNAuthFile" value="<?php PrintStringValue("SVNAuthFile"); ?>">
        <input type="button" id="SVNAuthFileTest" value="<?php Translate("Test"); ?>">
        <span id="SVNAuthFileTestResult" style="display:none;"></span>
      </td>
    </tr>
  </tbody>
</table>
<br>

<!-- Provider settings -->
<table class="datatable settings" id="tbl_providers">
  <colgroup>
    <col width="50%">
    <col width="50%">
  </colgroup>
  <thead>
    <tr>
      <th colspan="2"><?php Translate("Data providers"); ?></th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><?php Translate("Web interface authentication"); ?></td>
      <td>
        <select name="AuthenticationStatus" id="AuthStatus">
          <option value="basic" <?php if (GetValue('AuthStatus') !== 'off') print('selected="selected"'); ?>><?php Translate("Enabled (Basic login with User provider)"); ?></option>
          <option value="off" <?php if (GetValue('AuthStatus') === 'off') print('selected="selected"'); ?>><?php Translate("Disabled (open access / no login)"); ?></option>
        </select>
        <small><?php Translate("Use Basic login backed by AD, LDAP or passwd provider."); ?></small>
      </td>
    </tr>
    <tr>
      <td><?php Translate("User view provider type:"); ?></td>
      <td>
        <select name="UserViewProviderType" id="UserViewProviderType">
          <?php foreach(GetArrayValue("userViewProviderTypes") as $t): ?>
          <option><?php print($t); ?></option>
          <?php endforeach; ?>
        </select>
      </td>
    </tr>
    <tr>
      <td><?php Translate("User edit provider type:"); ?></td>
      <td>
        <select name="UserEditProviderType" id="UserEditProviderType">
          <?php foreach(GetArrayValue("userEditProviderTypes") as $t): ?>
          <option><?php print($t); ?></option>
          <?php endforeach; ?>
        </select>
      </td>
    </tr>
    <tr>
      <td><?php Translate("Group view provider type:"); ?></td>
      <td>
        <select name="GroupViewProviderType" id="GroupViewProviderType">
          <?php foreach(GetArrayValue("groupViewProviderTypes") as $t): ?>
          <option><?php print($t); ?></option>
          <?php endforeach; ?>
        </select>
      </td>
    </tr>
    <tr>
      <td><?php Translate("Group edit provider type:"); ?></td>
      <td>
        <select name="GroupEditProviderType" id="GroupEditProviderType">
          <?php foreach(GetArrayValue("groupEditProviderTypes") as $t): ?>
          <option><?php print($t); ?></option>
          <?php endforeach; ?>
        </select>
      </td>
    </tr>
    <tr>
      <td><?php Translate("Repository view provider type:"); ?></td>
      <td>
        <select name="RepositoryViewProviderType" id="RepositoryViewProviderType">
          <?php foreach(GetArrayValue("repositoryViewProviderTypes") as $t): ?>
          <option><?php print($t); ?></option>
          <?php endforeach; ?>
        </select>
      </td>
    </tr>
    <tr>
      <td><?php Translate("Repository edit provider type:"); ?></td>
      <td>
        <select name="RepositoryEditProviderType" id="RepositoryEditProviderType">
          <?php foreach(GetArrayValue("repositoryEditProviderTypes") as $t): ?>
          <option><?php print($t); ?></option>
          <?php endforeach; ?>
        </select>
      </td>
    </tr>
  </tbody>
</table>
<br>

<!-- SVNUserFile -->
<table class="datatable settings" id="tbl_userfile">
  <colgroup>
    <col width="50%">
    <col width="50%">
  </colgroup>
  <thead>
    <tr>
      <th colspan="2"><?php Translate("User authentication"); ?></th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><?php Translate("User authentication file (SVNUserFile)"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("SVNUserFileEx"); ?></small></td>
      <td>
        <input type="text" name="SVNUserFile" id="SVNUserFile" value="<?php PrintStringValue("SVNUserFile"); ?>">
        <input type="button" id="SVNUserFileTest" value="<?php Translate("Test"); ?>">
        <span id="SVNUserFileTestResult" style="display:none;"></span>
      </td>
    </tr>
  </tbody>
</table>
<br>

<!-- SVNUserDigestFile -->
<table class="datatable settings" id="tbl_userdigestfile">
  <colgroup>
    <col width="50%">
    <col width="50%">
  </colgroup>
  <thead>
    <tr>
      <th colspan="2"><?php Translate("User digest authentication"); ?></th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><?php Translate("User authentication file (SVNUserDigestFile)"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("SVNUserDigestFileEx"); ?></small></td>
      <td>
        <input type="text" name="SVNUserDigestFile" id="SVNUserDigestFile" value="<?php PrintStringValue("SVNUserDigestFileEx"); ?>">
        <input type="button" id="SVNUserDigestFileTest" value="<?php Translate("Test"); ?>">
        <span id="SVNUserDigestFileTestResult" style="display:none;"></span>
      </td>
    </tr>
	<tr>
		<td><?php Translate("Digest realm"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("SVNDigestRealmEx"); ?></small></td>
		<td>
			<input type="text" name="SVNDigestRealm" id="SVNDigestRealm" value="<?php PrintStringValue("SVNDigestRealm"); ?>">
		</td>
	</tr>
  </tbody>
</table>
<br>

<!-- Subversion configuration -->
<table class="datatable settings" id="tbl_subversion">
  <colgroup>
    <col width="50%">
    <col width="50%">
  </colgroup>
  <thead>
    <tr>
      <th colspan="2"><?php Translate("Subversion settings"); ?></th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><?php Translate("Parent directory of the repositories (SVNParentPath)"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("SVNParentPathEx"); ?></small></td>
      <td>
        <input type="text" name="SVNParentPath" id="SVNParentPath" value="<?php PrintStringValue("SVNParentPath"); ?>">
        <input type="button" id="SVNParentPathTest" value="<?php Translate("Test"); ?>">
        <span id="SVNParentPathTestResult" style="display:none;"></span>
      </td>
    </tr>
    <tr>
      <td><?php Translate("Subversion client executable"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("SvnExecutableEx"); ?></small></td>
      <td>
        <input type="text" name="SvnExecutable" id="SvnExecutable" value="<?php PrintStringValue("SvnExecutable"); ?>">
        <input type="button" id="SvnExecutableTest" value="<?php Translate("Test"); ?>">
        <span id="SvnExecutableTestResult" style="display:none;"></span>
      </td>
    </tr>
    <tr>
      <td><?php Translate("Subversion admin executable"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("SvnAdminExecutableEx"); ?></small></td>
      <td>
        <input type="text" name="SvnAdminExecutable" id="SvnAdminExecutable" value="<?php PrintStringValue("SvnAdminExecutable"); ?>">
        <input type="button" id="SvnAdminExecutableTest" value="<?php Translate("Test"); ?>">
        <span id="SvnAdminExecutableTestResult" style="display:none;"></span>
      </td>
    </tr>
  </tbody>
</table>
<br>

<!-- LDAP connection -->
<table class="datatable settings" id="tbl_ldapconnection">
  <colgroup>
    <col width="50%">
    <col width="50%">
  </colgroup>
  <thead>
    <tr>
      <th colspan="2"><?php Translate("LDAP connection information"); ?></th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><?php Translate("Host address"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapHostAddressEx"); ?></small></td>
      <td><input type="text" name="LdapHostAddress" id="LdapHostAddress" value="<?php PrintStringValue("LdapHostAddress"); ?>"></td>
    </tr>
    <tr>
      <td><?php Translate("Protocol version"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapProtocolVersionEx"); ?></small></td>
      <td><input type="text" name="LdapProtocolVersion" id="LdapProtocolVersion" value="<?php PrintStringValue("LdapProtocolVersion"); ?>"></td>
    </tr>
    <tr>
      <td><?php Translate("Bind DN"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapBindDNEx"); ?></small></td>
      <td><input type="text" name="LdapBindDN" id="LdapBindDN" value="<?php PrintStringValue("LdapBindDN"); ?>"></td>
    </tr>
    <tr>
      <td><?php Translate("Bind password"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapBindPasswordEx"); ?></small></td>
      <td>
        <input type="password" name="LdapBindPassword" id="LdapBindPassword" value="" autocomplete="new-password" placeholder="<?php Translate("Leave blank to keep unchanged"); ?>">
        <input type="button" id="LdapConnectTest" value="<?php Translate("Test"); ?>">
        <span id="LdapConnectTestResult" style="display:none;"></span>
      </td>
    </tr>
  </tbody>
</table>
<br>

<!-- LDAP user provider -->
<table class="datatable settings" id="tbl_ldapuser">
  <colgroup>
    <col width="50%">
    <col width="50%">
  </colgroup>
  <thead>
    <tr>
      <th colspan="2"><?php Translate("LDAP user provider information"); ?></th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><?php Translate("Base DN"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapUserBaseDnEx"); ?></small></td>
      <td><input type="text" name="LdapUserBaseDn" id="LdapUserBaseDn" value="<?php PrintStringValue("LdapUserBaseDn"); ?>"></td>
    </tr>
    <tr>
      <td><?php Translate("Search filter"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapUserSearchFilterEx"); ?></small></td>
      <td><input type="text" name="LdapUserSearchFilter" id="LdapUserSearchFilter" value="<?php PrintStringValue("LdapUserSearchFilter"); ?>"></td>
    </tr>
    <tr>
      <td><?php Translate("Attributes"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapUserAttributesEx"); ?></small></td>
      <td>
        <input type="text" name="LdapUserAttributes" id="LdapUserAttributes" value="<?php PrintStringValue("LdapUserAttributes"); ?>">
        <input type="button" id="LdapUserTest" value="<?php Translate("Test"); ?>">
        <span id="LdapUserTestResult" style="display:none;"></span>
      </td>
    </tr>
  </tbody>
</table>
<br>

<!-- LDAP Group provider -->
<table class="datatable settings" id="tbl_ldapgroup">
  <colgroup>
    <col width="50%">
    <col width="50%">
  </colgroup>
  <thead>
    <tr>
      <th colspan="2"><?php Translate("LDAP group provider information"); ?></th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><?php Translate("Base DN"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapGroupBaseDnEx"); ?></small></td>
      <td><input type="text" name="LdapGroupBaseDn" id="LdapGroupBaseDn" value="<?php PrintStringValue("LdapGroupBaseDn"); ?>"></td>
    </tr>
    <tr>
      <td><?php Translate("Search filter"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapGroupSearchFilterEx"); ?></small></td>
      <td><input type="text" name="LdapGroupSearchFilter" id="LdapGroupSearchFilter" value="<?php PrintStringValue("LdapGroupSearchFilter"); ?>"></td>
    </tr>
    <tr>
      <td><?php Translate("Attributes"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapGroupAttributesEx"); ?></small></td>
      <td><input type="text" name="LdapGroupAttributes" id="LdapGroupAttributes" value="<?php PrintStringValue("LdapGroupAttributes"); ?>"></td>
    </tr>
    <tr>
      <td><?php Translate("Groups to user attribute"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapGroupsToUserAttributeEx"); ?></small></td>
      <td><input type="text" name="LdapGroupsToUserAttribute" id="LdapGroupsToUserAttribute" value="<?php PrintStringValue("LdapGroupsToUserAttribute"); ?>"></td>
    </tr>
    <tr>
      <td><?php Translate("Groups to user attribute value"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("LdapGroupsToUserAttributeValueEx"); ?></small></td>
      <td>
        <input type="text" name="LdapGroupsToUserAttributeValue" id="LdapGroupsToUserAttributeValue" value="<?php PrintStringValue("LdapGroupsToUserAttributeValue"); ?>">
        <input type="button" id="LdapGroupTest" value="<?php Translate("Test"); ?>">
        <span id="LdapGroupTestResult" style="display:none;"></span>
      </td>
    </tr>
  </tbody>
</table>
<br>

<?php if (true): ?>

<!-- AD connection -->
<table class="datatable settings" id="tbl_adconnection">
    <colgroup>
        <col width="50%">
        <col width="50%">
    </colgroup>
    <thead>
    <tr>
        <th colspan="2"><?php Translate("AD connection information"); ?></th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td><?php Translate("Domain name"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("AdDomainNameEx"); ?></small></td>
        <td><input type="text" name="AdDomainName" id="AdDomainName" value="<?php PrintStringValue("AdDomainName"); ?>"></td>
    </tr>
    <tr>
        <td><?php Translate("Domain controller"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("AdDomainControllerEx"); ?></small></td>
        <td>
            <input type="text" name="AdDomainController" id="AdDomainController" value="<?php PrintStringValue("AdDomainController"); ?>">
            <input type="button" id="AdDomainControllerDetect" value="<?php Translate("Detect"); ?>">
            <span id="AdDomainControllerDetectResult" style="display:none;"></span>
        </td>
    </tr>
    <tr>
        <td><?php Translate("Bind user"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("AdBindUserEx"); ?></small></td>
        <td><input type="text" name="AdBindUser" id="AdBindUser" value="<?php PrintStringValue("AdBindUser"); ?>"></td>
    </tr>
    <tr>
        <td><?php Translate("Bind password"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("AdBindPasswordEx"); ?></small></td>
        <td>
            <input type="password" name="AdBindPassword" id="AdBindPassword" value="" autocomplete="new-password" placeholder="<?php Translate("Leave blank to keep unchanged"); ?>">
            <input type="button" id="AdConnectionTest" value="<?php Translate("Test connection"); ?>">
            <input type="button" id="AdLdapUserTest" value="<?php Translate("Test AD users search"); ?>">
            <span id="AdConnectionTestResult" style="display:none;"></span>
            <span id="AdLdapUserTestResult" style="display:none;"></span>
        </td>
    </tr>
    </tbody>
</table>
<br>

<!-- AD Group provider -->
<table class="datatable settings" id="tbl_adgroup">
    <colgroup>
        <col width="50%">
        <col width="50%">
    </colgroup>
    <thead>
    <tr>
        <th colspan="2"><?php Translate("AD group provider information"); ?></th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td><?php Translate("Filter"); ?><br><small><b><?php Translate("Example"); ?>:</b> <?php PrintStringValue("AdGroupFilterEx"); ?></small></td>
        <td><input type="text" name="AdGroupFilter" id="AdGroupFilter" value="<?php PrintStringValue("AdGroupFilter"); ?>"></td>
    </tr>
    <tr>
        <td><?php Translate("Strict mode"); ?><br><small><?php Translate("Strict mode explanation"); ?></small></td>
        <td><input type="checkbox" name="AdGroupStrictMode" id="AdGroupStrictMode" <?php if (GetBoolValue("AdGroupStrictMode")) { echo "checked"; }; ?>></td>
    </tr>
    </tbody>
</table>
<br>

<?php endif; ?>

<!-- Third-party login test & preset presets -->
<table class="datatable settings" id="tbl_ad_login_test">
  <colgroup><col width="50%"><col width="50%"></colgroup>
  <thead><tr><th colspan="2"><?php Translate("Test AD / LDAP user login (without changing session)"); ?></th></tr></thead>
  <tbody>
    <tr>
      <td><?php Translate("Test username and password"); ?><br><small><?php Translate("Checks a user credential against the AD/LDAP settings above. Password is never stored."); ?></small></td>
      <td>
        <input type="text" id="TestLoginUser" placeholder="<?php Translate("Username"); ?>" style="width:30%;">
        <input type="password" id="TestLoginPass" placeholder="<?php Translate("Password"); ?>" autocomplete="new-password" style="width:30%;">
        <input type="button" id="TestUserLoginBtn" value="<?php Translate("Test login"); ?>">
        <div id="TestUserLoginResult" style="display:none; margin-top:6px;"></div>
      </td>
    </tr>
  </tbody>
</table>
<br>

<!-- Advanced auth, sync and GUI flags moved from config.ini -->
<div id="AutoRemoveWarningText" style="display:none;"><?php Translate("Danger: enabling this option will delete direct permissions of users/groups not found in the directory during the next synchronization. Confirm?"); ?></div>
<table class="datatable settings" id="tbl_advanced_auth_gui">
  <colgroup><col width="42%"><col width="58%"></colgroup>
  <thead><tr><th colspan="2"><?php Translate("Advanced authentication, synchronization and repository permissions"); ?></th></tr></thead>
  <tbody>
    <tr>
      <td><?php Translate("LDAP user/group cache enabled (Ldap.CacheEnabled)"); ?><br><small><?php Translate("Example"); ?>: true（当前值：<?php print(GetBoolValue('LdapCacheEnabled') ? 'true' : 'false'); ?>）</small></td>
      <td><input type="checkbox" name="LdapCacheEnabled" id="LdapCacheEnabled" value="1" <?php if (GetBoolValue('LdapCacheEnabled')) print('checked="checked"'); ?> /> <?php Translate("Enable caching provider"); ?></td>
    </tr>
    <tr>
      <td><?php Translate("LDAP cache file path (Ldap.CacheFile)"); ?><br><small><?php Translate("Example"); ?>: ./data/ldap.cache.json（<?php Translate("Saved current value"); ?>: <?php print(AdminUiHelper::h(GetValue('LdapCacheFile'))); ?>）</small></td>
      <td><input type="text" name="LdapCacheFile" id="LdapCacheFile" value="<?php print(AdminUiHelper::h(GetValue('LdapCacheFile'))); ?>" size="45" /></td>
    </tr>
    <tr>
      <td><strong style="color:#c62828;"><?php Translate("Auto-remove unknown users (Update:ldap.AutoRemoveUsers)"); ?></strong><br><small style="color:#c62828;"><?php Translate("Warning: enabling will remove direct permissions of unknown users from the authz file during synchronization."); ?></small><br><small><?php Translate("Example"); ?>: false（<?php Translate("Saved current value"); ?>: <?php print(GetBoolValue('AutoRemoveUsers') ? 'true' : 'false'); ?>）</small></td>
      <td><input type="checkbox" name="AutoRemoveUsers" id="AutoRemoveUsers" value="1" <?php if (GetBoolValue('AutoRemoveUsers')) print('checked="checked"'); ?> /> <?php Translate("Enable auto-remove of unknown users"); ?></td>
    </tr>
    <tr>
      <td><strong style="color:#c62828;"><?php Translate("Auto-remove unknown groups (Update:ldap.AutoRemoveGroups)"); ?></strong><br><small style="color:#c62828;"><?php Translate("Warning: enabling will remove direct permissions of unknown groups from the authz file during synchronization."); ?></small><br><small><?php Translate("Example"); ?>: false（<?php Translate("Saved current value"); ?>: <?php print(GetBoolValue('AutoRemoveGroups') ? 'true' : 'false'); ?>）</small></td>
      <td><input type="checkbox" name="AutoRemoveGroups" id="AutoRemoveGroups" value="1" <?php if (GetBoolValue('AutoRemoveGroups')) print('checked="checked"'); ?> /> <?php Translate("Enable auto-remove of unknown groups"); ?></td>
    </tr>
    <tr>
      <td><?php Translate("LDAP display name format (Users:ldap.DisplayNameFormat)"); ?><br><small><?php Translate("Example"); ?>: %givenName %sn (%sAMAccountName)（<?php Translate("Saved current value"); ?>: <?php print(AdminUiHelper::h(GetValue('DisplayNameFormat') !== '' ? GetValue('DisplayNameFormat') : '(empty)')); ?>）</small></td>
      <td><input type="text" name="DisplayNameFormat" id="DisplayNameFormat" value="<?php print(AdminUiHelper::h(GetValue('DisplayNameFormat'))); ?>" placeholder="%givenName %sn (%sAMAccountName)" size="40" /></td>
    </tr>
    <tr>
      <td><?php Translate("Allow repository deletion via GUI (GUI.RepositoryDeleteEnabled)"); ?><br><small><?php Translate("Example"); ?>: false（<?php Translate("Saved current value"); ?>: <?php print(GetBoolValue('RepositoryDeleteEnabled') ? 'true' : 'false'); ?>）</small></td>
      <td><input type="checkbox" name="RepositoryDeleteEnabled" id="RepositoryDeleteEnabled" value="1" <?php if (GetBoolValue('RepositoryDeleteEnabled')) print('checked="checked"'); ?> /></td>
    </tr>
    <tr>
      <td><?php Translate("Allow repository dump via GUI (GUI.RepositoryDumpEnabled)"); ?><br><small><?php Translate("Example"); ?>: false（<?php Translate("Saved current value"); ?>: <?php print(GetBoolValue('RepositoryDumpEnabled') ? 'true' : 'false'); ?>）</small></td>
      <td><input type="checkbox" name="RepositoryDumpEnabled" id="RepositoryDumpEnabled" value="1" <?php if (GetBoolValue('RepositoryDumpEnabled')) print('checked="checked"'); ?> /></td>
    </tr>
    <tr>
      <td><?php Translate("Allow data synchronization via GUI (GUI.AllowUpdateByGui)"); ?><br><small><?php Translate("Example"); ?>: true（<?php Translate("Saved current value"); ?>: <?php print(GetBoolValue('AllowUpdateByGui') ? 'true' : 'false'); ?>）</small></td>
      <td><input type="checkbox" name="AllowUpdateByGui" id="AllowUpdateByGui" value="1" <?php if (GetBoolValue('AllowUpdateByGui')) print('checked="checked"'); ?> /></td>
    </tr>
    <tr>
      <td><?php Translate("Trust HTTP proxy auth header (Common.HttpProxyAuth)"); ?><br><small><?php Translate("Example"); ?>: false（<?php Translate("Saved current value"); ?>: <?php print(GetBoolValue('HttpProxyAuth') ? 'true' : 'false'); ?>）— <?php Translate("Only enable behind a trusted reverse proxy (reads X-Forwarded-User / REMOTE_USER)."); ?></small></td>
      <td><input type="checkbox" name="HttpProxyAuth" id="HttpProxyAuth" value="1" <?php if (GetBoolValue('HttpProxyAuth')) print('checked="checked"'); ?> /></td>
    </tr>
  </tbody>
</table>
<br>

<a href="authdiag.php" class="button" style="margin-right:10px;"><?php Translate("Open authentication diagnostics"); ?></a>
<input type="submit" value="<?php Translate("Save configuration"); ?>">

</form>

<?php GlobalFooter(); ?>