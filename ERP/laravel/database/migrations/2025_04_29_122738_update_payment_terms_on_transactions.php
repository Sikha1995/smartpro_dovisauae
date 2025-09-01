<?php

use App\Traits\MigratesData;
use App\Models\Sales\CustomerTransaction;
use App\Models\Sales\SalesOrder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class UpdatePaymentTermsOnTransactions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::transaction(function () {
            CustomerTransaction::whereIn('type', [CustomerTransaction::INVOICE, CustomerTransaction::DELIVERY, CustomerTransaction::CREDIT])
                ->where('payment_terms', 5)
                ->update(['payment_terms' => PMT_TERMS_DELAYED_1]);

            SalesOrder::whereType(SalesOrder::ORDER)
                ->where('payment_terms', 5)
                ->update(['payment_terms' => PMT_TERMS_DELAYED_1]);
        });
        
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
