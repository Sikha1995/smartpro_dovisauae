<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddIsAdditionalDocumentTo0DmsDocumentTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */ 
    public function up()
    {
        Schema::table('0_dms_document_types', function (Blueprint $table) {
            $table->boolean('is_additional_document')->default(false)->after('expire_date_required');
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
            $table->dropColumn('is_additional_document');
        });
    }
}
