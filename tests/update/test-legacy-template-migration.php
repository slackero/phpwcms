<?php
// tests/update/test-legacy-template-migration.php — run: php8 tests/update/test-legacy-template-migration.php
// Updating must preserve modified old template/inc_default/*.tmpl files.

$root = dirname(__DIR__, 2);
$failures = 0;
require_once __DIR__ . '/../core/lib/source-fixture.php';
$tmp = $root . '/.tmp-legacy-migration-' . getmypid();
$stage = $tmp . '/stage/';
@mkdir($tmp . '/template/inc_default', 0775, true);
@mkdir($tmp . '/template/sets/legacy/tmpl', 0775, true);
@mkdir($tmp . '/tmp', 0775, true);
@mkdir($stage . '/template/sets/legacy/tmpl', 0775, true);
register_shutdown_function(static function () use ($tmp): void {
    if (!is_dir($tmp)) {
        return;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $file) {
        $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
    }
    @rmdir($tmp);
});

$unmodified = "OLD DEFAULT\n";
$custom = "CUSTOM OLD DEFAULT\n";
$newFile = "NEW LEGACY DEFAULT\n";
file_put_contents($tmp . '/template/inc_default/unmodified.tmpl', $unmodified);
file_put_contents($tmp . '/template/inc_default/custom.tmpl', $custom);
file_put_contents($stage . '/template/sets/legacy/tmpl/images.tmpl', $newFile);
file_put_contents(
    $tmp . '/.update-manifest',
    hash('sha256', $unmodified) . "  template/inc_default/unmodified.tmpl\n"
);

define('PHPWCMS_INCLUDE_CHECK', true);
define('PHPWCMS_ROOT', $tmp);
define('PHPWCMS_TEMP', $tmp . '/tmp/');
define('PHPWCMS_VERSION', '2.0.0');
define('LF', "\n");

require_once $root . '/include/inc_lib/update/update.php';

$manifest = ['template/sets/legacy/tmpl/images.tmpl' => hash('sha256', $newFile)];
$updater = new phpwcms_update(1);
$buildPlan = new ReflectionMethod(phpwcms_update::class, 'buildPlan');
$apply = new ReflectionMethod(phpwcms_update::class, 'apply');

$plan = $buildPlan->invoke($updater, $manifest, $stage);

check(($plan['migrate']['template/inc_default/custom.tmpl'] ?? '') === 'template/sets/legacy/custom/tmpl/custom.tmpl', 'modified legacy template queued for migration');
check(!isset($plan['migrate']['template/inc_default/unmodified.tmpl']), 'unmodified legacy template not migrated');
check(in_array('template/inc_default/unmodified.tmpl', $plan['deleted'], true), 'unmodified legacy template deleted');

$apply->invoke($updater, $plan, $stage, $manifest);
check(is_file($tmp . '/template/sets/legacy/custom/tmpl/custom.tmpl'), 'modified legacy template copied to legacy custom overlay');
check(file_get_contents($tmp . '/template/sets/legacy/custom/tmpl/custom.tmpl') === $custom, 'migrated content preserved');
check(!is_file($tmp . '/template/sets/legacy/custom/tmpl/unmodified.tmpl'), 'unmodified legacy template not copied to custom overlay');
check(!is_file($tmp . '/template/inc_default/custom.tmpl'), 'old modified legacy template removed from inc_default');
check(!is_file($tmp . '/template/inc_default/unmodified.tmpl'), 'old unmodified legacy template removed from inc_default');
check(is_file($tmp . '/template/sets/legacy/tmpl/images.tmpl'), 'new legacy set template copied');

// Existing legacy custom file must not be overwritten or lost on conflict.
@mkdir($tmp . '/template/inc_default', 0775, true);
file_put_contents($tmp . '/template/inc_default/conflict.tmpl', "OLD CONFLICT\n");
file_put_contents($tmp . '/template/sets/legacy/custom/tmpl/conflict.tmpl', "EXISTING CUSTOM\n");
$planConflict = $buildPlan->invoke($updater, $manifest, $stage);
check(!isset($planConflict['migrate']['template/inc_default/conflict.tmpl']), 'conflicting legacy template not queued for migration');
check(!in_array('template/inc_default/conflict.tmpl', $planConflict['deleted'], true), 'conflicting legacy template not queued for deletion');
$apply->invoke($updater, $planConflict, $stage, $manifest);
check(is_file($tmp . '/template/inc_default/conflict.tmpl'), 'conflicting old legacy template kept in inc_default');
check(file_get_contents($tmp . '/template/sets/legacy/custom/tmpl/conflict.tmpl') === "EXISTING CUSTOM\n", 'existing legacy custom template not overwritten');

