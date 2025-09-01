<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddLineIdColumnToCustomStatusUpdatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_custom_status_updates', function (Blueprint $table) {
            $table->unsignedBigInteger('line_id')->nullable()->after('trans_no');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_custom_status_updates', function (Blueprint $table) {
            $table->dropColumn('line_id');
        });
    }
}
