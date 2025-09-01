<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddTimestampColumnsTo0CustomerRelationshipTypes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_customer_relationship_types', function (Blueprint $table) {
            $table->timestamps(); // Adds created_at and updated_at (nullable by default)
            $table->unsignedBigInteger('created_by')->nullable()->after('updated_at');
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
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
            $table->dropColumn(['created_at', 'updated_at', 'created_by', 'updated_by']);
        });
    }
}
