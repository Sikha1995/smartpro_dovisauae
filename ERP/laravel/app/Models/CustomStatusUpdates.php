<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CustomStatusUpdates extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_custom_status_updates';


    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'type',
        'trans_no',
        'line_id',
        'status',
        'remark',
        'created_by',
    ];

    public function getStatusLog($id , $type , $lineId = null)
    {
        $query = DB::table('0_custom_status_updates as u')
            ->leftJoin('0_custom_work_status as s', 's.id', '=', 'u.status')
            ->select(
                'u.remark',
                's.name',
                'u.status',
                'u.id',
                'u.created_at',
                DB::raw("DATE_FORMAT(u.updated_at, '%d-%m-%Y %h:%i %p') as formatted_created_at"),
                'u.line_id','s.color as status_color'
            )
            ->where('u.type', $type)
            ->where('u.trans_no', $id);

        if ($lineId) {
            $query->where('u.line_id', $lineId);
        }else{
            $query->where('u.line_id', null);
        }

        return $query->orderBy('u.id', 'desc')
            ->get();
    }

}
