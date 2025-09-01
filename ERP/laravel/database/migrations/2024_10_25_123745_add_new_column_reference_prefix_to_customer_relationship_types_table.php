<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddNewColumnReferencePrefixToCustomerRelationshipTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_customer_relationship_types', function (Blueprint $table) {
            $table->char('reference_prefix',5)->after('full_name');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_customer_relationship_types', function (Blueprint $table) {
           $table->dropColumn('reference_prefix');
        });
    }
}
