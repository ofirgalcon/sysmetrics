<?php

// Secondary model: MR autoloader only resolves <module>_model, so load directly.
if (! class_exists('Sysmetrics_summary_model', false)) {
    require_once dirname(__FILE__) . '/sysmetrics_summary_model.php';
}

class Sysmetrics_controller extends Module_controller
{
    const BUCKET_SECONDS = 300;
    const RETENTION_SECONDS = 1296000;

    /** @var array<string,bool> */
    private static $columnCache = [];

    public function __construct()
    {
        $this->module_path = dirname(__FILE__);
    }

    public function get_graph($serial_number = '', $range = '')
    {
        $serial_number = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $serial_number);
        if ($serial_number === '') {
            jsonView(['error' => 'Not authorized'], 403);
            return;
        }
        // Stock MR 5.x has authorized_for_serial(); require_authorized_serial() is optional.
        if (function_exists('require_authorized_serial')) {
            require_authorized_serial($serial_number);
        } elseif (! authorized_for_serial($serial_number)) {
            jsonView(['error' => 'Not authorized'], 403);
            return;
        }

        list($rangeSeconds, $buckets, $step) = $this->rangeBuckets($range);
        // Anchor ranges to the last sample (floored to step), matching the
        // summary/listing trailing window; fall back to now when no samples.
        $latestSampleTs = Sysmetrics_model::where('sysmetrics.serial_number', $serial_number)
            ->max('sysmetrics.ts');
        $anchor = $latestSampleTs !== null ? (int) $latestSampleTs : time();
        $end = intdiv($anchor, $step) * $step;
        $start = $end - (($buckets - 1) * $step);
        $hasCount = $this->hasSampleCount();
        $columns = [
            'sysmetrics.ts',
            'sysmetrics.cpu_user',
            'sysmetrics.cpu_sys',
            'sysmetrics.gpu_busy',
            'sysmetrics.mem_used_pct',
            'sysmetrics.compressed_mb',
            'sysmetrics.swap_mb',
            'sysmetrics.load_avg',
            'sysmetrics.load_avg_5',
            'sysmetrics.load_avg_15',
            'sysmetrics.disk_r_bps',
            'sysmetrics.disk_w_bps',
            'sysmetrics.net_in_bps',
            'sysmetrics.net_out_bps',
            'sysmetrics.package_watts',
            'sysmetrics.cpu_watts',
            'sysmetrics.gpu_watts',
            'sysmetrics.ane_watts',
            'sysmetrics.mem_pressure',
            'sysmetrics.thermal_pressure',
        ];
        if ($hasCount) {
            $columns[] = 'sysmetrics.sample_count';
        }
        $hasTopProcs = $this->hasTopProcs();
        if ($hasTopProcs) {
            $columns[] = 'sysmetrics.top_procs';
        }
        $rowLimit = max(1000, $buckets * 12);
        $rows = Sysmetrics_model::select($columns)
            ->where('sysmetrics.serial_number', $serial_number)
            // Same trailing window as the summary/listing
            // (ts > anchor - range); the partial step left of the floored
            // grid folds into bucket 0 below.
            ->where('sysmetrics.ts', '>', $anchor - $rangeSeconds)
            ->where('sysmetrics.ts', '<', $end + $step)
            ->orderBy('sysmetrics.ts', 'asc')
            ->filter('groupOnly')
            ->limit($rowLimit)
            ->toBase()
            ->get();

        if ($rows->isEmpty()) {
            $this->emptyGraph($start, $this->hasRetentionHistory($serial_number, $rangeSeconds), $step, $latestSampleTs !== null ? (int) $latestSampleTs : null);
            return;
        }

        $seriesNames = [
            'cpu_user',
            'cpu_sys',
            'gpu_busy',
            'mem_used_pct',
            'compressed_mb',
            'swap_mb',
            'load_avg',
            'load_avg_5',
            'load_avg_15',
            'disk_r_bps',
            'disk_w_bps',
            'net_in_bps',
            'net_out_bps',
            'package_watts',
            'cpu_watts',
            'gpu_watts',
            'ane_watts',
            'mem_pressure',
        ];
        $series = [];
        foreach ($seriesNames as $name) {
            $series[$name] = array_fill(0, $buckets, null);
        }
        $thermalLevels = [
            'Nominal' => 0,
            'Moderate' => 1,
            'Heavy' => 2,
            'Trapping' => 3,
            'Sleeping' => 4,
        ];
        $thermalSeries = array_fill(0, $buckets, null);

