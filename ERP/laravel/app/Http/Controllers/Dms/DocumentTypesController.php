<?php

namespace App\Http\Controllers\Dms;

use App\Http\Controllers\Controller;
use App\Models\Dms\DocumentTypes;
use App\Models\Dms\CustomerRelationshipType;
use App\Models\Dms\DocumentTypesRelationTypes;
use App\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\QueryDataTable;
use Illuminate\Database\Query\JoinClause;

class DocumentTypesController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $relationTypes = CustomerRelationshipType::relationshipTypes();
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_DOCUMENT_TYPES), 403);        
        return view('dms.documentTypes',compact('relationTypes'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_DOCUMENT_TYPES), 403);

        $inputs = Arr::except(
            $request->validate($this->getValidationRules()),
            ['_method', '_token']
        );
        $primary_inputs = [
            'name'                  => $inputs['name'],
            'notify_before'         => $inputs['notify_before'],
            'notify_before_unit'    => $inputs['notify_before_unit'],
            'is_required'           => $inputs['is_required']??0,
            'issue_date_required'   => $inputs['issue_date_required'],
            'expire_date_required'  => $inputs['expire_date_required']
        ];
        $type = DocumentTypes::create($primary_inputs);
        $insertedId = $type->id;
        foreach($inputs['relationship_type'] as $relationshipTypeId) {            
            $relation_inputs = [
                'document_type' => $insertedId,  
                'relation_type' => $relationshipTypeId,  
            ];      
            
            DocumentTypesRelationTypes::create($relation_inputs);
        }        
        return response()->json([
            'message' => 'Document Type Saved Successfully',
            'type' => $type
        ], 201);
    }

     /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\DocumentTypes $document_type
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, DocumentTypes $document_type)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_DOCUMENT_TYPES), 403);

        $inputs = Arr::except(
            $request->validate($this->getValidationRules($request->id)),
            ['_method', '_token']
        );
        
        if ($document_type->is_used) {
            $primary_inputs = Arr::except($inputs, ['id', 'name']);
        }
        
        $primary_inputs = [
            'name'          => $inputs['name'],          
            'notify_before' => $inputs['notify_before']??null,
            'notify_before_unit' => $inputs['notify_before_unit']??null,
            'issue_date_required'   => $inputs['issue_date_required'],
            'expire_date_required'  => $inputs['expire_date_required']
        ];
        $primary_inputs['is_required'] = !empty($request->input('is_required'));
        $document_type->update($primary_inputs);
        $documentTypeId = $document_type->id;
        DocumentTypesRelationTypes::where('document_type', $documentTypeId)->delete();
        foreach($inputs['relationship_type'] as $relationshipTypeId) {            
            $relation_inputs = [
                'document_type' => $document_type->id,  
                'relation_type' => $relationshipTypeId,  
            ];      
            
            DocumentTypesRelationTypes::create($relation_inputs);
        }    
        return response()->json(['message' => 'Type Updated Successfully']);
    }

    protected function getValidationRules($ignoreId = null)
    {
         $rules = [
        'name' => [
            'required',
            'string',
            Rule::unique('0_dms_document_types', 'name')->ignore($ignoreId)
        ],
        'relationship_type' => 'required|array',
        'is_required' => 'nullable|boolean',
        'issue_date_required' => 'nullable|boolean',
        'expire_date_required' => 'nullable|boolean',
        ];

        if (request('expire_date_required') == 1) {
            $rules['notify_before'] = 'required|numeric';
            $rules['notify_before_unit'] = 'required|in:' . implode(',', array_keys(notify_before_units()));
        } else {
            $rules['notify_before'] = 'nullable|numeric';
            $rules['notify_before_unit'] = 'nullable|in:' . implode(',', array_keys(notify_before_units()));
        }

        return $rules;
    }

    public function dataTable(Request $request)
    {
        abort_unless($request->user()->hasPermission(Permissions::SA_DMS_DOCUMENT_TYPES), 403);

        $builder = DocumentTypes::from('0_dms_document_types as docType')
       
            ->leftJoin('0_document_types_relation_types as dtr','dtr.document_type','docType.id')
            ->select('docType.*','relation_type')
            ->selectRaw('GROUP_CONCAT(dtr.relation_type) as relation_types') 
            ->selectRaw(DocumentTypes::isUsedQuery('docType.id').' as is_used')
            ->selectRaw("if(is_required, 'Yes', 'No') as formatted_is_required")
            ->orderBy('docType.name', 'asc')
            ->groupBy('docType.id');
        
        $dataTable = (new QueryDataTable(DB::query()->fromSub($builder, 't')))
        ->rawColumns(['relation_type']);
        return $dataTable->toJson();
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param \App\Models\DocumentTypes $document_type
     * @return \Illuminate\Http\Response
     */
    public function destroy(DocumentTypes $document_type)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_DOCUMENT_TYPES), 403);

        abort_if(
            $document_type->is_used,
            422,
            'This Document Type is already used by some of the documents'
        );

        abort_if(
            $document_type->is_additional_document,
            422,
            'This is a default Additional Document Type and cannot be deleted'
        );

        $document_type->delete(); 
        DocumentTypesRelationTypes::where('document_type',$document_type)->delete();       
        return response()->json(['message' => 'DocumentType Deleted Successfully']);
    }
}
