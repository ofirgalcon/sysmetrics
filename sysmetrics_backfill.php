<?php
/**
 * CLI-only: recompute sysmetrics_summary rows from stored history.
 *
 * Usage: php sysmetrics_backfill.php [serial ...]
 * With no serials, recomputes every serial that has history samples.
 * History is not modified; only sysmetrics_summary rows are rewritten.
 */
if (php_sapi_name() !== 'cli') {
    http_response_code(404);
    exit;
}

// Locate repo root (this file lives in local/modules/sysmetrics/).
$root = dirname(__FILE__);
for ($i = 0; $i < 5; $i++) {
    if (is_file($root . '/app/helpers/site_helper.php')) {
        break;
    }
    $root = dirname($root);
}

require_once $root . '/vendor/autoload.php';
require_once $root . '/app/helpers/config_helper.php';
require_once $root . '/app/helpers/site_helper.php';

use Illuminate\Database\Capsule\Manager as Capsule;

if (! defined('APP_ROOT')) {
    define('APP_ROOT', rtrim($root, '/') . '/');
}
initDotEnv();
initConfig();
$GLOBALS['conf']['connection'] = require APP_ROOT . 'app/config/db.php';

$connection = conf('connection');
if (has_mysql_db($connection)) {
    add_mysql_opts($connection);
}
$capsule = new Capsule();
$capsule->addConnection($connection);
$capsule->setAsGlobal();
$capsule->bootEloquent();

foreach ([
    'vendor/munkireport/machine/machine_model.php',
    'local/modules/sysmetrics/sysmetrics_model.php',
    'local/modules/sysmetrics/sysmetrics_summary_model.php',
    'local/modules/sysmetrics/sysmetrics_processor.php',
] as $f) {
    require_once $root . '/' . $f;
}

$serials = [];
foreach (array_slice($argv ?? [], 1) as $arg) {
    $serial = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $arg);
    if ($serial !== '') {
        $serials[] = $serial;
    }
}
if ($serials === []) {
    $serials = Sysmetrics_model::query()->distinct()->pluck('serial_number')->all();
}

// recomputeSummary is private and history-read-only (no insert/prune side
// effects of run()), which is exactly what a backfill wants.
$processor = (new ReflectionClass('Sysmetrics_processor'))->newInstanceWithoutConstructor();
$recompute = new ReflectionMethod('Sysmetrics_processor', 'recomputeSummary');

$count = 0;
foreach ($serials as $serial) {
    $recompute->invoke($processor, $serial);
    $count++;
    echo "done $serial\n";
}
echo "Recomputed $count summaries\n";