// A conflict listed in the old manifest must not be deleted as a removed file.
file_put_contents(
    $tmp . '/.update-manifest',
    hash('sha256', "SHIPPED OLD CONFLICT\n") . "  template/inc_default/conflict.tmpl\n"
);
$planConflictOldManifest = $buildPlan->invoke($updater, $manifest, $stage);
check(!in_array('template/inc_default/conflict.tmpl', $planConflictOldManifest['deleted'], true), 'old-manifest conflict not queued for deletion');
$apply->invoke($updater, $planConflictOldManifest, $stage, $manifest);
check(is_file($tmp . '/template/inc_default/conflict.tmpl'), 'conflicting legacy template in old manifest kept in inc_default');
check(file_get_contents($tmp . '/template/inc_default/conflict.tmpl') === "OLD CONFLICT\n", 'conflicting legacy template in old manifest unchanged');
check(file_get_contents($tmp . '/template/sets/legacy/custom/tmpl/conflict.tmpl') === "EXISTING CUSTOM\n", 'existing legacy custom template kept on old-manifest conflict');

// Empty legacy directory and stale protector are removed after migration.
@unlink($tmp . '/template/inc_default/conflict.tmpl');
file_put_contents($tmp . '/template/inc_default/.htaccess', "Require all denied\n");
file_put_contents($tmp . '/template/inc_default/startup.php', 'OLD STARTUP');
file_put_contents($tmp . '/template/startup.php', 'NEW STARTUP');
file_put_contents($stage . '/template/startup.php', 'NEW STARTUP');
file_put_contents($tmp . '/.update-manifest', '');
$manifestWithStartup = $manifest + ['template/startup.php' => hash('sha256', 'NEW STARTUP')];
$planCleanup = $buildPlan->invoke($updater, $manifestWithStartup, $stage);
check(in_array('template/inc_default/startup.php', $planCleanup['deleted'], true), 'legacy startup queued for backup and deletion');
$apply->invoke($updater, $planCleanup, $stage, $manifestWithStartup);
check(!is_file($tmp . '/template/inc_default/startup.php'), 'stale inc_default startup.php removed when absent from old manifest');
check(!is_file($tmp . '/template/inc_default/.htaccess'), 'stale inc_default protector removed');
check(!is_dir($tmp . '/template/inc_default'), 'empty inc_default directory removed by updater');

// Missing old manifest skips migrating files identical to staged legacy templates.
@mkdir($tmp . '/template/inc_default', 0775, true);
file_put_contents($tmp . '/template/inc_default/images.tmpl', $newFile);
$planSameAsShipped = $buildPlan->invoke($updater, $manifest, $stage);
check(!isset($planSameAsShipped['migrate']['template/inc_default/images.tmpl']), 'identical shipped template skipped without old manifest');
$apply->invoke($updater, $planSameAsShipped, $stage, $manifest);
check(!is_file($tmp . '/template/sets/legacy/custom/tmpl/images.tmpl'), 'identical shipped template not copied to custom overlay');
check(!is_file($tmp . '/template/inc_default/images.tmpl'), 'identical shipped old template removed');

// Standalone upgrade path uses the same preservation rule.
$sa = $tmp . '/standalone';
@mkdir($sa . '/template/inc_default', 0775, true);
file_put_contents($sa . '/template/inc_default/custom.tmpl', $custom);
file_put_contents($sa . '/template/inc_default/unmodified.tmpl', $unmodified);
file_put_contents($sa . '/template/inc_default/startup.php', 'OLD STARTUP');
file_put_contents($sa . '/template/inc_default/.htaccess', "Require all denied\n");
file_put_contents($sa . '/template/startup.php', 'NEW STARTUP');
$upgradeSource = file_get_contents($root . '/setup/upgrade.php');
extract_fn($upgradeSource, 'upgrade_migrate_legacy_templates');
extract_fn($upgradeSource, 'upgrade_remove_obsolete_bs5_templates');
$migrated = upgrade_migrate_legacy_templates($sa, ['template/inc_default/unmodified.tmpl' => hash('sha256', $unmodified)]);
check($migrated === 1, 'standalone upgrade reports one migrated template');
check(is_file($sa . '/template/sets/legacy/custom/tmpl/custom.tmpl'), 'standalone upgrade preserves modified legacy template');
check(!is_file($sa . '/template/sets/legacy/custom/tmpl/unmodified.tmpl'), 'standalone upgrade skips unmodified legacy template');
check(!is_file($sa . '/template/inc_default/custom.tmpl') && !is_file($sa . '/template/inc_default/unmodified.tmpl'), 'standalone upgrade removes old inc_default templates');
check(!is_file($sa . '/template/inc_default/startup.php'), 'standalone upgrade removes old inc_default startup template');
check(!is_dir($sa . '/template/inc_default'), 'standalone upgrade removes empty inc_default directory');
@mkdir($sa . '/template/sets/legacy/custom/tmpl', 0775, true);
@mkdir($sa . '/template/inc_default', 0775, true);
file_put_contents($sa . '/template/inc_default/conflict.tmpl', "OLD CONFLICT\n");
file_put_contents($sa . '/template/sets/legacy/custom/tmpl/conflict.tmpl', "EXISTING CUSTOM\n");
upgrade_migrate_legacy_templates($sa, []);
check(is_file($sa . '/template/inc_default/conflict.tmpl'), 'standalone keeps conflicting old legacy template');
check(file_get_contents($sa . '/template/sets/legacy/custom/tmpl/conflict.tmpl') === "EXISTING CUSTOM\n", 'standalone existing custom template not overwritten');

