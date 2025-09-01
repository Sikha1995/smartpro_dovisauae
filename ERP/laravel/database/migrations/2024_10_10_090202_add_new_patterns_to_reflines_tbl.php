<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Dms\Requests;

class AddNewPatternsToReflinesTbl extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('0_reflines')->insert([
            'trans_type' => Requests::DMS_REQUEST,
             'prefix'    => '',
             'pattern'   => 'DMSRQST{00001}',
             'description' => '',
             'default'     => 1,
             'inactive'    => 0,
           ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('0_reflines')->where('trans_type',Requests::DMS_REQUEST)->delete();
    }
}
