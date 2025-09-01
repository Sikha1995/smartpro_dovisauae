<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddApplicationIdPatternAndTransactionIdPatternToStockCategoryTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_stock_category', function (Blueprint $table) {
            $table->bigInteger('application_id_pattern_id')->nullable()->after('usr_sel_ac');
            $table->bigInteger('transaction_id_pattern_id')->nullable()->after('application_id_pattern_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_stock_category', function (Blueprint $table) {
            $table->dropColumn('application_id_pattern_id');
            $table->dropColumn('transaction_id_pattern_id');
        });
    }
}