// A package that still ships the old path keeps its startup and tmpl files.
$oldPackage = $tmp . '/old-package';
@mkdir($oldPackage . '/template/inc_default', 0775, true);
file_put_contents($oldPackage . '/template/inc_default/startup.php', 'OLD PACKAGE STARTUP');
file_put_contents($oldPackage . '/template/inc_default/keep.tmpl', 'OLD PACKAGE TMPL');
upgrade_migrate_legacy_templates($oldPackage, [], ['template/inc_default/keep.tmpl' => hash('sha256', 'OLD PACKAGE TMPL')]);
check(is_file($oldPackage . '/template/inc_default/startup.php'), 'standalone keeps old startup template when new startup.php is absent');
check(is_file($oldPackage . '/template/inc_default/keep.tmpl'), 'standalone keeps inc_default template present in release manifest');
check(!is_file($oldPackage . '/template/sets/legacy/custom/tmpl/keep.tmpl'), 'standalone does not migrate inc_default template present in release manifest');

// Standalone upgrade removes obsolete BS5 content part templates.
$bs5Root = $tmp . '/bs5-cleanup';
@mkdir($bs5Root . '/template/inc_cntpart/images', 0775, true);
@mkdir($bs5Root . '/template/inc_cntpart/articlesummary/article', 0775, true);
file_put_contents($bs5Root . '/template/inc_cntpart/images/BS5-Grid.tmpl', 'OLD BS5');
file_put_contents($bs5Root . '/template/inc_cntpart/images/BS5-MyCustom.tmpl', 'CUSTOM');
file_put_contents($bs5Root . '/template/inc_cntpart/images/keep.tmpl', 'KEEP');
file_put_contents($bs5Root . '/template/inc_cntpart/articlesummary/article/BS5.tmpl', 'OLD BS5');
$removedBs5 = upgrade_remove_obsolete_bs5_templates($bs5Root);
check($removedBs5 === 2, 'standalone upgrade reports removed BS5 content part templates');
check(!is_file($bs5Root . '/template/inc_cntpart/images/BS5-Grid.tmpl'), 'standalone upgrade removes nested BS5 template');
check(!is_file($bs5Root . '/template/inc_cntpart/articlesummary/article/BS5.tmpl'), 'standalone upgrade removes deeper BS5 template');
check(is_file($bs5Root . '/template/inc_cntpart/images/keep.tmpl'), 'standalone upgrade keeps non-BS5 content part templates');
check(is_file($bs5Root . '/template/inc_cntpart/images/BS5-MyCustom.tmpl'), 'standalone upgrade keeps custom BS5 lookalike template');

// A package that still ships an old BS5 template keeps it.
$bs5Stage = $bs5Root . '/stage';
@mkdir($bs5Stage . '/template/inc_cntpart/images', 0775, true);
file_put_contents($bs5Root . '/template/inc_cntpart/images/BS5-Grid.tmpl', 'OLD BS5');
file_put_contents($bs5Stage . '/template/inc_cntpart/images/BS5-Grid.tmpl', 'OLD BS5');
$removedBs5Kept = upgrade_remove_obsolete_bs5_templates($bs5Root, $bs5Stage);
check($removedBs5Kept === 0 && is_file($bs5Root . '/template/inc_cntpart/images/BS5-Grid.tmpl'), 'standalone upgrade keeps obsolete BS5 template shipped by the package');

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}
echo "\nall checks passed\n";
