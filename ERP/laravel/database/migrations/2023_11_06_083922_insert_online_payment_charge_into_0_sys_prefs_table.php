<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class InsertOnlinePaymentChargeInto0SysPrefsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('0_sys_prefs')->insert([
            'name' => 'online_payment_charge',
            'category' => 'setup.axispro',
            'type' => 'int',
            'length' => 11,
            'value' => (DB::table('0_sys_prefs')->where('name', 'processing_fee_rate')->value('value') ?: 0) * 100
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('0_sys_prefs')
            ->where('name', 'online_payment_charge')
            ->where('category', 'setup.axispro')
            ->delete();
    }
}
