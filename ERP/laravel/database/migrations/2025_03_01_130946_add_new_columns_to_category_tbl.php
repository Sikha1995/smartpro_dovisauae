<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddNewColumnsToCategoryTbl extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_category', function (Blueprint $table) {
            $table->string('display_name')->nullable()->after('name');
            $table->string('tags')->nullable()->after('display_name');
            $table->char('type',2)->nullable()->nullable(false)->after('tags');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_category', function (Blueprint $table) {
           $table->dropColumn('display_name');
           $table->dropColumn('tags');
           $table->dropColumn('type');
        });
    }
}
