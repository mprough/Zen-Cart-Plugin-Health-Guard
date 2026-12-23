<?php
declare(strict_types=1);
if (!defined('IS_ADMIN_FLAG') || IS_ADMIN_FLAG !== true) { exit; }

class zcObserverPluginHealthGuard extends base
{
    public function __construct()
    {
        // Admin language overrides have loaded by this point.
        if (!defined('BOX_TOOLS_PLUGIN_HEALTH_GUARD')) { define('BOX_TOOLS_PLUGIN_HEALTH_GUARD', 'Plugin Health Guard'); }
        if (!empty($_SESSION['admin_id']) && defined('PLUGIN_HEALTH_GUARD_VERSION')) {
            require dirname(__DIR__, 2) . '/functions/extra_functions/plugin_health_guard_menu.php';
        }
    }
}
