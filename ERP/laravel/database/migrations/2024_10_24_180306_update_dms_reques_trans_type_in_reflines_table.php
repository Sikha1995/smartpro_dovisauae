<?php
use Illuminate\Database\Migrations\Migration;
use App\Models\Dms\Requests;

class UpdateDmsRequesTransTypeInReflinesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('0_reflines')->where('trans_type', 14)->update(['trans_type' => Requests::DMS_REQUEST]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('0_reflines')->where('trans_type', Requests::DMS_REQUEST)->update(['trans_type' => 14]);
    }
}
