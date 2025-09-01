<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateJobOrderCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('0_job_order_comments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('trans_no');
            $table->unsignedBigInteger('type');
            $table->unsignedBigInteger('line_id')->nullable();
            $table->text('comment');
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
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
        Schema::dropIfExists('0_job_order_comments');
    }
}
