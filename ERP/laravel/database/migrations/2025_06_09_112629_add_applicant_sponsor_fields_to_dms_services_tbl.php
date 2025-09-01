<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddApplicantSponsorFieldsToDmsServicesTbl extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('0_dms_services', function (Blueprint $table) {
           $table->json('applicant_sponsor_fields')->nullable()->after('tags');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_dms_services', function (Blueprint $table) {
           $table->dropColumn('applicant_sponsor_fields');
        });
    }
}
