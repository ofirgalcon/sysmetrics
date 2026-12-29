<?php

use munkireport\models\MRModel as Eloquent;

class Sysmetrics_summary_model extends Eloquent
{
    protected $table = 'sysmetrics_summary';

    protected $fillable = [
        'serial_number',
        'latest_ts',
        'window_start',
        'sample_count',
        'coverage_pct',
        'avg_cpu',
        'max_cpu',
        'avg_gpu',
        'max_gpu',
        'avg_load',
        'max_load',
        'load_per_core_avg',
        'avg_mem_pressure',
        'max_mem_pressure',
        'avg_swap_mb',
        'max_swap_mb',
        'swap_pct_avg',
        'avg_compressed_mb',
        'avg_package_watts',
        'max_package_watts',
        'avg_disk_r_bps',
        'avg_disk_w_bps',
        'avg_net_in_bps',
        'avg_net_out_bps',
        'worst_thermal',
        'thermal_elevated_pct',
        'top_cpu_proc',
        'top_cpu_proc_pct',
    ];

    public $timestamps = false;
}
