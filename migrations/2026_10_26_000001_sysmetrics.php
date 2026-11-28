<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class Sysmetrics extends Migration
{
    private $tableName = 'sysmetrics';

    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->create($this->tableName, function (Blueprint $table) {
            $table->increments('id');
            $table->string('serial_number');
            $table->bigInteger('ts');
            $table->double('cpu_user')->nullable();
            $table->double('cpu_sys')->nullable();
            $table->double('cpu_idle')->nullable();
            $table->double('load_avg')->nullable();
            $table->double('load_avg_5')->nullable();
            $table->double('load_avg_15')->nullable();
            $table->double('mem_used_pct')->nullable();
            $table->integer('mem_used_mb')->nullable();
            $table->integer('compressed_mb')->nullable();
            $table->integer('swap_mb')->nullable();
            $table->bigInteger('disk_r_bps')->nullable();
            $table->bigInteger('disk_w_bps')->nullable();
            $table->bigInteger('net_in_bps')->nullable();
            $table->bigInteger('net_out_bps')->nullable();
            $table->double('gpu_busy')->nullable();
            $table->double('package_watts')->nullable();
            $table->string('thermal_pressure')->nullable();

            $table->unique(['serial_number', 'ts'], 'sysmetrics_serial_ts_unique');
            $table->index('ts');
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->dropIfExists($this->tableName);
    }
}
