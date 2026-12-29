<?php

use munkireport\processors\Processor;

// Secondary model: MR autoloader only resolves <module>_model, so load directly.
if (! class_exists('Sysmetrics_summary_model', false)) {
    require_once dirname(__FILE__) . '/sysmetrics_summary_model.php';
}

class Sysmetrics_processor extends Processor
{
    const RETENTION_SECONDS = 1296000;
    const FIELD_COUNT = 18;
    /** Reject oversized check-ins before parse / insert (aligned with client 5000-line cap). */
    const MAX_PAYLOAD_BYTES = 4000000;
    const MAX_ROWS_PER_CHECKIN = 5000;
    /** Stop scanning lines even if none parse (DoS via huge line count inside size cap). */
    const MAX_LINES_SCANNED = 20000;

    private $thermalAllow = [
        'Nominal' => true,
        'Moderate' => true,
        'Heavy' => true,
        'Trapping' => true,
        'Sleeping' => true,
    ];

    private $sampleCountColumn = null;

    /** @var array<string,bool> */
    private $columnCache = [];

    /**
     * Append new samples. An empty check-in keeps the history already stored.
     *
     * @param string $data
     **/
    public function run($data)
    {
        $serial = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->serial_number);
        if ($serial === '') {
            return $this;
        }

        $data = (string) $data;
        // Always-on interval top_procs blobs grow a full 15-day resend.
        if (strlen($data) > self::MAX_PAYLOAD_BYTES) {
            throw new \Exception('sysmetrics payload is too large');
        }

        $cutoff = time() - self::RETENTION_SECONDS;
        Sysmetrics_model::where('serial_number', $serial)->where('ts', '<', $cutoff)->delete();

