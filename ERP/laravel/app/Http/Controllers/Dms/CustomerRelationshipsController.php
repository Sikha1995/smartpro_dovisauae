<?php

namespace App\Http\Controllers\Dms;
use App\Http\Controllers\Controller;
use App\Imports\SmartProDataImport;
use App\Models\Dms\CustomerRelationships;
use App\Models\Dms\CustomerRelationshipType;
use App\Models\Dms\Documents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Permissions;
use Yajra\DataTables\QueryDataTable;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CustomerRelationshipsController extends Controller{
   /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(){
        $relationTypes = CustomerRelationshipType::relationshipTypes();
        return view('dms.customerRelationships',compact('relationTypes'));
    }

   public function getMostParentInRelationshipTypes($parentId){
      $query = "WITH RECURSIVE ParentHierarchy AS (
            -- Anchor member: start with the given id
            SELECT id, name, parent, inactive
            FROM `0_customer_relationship_types`
            WHERE id = $parentId

            UNION ALL

            -- Recursive member: find parent until you reach the top
            SELECT p.id, p.name, p.parent, p.inactive
            FROM `0_customer_relationship_types` p
            INNER JOIN ParentHierarchy ph ON p.id = ph.parent
        )
        -- Select the top-most parent (the row with a parent value of 0)
        SELECT id, name
        FROM ParentHierarchy
        WHERE parent = 0";
        $results = DB::select(DB::raw($query));
        return $results[0];
    }

    public function loadParentOptions($typeId){
        $type = DB::table('0_customer_relationship_types')->where('id', $typeId)->first();
        if (!$type) {
            return response()->json(['error' => 'Type not found'], 404);
        }
        $data = [];
        $parentId = $type->parent;
        if($parentId)
        $topmost_parent = $this->getMostParentInRelationshipTypes($parentId);
        $data['dropdown_entities'] = CustomerRelationships::where('type',isset($topmost_parent->id)?$topmost_parent->id:$typeId)->get();

        return response()->json([
            'data' => $data
        ], 201);


    }

    public function loadSubParentOptions($relationID){

        $data['dropdown_entities'] = CustomerRelationships::where('relation_id',$relationID)->get();
        return response()->json([
            'data' => $data['dropdown_entities']
        ], 201);
    }

    public function store(Request $request,$rules){
        abort_unless(
            authUser()->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_CUSTOMER_RELATIONSHIPS),
            403
        );

        $inputs = $this->validationArgs($request->all(),$rules);
        $inputs['relation_id'] = $request['relation_id'];
        $relationships = new CustomerRelationships();
        $relationships->name = $inputs['name'];
        $relationships->type = $inputs['relationshipType'];
        $relationships->relation_id = $inputs['relation_id'] ?? 0;
        $relationships->reference = $inputs['reference'] ?? '';
        $relationships->remarks = $inputs['remarks'] ?? '';
        $relationships->entity_data = json_encode($request['entity_data'])??'';
        $relationships->allowed_categories = $inputs['allowed_categories']??'';
        $relationships->created_by = auth()->user()->id;
        $relationships->save();
        
        if ($relationships->relation_id != 0) {
            // fetch the hierarchy using the saved ID
            $parentDetails = (new \App\Http\Controllers\DMSMobileApp\RelationshipsController)
                ->getParentHierarchy($relationships->id);

            $parentIds = [];
            foreach ($parentDetails as $parent) {
                $parentIds[] = $parent->id;
            }
            $commaSeparatedIds = implode(',', $parentIds);

            // update the `hierarchy_parent_ids`
            $relationships->hierarchy_parent_ids = $commaSeparatedIds;
            $relationships->save();
        }

        return response()->json([
            'message' => "New Relationship Created Successfully",
            'data' => $relationships->fresh(),
        ], 201);
    }

    /**
     * Returns the validation rules for adding and editing
     *
     * @param string $ignoreId The id to ignore when checking for uniqueness
     * @return array
     */
    public function validationArgs($inputs = [],$custom_rules) {
        $static_rules =  [
            'relationshipType' => "required|integer|exists:0_customer_relationship_types,id",
            'name'              =>  "required|string",
            'reference'         => "nullable|string",
            'remarks' => "nullable|string",
            'allowed_categories' => "nullable|string"

        ];

        $rules = array_merge($custom_rules,$static_rules);
            $validator = Validator::make($inputs, $rules, [
                'name.regex' => 'The name must only contain alphabets, numbers, dashes, underscores, or spaces.',
                'reference.regex' => 'Reference only contain alphabets and numbers'
            ]);
        $validator->after(function ($validator) use ($inputs) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($inputs['relationshipType'] && !empty($inputs['reference'])) {
                $query = DB::table('0_customer_relationships')
                    ->where('type', $inputs['relationshipType'])
                    ->where('reference', $inputs['reference']);
                if (isset($inputs['id']) && $inputs['id']) {
                    $query->where('id', '!=', $inputs['id']);
                }
                $exists = $query->exists();

                if ($exists) {
                    $validator->errors()->add('reference', 'The reference must be unique for the given relationship type.');
                }
            }

            $parentExists = CustomerRelationshipType::where('parent', '!=', 0)->where('id',$inputs['relationshipType'])->exists();
            if ($parentExists && empty($inputs['relation_id'])) {
                $validator->errors()->add('relation_id', 'This field is required');
            }
        });

        return $validator->validate();

    }

    /**
     * Returns the dataTable api for this resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function dataTable()
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIPS), 403);
        $rawQuery = $this->builderQuery();
        $builder = DB::table(DB::raw("($rawQuery) as t"));
        $dataTable = (new QueryDataTable($builder))
                    ->rawColumns(['path']);

        // Return the data as JSON
        return $dataTable->toJson();



    }

     /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Dms\CustomerRelationships $CustomerRelationships
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, CustomerRelationships $customer_relationship,$rules)
    {

        abort_unless(authUser()->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_CUSTOMER_RELATIONSHIPS), 403);
        $rules =[];
        $inputs = $this->validationArgs($request->all(),$rules);


        $customer_relationship->name = $inputs['name'];
        $customer_relationship->type = $inputs['relationshipType'];
        $customer_relationship->relation_id = $request['relation_id'] ?? 0;
        if($request['relation_id'] != 0)
        $customer_relationship->reference = $inputs['reference'] ?? '';
        $customer_relationship->remarks = $inputs['remarks'];
        $customer_relationship->entity_data = json_encode($request['entity_data'])??'';
        $customer_relationship->allowed_categories = $inputs['allowed_categories']??'';
        $customer_relationship->updated_by = auth()->user()->id;
        $customer_relationship->save();

        return response()->json(['message' => "Customer Relationship Updated Successfully",'data' => $customer_relationship->fresh()],201);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Dms\CustomerRelationships $customer_relationship
     * @return \Illuminate\Http\Response
     */
    public function destroy(CustomerRelationships $customer_relationship)
    {

        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIPS), 403);

        if($customer_relationship->is_used)
        return response()->json([
            'success' => false,
            'message' => 'This relationship has dependent relationships. Please remove related records first.',
        ], 422);
        Documents::where('relation_id',$customer_relationship->id)->delete(); //Delete all documents under this relation
        $customer_relationship->delete();
        return response()->json([
            'success' => true,
            'message' => 'Relationship deleted successfully',
        ], 200);

    }

    public function builderQuery(){

       $builder =  "WITH RECURSIVE Hierarchy AS (
                -- Anchor member: get the top-level relationships
                SELECT
                    r.id AS id,
                    r.name AS name,
                    r.relation_id AS relation_id,
                    r.type AS type_id,
                    t.name AS type,
                     t.name AS type_name,
                    CAST(r.id AS CHAR(255)) AS path

                FROM
                    `0_customer_relationships` r
                LEFT JOIN
                    `0_customer_relationship_types` t
                ON
                    r.type = t.id
                WHERE
                    r.relation_id = 0

                UNION ALL

                -- Recursive member: traverse the hierarchy
                SELECT
                    c.id AS id,
                    c.name AS name,
                    c.relation_id AS relation_id,
                    c.type AS type_id,
                    t.name as type,
                    t.name AS type_name,         -- Join with customer_relationship_types to get the type name
                    CONCAT(h.path, '-', c.id) AS path
                FROM
                    `0_customer_relationships` c
                INNER JOIN
                    Hierarchy h
                ON
                    c.relation_id = h.id
                LEFT JOIN
                    `0_customer_relationship_types` t
                ON
                    c.type = t.id
            )
            -- Final select to get the hierarchical data
            SELECT
                id,
                name,
                relation_id,
                type_id,
                type,
                type_name,
                path
            FROM
                Hierarchy
            ORDER BY
                path";

        return $builder;
    }

    public function select2(Request $request)
    {
        $inputs = $request->validate([
            'term' => 'nullable',
            'page' => 'nullable|integer|min:1',
            'except' => 'nullable|array',
            'except.*' => 'integer',
            'relation_id' => 'nullable|integer'
        ]);

        $pageLength = 25;
        $page = $inputs['page'] ?? 1;
        $builder = CustomerRelationships::getRelationshipHierarchy(data_get($inputs, 'relation_id'));

        $totalFiltered = $builder->select(DB::raw('count(*) as cnt'))->value('cnt');
        $results = $builder
            ->select(
                'id',
                DB::raw("concat_ws(' - ', nullif(reference, ' '), name) as text")
            )
            ->when(!empty($inputs['term']), function ($query) use ($inputs) {
                $q = "%{$inputs['term']}%";
                $query->whereRaw("concat_ws(' - ', nullif(reference, ' '), name) like ?", $q);
            })
            ->orderBy('name')
            ->offset(($page - 1) * $pageLength)
            ->limit($pageLength)
            ->get();

        return response()->json([
            'results' => $results->toArray(),
            'totalRecords' => $totalFiltered,
            'pagination' => [
                'more' => $totalFiltered > $page * $pageLength
            ]
        ]);
    }

    public function importDataIndex(Request $request){
    $relationTypes = CustomerRelationshipType::active()->get();
    return view('dms.importData',compact('relationTypes'));
    }

    public function importData(Request $request)
    {
        $request->validate([
            'relationshipType' => 'required|exists:0_customer_relationship_types,id',
            'file' => 'required|mimes:xlsx,xls,csv|max:10240'
        ]);

        try {
            $import = new SmartProDataImport($request->relationshipType,$request->relation_id,$request->hierarchy_path);
            Excel::import($import, $request->file('file'));
            
            return response()->json([
                'success' => true,
                'message' => 'Successfully imported ' . $import->getRowCount() . ' records',
                'failures' => $import->failures()->toArray()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadTemplate($id)
    {
        $relation = CustomerRelationshipType::findOrFail($id);
        $fieldAttributes = json_decode($relation->field_attributes, true);

        if (!$fieldAttributes || !is_array($fieldAttributes)) {
            return back()->withErrors('Invalid field attributes for the selected relationship type.');
        }

        $headers = array_map(function ($field) {
            return $field['field_name'] ?? 'Unnamed Field';
        }, $fieldAttributes);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($headers as $index => $header) {
            $column = chr(65 + $index);
            $sheet->setCellValue("{$column}1", $header);
        }

        $fileName = 'template_' . $relation->name . '_' . time() . '.xlsx';
        $tempPath = storage_path('app/public/tmp/' . $fileName);

        if (!file_exists(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return response()->download($tempPath)->deleteFileAfterSend(true);
    }
}
