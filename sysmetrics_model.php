<?php

use munkireport\models\MRModel as Eloquent;

class Sysmetrics_model extends Eloquent
{
    protected $table = 'sysmetrics';

    protected $fillable = [
        'serial_number',
        'ts',
        'cpu_user',
        'cpu_sys',
        'cpu_idle',
        'load_avg',
        'load_avg_5',
        'load_avg_15',
        'mem_used_pct',
        'mem_used_mb',
        'compressed_mb',
        'swap_mb',
        'disk_r_bps',
        'disk_w_bps',
        'net_in_bps',
        'net_out_bps',
        'gpu_busy',
        'package_watts',
        'cpu_watts',
        'gpu_watts',
        'ane_watts',
        'mem_pressure',
        'thermal_pressure',
        'sample_count',
        'top_procs',
    ];

    public $timestamps = false;
}
