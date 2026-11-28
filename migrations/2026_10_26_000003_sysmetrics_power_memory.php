<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class SysmetricsPowerMemory extends Migration
{
    private $tableName = 'sysmetrics';

    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->double('cpu_watts')->nullable();
            $table->double('gpu_watts')->nullable();
            $table->double('ane_watts')->nullable();
            $table->unsignedTinyInteger('mem_pressure')->nullable();
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->dropColumn(['cpu_watts', 'gpu_watts', 'ane_watts', 'mem_pressure']);
        });
    }
}
