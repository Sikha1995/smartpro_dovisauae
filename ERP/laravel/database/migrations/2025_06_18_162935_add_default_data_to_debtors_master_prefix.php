<?php

use App\Models\Sales\Customer;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddDefaultDataToDebtorsMasterPrefix extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $rawPrefix = pref('axispro.customer_id_prefix') ?? '';
        $prefix = trim($rawPrefix) !== '' ? $rawPrefix : null;
        $nextValue = Customer::nextRefNo($rawPrefix) + 1;
        DB::table('0_debtors_master_prefix')->insert([
            [
                "prefix" => $prefix,
                "value" => $nextValue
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
        $rawPrefix = pref('axispro.customer_id_prefix') ?? '';
        $prefix = trim($rawPrefix) !== '' ? $rawPrefix : null;
        DB::table('0_debtors_master_prefix')
        ->where('prefix', $prefix)
        ->delete();
    }
}
