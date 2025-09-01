<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddAutofetchTransIdToTransTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_sales_order_details', function (Blueprint $table) {
            $table->integer('autofetch_trans_id')->nullable()->default(null)->after('assignee_id');
        });

        Schema::table('0_debtor_trans_details', function (Blueprint $table) {
            $table->integer('autofetch_trans_id')->nullable()->default(null)->after('assignee_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_sales_order_details', function (Blueprint $table) {
            $table->dropColumn('autofetch_trans_id');
        });

        Schema::table('0_debtor_trans_details', function (Blueprint $table) {
            $table->dropColumn('autofetch_trans_id');
        });
    }
}
