<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCustomWorkStatusTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('0_custom_work_status', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->text('custom_remark')->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('email_notification')->default(false);
            $table->boolean('sms_notification')->default(false);
            $table->integer('updated_by')->nullable();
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
        Schema::dropIfExists('0_custom_work_status');
    }
}
