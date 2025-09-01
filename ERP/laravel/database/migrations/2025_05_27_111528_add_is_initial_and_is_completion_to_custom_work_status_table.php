<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddIsInitialAndIsCompletionToCustomWorkStatusTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_custom_work_status', function (Blueprint $table) {
           $table->boolean('is_initial')->default(false)->after('active');
           $table->boolean('is_completion')->default(false)->after('is_initial');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_custom_work_status', function (Blueprint $table) {
            $table->dropColumn(['is_initial', 'is_completion']);
        });
    }
}
