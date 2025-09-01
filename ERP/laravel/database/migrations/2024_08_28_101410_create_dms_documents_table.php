<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateDmsDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('0_dms_documents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->smallInteger('doc_type');
            $table->smallInteger('relation_id');            
            $table->string('reference')->nullable();
            $table->date('issued_on');
            $table->date('expires_on')->nullable();
            $table->string('file','255');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('0_dms_documents');
    }
}