        $count = 0;
        $latestTs = null;
        $filled = array_fill(0, $buckets, false);
        $coarse = array_fill(0, $buckets, false);
        $topProcs = array_fill(0, $buckets, null);
        $topProcsLoad = array_fill(0, $buckets, -1.0);
        $topProcsAcc = [];
        $sums = [];
        $thermalRank = [];
        foreach ($rows as $row) {
            $bucket = intdiv((int) $row->ts, $step) * $step;
            $index = intdiv($bucket - $start, $step);
            if ($index === -1) {
                // Partial step left of the floored grid but inside the
                // anchor window (query bound above) — fold into bucket 0
                // so edge spikes match the listing trailing window.
                $index = 0;
            }
            if ($index < 0 || $index >= $buckets) {
                continue;
            }
            $count++;
            foreach ($seriesNames as $name) {
                if ($row->$name === null || $row->$name === '') {
                    continue;
                }
                if (! isset($sums[$index][$name])) {
                    $sums[$index][$name] = [0.0, 0];
                }
                $weight = 1;
                if ($hasCount) {
                    $weight = (int) ($row->sample_count ?: 1);
                    if ($weight < 1) {
                        $weight = 1;
                    }
                }
                $sums[$index][$name][0] += ((float) $row->$name) * $weight;
                $sums[$index][$name][1] += $weight;
            }
            $level = $row->thermal_pressure;
            if ($level !== null && $level !== '' && isset($thermalLevels[$level])) {
                $rank = $thermalLevels[$level];
                if (! isset($thermalRank[$index]) || $rank > $thermalRank[$index]) {
                    $thermalRank[$index] = $rank;
                }
            }
            if ($hasTopProcs && $row->top_procs) {
                $parsed = $this->parseTopProcs($row->top_procs);
                if ($parsed !== null) {
                    if (! empty($parsed['interval'])) {
                        $this->accumulateTopProcs($topProcsAcc, $index, $parsed);
                    } else {
                        $load = 0.0;
                        if ($row->cpu_user !== null && $row->cpu_user !== '') {
                            $load += (float) $row->cpu_user;
                        }
                        if ($row->cpu_sys !== null && $row->cpu_sys !== '') {
                            $load += (float) $row->cpu_sys;
                        }
                        if ($load >= $topProcsLoad[$index]) {
                            $topProcs[$index] = $parsed;
                            $topProcsLoad[$index] = $load;
                        }
                    }
                }
            }
            $filled[$index] = true;
            if ($hasCount && (int) ($row->sample_count ?: 1) > 1) {
                $coarse[$index] = true;
            }
            $latestTs = (int) $row->ts;
        }
        foreach ($topProcsAcc as $index => $acc) {
            $merged = $this->finalizeTopProcsAcc($acc);
            if ($merged !== null) {
                $topProcs[$index] = $merged;
            }
        }
        for ($index = 0; $index < $buckets; $index++) {
            if (! $filled[$index]) {
                continue;
            }
            foreach ($seriesNames as $name) {
                if (! isset($sums[$index][$name]) || $sums[$index][$name][1] < 1) {
                    $series[$name][$index] = null;
                } else {
                    $series[$name][$index] = $sums[$index][$name][0] / $sums[$index][$name][1];
                }
            }
            $thermalSeries[$index] = isset($thermalRank[$index]) ? $thermalRank[$index] : null;
        }

