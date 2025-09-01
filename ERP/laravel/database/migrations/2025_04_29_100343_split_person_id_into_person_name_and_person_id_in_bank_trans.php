<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;

class SplitPersonIdIntoPersonNameAndPersonIdInBankTrans extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('0_bank_trans')
            ->whereRaw("(convert(person_id using utf8) collate utf8_unicode_ci) NOT regexp '^[0-9]+$'")
            ->whereNotNull('person_id')
            ->update([
                'person_name' => DB::raw("(convert(person_id using utf8) collate utf8_unicode_ci)"),
                'person_id' => DB::raw("NULL")
            ]);

        Schema::table('0_bank_trans', function (Blueprint $table) {
            $table->bigInteger('person_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::unprepared("ALTER TABLE `0_bank_trans` CHANGE `person_id` `person_id` TINYBLOB NULL");

        DB::table('0_bank_trans')
            ->where(function (Builder $query) {
                $query->whereNull('person_id')
                      ->orWhere('person_id', 0);
            })
            ->where('person_name', '!=', '')
            ->update([
                'person_id' => DB::raw("person_name")
            ]);
    }
}
