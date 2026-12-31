<?php GlobalHeader(); $D = GetValue('Diag'); $L = $D['live']; ?>
<h1><?php Translate("Authentication diagnostics"); ?></h1>
<p class="hdesc"><?php Translate("Live read-only diagnostics of the effective web login chain, LDAP bind, directory search and cache status. Passwords are always masked."); ?></p>

<table class="datatable settings" style="margin-bottom:16px;">
  <colgroup><col width="32%"><col width="68%"></colgroup>
  <thead><tr><th colspan="2"><?php Translate("Effective provider configuration"); ?></th></tr></thead>
  <tbody>
    <tr><td><code>Engine:Providers.AuthenticationStatus</code></td><td><b><?php print(AdminUiHelper::h($D['auth_status'])); ?></b></td></tr>
    <?php foreach ($D['providers'] as $k => $v) : ?>
    <tr><td><code><?php print(AdminUiHelper::h($k)); ?></code></td><td><b><?php print(AdminUiHelper::h($v)); ?></b></td></tr>
    <?php endforeach; ?>
  </tbody>
</table>

<table class="datatable settings" style="margin-bottom:16px;">
  <colgroup><col width="32%"><col width="68%"></colgroup>
  <thead><tr><th colspan="2"><?php Translate("Actual binding chain used at runtime"); ?></th></tr></thead>
  <tbody>
    <tr>
      <td><?php Translate("Chain analysis"); ?></td>
      <td>
        <ul style="margin:0;padding-left:18px;">
          <?php foreach ($D['chain']['explainer'] as $line) : ?><li><?php print(AdminUiHelper::h($line)); ?></li><?php endforeach; ?>
        </ul>
      </td>
    </tr>
    <tr><td><?php Translate("LDAP host actually bound"); ?></td><td><code><?php print(AdminUiHelper::h($D['chain']['host_address'])); ?></code> (v<?php print(AdminUiHelper::h($D['chain']['protocol_version'])); ?>)</td></tr>
    <tr><td>BindDN</td><td><code><?php print(AdminUiHelper::h($D['chain']['bind_dn'])); ?></code></td></tr>
    <tr><td>BindPassword</td><td><code><?php print(AdminUiHelper::h($D['chain']['bind_password_masked'])); ?></code></td></tr>
    <tr><td>[Users:ldap] BaseDN / Filter</td><td><code><?php print(AdminUiHelper::h($D['chain']['users_base_dn'])); ?></code><br><code><?php print(AdminUiHelper::h($D['chain']['users_search_filter'])); ?></code></td></tr>
    <tr><td>[Groups:ldap] BaseDN / Filter</td><td><code><?php print(AdminUiHelper::h($D['chain']['groups_base_dn'])); ?></code><br><code><?php print(AdminUiHelper::h($D['chain']['groups_search_filter'])); ?></code></td></tr>
    <tr><td>FOUND_LIBRARY_ADLDAP</td><td><b><?php print(!empty($D['chain']['adldap_library_present']) ? 'true' : 'false'); ?></b> (src/adLDAP.php: <?php print(!empty($D['chain']['adldap_file_exists']) ? 'exists' : 'missing'); ?>)</td></tr>
    <tr><td><?php Translate("Apache SVN repository auth note"); ?></td><td><small><?php print(AdminUiHelper::h($D['chain']['apache_auth_note'])); ?></small></td></tr>
  </tbody>
</table>

<?php $AD = $D['adldap'] ?? null; if ($AD !== null) : ?>
<table class="datatable settings" style="margin-bottom:16px;">
  <colgroup><col width="32%"><col width="68%"></colgroup>
  <thead><tr><th colspan="2"><?php Translate("adLDAP library live probe (using [Ad] section, password masked)"); ?></th></tr></thead>
  <tbody>
    <tr><td>[Ad] DomainName / DomainController</td><td><code><?php print(AdminUiHelper::h($AD['domain_name'])); ?></code> / <code><?php print(AdminUiHelper::h($AD['domain_controller'])); ?></code></td></tr>
    <tr><td>[Ad] BindUser</td><td><code><?php print(AdminUiHelper::h($AD['bind_user'])); ?></code></td></tr>
    <tr><td>[Groups:ad] Filter / StrictMode</td><td><code><?php print(AdminUiHelper::h($AD['group_filter'])); ?></code> / <b><?php print($AD['strict_mode'] ? 'true' : 'false'); ?></b></td></tr>
    <tr><td>adLDAP Bind</td>
      <td><?php if ($AD['construct_ok']) : ?>
        <b style="color:#2e7d32;">SUCCESS</b> — BaseDN: <code><?php print(AdminUiHelper::h($AD['base_dn'])); ?></code>
      <?php else : ?>
        <b style="color:#c62828;">FAILED</b> <code><?php print(AdminUiHelper::h($AD['error'])); ?></code>
      <?php endif; ?></td></tr>
    <?php if ($AD['construct_ok']) : ?>
    <tr><td>adLDAP <?php Translate("User search result"); ?></td>
      <td><?php Translate("Found"); ?> <b><?php print((int)$AD['user_count']); ?></b> <?php Translate("users"); ?>.
        <br><small><?php Translate("Samples"); ?>: <?php print(AdminUiHelper::h(implode(', ', $AD['user_samples']))); ?></small></td></tr>
    <tr><td>adLDAP <?php Translate("Group search result"); ?></td>
      <td><?php Translate("Found"); ?> <b><?php print((int)$AD['group_count']); ?></b> <?php Translate("groups"); ?>.
        <br><small><?php Translate("Samples"); ?>: <?php print(AdminUiHelper::h(implode(', ', $AD['group_samples']))); ?></small>
        <br><small>Base: <code><?php print(AdminUiHelper::h($AD['group_base'])); ?></code> Filter: <code><?php print(AdminUiHelper::h($AD['group_ldap_filter'])); ?></code></small></td></tr>
    <?php endif; ?>
  </tbody>
