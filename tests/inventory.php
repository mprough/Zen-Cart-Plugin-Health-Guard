<?php
require __DIR__ . '/../files/zc_plugins/PluginHealthGuard/v1.0.10/admin/includes/classes/PluginHealthGuardScanner.php';
$dir = sys_get_temp_dir() . '/inventory-' . bin2hex(random_bytes(9));
$target = $dir . '/Demo/v1';
mkdir($target . '/catalog', 0700, true);
file_put_contents($target . '/manifest.php', '<?php /* "pluginVersion"=>"bad" */ return ["pluginVersion"=>"v1"];');
file_put_contents($target . '/catalog/one.php', '<?php /* defined("IS_ADMIN_FLAG") */ echo 1;');
file_put_contents($target . '/catalog/two.php', '<?php if (!defined ( "IS_ADMIN_FLAG" )) exit;');
$links = PHP_OS_FAMILY !== 'Windows';
if ($links) {
    symlink($target, $dir . '/Demo/v2');
    symlink($dir . '/Demo', $dir . '/Link');
}
$scanner = new PluginHealthGuardScanner($dir, ['Demo'=>['version'=>'v1','status'=>2], 'Lost'=>['version'=>'v1','status'=>1]]);
$report = $scanner->scan();
$counts = array_count_values(array_column($report['findings'], 'title'));
assert($counts['Installed folder missing'] === 1);
assert($counts['PHP direct-access guard not detected'] === 1);
assert(!isset($counts['Manifest version mismatch']) && !isset($counts['Manifest version unreadable']));
assert(strpos(json_encode($report, JSON_UNESCAPED_SLASHES), $dir) === false);
if ($links) {
    assert($counts['Linked plugin folder'] === 1 && $counts['Linked version folder'] === 1);
    unlink($dir . '/Demo/v2');
    unlink($dir . '/Link');
}
file_put_contents($target . '/manifest.php', '<?php return [;');
assert(in_array('Invalid manifest syntax', array_column($scanner->scan()['findings'], 'title'), true));
unlink($target . '/manifest.php');
unlink($target . '/catalog/one.php');
unlink($target . '/catalog/two.php');
rmdir($target . '/catalog');
rmdir($target);
rmdir($dir . '/Demo');
rmdir($dir);
echo "Inventory checks passed.\n";
