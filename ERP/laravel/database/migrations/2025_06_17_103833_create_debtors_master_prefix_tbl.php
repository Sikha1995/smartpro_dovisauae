<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateDebtorsMasterPrefixTbl extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('0_debtors_master_prefix', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('prefix')->nullable()->unique(); // Unique prefix
            $table->unsignedBigInteger('value')->default(0); // Next number for the prefix
            $table->unsignedBigInteger('inactive')->default(0);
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
        Schema::dropIfExists('0_debtors_master_prefix');
    }
}
