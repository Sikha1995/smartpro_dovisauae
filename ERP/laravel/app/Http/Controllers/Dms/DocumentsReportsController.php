<?php

namespace App\Http\Controllers\Dms;
use App\Http\Controllers\Controller;
use App\Permissions;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\QueryDataTable;
use App\Models\Dms\Documents;


class DocumentsReportsController extends Controller{
       /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(){
        return view('dms.documents_expired');
    }
    public function dataTable(){
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIPS), 403);
        $builder = Documents::getExpiredDocuments();
        $dataTable = (new QueryDataTable(DB::query()->fromSub($builder, 't')));                
        return $dataTable->toJson();        
               
    }


}    