        $previous = null;
        $first = null;
        $last = null;
        for ($index = 0; $index < $buckets; $index++) {
            if (! $filled[$index]) {
                continue;
            }
            if ($first === null) {
                $first = $index;
            }
            $last = $index;
            // Index deltas avoid 1s timestamp jitter dropping valid coarse holds.
            $delta = $previous === null ? 0 : ($index - $previous);
            $averaged = $previous !== null && $coarse[$previous] && $delta <= 3;
            $shortHold = $previous !== null && $delta <= 2;
            if ($shortHold || $averaged) {
                for ($gap = $previous + 1; $gap < $index; $gap++) {
                    foreach ($seriesNames as $name) {
                        $series[$name][$gap] = $series[$name][$previous];
                    }
                    $thermalSeries[$gap] = $thermalSeries[$previous];
                    // Coarse 15-minute averages already span these slots for
                    // summary weight. Do not copy top_procs — the UI sums
                    // elapsed across every non-null entry.
                    if ($averaged) {
                        $filled[$gap] = true;
                    }
                }
            }
            $previous = $index;
        }

        // A coarse row at 10:00 covers 10:00–10:15. Hold into the remaining
        // 5-minute slots even when the next sample is a long sleep gap.
        if ($step === self::BUCKET_SECONDS) {
            for ($index = 0; $index < $buckets; $index++) {
                if (! $coarse[$index] || ! $filled[$index]) {
                    continue;
                }
                for ($gap = $index + 1; $gap <= $index + 2 && $gap < $buckets; $gap++) {
                    if ($filled[$gap]) {
                        break;
                    }
                    foreach ($seriesNames as $name) {
                        $series[$name][$gap] = $series[$name][$index];
                    }
                    $thermalSeries[$gap] = $thermalSeries[$index];
                    $filled[$gap] = true;
                    if ($last === null || $gap > $last) {
                        $last = $gap;
                    }
                }
            }
        }

        if ($first === null) {
            $this->emptyGraph($start, $this->hasRetentionHistory($serial_number, $rangeSeconds), $step, $latestSampleTs !== null ? (int) $latestSampleTs : null);
            return;
        }

        $length = $last - $first + 1;
        $start += $first * $step;
        foreach ($seriesNames as $name) {
            $series[$name] = array_slice($series[$name], $first, $length);
        }
        $series['thermal_pressure'] = array_slice($thermalSeries, $first, $length);

