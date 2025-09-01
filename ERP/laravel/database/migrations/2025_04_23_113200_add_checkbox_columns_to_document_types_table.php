<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddCheckboxColumnsToDocumentTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_dms_document_types', function (Blueprint $table) {
            $table->boolean('issue_date_required')->nullable(false)->default('0');
            $table->boolean('expire_date_required')->nullable(false)->default('0');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_dms_document_types', function (Blueprint $table) {
            $table->boolean('issue_date_required')->nullable(false)->default('0');
            $table->boolean('expire_date_required')->nullable(false)->default('0');
        });
    }
}
