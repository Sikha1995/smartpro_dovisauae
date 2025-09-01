<?php

use App\Models\Hr\EmployeeLeave;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

class FixAttachmentIssuesInApplyLeave extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasColumn('0_emp_leaves', 'document') && DB::table('0_emp_leaves')->whereNotNull('document')->doesntExist()) {
            Schema::table('0_emp_leaves', function (Blueprint $table) {
                $table->dropColumn('document');
            });
        }

        $tasks = DB::table('0_tasks')
            ->select('id', 'data')
            ->where('data->Attachment', '!=', null)
            ->where('data->Attachment', '!=', '')
            ->get();

        $leaveIds = [];
        foreach ($tasks as $task) {
            $data = json_decode($task->data, true);
            $attachment = data_get($data, 'Attachment');
            if ($attachment && empty(data_get($data, 'attachment_path'))) {
                $leaveId = data_get($data, 'leave_id');
                $result = $this->moveAttachmentIfExist($attachment);
                
                $data['Attachment'] = $result['oldFileName'];
                $data['attachment_path'] = $result['newUploadPath'];
                DB::table('0_tasks')->where('id', $task->id)->update(['data' => json_encode($data)]);    

                if (EmployeeLeave::whereId($leaveId)->exists()) {
                    EmployeeLeave::whereId($leaveId)->update(['attachment' => $result['newUploadPath']]);
                }

                $leaveIds[] = $leaveId;
            }
        }

        $otherLeaves = DB::table('0_emp_leaves')
            ->select('id', 'attachment')
            ->whereNotNull('attachment')
            ->where('attachment', '!=', '')
            ->where('attachment', 'not like', EmployeeLeave::uploadLocation().'%')
            ->whereNotIn('id', $leaveIds)
            ->get();

        foreach ($otherLeaves as $leave) {
            $result = $this->moveAttachmentIfExist($leave->attachment);
            DB::table('0_emp_leaves')->where('id', $leave->id)->update(['attachment' => $result['newUploadPath']]);
        }

    }

    /**
     * Move the attachment if exists
     *
     * @param string $attachment
     * @return array
     */
    public function moveAttachmentIfExist($attachment)
    {
        $moved = false;
        $oldUploadLoc = dirname(base_path()).'/company/0';
        $newUploadLoc = EmployeeLeave::uploadLocation();
        
        $oldFileName = basename($attachment);
        $oldFileNameWithoutExt = pathinfo($oldFileName, PATHINFO_FILENAME);
        $oldFileExtention = pathinfo($oldFileName, PATHINFO_EXTENSION);
        $oldFileName = clean_file_name($oldFileNameWithoutExt).'.'.$oldFileExtention;
        $oldUploadPath = $oldUploadLoc.'/attachments/'.$oldFileName;
        
        $newFileName = Str::random(40).'.'.$oldFileExtention;
        $newUploadPath = $newUploadLoc.'/'.$newFileName;
        
        if (file_exists($oldUploadPath)) {
            $moved = rename($oldUploadPath, Storage::path($newUploadPath));
        }

        return compact('moved', 'oldFileName', 'newUploadPath');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('0_emp_leaves', function (Blueprint $table) {
            //
        });
    }
}
