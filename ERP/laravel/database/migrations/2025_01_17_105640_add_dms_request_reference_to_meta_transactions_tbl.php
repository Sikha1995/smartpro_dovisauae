<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Dms\Requests;
use App\Models\MetaTransaction;

class AddDmsRequestReferenceToMetaTransactionsTbl extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        
            DB::table('0_meta_transactions')->insert([
                [
                    'id' => Requests::DMS_REQUEST,
                    'name' => 'DMS Requests',
                    'table' => '0_dms_requests',
                    'col_trans_no' => 'id',
                    'col_reference' => 'reference',
                    'col_trans_date' => '',
                    'next_trans_no' => 0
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
        MetaTransaction::where('id',Requests::DMS_REQUEST)->delete();
    }
}
