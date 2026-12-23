<?php
declare(strict_types=1);
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
return [
    'pluginVersion' => 'v1.0.10',
    'pluginName' => 'Zen Cart Plugin Health Guard',
    'pluginDescription' => 'Read-only health and safety checks for encapsulated plugins and their PHP runtime.',
    'pluginAuthor' => 'Melanie Prough, PRO-Webs.net',
    'pluginId' => 2457,
    'zcVersions' => ['v210', 'v211', 'v220', 'v221', 'v222', 'v223'],
    'changelog' => 'https://github.com/mprough/Zen-Cart-Plugin-Health-Guard/blob/main/CHANGELOG.md',
    'github_repo' => 'https://github.com/mprough/Zen-Cart-Plugin-Health-Guard',
    'supportThread' => 'https://www.zen-cart.com/threads/207587',
    'pluginGroups' => [],
];
