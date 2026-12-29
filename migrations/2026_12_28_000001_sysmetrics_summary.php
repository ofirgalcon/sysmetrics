<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class SysmetricsSummary extends Migration
{
    private $tableName = 'sysmetrics_summary';

    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->create($this->tableName, function (Blueprint $table) {
            $table->increments('id');
            $table->string('serial_number');
            $table->bigInteger('latest_ts')->nullable();
            $table->bigInteger('window_start')->nullable();
            $table->unsignedInteger('sample_count')->nullable();
            $table->unsignedInteger('coverage_pct')->nullable();
            $table->double('avg_cpu')->nullable();
            $table->double('max_cpu')->nullable();
            $table->double('avg_gpu')->nullable();
            $table->double('max_gpu')->nullable();
            $table->double('avg_load')->nullable();
            $table->double('max_load')->nullable();
            $table->double('load_per_core_avg')->nullable();
            $table->double('avg_mem_pressure')->nullable();
            $table->double('max_mem_pressure')->nullable();
            $table->double('avg_swap_mb')->nullable();
            $table->double('max_swap_mb')->nullable();
            $table->double('swap_pct_avg')->nullable();
            $table->double('avg_compressed_mb')->nullable();
            $table->double('avg_package_watts')->nullable();
            $table->double('max_package_watts')->nullable();
            $table->bigInteger('avg_disk_r_bps')->nullable();
            $table->bigInteger('avg_disk_w_bps')->nullable();
            $table->bigInteger('avg_net_in_bps')->nullable();
            $table->bigInteger('avg_net_out_bps')->nullable();
            $table->string('worst_thermal')->nullable();
            $table->double('thermal_elevated_pct')->nullable();
            $table->string('top_cpu_proc', 255)->nullable();
            $table->double('top_cpu_proc_pct')->nullable();

            $table->unique('serial_number', 'sysmetrics_summary_serial_unique');
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->dropIfExists($this->tableName);
    }
}
