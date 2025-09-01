<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ChangeDatatypeOfNotifyBeforeColumnOfDmsDocumentTypesTbl extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_dms_document_types', function (Blueprint $table) {
            $table->integer('notify_before')->change();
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
            $table->decimal("notify_before")->change();
        });
    }
}
