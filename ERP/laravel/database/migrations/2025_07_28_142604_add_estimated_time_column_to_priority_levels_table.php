<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddEstimatedTimeColumnToPriorityLevelsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_priority_levels', function (Blueprint $table) {
            $table->bigInteger('estimated_time')->nullable()->after('name');
            $table->string('color', 50)->nullable()->after('estimated_time');
            $table->unsignedBigInteger('created_by')->nullable()->after('color');
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_priority_levels', function (Blueprint $table) {
            $table->dropColumn('estimated_time','color','created_by','updated_by');
        });
    }
}