        $lines = preg_split("/\r\n|\n|\r/", $data);
        $save = [];
        if (is_array($lines)) {
            if (count($lines) > self::MAX_LINES_SCANNED) {
                throw new \Exception('sysmetrics payload has too many lines');
            }
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $row = $this->parseLine($line, $serial, $cutoff);
                if ($row === null) {
                    continue;
                }
                $save[] = $row;
                if (count($save) >= self::MAX_ROWS_PER_CHECKIN) {
                    break;
                }
            }
        }

        if ($this->hasSampleCount()) {
            $this->replaceCoarseCollisions($serial, $save);
        }
        foreach (array_chunk($save, 40) as $chunk) {
            Sysmetrics_model::insertOrIgnore($chunk);
        }

        $this->recomputeSummary($serial);

        if ($this->hasSampleCount()) {
            $uploaded = [];
            foreach ($save as $row) {
                $uploaded[(int) $row['ts']] = true;
            }
            $this->pruneCoarse($serial, $cutoff, $uploaded);
        }

        return $this;
    }

    /**
     * @return array|null
     */
    private function parseLine($line, $serial, $cutoff)
    {
        $parts = explode(',', $line);
        if (count($parts) < self::FIELD_COUNT) {
            return null;
        }

        $ts = $this->integerOrNull($parts[0]);
        if ($ts === null || $ts < $cutoff || $ts > (time() + 900)) {
            return null;
        }

        $row = array_fill_keys((new Sysmetrics_model())->getFillable(), null);
        $row['serial_number'] = $serial;
        $row['ts'] = $ts;
        if ($this->hasSampleCount()) {
            $row['sample_count'] = 1;
        } else {
            unset($row['sample_count']);
        }

        $floats = [
            1 => 'cpu_user',
            2 => 'cpu_sys',
            3 => 'cpu_idle',
            4 => 'load_avg',
            5 => 'load_avg_5',
            6 => 'load_avg_15',
            7 => 'mem_used_pct',
            15 => 'gpu_busy',
            16 => 'package_watts',
            18 => 'cpu_watts',
            19 => 'gpu_watts',
            20 => 'ane_watts',
        ];
        foreach ($floats as $index => $field) {
            if (! isset($parts[$index])) {
                continue;
            }
            $row[$field] = $this->floatOrNull($parts[$index], $field);
        }

        $signedInts = [
            8 => 'mem_used_mb',
            9 => 'compressed_mb',
            10 => 'swap_mb',
        ];
        foreach ($signedInts as $index => $field) {
            $row[$field] = $this->integerOrNull($parts[$index], 2147483647);
        }
        $bigInts = [
            11 => 'disk_r_bps',
            12 => 'disk_w_bps',
            13 => 'net_in_bps',
            14 => 'net_out_bps',
        ];
        foreach ($bigInts as $index => $field) {
            $row[$field] = $this->integerOrNull($parts[$index]);
        }

        $thermal = $parts[17];
        $row['thermal_pressure'] = isset($this->thermalAllow[$thermal]) ? $thermal : null;
        if (isset($parts[21]) && $parts[21] !== '') {
            $pressure = $this->integerOrNull($parts[21]);
            if ($pressure !== null && $pressure <= 100) {
                $row['mem_pressure'] = $pressure;
            }
        }
        if (isset($parts[22]) && $parts[22] !== '') {
            $row['top_procs'] = $this->sanitizeTopProcs($parts[22]);
        }

        return $row;
    }

    /**
     * Compact form: d{elapsed}:c:name|cpu|rss;...#m:... or legacy c:...#m:...
     *
     * @param string $value
     * @return string|null
     */
    private function sanitizeTopProcs($value)
    {
        $value = trim((string) $value);
        if ($value === '' || strlen($value) > 2000 || strpbrk($value, ",\r\n") !== false) {
            return null;
        }
        if (! preg_match('/^(?:d([0-9]+):)?c:([^#]*)#m:(.*)$/', $value, $match)) {
            return null;
        }
        $elapsed = null;
        if ($match[1] !== '') {
            $elapsed = (int) $match[1];
            if ($elapsed < 60 || $elapsed > 600) {
                return null;
            }
        }
        $cpuParts = [];
        foreach (explode(';', $match[2]) as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            if (! preg_match('/^([^|]+)\|([0-9]+(?:\.[0-9]+)?)\|([0-9]+)$/', $item, $piece)) {
                return null;
            }
            $name = $this->sanitizeTopProcName($piece[1]);
            if ($name === null) {
                return null;
            }
            $cpu = (float) $piece[2];
            $rss = (int) $piece[3];
            if ($cpu < 0 || $cpu > 9999.9 || $rss < 0 || $rss > 1048576) {
                return null;
            }
            $cpuParts[] = $name . '|' . number_format($cpu, 1, '.', '') . '|' . $rss;
            if (count($cpuParts) >= 10) {
                break;
            }
        }
        $memParts = [];
        foreach (explode(';', $match[3]) as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            // Current: name|cpu|rss. Legacy: name|rss.
            if (preg_match('/^([^|]+)\|([0-9]+(?:\.[0-9]+)?)\|([0-9]+)$/', $item, $piece)) {
                $name = $this->sanitizeTopProcName($piece[1]);
                if ($name === null) {
                    return null;
                }
                $cpu = (float) $piece[2];
                $rss = (int) $piece[3];
                if ($cpu < 0 || $cpu > 9999.9 || $rss < 0 || $rss > 1048576) {
                    return null;
                }
                $memParts[] = $name . '|' . number_format($cpu, 1, '.', '') . '|' . $rss;
            } elseif (preg_match('/^([^|]+)\|([0-9]+)$/', $item, $piece)) {
                $name = $this->sanitizeTopProcName($piece[1]);
                if ($name === null) {
                    return null;
                }
                $rss = (int) $piece[2];
                if ($rss < 0 || $rss > 1048576) {
                    return null;
                }
                $memParts[] = $name . '|0.0|' . $rss;
            } else {
                return null;
            }
            if (count($memParts) >= 3) {
                break;
            }
        }
        // Interval rows may be quiet (empty CPU, maybe empty mem) but still measured.
        if (! $cpuParts && ! $memParts && $elapsed === null) {
            return null;
        }

        $body = 'c:' . implode(';', $cpuParts) . '#m:' . implode(';', $memParts);
        if ($elapsed !== null) {
            return 'd' . $elapsed . ':' . $body;
        }

        return $body;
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
            $name = mb_substr($name, 0, 64, 'UTF-8');
        } else {
            $name = substr($name, 0, 64);
        }

        return $name;
    }

    private function floatOrNull($value, $field)
    {
        if ($value === '' || ! is_numeric($value)) {
            return null;
        }
        $number = (float) $value;
        if (! is_finite($number) || $number < 0) {
            return null;
        }
        if (in_array($field, ['cpu_user', 'cpu_sys', 'cpu_idle', 'mem_used_pct', 'gpu_busy'], true) && $number > 100) {
            return null;
        }
        if (in_array($field, ['package_watts', 'cpu_watts', 'gpu_watts', 'ane_watts'], true) && $number > 500) {
            return null;
        }
        return $number;
    }

    private function integerOrNull($value, $max = 1000000000000)
    {
        if ($value === '' || ! is_numeric($value)) {
            return null;
        }
        $number = (float) $value;
        if (! is_finite($number) || $number < 0 || $number > $max) {
            return null;
        }
        return (int) round($number);
    }

    /**
     * Recompute the per-Mac summary row over the trailing 24h ending at the
     * newest stored sample. Runs between insert and pruneCoarse() so raw
     * maxima survive; fail-safe: derived data must never abort ingest.
     *
     * @param string $serial
     */
    private function recomputeSummary($serial)
    {
        try {
            if (! $this->hasSummaryTable()) {
                return;
            }
            $maxTs = Sysmetrics_model::where('serial_number', $serial)->max('ts');
            if ($maxTs === null) {
                return;
            }
            $maxTs = (int) $maxTs;

            $existing = Sysmetrics_summary_model::where('serial_number', $serial)->first();
            // load_per_core_avg / swap_pct_avg need the machine lookup, which can
            // fail transiently; require them consistent with their inputs so a
            // NULL derived value does not stick once latest_ts stops advancing.
            if ($existing !== null
                && (int) $existing->latest_ts === $maxTs
                && $existing->avg_cpu !== null
                && ($existing->avg_load === null || $existing->load_per_core_avg !== null)
                && ($existing->avg_swap_mb === null || $existing->swap_pct_avg !== null)) {
                return;
            }

            $windowStart = $maxTs - 86400;
            $columns = [
                'ts', 'cpu_user', 'cpu_sys', 'load_avg', 'mem_pressure',
                'swap_mb', 'compressed_mb', 'disk_r_bps', 'disk_w_bps',
                'net_in_bps', 'net_out_bps', 'gpu_busy', 'package_watts',
                'thermal_pressure',
            ];
            if ($this->hasSampleCount()) {
                $columns[] = 'sample_count';
            }
            $hasTopProcs = $this->schemaHasColumn('top_procs');
            if ($hasTopProcs) {
                $columns[] = 'top_procs';
            }
            $rows = Sysmetrics_model::select($columns)
                ->where('serial_number', $serial)
                ->where('ts', '>', $windowStart)
                ->where('ts', '<=', $maxTs)
                ->orderBy('ts', 'asc')
                ->get();
            if ($rows->isEmpty()) {
                return;
            }

            $values = $this->summarizeWindow($rows, $hasTopProcs, $serial);
            $values['latest_ts'] = $maxTs;
            $values['window_start'] = $windowStart;
            Sysmetrics_summary_model::updateOrCreate(
                ['serial_number' => $serial],
                $values
            );
        } catch (\Throwable $e) {
            error_log('sysmetrics summary recompute failed for ' . $serial . ': ' . $e->getMessage());
        }
    }

    /**
     * Aggregate one 24h window of history rows into summary values.
     * Weighted by sample_count; per-metric denominators exclude NULL rows;
     * all-NULL metric stays NULL. Windows with <12 weighted samples leave
     * bucketed metrics NULL (Unknown) instead of bucketing on noise.
     *
     * @param \Illuminate\Support\Collection $rows
     * @param bool $hasTopProcs
     * @param string $serial
     * @return array
     */
    private function summarizeWindow($rows, $hasTopProcs, $serial)
    {
        $ranks = [
            'Nominal' => 0,
            'Moderate' => 1,
            'Heavy' => 2,
            'Trapping' => 3,
            'Sleeping' => 4,
        ];
        $rankNames = array_flip($ranks);
        $intFields = [
            'mem_pressure' => true,
            'swap_mb' => true,
            'compressed_mb' => true,
            'disk_r_bps' => true,
            'disk_w_bps' => true,
            'net_in_bps' => true,
            'net_out_bps' => true,
        ];

        $sums = [];
        $weights = [];
        $maxima = [];
        $weightedSamples = 0;
        $thermalKnown = 0;
        $thermalElevated = 0;
        $worstRank = -1;
        $latestRow = null;

        foreach ($rows as $row) {
            $weight = (int) ($row->sample_count ?: 1);
            if ($weight < 1) {
                $weight = 1;
            }
            $weightedSamples += $weight;
            $latestRow = $row;

            $perRow = [];
            if ($row->cpu_user !== null && $row->cpu_user !== ''
                && $row->cpu_sys !== null && $row->cpu_sys !== '') {
                $perRow['cpu'] = (float) $row->cpu_user + (float) $row->cpu_sys;
            }
            foreach (['gpu_busy', 'load_avg', 'mem_pressure', 'swap_mb',
                'compressed_mb', 'package_watts', 'disk_r_bps', 'disk_w_bps',
                'net_in_bps', 'net_out_bps'] as $field) {
                if ($row->$field !== null && $row->$field !== '') {
                    $perRow[$field] = (float) $row->$field;
                }
            }
            foreach ($perRow as $field => $value) {
                $sums[$field] = ($sums[$field] ?? 0.0) + $value * $weight;
                $weights[$field] = ($weights[$field] ?? 0) + $weight;
                if (! isset($maxima[$field]) || $value > $maxima[$field]) {
                    $maxima[$field] = $value;
                }
            }

            $level = $row->thermal_pressure;
            if ($level !== null && $level !== '' && isset($ranks[$level])) {
                $thermalKnown += $weight;
                if ($ranks[$level] >= 1) {
                    $thermalElevated += $weight;
                }
                if ($ranks[$level] > $worstRank) {
                    $worstRank = $ranks[$level];
                }
            }
        }

        $avg = function ($field) use ($sums, $weights) {
            if (! isset($weights[$field]) || $weights[$field] < 1) {
                return null;
            }

            return $sums[$field] / $weights[$field];
        };
        $max = function ($field) use ($maxima) {
            if (! isset($maxima[$field])) {
                return null;
            }

            return $maxima[$field];
        };

        $avgSwap = $avg('swap_mb');
        $avgLoad = $avg('load_avg');
        list($cores, $ramGb) = $this->machineCoresAndRamGb($serial);

        $values = [
            'sample_count' => $weightedSamples,
            'coverage_pct' => (int) round(min(100.0, $weightedSamples / 288 * 100)),
            'avg_cpu' => $avg('cpu') !== null ? round($avg('cpu'), 2) : null,
            'max_cpu' => $max('cpu') !== null ? round($max('cpu'), 2) : null,
            'avg_gpu' => $avg('gpu_busy') !== null ? round($avg('gpu_busy'), 2) : null,
            'max_gpu' => $max('gpu_busy') !== null ? round($max('gpu_busy'), 2) : null,
            'avg_load' => $avgLoad !== null ? round($avgLoad, 2) : null,
            'max_load' => $max('load_avg') !== null ? round($max('load_avg'), 2) : null,
            'load_per_core_avg' => ($avgLoad !== null && $cores !== null)
                ? round($avgLoad / $cores, 3) : null,
            'avg_mem_pressure' => $avg('mem_pressure') !== null ? (int) round($avg('mem_pressure')) : null,
            'max_mem_pressure' => $max('mem_pressure') !== null ? (int) $max('mem_pressure') : null,
            'avg_swap_mb' => $avgSwap !== null ? round($avgSwap, 2) : null,
            'max_swap_mb' => $max('swap_mb') !== null ? (int) $max('swap_mb') : null,
            'swap_pct_avg' => ($avgSwap !== null && $ramGb !== null)
                ? round($avgSwap / ($ramGb * 1024) * 100, 2) : null,
            'avg_compressed_mb' => $avg('compressed_mb') !== null ? (int) round($avg('compressed_mb')) : null,
            'avg_package_watts' => $avg('package_watts') !== null ? round($avg('package_watts'), 2) : null,
            'max_package_watts' => $max('package_watts') !== null ? round($max('package_watts'), 2) : null,
            'avg_disk_r_bps' => $avg('disk_r_bps') !== null ? (int) round($avg('disk_r_bps')) : null,
            'avg_disk_w_bps' => $avg('disk_w_bps') !== null ? (int) round($avg('disk_w_bps')) : null,
            'avg_net_in_bps' => $avg('net_in_bps') !== null ? (int) round($avg('net_in_bps')) : null,
            'avg_net_out_bps' => $avg('net_out_bps') !== null ? (int) round($avg('net_out_bps')) : null,
            'worst_thermal' => ($worstRank < 0) ? null : $rankNames[$worstRank],
            'thermal_elevated_pct' => ($thermalKnown < 1)
                ? null : round($thermalElevated / $thermalKnown * 100, 1),
            'top_cpu_proc' => null,
            'top_cpu_proc_pct' => null,
        ];

        if ($hasTopProcs && $latestRow !== null && ! empty($latestRow->top_procs)) {
            $parsed = $this->parseTopProcsParts($latestRow->top_procs);
            if ($parsed !== null) {
                $best = null;
                foreach ($parsed['c'] as $item) {
                    if ($best === null || $item['cpu'] > $best['cpu']) {
                        $best = $item;
                    }
                }
                if ($best !== null) {
                    // Re-sanitize on copy: summary safety must not rest solely
                    // on the ingest-time strip in the raw top_procs payload.
                    $procName = $this->sanitizeTopProcName($best['n']);
                    if ($procName !== null) {
                        $values['top_cpu_proc'] = $procName;
                        $values['top_cpu_proc_pct'] = round((float) $best['cpu'], 1);
                    }
                }
            }
        }

        return $values;
    }

    /**
     * Core count and RAM (GB) for load/swap normalisation. NULL when the
     * machine row is missing or has a non-positive value.
     *
     * @param string $serial
     * @return array{0:int|null,1:float|null}
     */
    private function machineCoresAndRamGb($serial)
    {
        try {
            $machine = Machine_model::where('serial_number', $serial)
                ->first(['number_processors', 'physical_memory']);
        } catch (\Throwable $e) {
            return [null, null];
        }
        if ($machine === null) {
            return [null, null];
        }
        $cores = (int) $machine->number_processors;
        $ram = is_numeric($machine->physical_memory) ? (float) $machine->physical_memory : 0.0;

        return [$cores > 0 ? $cores : null, $ram > 0 ? $ram : null];
    }

    /**
     * @return bool
     */
    private function hasSummaryTable()
    {
        return $this->schemaHasTable('sysmetrics_summary');
    }

    /**
     * @param string $column
     * @return bool
     */
    private function schemaHasColumn($column)
    {
        if (! array_key_exists($column, $this->columnCache)) {
            /** @var \Illuminate\Database\Connection $conn */
            $conn = Sysmetrics_model::resolveConnection();
            $this->columnCache[$column] = $conn->getSchemaBuilder()
                ->hasColumn('sysmetrics', $column);
        }

        return $this->columnCache[$column];
    }

    /**
     * @param string $table
     * @return bool
     */
    private function schemaHasTable($table)
    {
        $key = 'table:' . $table;
        if (! array_key_exists($key, $this->columnCache)) {
            /** @var \Illuminate\Database\Connection $conn */
            $conn = Sysmetrics_summary_model::resolveConnection();
            $this->columnCache[$key] = $conn->getSchemaBuilder()->hasTable($table);
        }

        return $this->columnCache[$key];
    }

    /**
     * @return bool
     */
    private function hasSampleCount()
    {
        if ($this->sampleCountColumn === null) {
            /** @var \Illuminate\Database\Connection $conn */
            $conn = Sysmetrics_model::resolveConnection();
            $this->sampleCountColumn = $conn->getSchemaBuilder()
                ->hasColumn('sysmetrics', 'sample_count');
        }

        return $this->sampleCountColumn;
    }

    /**
     * A stored average sits on the 15-minute timestamp. A resent original
     * sample with that same timestamp has to replace it, or insertOrIgnore
     * keeps the average and drops the original.
     *
     * @param string $serial
     * @param array $save
     */
    private function replaceCoarseCollisions($serial, $save)
    {
        $edge = time() - 259200;
        $oldTs = [];
        foreach ($save as $row) {
            if ($row['ts'] < $edge) {
                $oldTs[] = $row['ts'];
            }
        }
        if (! $oldTs) {
            return;
        }

        foreach (array_chunk($oldTs, 400) as $chunk) {
            Sysmetrics_model::where('serial_number', $serial)
                ->where('sample_count', '>', 1)
                ->whereIn('ts', $chunk)
                ->delete();
        }
    }

    /**
     * Collapse samples older than 3 days into 15-minute averages.
     *
     * @param string $serial
     * @param int $cutoff
     * @param array $uploaded timestamps in this check-in
     */
    private function pruneCoarse($serial, $cutoff, array $uploaded)
    {
        $edge = time() - 259200;
        if ($edge <= $cutoff) {
            return;
        }

        $rows = Sysmetrics_model::where('serial_number', $serial)
            ->where('ts', '>=', $cutoff)
            ->where('ts', '<', $edge)
            ->orderBy('ts', 'asc')
            ->get();
        if ($rows->count() < 2) {
            return;
        }

        $groups = [];
        foreach ($rows as $row) {
            $bucket = intdiv((int) $row->ts, 900) * 900;
            $groups[$bucket][] = $row;
        }

        $deleteIds = [];
        $inserts = [];
        foreach ($groups as $bucket => $group) {
            if (count($group) < 2) {
                continue;
            }
            $source = $this->rowsToAverage($group, $uploaded);
            // The 15-minute mark can sit just outside retention. Store the
            // average on the newest snapshot so the next check-in does not
            // delete it before those samples have expired.
            $storedTs = (int) $bucket;
            if ($storedTs < $cutoff) {
                foreach ($source as $sample) {
                    $storedTs = max($storedTs, (int) $sample->ts);
                }
            }
            $inserts[] = $this->averageRows($source, $serial, $storedTs);
            foreach ($group as $row) {
                $deleteIds[] = (int) $row->id;
            }
        }
        if (! $deleteIds) {
            return;
        }

        $connection = Sysmetrics_model::getConnectionResolver()->connection();
        $connection->transaction(function () use ($deleteIds, $inserts) {
            foreach (array_chunk($deleteIds, 400) as $chunk) {
                Sysmetrics_model::whereIn('id', $chunk)->delete();
            }
            foreach (array_chunk($inserts, 30) as $chunk) {
                Sysmetrics_model::insert($chunk);
            }
        });
    }

    /**
     * Raw rows already stored are the rest of a bucket the 3-day edge split.
     * They merge into the average. A replay of two or more original snapshots
     * in this check-in replaces the average, so a full resend is not counted twice.
     *
     * @param array $group
     * @param array $uploaded
     * @return array
     */
    private function rowsToAverage($group, array $uploaded)
    {
        $raw = [];
        $replayed = 0;
        $aggregates = 0;
        foreach ($group as $row) {
            if ((int) ($row->sample_count ?: 1) <= 1) {
                $raw[] = $row;
                if (isset($uploaded[(int) $row->ts])) {
                    $replayed++;
                }
                continue;
            }
            $aggregates++;
        }
        if ($aggregates > 0 && $replayed < 2) {
            return $group;
        }
        if ($raw) {
            return $raw;
        }

        return $group;
    }

    /**
     * @param array $rows
     * @param string $serial
     * @param int $bucket
     * @return array
     */
    private function averageRows($rows, $serial, $bucket)
    {
        $integers = [
            'mem_used_mb' => true,
            'compressed_mb' => true,
            'swap_mb' => true,
            'disk_r_bps' => true,
            'disk_w_bps' => true,
            'net_in_bps' => true,
            'net_out_bps' => true,
            'mem_pressure' => true,
        ];
        $metrics = [
            'cpu_user', 'cpu_sys', 'cpu_idle',
            'load_avg', 'load_avg_5', 'load_avg_15',
            'mem_used_pct', 'mem_used_mb', 'compressed_mb', 'swap_mb',
            'disk_r_bps', 'disk_w_bps', 'net_in_bps', 'net_out_bps',
            'gpu_busy', 'package_watts', 'cpu_watts', 'gpu_watts', 'ane_watts',
            'mem_pressure',
        ];
        $ranks = [
            'Nominal' => 0,
            'Moderate' => 1,
            'Heavy' => 2,
            'Trapping' => 3,
            'Sleeping' => 4,
        ];

        $row = array_fill_keys((new Sysmetrics_model())->getFillable(), null);
        $row['serial_number'] = $serial;
        $row['ts'] = $bucket;
        $count = 0;
        foreach ($rows as $sample) {
            $count += (int) ($sample->sample_count ?: 1);
        }
        $row['sample_count'] = $count;

        foreach ($metrics as $field) {
            $sum = 0.0;
            $weight = 0;
            foreach ($rows as $sample) {
                if ($sample->$field === null || $sample->$field === '') {
                    continue;
                }
                $n = (int) ($sample->sample_count ?: 1);
                $sum += ((float) $sample->$field) * $n;
                $weight += $n;
            }
            if ($weight === 0) {
                continue;
            }
            $value = $sum / $weight;
            $row[$field] = isset($integers[$field]) ? (int) round($value) : $value;
        }

        $best = null;
        $bestRank = -1;
        foreach ($rows as $sample) {
            $level = $sample->thermal_pressure;
            if ($level === null || $level === '' || ! isset($ranks[$level]) || $ranks[$level] <= $bestRank) {
                continue;
            }
            $bestRank = $ranks[$level];
            $best = $level;
        }
        $row['thermal_pressure'] = $best;

        $row['top_procs'] = $this->mergeTopProcs($rows);

        return $row;
    }

    /**
     * Sum interval (d:) process CPU-seconds across the bucket. Legacy c: rows
     * keep the old busiest-sample string when no d: members exist.
     *
     * @param array $rows
     * @return string|null
     */
    private function mergeTopProcs($rows)
    {
        $cpuSec = [];
        $cpuRss = [];
        $cpuRssN = [];
        $memRss = [];
        $memRssN = [];
        $memCpu = [];
        $elapsedSum = 0;
        $hasInterval = false;
        $bestLoad = -1.0;
        $bestLegacy = null;

        foreach ($rows as $sample) {
            $top = $sample->top_procs;
            if ($top === null || $top === '') {
                continue;
            }
            $parsed = $this->parseTopProcsParts($top);
            if ($parsed === null) {
                continue;
            }
            if ($parsed['elapsed'] !== null) {
                $hasInterval = true;
                $elapsed = (int) $parsed['elapsed'];
                $elapsedSum += $elapsed;
                foreach ($parsed['c'] as $item) {
                    $name = $item['n'];
                    $cpuSec[$name] = ($cpuSec[$name] ?? 0.0) + ($item['cpu'] / 100.0) * $elapsed;
                    $cpuRss[$name] = ($cpuRss[$name] ?? 0.0) + $item['rss'];
                    $cpuRssN[$name] = ($cpuRssN[$name] ?? 0) + 1;
                }
                foreach ($parsed['m'] as $item) {
                    $name = $item['n'];
                    $memRss[$name] = ($memRss[$name] ?? 0.0) + $item['rss'];
                    $memRssN[$name] = ($memRssN[$name] ?? 0) + 1;
                    $memCpu[$name] = ($memCpu[$name] ?? 0.0) + $item['cpu'];
                }
                continue;
            }
            $load = 0.0;
            if ($sample->cpu_user !== null && $sample->cpu_user !== '') {
                $load += (float) $sample->cpu_user;
            }
            if ($sample->cpu_sys !== null && $sample->cpu_sys !== '') {
                $load += (float) $sample->cpu_sys;
            }
            if ($load > $bestLoad) {
                $bestLoad = $load;
                $bestLegacy = $top;
            }
        }

        if (! $hasInterval) {
            return $bestLegacy;
        }
        if ($elapsedSum < 1) {
            return 'd60:c:#m:';
        }

        $cpuList = [];
        foreach ($cpuSec as $name => $seconds) {
            $pct = 100.0 * $seconds / $elapsedSum;
            $rss = isset($cpuRssN[$name]) && $cpuRssN[$name] > 0
                ? (int) round($cpuRss[$name] / $cpuRssN[$name])
                : 0;
            $cpuList[] = [$name, $pct, $rss];
        }
        usort($cpuList, function ($a, $b) {
            return $b[1] <=> $a[1];
        });
        $cpuList = array_slice($cpuList, 0, 10);

        $memList = [];
        foreach ($memRss as $name => $sum) {
            $n = $memRssN[$name];
            $rss = (int) round($sum / $n);
            $cpu = ($memCpu[$name] ?? 0.0) / $n;
            $memList[] = [$name, $cpu, $rss];
        }
        usort($memList, function ($a, $b) {
            return $b[2] <=> $a[2];
        });
        $memList = array_slice($memList, 0, 3);

        // Keep under the controller parseTopProcs 2000-byte guard so long
        // multibyte names cannot make coarsened rows silently vanish on read.
        while (true) {
            $cpuParts = [];
            foreach ($cpuList as $item) {
                $cpuParts[] = $item[0] . '|' . number_format($item[1], 1, '.', '') . '|' . $item[2];
            }
            $memParts = [];
            foreach ($memList as $item) {
                $memParts[] = $item[0] . '|' . number_format($item[1], 1, '.', '') . '|' . $item[2];
            }
            $encoded = 'd' . $elapsedSum . ':c:' . implode(';', $cpuParts) . '#m:' . implode(';', $memParts);
            if (strlen($encoded) <= 2000) {
                return $encoded;
            }
            if (count($cpuList) > 1) {
                array_pop($cpuList);
                continue;
            }
            if (count($memList) > 0) {
                array_pop($memList);
                continue;
            }
            // Still too long with one CPU name: truncate the name bytes.
            $name = (string) $cpuList[0][0];
            if (strlen($name) <= 1) {
                return 'd' . $elapsedSum . ':c:#m:';
            }
            if (function_exists('mb_substr')) {
                $cpuList[0][0] = mb_substr($name, 0, max(1, mb_strlen($name, 'UTF-8') - 1), 'UTF-8');
            } else {
                $cpuList[0][0] = substr($name, 0, max(1, strlen($name) - 1));
            }
        }
    }

    /**
     * @param string $value
     * @return array|null
     */
    private function parseTopProcsParts($value)
    {
        $value = trim((string) $value);
        if ($value === '' || ! preg_match('/^(?:d([0-9]+):)?c:([^#]*)#m:(.*)$/', $value, $match)) {
            return null;
        }
        $elapsed = ($match[1] !== '') ? (int) $match[1] : null;
        $cpu = [];
        foreach (explode(';', $match[2]) as $item) {
            $item = trim($item);
            if ($item === '' || ! preg_match('/^([^|]+)\|([0-9]+(?:\.[0-9]+)?)\|([0-9]+)$/', $item, $piece)) {
                continue;
            }
            $cpu[] = [
                'n' => $piece[1],
                'cpu' => (float) $piece[2],
                'rss' => (int) $piece[3],
            ];
        }
        $mem = [];
        foreach (explode(';', $match[3]) as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            if (preg_match('/^([^|]+)\|([0-9]+(?:\.[0-9]+)?)\|([0-9]+)$/', $item, $piece)) {
                $mem[] = [
                    'n' => $piece[1],
                    'cpu' => (float) $piece[2],
                    'rss' => (int) $piece[3],
                ];
            } elseif (preg_match('/^([^|]+)\|([0-9]+)$/', $item, $piece)) {
                $mem[] = [
                    'n' => $piece[1],
                    'cpu' => 0.0,
                    'rss' => (int) $piece[2],
                ];
            }
        }

        return ['elapsed' => $elapsed, 'c' => $cpu, 'm' => $mem];
    }
}
