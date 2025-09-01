<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAutopopulateDocumentdataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
  public function up(): void
    {
        Schema::create('0_dms_autopopulate_documentdata', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('relation_type_id');
            $table->unsignedBigInteger('document_type_id');
            $table->json('mappings');
            $table->timestamps();

            $table->foreign('relation_type_id')
                  ->references('id')
                  ->on('0_customer_relationship_types')
                  ->onDelete('cascade');

            $table->foreign('document_type_id')
                  ->references('id')
                  ->on('0_dms_document_types')
                  ->onDelete('cascade');
        });
    }
    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('0_dms_autopopulate_documentdata');
    }
}
