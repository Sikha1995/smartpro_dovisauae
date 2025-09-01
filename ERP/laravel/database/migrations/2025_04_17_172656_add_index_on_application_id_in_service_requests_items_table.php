<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddIndexOnApplicationIdInServiceRequestsItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_service_request_items', function (Blueprint $table) {
            $table->index(['application_id'])->comment('Index on application_id for faster lookups');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_service_request_items', function (Blueprint $table) {
            $table->dropIndex(['application_id']);
        });
    }
}
