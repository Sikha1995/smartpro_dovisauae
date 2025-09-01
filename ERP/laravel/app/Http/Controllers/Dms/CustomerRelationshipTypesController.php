<?php

namespace App\Http\Controllers\Dms;
use App\Http\Controllers\Controller;
use App\Models\Dms\CustomerRelationshipType;
use App\Models\Dms\DataTypes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Permissions;
use Illuminate\Validation\Rule;
use Yajra\DataTables\QueryDataTable;
use Yajra\DataTables\DataTables;

class CustomerRelationshipTypesController extends Controller{

     /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(){

        abort_unless(
            authUser()->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIP_TYPES),
            403
        );
        $relationTypes = CustomerRelationshipType::active()->get();
        $input_types = inputTypes();
        unset($input_types[RELATION_TYPE],$input_types[SELECT]); 
        $system_inputs = DataTypes::selectRaw('CONCAT(?, "-", id) as new_id, description', [SELECT])->get();
        $mappedData = $system_inputs->pluck('description', 'new_id')->toArray();
        $input_types = $input_types+$mappedData;
               
        return view('dms.customerRelationShipTypes',compact('relationTypes','input_types'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request){
        abort_unless(
            authUser()->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIP_TYPES),
            403
        );
        $inputs = $request->validate(...$this->validationArgs());
        $relationshipType = new CustomerRelationshipType();
        $relationshipType->name = $inputs['name'];
        $relationshipType->parent = $inputs['parent'] ?? 0;
        
        if (isset($inputs['custom_fields']) && !empty($inputs['custom_fields']) && is_array($inputs['custom_fields'])) {

            $inputs['custom_fields'] = array_values($inputs['custom_fields']); // Reindex the array            
            $customFieldData = array_filter($inputs['custom_fields'], function ($item) {
                // Only keep items where all the values are not null
                return !empty(array_filter($item, function ($value) {
                    return $value !== null;
                }));
            });
        }else{
            $customFieldData = [];
        }
        
        $relationshipType->field_attributes = json_encode($customFieldData);             
        $parent_names = CustomerRelationshipType::relationshipTypes($relationshipType->parent);         
        $relationshipType->full_name = ($parent_names ? $parent_names[0]->path : '').'-'.$inputs['name'];
        $relationshipType->created_by = auth()->user()->id;
        $relationshipType->save();

       
        
        return response()->json([
            'message' => "New Relationship Type Created Successfully",
            'data' => $relationshipType->fresh()
        ], 201);
    }

