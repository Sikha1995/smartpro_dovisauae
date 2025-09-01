<?php

use Illuminate\Database\Migrations\Migration;

class AddMaxDiscPaymentInSysPrefs extends Migration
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
                "name" => "max_disc_payment",
                "category" => "glsetup.sales",
                "type" => "int",
                "length" => 15,
                "value" => 0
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
                'max_disc_payment',
            ]
        )->delete();
    }
}
