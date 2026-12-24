<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
define('IS_ADMIN_FLAG', true);
class base {}
$includes = __DIR__ . '/../files/zc_plugins/PluginHealthGuard/v1.1.1/admin/includes';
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
    foreach (['Repeated' => 'class Broken { public public function example() {} }', 'Legacy' => 'function convert($v) { return (integer)$v; }'] as $key => $code) {
        mkdir("$root/$key/v1.0", 0755, true);
        file_put_contents("$root/$key/v1.0/manifest.php", "<?php $code return ['pluginVersion'=>'v1.0'];");
    }
    $cases = [
        'closeimport' => 'use Foo\Bar ?><?php echo 1; class C {}',
        'closenamespace' => 'namespace Foo ?><?php echo 1; class C {}',
        'importonly' => 'use Foo\Bar ?><?php class C {}',
        'octal' => 'function f(){return "\400";}',
        'encoding' => 'declare(encoding="UTF-8"); defined("IS_ADMIN_FLAG") || exit;',
        'samplewarning' => 'defined("IS_ADMIN_FLAG") || exit; echo "\400"; //' . str_repeat('x', 70000),
        'bad0' => 'class Broken0 { public public function example() {} }',
        'bad1' => 'class Broken1 { public private function example() {} }',
        'bad2' => 'class Broken2 { abstract abstract function example() {} }',
        'bad3' => 'class Broken3 { static static function example() {} }',
        'bad4' => 'class Broken4 { final abstract function example() {} }',
        'bad5' => 'final abstract class Broken5 {}',
        'bad6' => 'class Bad {',
        'guardedbad' => 'defined(\'IS_ADMIN_FLAG\') || exit; class Broken {public public function f(){}}',
        'oldcast' => 'function convert($v) { return (integer)$v; }',
        'literal' => 'function txt($v){ return "{$v}{"; } echo 1;',
        'nested' => 'namespace Shop; use Foo\\{Bar, Baz}; final class Safe { function f($x){ return "{$x}{"; } }',
        'top' => 'declare(strict_types=1); namespace Shop; use Foo\\Bar; echo 3;',
        'namespaced' => 'declare(strict_types=1); namespace Example; use Foo\\Bar; final class Only {}',
        'bracket' => 'namespace Shop { use Foo\\Bar; class Test {} }',
        'after' => 'namespace Shop { class Test {} echo 4; }',
        'inline' => 'class Test {} ?>Content',
        'closure' => '(function(){echo 5;})();',
        'anonymous' => 'new class {};',
        'later' => 'echo 4;',
        'plaincast' => 'echo (integer) 9;',
        'safe' => 'if (!defined("IS_ADMIN_FLAG")) exit; echo (integer)1;',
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
    foreach ([65535, 65536, 65537] as $size) {
        foreach (['octal' => 'echo "\400";', 'encoding' => 'declare(encoding="UTF-8");'] as $type => $code) {
            $source = "<?php " . $code . ' defined("IS_ADMIN_FLAG") || exit; //';
            file_put_contents("$catalog/$type$size.php", str_pad($source, $size, 'x'));
        }
    }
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
    // Compile warnings bypass set_error_handler. Inspect the actual PHP log.
    $log = "$root/scan.log";
    ini_set('log_errors', '1');
    ini_set('error_log', $log);
    error_reporting(E_ALL);
    error_log('logging probe');
    verify(is_file($log) && filesize($log) > 0, 'Logging unavailable');
    unlink($log);
    $levelBeforeScan = error_reporting();
    $report = (new PluginHealthGuardScanner($root, $installed))->scan();
    verify(error_reporting() === $levelBeforeScan, 'Changed PHP error level');
    try {
        trigger_error('handler probe', E_USER_WARNING);
        verify(false, 'Error handler was not restored');
    } catch (RuntimeException $e) {
        verify($e->getMessage() === 'handler probe', 'Changed PHP error handler');
    }
    restore_error_handler();
    ini_restore('error_log');
    clearstatcache();
    verify(!is_file($log), 'Unexpected scan log ' . (is_file($log) ? file_get_contents($log) : ''));
    $titles = [];
    $guards = [];
    $invalid = [];
    foreach ($report['findings'] as $finding) {
        if (!isset($finding['plugin'])) {
            continue;
        }
        if ($finding['title'] === 'Invalid catalog PHP') {
            verify($finding['severity'] === 'critical' && $finding['plugin'] === 'Good', 'Invalid catalog attribution');
            $invalid[] = $finding['file'];
        }
        $key = $finding['plugin'];
        verify(strpos($finding['detail'], $key) !== false, 'Missing name ' . $key);
        $titles[$key][$finding['title']] = $finding['severity'];
        if ($finding['title'] === 'PHP direct-access guard not detected') {
            $guards[] = basename($finding['file'], '.php');
        }
    }
    sort($invalid);
    $expected = array_map(static fn($i) => "catalog/bad$i.php", range(0, 6));
    $expected[] = 'catalog/guardedbad.php';
    verify($invalid === $expected, 'Broken catalog files ' . implode(',', $invalid));
    verify($titles['Repeated']['Invalid manifest syntax'] === 'critical', 'Repeated modifier in manifest');
    verify(!isset($titles['Legacy']['Invalid manifest syntax']), 'Legacy manifest cast');
    sort($guards);
    verify($guards === ['after', 'anonymous', 'closeimport', 'closenamespace', 'closure', 'comment', 'inline', 'large', 'later', 'literal', 'mixed', 'partial', 'plaincast', 'top'], 'Guard checks ' . implode(',', $guards));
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
