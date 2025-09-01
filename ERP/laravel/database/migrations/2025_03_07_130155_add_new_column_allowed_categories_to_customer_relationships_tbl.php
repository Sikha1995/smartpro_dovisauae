<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddNewColumnAllowedCategoriesToCustomerRelationshipsTbl extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_customer_relationships', function (Blueprint $table) {
            $table->string('allowed_categories')->nullable()->after('entity_data');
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
            $table->dropColumn('allowed_categories');
        });
    }
}
