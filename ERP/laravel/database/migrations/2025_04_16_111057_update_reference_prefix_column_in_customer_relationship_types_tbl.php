<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UpdateReferencePrefixColumnInCustomerRelationshipTypesTbl extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_customer_relationship_types', function (Blueprint $table) {
            $table->string('reference_prefix')->nullable()->default(null)->change();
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
            $table->string('reference_prefix')->nullable(false)->default(null)->change();
        });
    }
}
