<?php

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
        require_authorized_serial($serial_number);

        list($rangeSeconds, $buckets, $step) = $this->rangeBuckets($range);
        $end = intdiv(time(), $step) * $step;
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
            ->where('sysmetrics.ts', '>=', $start)
            ->where('sysmetrics.ts', '<', $end + $step)
            ->orderBy('sysmetrics.ts', 'asc')
            ->filter('groupOnly')
            ->limit($rowLimit)
            ->toBase()
            ->get();

        if ($rows->isEmpty()) {
            $this->emptyGraph($start, false, $this->hasRetentionHistory($serial_number, $rangeSeconds), $step);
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
            $series[$name] = array_fill(0, $buckets, 0);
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
        $thermal = null;
        $filled = array_fill(0, $buckets, false);
        $coarse = array_fill(0, $buckets, false);
        $bucketTs = array_fill(0, $buckets, 0);
        $topProcs = array_fill(0, $buckets, null);
        $topProcsLoad = array_fill(0, $buckets, -1.0);
        $topProcsAcc = [];
        $sums = [];
        $thermalRank = [];
        foreach ($rows as $row) {
            $bucket = intdiv((int) $row->ts, $step) * $step;
            $index = intdiv($bucket - $start, $step);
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
            $rowTs = (int) $row->ts;
            if ($bucketTs[$index] === 0 || $rowTs < $bucketTs[$index]) {
                $bucketTs[$index] = $rowTs;
            }
            $latestTs = $rowTs;
            if ($level !== null && $level !== '' && isset($thermalLevels[$level])) {
                $thermal = $level;
            }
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
            $this->emptyGraph($start, false, $this->hasRetentionHistory($serial_number, $rangeSeconds), $step);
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
            'thermal_pressure' => $thermal,
            'present' => array_slice($filled, $first, $length),
            'top_procs' => array_slice($topProcs, $first, $length),
            'series' => $series,
        ]);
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
     * @param bool $archived
     * @param bool $hasHistory
     * @param int $step
     */
    private function emptyGraph($start, $archived, $hasHistory, $step)
    {
        jsonView([
            'start' => $start,
            'step' => $step,
            'count' => 0,
            'archived' => $archived,
            'has_history' => $hasHistory,
            'latest_ts' => null,
            'thermal_pressure' => null,
            'top_procs' => [],
            'series' => new stdClass(),
        ]);
    }
}
