<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UpdateTermsIn0PaymentTermsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('0_payment_terms')
            ->where('terms_indicator', PMT_TERMS_DELAYED_1)
            ->update(['terms' => 'Due on Receipt']);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('0_payment_terms')
            ->where('terms_indicator', PMT_TERMS_DELAYED_1)
            ->update(['terms' => 'Invoice without payment']);
    }
}
