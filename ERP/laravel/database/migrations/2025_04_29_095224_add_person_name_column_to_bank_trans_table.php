<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPersonNameColumnToBankTransTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_bank_trans', function (Blueprint $table) {
            $table->string('person_name', 255)->nullable(true)->default('')->after('person_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_bank_trans', function (Blueprint $table) {
            $table->dropColumn('person_name');
        });
    }
}
