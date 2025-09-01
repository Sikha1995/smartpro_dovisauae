<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddMonthlyGraceTimeConfigsToSysPrefs extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('0_sys_prefs')->insert([
            [
                "name" => "working_hours_monthly_grace_time",
                "category" => "setup.hr",
                "type" => "int",
                "length" => 8,
                "value" => ''
            ],
            [
                "name" => "late_in_monthly_grace_time",
                "category" => "setup.hr",
                "type" => "int",
                "length" => 8,
                "value" => ''
            ],
            [
                "name" => "early_out_monthly_grace_time",
                "category" => "setup.hr",
                "type" => "int",
                "length" => 8,
                "value" => ''
            ]
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('0_sys_prefs')->whereIn(
            "name",
            [
                'working_hours_monthly_grace_time',
                'late_in_monthly_grace_time',
                'early_out_monthly_grace_time'
            ]
        )->delete();
    }
}
