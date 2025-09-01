<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class InsertAdditionalDocumentTypeInto0DmsDocumentTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_dms_document_types', function (Blueprint $table) {
            DB::table('0_dms_document_types')->insert([
                'name' => 'Additional Document',
                'notify_before' => null,
                'notify_before_unit' => null,
                'is_required' => 0,
                'issue_date_required' => 0,
                'expire_date_required' => 0,
                'is_additional_document' => 1,
            ]);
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
            DB::table('0_dms_document_types')
            ->where('name', 'Additional Document')
            ->where('is_additional_document', 1)
            ->delete();
        });
    }
}