     /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Dms\CustomerRelationshipType $type
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, CustomerRelationshipType $CustomerRelationshipType)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIP_TYPES), 403);
        $inputs = $request->validate(...$this->validationArgs($CustomerRelationshipType->id));

        if (!$CustomerRelationshipType->is_used) {
            $CustomerRelationshipType->name = $inputs['name'];
        }
        $parent = $CustomerRelationshipType->parent;
        $CustomerRelationshipType->parent = $inputs['parent'] ?? 0;
       
       $customFieldData = collect($inputs['custom_fields'] ?? [])
        ->filter(function ($field) {
            return !empty(array_filter($field));
        })
        ->values();

        if ($CustomerRelationshipType->is_used) {
            $existingCustomFields = json_decode($CustomerRelationshipType->field_attributes, true) ?? [];
            $mergedFields = [];

            foreach ($existingCustomFields as $field) {
                if (isset($field['field_name'])) {
                    $mergedFields[$field['field_name']] = $field;
                }
            }

            $existingOrders = array_column($mergedFields, 'order');
            $existingNames = array_keys($mergedFields);

            $inputFieldsByName = collect($customFieldData)->keyBy('field_name');

            foreach ($existingNames as $existingFieldName) {
                if (!$inputFieldsByName->has($existingFieldName)) {
                    return response()->json([
                        'message' => "Existing field '{$existingFieldName}' is missing. Cannot remove or rename existing fields for used types."
                    ], 422);
                }
            }

            foreach ($customFieldData as $field) {
                $fieldName = $field['field_name'] ?? null;
                $fieldOrder = $field['order'] ?? null;

                if (!$fieldName) continue;

                if (array_key_exists($fieldName, $mergedFields)) {
                    $original = $mergedFields[$fieldName];
                    $isNameField = strtolower($fieldName) === 'name';

                    if (
                        $field['type'] !== $original['type'] ||
                        $field['field_name'] !== $original['field_name']
                    ) {
                        return response()->json([
                            'message' => "Field '{$fieldName}' cannot be modified. Name/type change not allowed for used types."
                        ], 422);
                    }

                    // Allow order update (even for name field)
                    $mergedFields[$fieldName] = array_merge($original, [
                        'placeholder' => $field['placeholder'] ?? '',
                        'is_required' => $field['is_required'] ?? 0,
                        'show_in_table' => $field['show_in_table'] ?? 0,
                        'keyword' => $field['keyword'] ?? '',
                        'order' => $fieldOrder,
                        'inactive' => $field['inactive'] ?? 0,
                    ]);

                    $existingOrders[] = $fieldOrder;
                } else {
                    // New field: must be unique in both name and order
                    if (in_array($fieldName, $existingNames)) {
                        return response()->json([
                            'message' => "Field '{$fieldName}' already exists."
                        ], 422);
                    }

                    if (in_array($fieldOrder, $existingOrders)) {
                        return response()->json([
                            'message' => "Duplicate order '{$fieldOrder}' found — already used."
                        ], 422);
                    }

                    // Accept the new field
                    $mergedFields[$fieldName] = $field;
                    $existingNames[] = $fieldName;
                    $existingOrders[] = $fieldOrder;
                }
            }

            $CustomerRelationshipType->field_attributes = json_encode(array_values($mergedFields));
        } else {
            // Fully replace when not used
            $orders = [];
            $names = [];

            foreach ($customFieldData as $field) {
                if (in_array($field['order'], $orders)) {
                    return response()->json([
                        'message' => "Duplicate order '{$field['order']}' found"
                    ], 422);
                }

                if (in_array($field['field_name'], $names)) {
                    return response()->json([
                        'message' => "Duplicate field name '{$field['field_name']}'"
                    ], 422);
                }

                $orders[] = $field['order'];
                $names[] = $field['field_name'];
            }
            $CustomerRelationshipType->field_attributes = json_encode($customFieldData);
        }       if($parent !== $CustomerRelationshipType->parent){
            $parent_names = CustomerRelationshipType::relationshipTypes($CustomerRelationshipType->parent);
            $CustomerRelationshipType->full_name = ($parent_names ? $parent_names[0]->path : '').'-'.$inputs['name'];  
        }
        $CustomerRelationshipType->updated_by = auth()->user()->id;
        $CustomerRelationshipType->save();

        return response()->json(['message' => "Customer Relationship Type Updated Successfully",
                                  'data' => $CustomerRelationshipType->fresh()],201);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Hr\CustomerRelationshipType $CustomerRelationshipType
     * @return \Illuminate\Http\Response
     */
    public function destroy(CustomerRelationshipType $CustomerRelationshipType)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIP_TYPES), 403);

        abort_if($CustomerRelationshipType->is_used, 422, "This relationship type is already in use");
        $CustomerRelationshipType->delete();        
        return response()->json(['message' => 'Customer Relationship Type Deleted Successfully']);
    }
    /**
     * Returns the validation rules for adding and editing
     *
     * @param string $ignoreId The id to ignore when checking for uniqueness
     * @return array
     */
    public function validationArgs($ignoreId = null) {
        return [
            [
                'parent' => "nullable|integer",
                'parent.*' => "bail|integer|exists:0_customer_relationship_types,id",
                'name' => ["bail", "required", "regex:/^[\pL\pM\pN_\- ]+$/u", Rule::unique('0_customer_relationship_types', 'name')->ignore($ignoreId)->where(function ($query) {
                    // Add custom logic for composite unique constraint
                    if (request()->has('parent')) {
                        $query->where('parent', request('parent'));
                    }
                })],
                
                'custom_fields.*.field_name' => 'nullable|string|regex:/^[a-zA-Z0-9\s]+$/',
                'custom_fields.*.type' => 'nullable|required_with:custom_fields.*.field_name',
                'custom_fields.*.placeholder' => 'nullable|string',
                'custom_fields.*.order' =>  'nullable|required_with:custom_fields.*.field_name|numeric|distinct',
                'custom_fields.*.is_required' => 'nullable|in:1',
                'custom_fields.*.keyword'    => 'nullable|required_with:custom_fields.*.field_name|distinct',
                'custom_fields.*.show_in_table'    => 'nullable|integer',   
                'custom_fields.*.inactive'    => 'nullable|integer'           

                
            ],
            [
                'name.regex' => 'The name must only contains alphabets,spaces and testers',
                'name.unique' => 'This relationship type has already been taken',
                'custom_fields.*.type.required_with' => 'The field is required.',
                'custom_fields.*.order.required_with' => 'The field is required.',
                'custom_fields.*.keyword.required_with' => 'The field is required.',
            ]
        ];
    }

    /**
     * Returns the dataTable api for this resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function dataTable()
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIP_TYPES), 403);  

        $builder = DB::table('0_customer_relationship_types AS type1')
        ->select(['type1.name AS name', 'type2.name AS parent_name','type1.id AS id','type2.id AS parent_id','type1.full_name AS parent_name','type1.field_attributes',
         DB::raw('EXISTS (
                SELECT 1 
                FROM 0_customer_relationships AS cr 
                WHERE cr.type = type1.id
            ) AS has_customer')])
        ->leftJoin('0_customer_relationship_types AS type2', 'type1.parent', '=', 'type2.id'); 

    // Decode field_attributes and prepare the data for DataTables
    return DataTables::of($builder)
        ->editColumn('field_attributes', function ($item) {
            return json_encode(json_decode($item->field_attributes, true));
        })
        ->editColumn('has_customer', function ($item) {
            return (bool) $item->has_customer ? 1 : 0;
        })
        ->rawColumns(['field_attributes']) // Specify columns that need special handling
        ->toJson();
    }
    
    
}