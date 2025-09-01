<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class RemoveColumnRelationtypeFromDocumentTypesTbl extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_dms_document_types', function (Blueprint $table) {
            $table->dropColumn('relationship_type');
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
            $table->smallInteger('relationship_type');
        });
    }
}
