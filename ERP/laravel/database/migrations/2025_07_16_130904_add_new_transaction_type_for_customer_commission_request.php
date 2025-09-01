<?php

use App\Models\Dms\CustomerCommissionRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddNewTransactionTypeForCustomerCommissionRequest extends Migration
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
                'id' => CustomerCommissionRequest::CUSTOMER_COMMISSION_REQUEST,
                'name' => 'Customer Commission Request',
                'table' => '0_customer_commission_request',
                'col_trans_no' => 'id',
                'col_reference' => 'reference',
                'col_trans_date' => '',
                'next_trans_no' => 0
            ]
        ]);
        DB::table('0_reflines')->insert([
            [
                "trans_type" => CustomerCommissionRequest::CUSTOMER_COMMISSION_REQUEST,
                "prefix" => '',
                "pattern" => 'CCRQST{00001}',
                "description" => '',
                "default" => 1,
                "inactive" => 0
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_customer_commission_request', function (Blueprint $table) {
            DB::table('0_reflines')->where('trans_type',CustomerCommissionRequest::CUSTOMER_COMMISSION_REQUEST)->delete();
        });
    }
}