        jsonView([
            'start' => $start,
            'step' => $step,
            'count' => $count,
            'latest_ts' => $latestTs,
            'present' => array_slice($filled, $first, $length),
            'top_procs' => array_slice($topProcs, $first, $length),
            'series' => $series,
        ]);
    }

    /**
     * Fleet population shared by every summary widget query. Reportdata-first
     * mirrors the listing exactly (Tablequery always FROMs reportdata);
     * get_machine_group_filter() predicates reference reportdata.*.
     *
     * @param string $extraAnd  AND clause appended after the group filter
     * @return string
     */
    private function summaryWidgetSql($select, $extraAnd = '')
    {
        $filter = get_machine_group_filter();
        $where = ($filter === '' || trim($filter) === '') ? ' WHERE 1=1 ' : $filter;

        return 'SELECT ' . $select
            . ' FROM reportdata'
            . ' LEFT JOIN machine USING (serial_number)'
            . ' LEFT JOIN sysmetrics_summary USING (serial_number)'
            . $where
            . $extraAnd;
    }

    /**
     * Run a summary widget query, or render the empty result when the
     * summary migration has not run yet.
     *
     * @param string $sql
     * @return bool true when rows were rendered
     */
    private function renderWidgetSql($sql)
    {
        if (! $this->hasSummaryTable()) {
            jsonView([]);

            return false;
        }
        $rows = Sysmetrics_summary_model::getConnectionResolver()
            ->connection()
            ->select($sql);
        jsonView($rows);

        return true;
    }

    /**
     * High/Medium/Low/Unknown buckets over one summary metric column.
     * Column and thresholds are internal constants, never user input.
     * Thresholds mirror SYS_THRESHOLDS in js/sysmetrics.js — keep in sync.
     *
     * @param string $column
     * @param float $high
     * @param float $medium
     */
    private function numericWidgetStats($column, $high, $medium)
    {
        $col = 'sysmetrics_summary.' . $column;
        $case = "CASE"
            . " WHEN sysmetrics_summary.latest_ts IS NULL OR {$col} IS NULL THEN 'Unknown'"
            . " WHEN {$col} >= " . (float) $high . " THEN 'High'"
            . " WHEN {$col} >= " . (float) $medium . " THEN 'Medium'"
            . " ELSE 'Low' END AS label";
        $sql = $this->summaryWidgetSql(
            'COUNT(*) AS count, ' . $case,
            ' GROUP BY label ORDER BY count DESC'
        );
        $this->renderWidgetSql($sql);
    }

    public function get_coverage_stats()
    {
        $cutoff = time() - 172800;
        $case = "CASE"
            . " WHEN sysmetrics_summary.latest_ts IS NULL THEN 'None'"
            . " WHEN sysmetrics_summary.latest_ts >= {$cutoff} THEN 'Reporting'"
            . " ELSE 'Stale' END AS label";
        $sql = $this->summaryWidgetSql(
            'COUNT(*) AS count, ' . $case,
            ' GROUP BY label ORDER BY count DESC'
        );
        $this->renderWidgetSql($sql);
    }

    public function get_thermal_stats()
    {
        $case = "CASE"
            . " WHEN sysmetrics_summary.latest_ts IS NULL OR sysmetrics_summary.worst_thermal IS NULL"
            . " OR sysmetrics_summary.worst_thermal = '' THEN 'Unknown'"
            . " WHEN sysmetrics_summary.worst_thermal = 'Sleeping' THEN 'Sleeping'"
            . " WHEN sysmetrics_summary.worst_thermal = 'Trapping' THEN 'Trapping'"
            . " WHEN sysmetrics_summary.worst_thermal = 'Heavy' THEN 'Heavy'"
            . " WHEN sysmetrics_summary.worst_thermal = 'Moderate' THEN 'Moderate'"
            . " WHEN sysmetrics_summary.worst_thermal = 'Nominal' THEN 'Nominal'"
            . " ELSE 'Unknown' END AS label";
        $sql = $this->summaryWidgetSql(
            'COUNT(*) AS count, ' . $case,
            ' GROUP BY label ORDER BY count DESC'
        );
        $this->renderWidgetSql($sql);
    }

    // Bucket thresholds mirror SYS_THRESHOLDS in js/sysmetrics.js.
    public function get_cpu_stats()
    {
        $this->numericWidgetStats('avg_cpu', 40, 25);
    }

    public function get_gpu_stats()
    {
        $this->numericWidgetStats('avg_gpu', 50, 30);
    }

    public function get_load_stats()
    {
        $this->numericWidgetStats('load_per_core_avg', 2, 1);
    }

    public function get_memory_pressure_stats()
    {
        $this->numericWidgetStats('avg_mem_pressure', 80, 65);
    }

    public function get_swap_stats()
    {
        $this->numericWidgetStats('swap_pct_avg', 25, 10);
    }

    public function get_top_proc_stats()
    {
        $sql = $this->summaryWidgetSql(
            'sysmetrics_summary.top_cpu_proc AS label, COUNT(*) AS count',
            " AND sysmetrics_summary.top_cpu_proc IS NOT NULL"
            . " AND sysmetrics_summary.top_cpu_proc <> ''"
            . ' GROUP BY sysmetrics_summary.top_cpu_proc'
            . ' ORDER BY count DESC LIMIT 100'
        );
        $this->renderWidgetSql($sql);
    }

    /**
     * @return bool
     */
    private function hasSummaryTable()
    {
        $key = 'table:sysmetrics_summary';
        if (! array_key_exists($key, self::$columnCache)) {
            /** @var \Illuminate\Database\Connection $conn */
            $conn = Sysmetrics_summary_model::resolveConnection();
            self::$columnCache[$key] = $conn->getSchemaBuilder()->hasTable('sysmetrics_summary');
        }

        return self::$columnCache[$key];
    }

    /**
     * @param string $serial_number
     * @param int $rangeSeconds
     * @return bool
     */
    private function hasRetentionHistory($serial_number, $rangeSeconds)
    {
        if ($rangeSeconds >= self::RETENTION_SECONDS) {
            return false;
        }
        $retentionStart = time() - self::RETENTION_SECONDS;

        return Sysmetrics_model::where('sysmetrics.serial_number', $serial_number)
            ->where('sysmetrics.ts', '>=', $retentionStart)
            ->filter('groupOnly')
            ->select('sysmetrics.ts')
            ->limit(1)
            ->exists();
    }

    /**
     * @return bool
     */
    private function hasSampleCount()
    {
        return $this->schemaHasColumn('sample_count');
    }

    /**
     * @return bool
     */
    private function hasTopProcs()
    {
        return $this->schemaHasColumn('top_procs');
    }

    /**
     * @param string $column
     * @return bool
     */
    private function schemaHasColumn($column)
    {
        if (array_key_exists($column, self::$columnCache)) {
            return self::$columnCache[$column];
        }
        /** @var \Illuminate\Database\Connection $conn */
        $conn = Sysmetrics_model::resolveConnection();
        self::$columnCache[$column] = $conn->getSchemaBuilder()->hasColumn('sysmetrics', $column);

        return self::$columnCache[$column];
    }

    /**
     * @param string $value
     * @return array|null
     */
    private function parseTopProcs($value)
    {
        $value = trim((string) $value);
        if ($value === '' || strlen($value) > 2000 || strpbrk($value, ",\r\n") !== false) {
            return null;
        }
        if (! preg_match('/^(?:d([0-9]+):)?c:([^#]*)#m:(.*)$/', $value, $match)) {
            return null;
        }
        $elapsed = ($match[1] !== '') ? (int) $match[1] : null;
        // Ingest caps at 600s; coarsened 15-minute merges can be larger.
        if ($elapsed !== null && ($elapsed < 60 || $elapsed > 86400)) {
            return null;
        }
        $cpu = [];
        foreach (explode(';', $match[2]) as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            if (! preg_match('/^([^|]+)\|([0-9]+(?:\.[0-9]+)?)\|([0-9]+)$/', $item, $piece)) {
                continue;
            }
            $name = $this->sanitizeTopProcName($piece[1]);
            $cpuVal = (float) $piece[2];
            $rss = (int) $piece[3];
            if ($name === null || $cpuVal < 0 || $cpuVal > 9999.9 || $rss < 0 || $rss > 1048576) {
                continue;
            }
            $cpu[] = [
                'n' => $name,
                'cpu' => $cpuVal,
                'rss' => $rss,
            ];
            if (count($cpu) >= 10) {
                break;
            }
        }
        $mem = [];
        foreach (explode(';', $match[3]) as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            if (preg_match('/^([^|]+)\|([0-9]+(?:\.[0-9]+)?)\|([0-9]+)$/', $item, $piece)) {
                $name = $this->sanitizeTopProcName($piece[1]);
                $cpuVal = (float) $piece[2];
                $rss = (int) $piece[3];
                if ($name === null || $cpuVal < 0 || $cpuVal > 9999.9 || $rss < 0 || $rss > 1048576) {
                    continue;
                }
                $mem[] = [
                    'n' => $name,
                    'cpu' => $cpuVal,
                    'rss' => $rss,
                ];
            } elseif (preg_match('/^([^|]+)\|([0-9]+)$/', $item, $piece)) {
                $name = $this->sanitizeTopProcName($piece[1]);
                $rss = (int) $piece[2];
                if ($name === null || $rss < 0 || $rss > 1048576) {
                    continue;
                }
                $mem[] = [
                    'n' => $name,
                    'cpu' => 0.0,
                    'rss' => $rss,
                ];
            }
            if (count($mem) >= 3) {
                break;
            }
        }
        // Quiet measured interval: empty lists but still a real sample.
        if (! $cpu && ! $mem && $elapsed === null) {
            return null;
        }

        return [
            'c' => $cpu,
            'm' => $mem,
            'elapsed' => $elapsed,
            'interval' => $elapsed !== null,
        ];
    }

    /**
     * @param array $acc
     * @param int $index
     * @param array $parsed
     */
    private function accumulateTopProcs(&$acc, $index, $parsed)
    {
        if (! isset($acc[$index])) {
            $acc[$index] = [
                'elapsed' => 0,
                'cpu_sec' => [],
                'cpu_rss' => [],
                'cpu_rss_n' => [],
                'mem_rss' => [],
                'mem_rss_n' => [],
                'mem_cpu' => [],
            ];
        }
        $elapsed = (int) $parsed['elapsed'];
        $acc[$index]['elapsed'] += $elapsed;
        foreach ($parsed['c'] as $item) {
            $name = $item['n'];
            $acc[$index]['cpu_sec'][$name] = ($acc[$index]['cpu_sec'][$name] ?? 0.0)
                + ($item['cpu'] / 100.0) * $elapsed;
            $acc[$index]['cpu_rss'][$name] = ($acc[$index]['cpu_rss'][$name] ?? 0.0) + $item['rss'];
            $acc[$index]['cpu_rss_n'][$name] = ($acc[$index]['cpu_rss_n'][$name] ?? 0) + 1;
        }
        foreach ($parsed['m'] as $item) {
            $name = $item['n'];
            $acc[$index]['mem_rss'][$name] = ($acc[$index]['mem_rss'][$name] ?? 0.0) + $item['rss'];
            $acc[$index]['mem_rss_n'][$name] = ($acc[$index]['mem_rss_n'][$name] ?? 0) + 1;
            $acc[$index]['mem_cpu'][$name] = ($acc[$index]['mem_cpu'][$name] ?? 0.0) + $item['cpu'];
        }
    }

    /**
     * @param array $acc
     * @return array|null
     */
    private function finalizeTopProcsAcc($acc)
    {
        $elapsed = (int) ($acc['elapsed'] ?? 0);
        if ($elapsed < 1) {
            return null;
        }
        $cpu = [];
        foreach ($acc['cpu_sec'] as $name => $seconds) {
            $n = $acc['cpu_rss_n'][$name] ?? 0;
            $cpu[] = [
                'n' => $name,
                'cpu' => 100.0 * $seconds / $elapsed,
                'rss' => $n > 0 ? (int) round($acc['cpu_rss'][$name] / $n) : 0,
            ];
        }
        usort($cpu, function ($a, $b) {
            return $b['cpu'] <=> $a['cpu'];
        });
        // Keep top 10 so range averages include ranks that the tab then shows as top 3.
        $cpu = array_slice($cpu, 0, 10);
        $mem = [];
        foreach ($acc['mem_rss'] as $name => $sum) {
            $n = $acc['mem_rss_n'][$name];
            $mem[] = [
                'n' => $name,
                'cpu' => ($acc['mem_cpu'][$name] ?? 0.0) / $n,
                'rss' => (int) round($sum / $n),
            ];
        }
        usort($mem, function ($a, $b) {
            return $b['rss'] <=> $a['rss'];
        });
        $mem = array_slice($mem, 0, 3);

        return [
            'c' => $cpu,
            'm' => $mem,
            'elapsed' => $elapsed,
            'interval' => true,
        ];
    }

    /**
     * @param string $raw
     * @return string|null
     */
    private function sanitizeTopProcName($raw)
    {
        $name = preg_replace('/[\x00-\x1F\x7F<>|"\'#;,\\\\]/', ' ', (string) $raw);
        $name = trim(preg_replace('/\s+/', ' ', (string) $name));
        if ($name === '') {
            return null;
        }
        if (function_exists('mb_substr')) {
            return mb_substr($name, 0, 64, 'UTF-8');
        }

        return substr($name, 0, 64);
    }

    /**
     * @param string $range
     * @return array{0:int,1:int,2:int}
     */
    private function rangeBuckets($range)
    {
        $allowed = [28800, 86400, 259200, 604800, 1296000];
        $range = (int) $range;
        if (! in_array($range, $allowed, true)) {
            $range = 28800;
        }
        // Keep 5-minute points through 3 days. Only 7d/15d use 15-minute
        // buckets. Rows older than 3 days are already stored as 15-minute averages.
        $step = $range > 259200 ? 900 : self::BUCKET_SECONDS;
        $buckets = intdiv($range, $step);

        return [$range, $buckets, $step];
    }

    /**
     * @param int $start
     * @param bool $hasHistory
     * @param int $step
     */
    private function emptyGraph($start, $hasHistory, $step, $latestTs = null)
    {
        jsonView([
            'start' => $start,
            'step' => $step,
            'count' => 0,
            'has_history' => $hasHistory,
            'latest_ts' => $latestTs,
            'top_procs' => [],
            'series' => new stdClass(),
        ]);
    }
}
