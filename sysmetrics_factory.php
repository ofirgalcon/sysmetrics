<?php

if (! function_exists('sysmetrics_factory_next_ts')) {
    /**
     * Walk back in 5-minute buckets so multi-row seeds fill the default 8h graph.
     */
    function sysmetrics_factory_next_ts()
    {
        static $i = 0;
        $slot = $i % 96; // 8 hours @ 300s
        $i++;
        return (intdiv(time(), 300) * 300) - ($slot * 300);
    }
}

/**
 * Weighted pick skewed toward everyday Apple Silicon idle/light load.
 */
if (! function_exists('sysmetrics_factory_pick')) {
    function sysmetrics_factory_pick(Faker\Generator $faker, array $bands)
    {
        $roll = $faker->numberBetween(1, 100);
        $acc = 0;
        foreach ($bands as $band) {
            $acc += $band[2];
            if ($roll <= $acc) {
                return $faker->randomFloat($band[3] ?? 1, $band[0], $band[1]);
            }
        }
        $last = end($bands);
        return $faker->randomFloat($last[3] ?? 1, $last[0], $last[1]);
    }
}

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Sysmetrics_model::class, function (Faker\Generator $faker) {
    // Local Mac (last ~2 weeks): cpu_user p50≈13.6 p90≈23.5; package_watts p50≈0.82 p90≈4.6.
    $cpu_user = round(sysmetrics_factory_pick($faker, [
        [5.0, 12.0, 40, 1],
        [12.0, 20.0, 40, 1],
        [20.0, 32.0, 20, 1],
    ]), 1);
    $cpu_sys = round(sysmetrics_factory_pick($faker, [
        [2.0, 5.0, 50, 1],
        [5.0, 9.0, 35, 1],
        [9.0, 18.0, 15, 1],
    ]), 1);
    $cpu_idle = max(0, round(100 - $cpu_user - $cpu_sys, 1));

    $package = round(sysmetrics_factory_pick($faker, [
        [0.15, 1.0, 50, 2],
        [1.0, 3.5, 30, 2],
        [3.5, 8.5, 20, 2],
    ]), 2);
    // cpu_watts dominates package; gpu/ane are small on AS at desk load.
    $cpu_watts = round(min($package, $package * $faker->randomFloat(2, 0.75, 0.95)), 2);
    $remain = max(0, round($package - $cpu_watts, 2));
    $gpu_watts = round($remain * $faker->randomFloat(2, 0.7, 1.0), 2);
    $ane_watts = round(max(0, $remain - $gpu_watts), 2);
    if ($faker->boolean(85)) {
        $ane_watts = 0.0;
        $gpu_watts = $remain;
    }

    $load1 = round(sysmetrics_factory_pick($faker, [
        [1.0, 2.5, 35, 2],
        [2.5, 5.0, 45, 2],
        [5.0, 9.0, 20, 2],
    ]), 2);
    $mem_used_pct = round(sysmetrics_factory_pick($faker, [
        [58.0, 68.0, 30, 1],
        [68.0, 75.0, 50, 1],
        [75.0, 82.0, 20, 1],
    ]), 1);
    // ~32 GB machine under load: used ≈20–25 GB, compressed often 8–13 GB.
    $mem_used_mb = (int) round($mem_used_pct / 100 * $faker->numberBetween(28000, 36000));
    $compressed_mb = (int) round(sysmetrics_factory_pick($faker, [
        [7000, 10000, 30, 0],
        [10000, 12500, 50, 0],
        [12500, 14000, 20, 0],
    ]));
    $swap_mb = (int) round(sysmetrics_factory_pick($faker, [
        [2000, 3500, 40, 0],
        [3500, 5000, 45, 0],
        [5000, 6500, 15, 0],
    ]));

    $gpu_busy = round(sysmetrics_factory_pick($faker, [
        [0.0, 8.0, 40, 1],
        [8.0, 30.0, 40, 1],
        [30.0, 55.0, 20, 1],
    ]), 1);

    // top_procs CPU is % of one core (browser often 40–80 while chip cpu_user is ~15%).
    $browser = $faker->randomElement(['Google Chrome', 'Safari']);
    $office = $faker->randomElement(['Microsoft Excel', 'Microsoft Word', 'Microsoft Outlook']);
    $browser_cpu = round(sysmetrics_factory_pick($faker, [
        [40.0, 60.0, 30, 1],
        [60.0, 80.0, 55, 1],
        [80.0, 95.0, 15, 1],
    ]), 1);
    $ws_cpu = round($faker->randomFloat(1, 20, 50), 1);
    $office_cpu = round($faker->randomFloat(1, 5, 35), 1);
    $browser_rss = $faker->numberBetween(500, 1100);
    $office_rss = $faker->numberBetween(300, 700);
    $ws_rss = $faker->numberBetween(160, 220);
    $slack_rss = $faker->numberBetween(250, 450);
    $elapsed = $faker->numberBetween(295, 310);

    return [
        'ts' => sysmetrics_factory_next_ts(),
        'cpu_user' => $cpu_user,
        'cpu_sys' => $cpu_sys,
        'cpu_idle' => $cpu_idle,
        'load_avg' => $load1,
        'load_avg_5' => round(max(0.5, $load1 * $faker->randomFloat(2, 0.75, 1.05)), 2),
        'load_avg_15' => round(max(0.4, $load1 * $faker->randomFloat(2, 0.55, 0.95)), 2),
        'mem_used_pct' => $mem_used_pct,
        'mem_used_mb' => $mem_used_mb,
        'compressed_mb' => $compressed_mb,
        'swap_mb' => $swap_mb,
        'disk_r_bps' => (int) round(sysmetrics_factory_pick($faker, [
            [200000, 2000000, 40, 0],
            [2000000, 15000000, 40, 0],
            [15000000, 60000000, 20, 0],
        ])),
        'disk_w_bps' => (int) round(sysmetrics_factory_pick($faker, [
            [100000, 1500000, 50, 0],
            [1500000, 5000000, 35, 0],
            [5000000, 25000000, 15, 0],
        ])),
        'net_in_bps' => (int) round(sysmetrics_factory_pick($faker, [
            [5000, 100000, 45, 0],
            [100000, 800000, 40, 0],
            [800000, 5000000, 15, 0],
        ])),
        'net_out_bps' => (int) round(sysmetrics_factory_pick($faker, [
            [2000, 40000, 50, 0],
            [40000, 200000, 35, 0],
            [200000, 1500000, 15, 0],
        ])),
        'gpu_busy' => $gpu_busy,
        'package_watts' => $package,
        'cpu_watts' => $cpu_watts,
        'gpu_watts' => $gpu_watts,
        'ane_watts' => $ane_watts,
        'mem_pressure' => $faker->numberBetween(38, 62),
        'thermal_pressure' => $faker->randomElement([
            'Nominal', 'Nominal', 'Nominal', 'Nominal', 'Nominal',
            'Nominal', 'Nominal', 'Nominal', 'Nominal', 'Moderate',
        ]),
        'sample_count' => 1,
        'top_procs' => sprintf(
            'd%d:c:%s|%.1f|%d;WindowServer|%.1f|%d;%s|%.1f|%d;mds_stores|%.1f|%d;Slack|%.1f|%d#m:%s|%.1f|%d;%s|%.1f|%d;Finder|%.1f|%d',
            $elapsed,
            $browser,
            $browser_cpu,
            $browser_rss,
            $ws_cpu,
            $ws_rss,
            $office,
            $office_cpu,
            $office_rss,
            round($faker->randomFloat(1, 3, 8), 1),
            $faker->numberBetween(140, 200),
            round($faker->randomFloat(1, 4, 10), 1),
            $slack_rss,
            $browser,
            $browser_cpu,
            $browser_rss,
            $office,
            $office_cpu,
            $office_rss,
            round($faker->randomFloat(1, 1, 5), 1),
            $faker->numberBetween(180, 320)
        ),
    ];
});
