<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class RenameInactiveByToAutoInactiveIn0CustomerRelationships extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_customer_relationships', function (Blueprint $table) {
            $table->renameColumn('inactive_by', 'auto_inactive');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_customer_relationships', function (Blueprint $table) {
            $table->renameColumn('auto_inactive', 'inactive_by');
        });
    }
}
