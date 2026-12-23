<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
define('IS_ADMIN_FLAG', true);
class base {}
$includes = __DIR__ . '/../files/zc_plugins/PluginHealthGuard/v1.0.10/admin/includes';
require $includes . '/classes/PluginHealthGuardScanner.php';
require $includes . '/functions/extra_functions/plugin_health_guard_menu.php';
function verify(bool $ok, string $case): void
{
    if (!$ok) {
        throw new RuntimeException($case);
    }
}
verify(!defined('BOX_TOOLS_PLUGIN_HEALTH_GUARD'), 'Premature menu definition');
if (in_array('--translated', $argv, true)) {
    define('BOX_TOOLS_PLUGIN_HEALTH_GUARD', 'Translated');
}
require $includes . '/classes/observers/auto.plugin_health_guard.php';
new zcObserverPluginHealthGuard();
verify(BOX_TOOLS_PLUGIN_HEALTH_GUARD === (in_array('--translated', $argv, true) ? 'Translated' : 'Plugin Health Guard'), 'Menu label');

$root = sys_get_temp_dir() . '/phg-' . bin2hex(random_bytes(8));
$installed = [
    'Gone' => ['status' => 2, 'version' => 'v2.0'],
    'Inactive' => ['status' => 2, 'version' => 'v2.0'],
    'Active' => ['status' => 1, 'version' => 'v2.0'],
    'Missing' => ['status' => 1, 'version' => 'v2.0'],
    'Branch' => ['status' => 1, 'version' => 'custom'],
];
mkdir($root);
try {
    foreach (['Good/docs', 'Good/assets', 'Good/v1.0/catalog', 'Only/docs', 'Branch/custom', 'Inactive/v1.0', 'Active/v1.0', 'Manifest/custom', 'Invalid/v1.0', 'Constant/v1.0', 'Expression/v1.0', 'Mismatch/v1.0', 'Empty/v1.0'] as $folder) {
        mkdir("$root/$folder", 0755, true);
    }
    foreach (['Good', 'Inactive', 'Active', 'Invalid', 'Constant', 'Expression', 'Mismatch'] as $plugin) {
        $values = ['Invalid' => '!', 'Constant' => 'V', 'Expression' => "'v1.' . MAJOR", 'Mismatch' => "'v1.1'"];
        $value = $values[$plugin] ?? "'v1.0'";
        file_put_contents("$root/$plugin/v1.0/manifest.php", "<?php return ['pluginVersion' => $value];");
    }
    file_put_contents("$root/Manifest/custom/manifest.php", "<?php return ['pluginVersion'=>'custom'];");
    $catalog = "$root/Good/v1.0/catalog";
    $cases = [
        'qualified' => "if (!\\defined('IS_ADMIN_FLAG')) exit;",
        'plain' => "if (!defined('IS_ADMIN_FLAG')) exit;",
        'endpoint' => "require DIR_FS_CATALOG . 'includes/application_top.php';",
        'class' => 'final class Test { public function run() { echo 1; } }',
        'function' => 'function test() { return 1; }',
        'mixed' => 'class Example {} echo 1;',
        'comment' => "/* defined('IS_ADMIN_FLAG') */ echo 1;",
        'large' => '/*' . str_repeat('a', 70000) . '*/ echo 1;',
        'partial' => 'class Example { /*' . str_repeat('a', 70000) . '*/ } echo 1;',
    ];
    foreach ($cases as $name => $body) {
        file_put_contents("$catalog/$name.php", "<?php " . $body);
    }
    if (PHP_OS_FAMILY !== 'Windows') {
        symlink("$root/Good", "$root/Link");
        symlink("$root/Good/v1.0", "$root/Good/v9.0");
        symlink("$catalog/class.php", "$catalog/link.php");
        chmod("$catalog/plain.php", 0666);
        chmod($catalog, 0777);
    }
    set_error_handler(static function ($level, $message) {
        if (error_reporting() & $level) {
            throw new RuntimeException($message);
        }
        return false;
    });
    $report = (new PluginHealthGuardScanner($root, $installed))->scan();
    restore_error_handler();
    $titles = [];
    $guards = [];
    foreach ($report['findings'] as $finding) {
        if (!isset($finding['plugin'])) {
            continue;
        }
        $key = $finding['plugin'];
        verify(strpos($finding['detail'], $key) !== false, 'Missing name ' . $key);
        $titles[$key][$finding['title']] = $finding['severity'];
        if ($finding['title'] === 'PHP direct-access guard not detected') {
            $guards[] = basename($finding['file'], '.php');
        }
    }
    sort($guards);
    verify($guards === ['comment', 'large', 'mixed', 'partial'], 'Guard checks ' . implode(',', $guards));
    verify(!isset($titles['Good']['Manifest missing']), 'Unrelated directories');
    verify(!isset($titles['Only']['Manifest missing']) && isset($titles['Only']['No version directory']), 'Only docs');
    verify(!isset($titles['Manifest']['No version directory']), 'Custom version with manifest');
    verify(!isset($titles['Invalid']['Manifest version unreadable']), 'Duplicate syntax error');
    foreach (['Inactive', 'Gone'] as $key) {
        verify($titles[$key]['Disabled version missing'] === 'warning', $key);
    }
    foreach (['Constant', 'Expression'] as $key) {
        verify($titles[$key]['Manifest version unreadable'] === 'warning' && !isset($titles[$key]['Manifest version mismatch']), $key);
    }
    foreach (['Empty' => 'Manifest missing', 'Branch' => 'Manifest missing', 'Active' => 'Active version missing', 'Missing' => 'Installed folder missing', 'Invalid' => 'Invalid manifest syntax', 'Mismatch' => 'Manifest version mismatch'] as $key => $title) {
        verify($titles[$key][$title] === 'critical', $key);
    }
    if (PHP_OS_FAMILY !== 'Windows') {
        verify(isset($titles['Link']['Linked plugin folder']), 'Plugin symlink');
        foreach (['Linked version folder', 'World-writable directory', 'World-writable PHP file', 'Symbolic link found'] as $title) {
            verify(isset($titles['Good'][$title]), $title);
        }
    }
    echo 'PASS ' . PHP_VERSION . ' ' . BOX_TOOLS_PLUGIN_HEALTH_GUARD . PHP_EOL;
} finally {
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) {
        $item->isLink() || !$item->isDir() ? unlink($item->getPathname()) : rmdir($item->getPathname());
    }
    rmdir($root);
}
