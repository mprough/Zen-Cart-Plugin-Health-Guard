<?php
namespace Zencart\PluginSupport {
    class ScriptedInstaller
    {
        public $commands = [];
        protected function executeInstallerSql($sql) { $this->commands[] = $sql; }
        public function run($method) { return $this->$method(); }
    }
}
namespace {
    define('IS_ADMIN_FLAG', true);
    define('TABLE_ADMIN_PAGES', 'qa_pages');
    define('TABLE_ADMIN_PAGES_TO_PROFILES', 'qa_grants');
    define('TABLE_CONFIGURATION', 'qa_config');
    class base {}
    $pages = [];
    $writes = 0;
    function zen_page_key_exists($key) { return isset($GLOBALS['pages'][$key]); }
    function zen_register_admin_page($key, $label, $file, $params, $menu, ...$args) {
        $GLOBALS['pages'][$key] = $menu;
        ++$GLOBALS['writes'];
    }
    function verify($ok, $name) { if (!$ok) { throw new RuntimeException($name); } }
    $root = dirname(__DIR__) . '/files/zc_plugins/PluginHealthGuard/v1.0.10';
    require $root . '/Installer/ScriptedInstaller.php';
    require $root . '/admin/includes/classes/observers/auto.plugin_health_guard.php';
    $installer = new ScriptedInstaller();
    verify($installer->run('executeInstall'), 'install');
    verify($installer->run('executeUpgrade') && $writes === 1, 'duplicate registration');
    $pages = [];
    new zcObserverPluginHealthGuard();
    verify(!$pages, 'no menu repair before login');
    $_SESSION['admin_id'] = 1;
    new zcObserverPluginHealthGuard();
    verify(!$pages, 'no repair without installation marker');
    define('PLUGIN_HEALTH_GUARD_VERSION', '1.0.10');
    new zcObserverPluginHealthGuard();
    new zcObserverPluginHealthGuard();
    verify($writes === 2 && $pages['pluginHealthGuard'] === 'tools', 'repair once');
    $installer->commands = [];
    verify($installer->run('executeUninstall'), 'uninstall');
    verify(in_array("DELETE FROM qa_grants WHERE page_key = 'pluginHealthGuard'", $installer->commands, true), 'remove only the plugin grants');
    echo "Lifecycle checks passed.\n";
}
