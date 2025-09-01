<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddHierarchyParentIdsColumnToCustomerRelationshipsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_customer_relationships', function (Blueprint $table) {
            $table->string('hierarchy_parent_ids')->nullable()->after('relation_id');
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
            $table->dropColumn('hierarchy_parent_ids');
        });
    }
}