</table>
<?php endif; ?>

<?php if ($L !== null) : ?>
<table class="datatable settings" style="margin-bottom:16px;">
  <colgroup><col width="32%"><col width="68%"></colgroup>
  <thead><tr><th colspan="2"><?php Translate("Live connection and bind test (run now against saved config)"); ?></th></tr></thead>
  <tbody>
    <tr>
      <td><?php Translate("Connect"); ?></td>
      <td><?php print($L['connect_ok'] ? '<b style="color:#2e7d32;">OK</b>' : '<b style="color:#c62828;">FAIL</b> ' . AdminUiHelper::h($L['connect_error'])); ?></td>
    </tr>
    <tr>
      <td>LDAP Bind</td>
      <td><?php print($L['bind_ok'] ? '<b style="color:#2e7d32;">SUCCESS</b>' : '<b style="color:#c62828;">FAILED</b> <code>' . AdminUiHelper::h($L['bind_error']) . '</code>'); ?></td>
    </tr>
    <tr>
      <td><?php Translate("User search result"); ?></td>
      <td>
        <?php if ($L['user_search'] && $L['user_search']['ok']) : ?>
          <?php Translate("Found"); ?> <b><?php print((int)$L['user_search']['count']); ?></b> <?php Translate("users"); ?>.
          <br><small><?php Translate("Samples"); ?>: <?php print(AdminUiHelper::h(implode(', ', $L['user_search']['samples']))); ?></small>
          <br><small><?php Translate("Base / Filter"); ?>: <code><?php print(AdminUiHelper::h($L['user_search']['base'])); ?></code> <code><?php print(AdminUiHelper::h($L['user_search']['filter'])); ?></code></small>
        <?php else : ?>
          <span style="color:#c62828;"><?php Translate("Search failed"); ?>: <?php print(AdminUiHelper::h($L['user_search']['error'] ?? 'n/a')); ?></span>
        <?php endif; ?>
      </td>
    </tr>
    <tr>
      <td><?php Translate("Group search result"); ?></td>
      <td>
        <?php if ($L['group_search'] && $L['group_search']['ok']) : ?>
          <?php Translate("Found"); ?> <b><?php print((int)$L['group_search']['count']); ?></b> <?php Translate("groups"); ?>.
          <br><small><?php Translate("Samples"); ?>: <?php print(AdminUiHelper::h(implode(', ', $L['group_search']['samples']))); ?></small>
          <br><small><?php Translate("Base / Filter"); ?>: <code><?php print(AdminUiHelper::h($L['group_search']['base'])); ?></code> <code><?php print(AdminUiHelper::h($L['group_search']['filter'])); ?></code></small>
        <?php else : ?>
          <span style="color:#c62828;"><?php Translate("Search failed"); ?>: <?php print(AdminUiHelper::h($L['group_search']['error'] ?? 'n/a')); ?></span>
        <?php endif; ?>
      </td>
    </tr>
  </tbody>
</table>
<?php endif; ?>

<table class="datatable settings" style="margin-bottom:16px;">
  <colgroup><col width="32%"><col width="68%"></colgroup>
  <thead><tr><th colspan="2"><?php Translate("LDAP cache status (Ldap.CacheEnabled / CacheFile)"); ?></th></tr></thead>
  <tbody>
    <tr><td><?php Translate("Cache enabled"); ?></td><td><b><?php print(!empty($D['cache']['enabled']) ? 'true' : 'false'); ?></b> <?php if ($D['cache']['note'] !== '') : ?><br><small style="color:#b26a00;"><?php print(AdminUiHelper::h($D['cache']['note'])); ?></small><?php endif; ?></td></tr>
    <tr><td><?php Translate("Cache file"); ?></td><td><code><?php print(AdminUiHelper::h($D['cache']['file'])); ?></code></td></tr>
    <tr><td><?php Translate("Cache file status"); ?></td>
      <td><?php if ($D['cache']['exists']) : ?>
        <?php Translate("Exists"); ?>, <?php print((int)$D['cache']['size']); ?> bytes, <?php Translate("Last updated"); ?>: <b><?php print(AdminUiHelper::h($D['cache']['mtime'])); ?></b> (<?php print((int)$D['cache']['mtime_age_sec']); ?>s <?php Translate("ago"); ?>), <?php print($D['cache']['readable'] ? 'readable' : 'NOT readable'); ?>
      <?php else : ?>
        <?php Translate("Cache file does not exist yet (created on first LDAP sync update when CacheEnabled=true and provider=ldap)."); ?>
      <?php endif; ?></td>
    </tr>
  </tbody>
</table>

<?php $A = GetValue('ApacheSummary'); if ($A['exists']) : ?>
<table class="datatable settings">
  <thead><tr><th><?php Translate("Effective Apache mod_dav_svn settings (/etc/httpd/conf.d/subversion.conf, password masked)"); ?></th></tr></thead>
  <tbody><tr><td><pre style="margin:0; white-space:pre-wrap;"><?php foreach ($A['lines'] as $ln) print(AdminUiHelper::h($ln) . "\n"); ?></pre></td></tr></tbody>
</table>
<?php endif; ?>

<p><a href="settings.php"><?php Translate("Back to Settings"); ?></a></p>
<?php GlobalFooter(); ?>
