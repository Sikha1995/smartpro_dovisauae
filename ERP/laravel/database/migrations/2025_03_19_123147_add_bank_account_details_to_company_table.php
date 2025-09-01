<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddBankAccountDetailsToCompanyTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_companies', function (Blueprint $table) {
            $table->smallInteger('bank_id')->nullable()->after('mol_id');
            $table->string('branch_name')->nullable()->after('bank_id');
            $table->string('iban_number', 50)->nullable()->after('branch_name');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_companies', function (Blueprint $table) {
            $table->dropColumn([
                'bank_id',
                'branch_name',
                'iban_number',
            ]);
        });
    }
}
