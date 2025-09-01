<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class Create0CommissionRequestRedeemTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('0_commission_request_redeem', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('request_id');
            $table->date('trans_date');
            $table->decimal('amount', 12, 2);
            $table->string('trans_mode')->nullable();
            $table->string('trans_id')->nullable();
            $table->string('trans_file')->nullable();
            $table->text('comments')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            
            $table->foreign('request_id')
                  ->references('id')
                  ->on('0_customer_commission_request')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('0_commission_request_redeem');
    }
}
