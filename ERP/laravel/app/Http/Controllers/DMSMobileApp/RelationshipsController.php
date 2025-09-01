<?php
namespace App\Http\Controllers\DMSMobileApp;
use App\Http\Controllers\Sales\CustomersController;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Dms\CustomerRelationshipsController;
use App\Http\Controllers\Dms\ManageDocumentsController;
use App\Models\Country;
use App\Models\Dms\Category;
use App\Models\Dms\CustomerRelationships;
use App\Models\Dms\CustomerRelationshipType;
use App\Models\Dms\Documents;
use App\Models\Dms\MasterDatas;
use App\Models\Entity;
use App\Models\System\User;
use App\Permissions;
use Exception;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToArray;
use App\Models\Sales\Customer;

class RelationshipsController extends Controller
{


    public function addRelationships(Request $request){
        try {
            DB::beginTransaction();
            $user = Auth::user();
            if (!$user->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_CUSTOMER_RELATIONSHIPS))
                return response()->json(['errors' => 'No permission for Menus'], 403);

            $rules = [];
            if ($request->relationshipType) {
                $attributes = CustomerRelationshipType::select('field_attributes', 'parent', 'reference_prefix')->where('id', $request->relationshipType)->first();
                $rules = $this->makeCustomValidations($attributes->field_attributes);
            }
            $form_data = $request->all();
            if (!empty($attributes)) {

                if ($attributes->reference_prefix) {
                    $refPrefix = $attributes->reference_prefix;
                } else {
                    $refPrefix = 'DM';
                }

                if ($attributes->parent == 0) {
                    $form_data['reference'] = Customer::getNextDmsCustomerRef($refPrefix);
                    $request->merge($form_data);
                }
                    $array_attributes = json_decode($attributes->field_attributes, true);
                    $found = array_filter($array_attributes, function ($item) {
                        return $item['type'] == PROFILE_IMAGE;
                    });

                    if (!empty($found)) {
                        $found_item = array_values($found)[0];
                        $keyword = $found_item['keyword'];
                    }

                    if (isset($keyword) && $request->hasFile($keyword) && $request->file($keyword)->isValid()) {
                        $form_data[$keyword] = $request->file($keyword)->store('profile_images/dms');
                    }

                    $attributeNames = array_column(json_decode($attributes->field_attributes, true), 'keyword');

                    $result_array = array_intersect_key($form_data, array_flip($attributeNames));
                    $request->merge(['entity_data' => $result_array]);
                }
                $controller = app(CustomerRelationshipsController::class);
                $response = $controller->store($request, $rules);

                if ($response->status() == 201) {
                    $data = $response->getData();
                    
                    if ($request->has('documents')) {
                        foreach ($request['documents'] as $document) {
                            $documentData = $document;
                            $documentData['relation_id'] = $data->data->id;
                            $documentData['issued_on'] = isset($documentData['issued_on']) ? Carbon::createFromFormat('Y-m-d', $documentData['issued_on'])->format('j-M-Y') : null;
                            $documentData['expires_on'] = isset($documentData['expires_on']) ? Carbon::createFromFormat('Y-m-d', $documentData['expires_on'])->format('j-M-Y') : null;
                            $documentRequest = new Request(Arr::except($documentData, ['file']));
                            if (!empty($documentData['files'])) {
                                $documentRequest->files->set('file', $documentData['files']);
                            }
                            $controller = app(ManageDocumentsController::class);
                            $controller->store($documentRequest);
                        }
                    }
                    $relation_type_name = CustomerRelationshipType::where('id', $request['relationshipType'])->pluck('name')->first();
                    if ($attributes->parent == 0) {
                         $res =  (new \App\Http\Controllers\Sales\CustomersController)->addCustomer($request);
                        if ($res->status() !== 200) {
                            DB::rollback();
                            throw new \Exception('An unexpected error occurred while adding the customer');
                        }
                    }
                    DB::commit();
                    return response()->json(['message' => 'New ' . $relation_type_name . ' Added Sucessfully'], 200);
                }
        }
        catch (ValidationException $e) {
            DB::rollback();
            return response()->json([
                'errors' => $e->validator->errors(),
            ], 422);
        }
        catch(Exception $e){
            DB::rollback();
            return response()->json(['error' => 'An unexpected error occurred while adding the customer'], 500);
        }
}

    public function makeCustomValidations($data){
        $rules = [];
        if($data){
            $data = json_decode($data);
           
            foreach($data as $row){
                $isRequired = isset($row->is_required) && $row->is_required == "1" ? 'required' : 'nullable';
                switch($row->type){
                    case TEXT:
                    $rules[$row->keyword] =  "$isRequired|string";
                    break;
                    case MOBILE:
                    $rules[$row->keyword] = "$isRequired|string|regex:/^(\+\d{1,3})?[0-9]{7,12}$/";
                    break;
                    case NUMBER:
                    $rules[$row->keyword] = "$isRequired|integer";
                    break;
                    case EMAIL:
                    $rules[$row->keyword] = "$isRequired|email";                        
                    break;
                    case PROFILE_IMAGE:
                    $rules[$row->keyword] = "$isRequired|image|mimes:jpeg,jpg,png|max:2048";
                    break;

                    default:
                    // Handle all other types
                    $rules[$row->keyword] = $isRequired;
                    break;
            
                }
            }
            return $rules;
        }

    }

    public function listRelationships(Request $request){

    try{
        $inputs = $request->all();
        $user = Auth::user();

        if(!$user->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIPS))
        return response()->json(['errors' =>'No permission for Menus'], 403);
        if($user->type == Entity::SALESMAN){
            $get_related_customers = Customer::whereIn('salesman_id', [$user->entity_id])->pluck('debtor_ref');
            if ($get_related_customers->isEmpty()) {
                return response()->json(['data' => []], 200); // Return empty if no customers
            }
            $relation_ids = CustomerRelationships::whereIn('reference', $get_related_customers)
                            ->pluck('id')
                            ->toArray();
        } else {
            // For non-salesmen, use their own entity_id
            $relation_ids = $inputs['relation_id']??$user->entity_id;
        }
           
                    
        
        //$relation_id = $inputs['relation_id']??$user->entity_id;
        $builder = CustomerRelationships::getRelationshipHierarchy($relation_ids,$inputs);
        $perPage = $request->get('per_page', 25);
        $results = $builder->paginate($perPage);

        if(!empty($results)){
            foreach($results as $result){

                $result->custom_fields = $this->setCustomFieldsArray(json_decode($result->field_attributes,true),json_decode($result->entity_data,true));

                $parents = $this->getParentHierarchy($result->id);

                $field_attr_values = [];
                foreach ($parents as $entity) {
                    $generate_entity_data = [
                        "key" => 'rel_'.$entity->type, //make this as function for remove duplicate codes
                        "value" => $entity->id,
                        "type" => RELATION_TYPE,
                        "type_label" => inputTypes(RELATION_TYPE),
                        "value_label" => $entity->name
                    ];
                    $field_attr_values[] = $generate_entity_data;
                }
                $custom_fields = json_encode($result->custom_fields);

                $result->custom_fields = array_merge($field_attr_values,json_decode($custom_fields,true));
            }
            return response()->json(['data'=>$results], 200);
        }

    }catch(Exception $e){
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }
    }


    //Customer relationship Hierarchy function
    function getParentHierarchy($relationId) {
        static $relations = null;

        if (!isset($relations)) {
            $relations = CustomerRelationships::all()->keyBy('id');
        }

        $parents = [];
        $parent = $relations->get($relationId);
        while (
            $parent
            && $parent->relation_id
            && ($parent = $relations->get($parent->relation_id))
            && !in_array($parent->id, array_column($parents, 'id'))
        ) {
            $parents[] = $parent; // Add current parent to the list
        }

        return array_reverse($parents); // Reverse to get hierarchy from root to leaf
    }

    public function setCustomFieldsArray($field_arr,$value_arr){

        $return_arr = [];
        $pattern = '/^(\d+)-(\d+)$/';
        foreach($field_arr as $arr){
            $type_label = '';
            $value_label = '';
            if(preg_match($pattern, $arr['type'],$matches)){
                $type_label = 'select';
                $value_label = isset($value_arr[$arr["keyword"]])
                    ? MasterDatas::where('type',$matches[2])->where('value', $value_arr[$arr["keyword"]])->value('description')
                    : '';
            }else{
                $type_label = inputTypes($arr['type']);
                $value_label = '';
            }

            if(isset($arr['type']) &&  $arr['type'] == PROFILE_IMAGE && isset($value_arr[$arr['keyword']]) && !empty($value_arr[$arr['keyword']]))
            {
                $file_value = $value_arr[$arr['keyword']];
                $value_label = route('api.file.view', ['type' => 'document', 'file' => $file_value]);

            }

            $return_arr[] = [
                "key" => $arr["keyword"],
                "field_name" => $arr['field_name'],
                "value" => $value_arr[$arr["keyword"]] ?? null,
                "type" => $arr["type"],
                "type_label" => $type_label,
                "value_label" => $value_label,
            ];

        }

        return $return_arr;
    }

    public function viewRelationship(Request $request){
        try{
            $inputs = $request->all();
            if(!isset($inputs['type']) || !isset($inputs['id']))
                return response()->json(['error' => 'Please choose a Relation type or Entity'], 422);
            $user = Auth::user();
            if($user->type = Entity::RELATIONSHIP && $user->entity_id != ''){
                    $userRelation = DB::table('0_customer_relationships')
                    ->where('id', $user->entity_id)
                    ->first();
                    $userTypeId = $userRelation->type;
            }
            
            if (!($user->hasPermission(Permissions::SA_DMS_MANAGE_OWN) ||
                $user->hasPermission(Permissions::SA_DMS_MANAGE_DEP) ||
                $user->hasPermission(Permissions::SA_DMS_MANAGE_ALL))) {
                return response()->json(['errors' => 'No permission for Menus'], 403);
            }
            //view their profile only
            if (
                    $user->hasPermission(Permissions::SA_DMS_MANAGE_OWN) &&
                    (
                        $inputs['id'] != $user->entity_id ||
                        $inputs['type'] != $userTypeId
                    )
                ) {
                  return response()->json(['errors' => 'You do not have permission here.'], 403);
                }
            //view only their profile and child profile
            if($user->hasPermission(Permissions::SA_DMS_MANAGE_DEP)){
                $relationParents = DB::table('0_customer_relationships')
                    ->where('id', $inputs['id'])
                    ->first();
                $heirarchyArray = array_map('trim', explode(',', $relationParents->hierarchy_parent_ids));
                if ( $inputs['id'] != $user->entity_id && !in_array($user->entity_id, $heirarchyArray)) {
                    return response()->json(['errors' => 'You do not have permission here.'], 403);
                }
            } 
                
            $builder = CustomerRelationships::getRelationships($inputs['id'],$inputs['type']);
            $results = $builder->first();            
            $categories = Category::whereIn('id', explode(',',$results->allowed_categories))->pluck('name', 'id'); 
            $results->categories = $categories;
            $results->custom_fields = $this->setCustomFieldsArray(json_decode($results->field_attributes,true),json_decode($results->entity_data,true));
            $parents = $this->getParentHierarchy($results->id);

            $field_attr_values = [];
            foreach ($parents as $entity) {
                $generate_entity_data = [
                    "key" => 'rel_'.$entity->type,
                    "field_name" => inputTypes(RELATION_TYPE),
                    "value" => $entity->id,
                    "type" => RELATION_TYPE,
                    "type_label" => inputTypes(RELATION_TYPE),
                    "value_label" => $entity->name
                ];
                $field_attr_values[] = $generate_entity_data;
            }
            $custom_fields = json_encode($results->custom_fields);

            $results->custom_fields = array_merge($field_attr_values,json_decode($custom_fields,true));

            return response()->json(['data'=>$results], 200);
        }catch(Exception $e){
            return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }
    }

    public function autoCompleteData(Request $request){
        $inputs = $request->all();
        $relationType   = $inputs['relationType']??'';
        $search_key     = $inputs['search_key']??'';
        $type           = $inputs['type'];
        $relation_id    = isset($inputs['relation_id']) && !empty($inputs['relation_id']) ? $inputs['relation_id'] : NULL;

        if($type=='')
        return response()->json(['error'=>'Please Choose Type'], 422);
        else{
            $search_results = [];
            switch ($type) {
                case RELATION_TYPE:
                    if (!empty($relation_id) && !empty($relationType)) {
                    $search_results = CustomerRelationships::select('id as value','name')->where('relation_id',$relation_id)->where('type',$relationType)->where('name', 'like','%'.$search_key.'%')->where('inactive',0)->get();
                    } elseif (!empty($relation_id)) {
                    $search_results = CustomerRelationships::select('id as value','name')->where('relation_id',$relation_id)->where('name', 'like','%'.$search_key.'%')->where('inactive',0)->get();
                    } else {
                    $search_results = CustomerRelationships::getAllParents($relationType,authUser()->entity_id,$search_key);
                    }
                break;
                default:
                $search_results = MasterDatas::select('value', 'description as name')->where('description', 'like', '%' . $search_key . '%')->where('type',$type)->get();
                break;
            }
        }
    return response()->json(['data'=>$search_results], 200);
    }

    public function updateRelationship(Request $request){
        try{
            DB::beginTransaction();
            $user = Auth::user();
            if(!$user->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_CUSTOMER_RELATIONSHIPS))
            return response()->json(['errors' =>'No permission for Menus'], 403);

            if($request->relationshipType){
                $attributes = CustomerRelationshipType::select('field_attributes','parent')->where('id',$request->relationshipType)->first();
                $rules = $this->makeCustomValidations($attributes->field_attributes);
            }
                $form_data = $request->all();
            if(!empty($attributes)){
                $array_attributes = json_decode($attributes->field_attributes,true);
                $found = array_filter($array_attributes, function($item) {
                    return $item['type'] == PROFILE_IMAGE;
                });
                if (!empty($found)) {
                    $found_item = array_values($found)[0];
                    $keyword = $found_item['keyword'];
                }
                if (isset($keyword) && $request->hasFile($keyword) && $request->file($keyword)->isValid()) {
                    $form_data[$keyword] = $request->file($keyword)->store('profile_images/dms');
                }
                $attributeNames = array_column(json_decode($attributes->field_attributes, true), 'keyword');
                $result_array = array_intersect_key($form_data, array_flip($attributeNames));
                $request->merge(['entity_data' => $result_array]);
            }

        $controller = app( CustomerRelationshipsController::class);
        $model      = CustomerRelationships::find($request->id);
        if(!$model){
            return response()->json(['message' => 'Relationship not found'], 404);
        }
        $response = $controller->update($request,$model,$rules);

        if($response->status() == 201) {
            if($request->has('documents')){
                $documentData = $request['documents'];
                $documentData['relation_id'] = $request->id;
                $documentData['issued_on']   = $documentData['issued_on'] ? Carbon::createFromFormat('Y-m-d', $documentData['issued_on'])->format('d-M-Y'): '';
                $documentData['expires_on']   = $documentData['expires_on'] ? Carbon::createFromFormat('Y-m-d', $documentData['expires_on'])->format('d-M-Y'): '';
                $documentRequest = new Request(Arr::except($documentData, ['file']));
                $documentRequest->files->set('file', [$documentData['file']]);                
                $controller = app( ManageDocumentsController::class);
                $model  = Documents::find()->where('relation_id',$request->id);
                $controller->update($documentRequest,$model);
            }
            if ($attributes->parent == 0) {
                $updateErpCustomer = (new \App\Http\Controllers\Sales\CustomersController)->updateCustomer($request);
                if ($updateErpCustomer->status() !== 200) {
                    DB::rollBack();
                    throw new \Exception('An unexpected error occurred while updating customer');
                }
            }

            $relation_type_name = CustomerRelationshipType::where('id',$request['relationshipType'])->pluck('name')->first();
            DB::commit();
            return response()->json(['message'=>$relation_type_name.' Updated Successfully'], 200);
        }
    }catch (ValidationException $e) {
            DB::rollback();
        return response()->json(['errors' => $e->validator->errors()], 422);
    }
    catch(Exception $e){
        DB::rollback();
        return response()->json(['error' => 'An error occurred while updating data.'], 500);
    }



    }

    public function listRelationTypes(){

        try{
            $user = Auth::user();
            if(!$user->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIP_TYPES))
            return response()->json(['errors' =>'No permission for Menus'], 403);

            $entityId = $user->entity_id;

            if (!$entityId) {
                $allTypes = CustomerRelationshipType::all(['id', 'name', 'parent']);
                return response()->json(['data' => $allTypes], 200);
            }
            
            $customer = CustomerRelationships::select('type')
                ->where('id', $entityId)
                ->first();

            if (!$customer) {
                return response()->json(['error' => 'Customer relationship not found.'], 404);
            }

            $parentTypeId = $customer->type;

            $types = CustomerRelationshipType::where('parent', $parentTypeId)
                ->get(['id', 'name', 'parent']);

            return response()->json(['data' => $types], 200);
        }catch(Exception $e){
            return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }
    }

    public function listDmsRelationTypes(Request $request)
    {
        try {
            $user = Auth::user();

            $hasAll = $user->hasPermission(Permissions::SA_DMS_MANAGE_ALL);
            $hasDep = $user->hasPermission(Permissions::SA_DMS_MANAGE_DEP);
            $hasOwn = $user->hasPermission(Permissions::SA_DMS_MANAGE_OWN);

            if (!$hasAll && !$hasDep && !$hasOwn) {
                return response()->json(['error' => 'No permission to access relation types.'], 403);
            }

            $searchTerm = $request->input('name');
            $query = CustomerRelationshipType::query()->select('id', 'name', 'parent');

            if ($hasAll || !$user->entity_id) {
                if ($searchTerm) {
                    $query->where('name', 'LIKE', '%' . $searchTerm . '%');
                }
                return response()->json(['data' => $query->get()], 200);
            }

            $customer = CustomerRelationships::select('type')
                ->where('id', $user->entity_id)
                ->first();

            if (!$customer) {
                return response()->json(['error' => 'Customer relationship not found.'], 404);
            }

            $userTypeId = $customer->type;

            if ($hasDep) {
                $typeIds = $this->getAllChildTypeIds($userTypeId);
                $typeIds[] = $userTypeId; 
                $query->whereIn('id', $typeIds);
            } elseif ($hasOwn) {
                $query->where('id', $userTypeId);
            }

            if ($searchTerm) {
                $query->where('name', 'LIKE', '%' . $searchTerm . '%');
            }

            $types = $query->get();

            return response()->json(['data' => $types], 200);

        } catch (Exception $e) {
            return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }
    }

    private function getAllChildTypeIds($parentId)
    {
        $children = CustomerRelationshipType::where('parent', $parentId)->pluck('id')->toArray();

        foreach ($children as $childId) {
            $children = array_merge($children, $this->getAllChildTypeIds($childId));
        }

        return $children;
    }

    public function deleteRelationship(Request $request){
        $user = Auth::user();
        if(!$user->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_CUSTOMER_RELATIONSHIPS))
            return response()->json(['errors' =>'No permission for Menus'], 403);

        $id = $request->input('id');
        if(!$id){
            return response()->json(['message'=>'Provide data for deleting'], 400);

        }
        $controller = app( CustomerRelationshipsController::class);
        $model = CustomerRelationships::find($id);
        if(!$model){
            return response()->json(['message' => 'Relationship not found'], 404);
        }
        $is_delete = $controller->destroy($model);
        return $is_delete;
    }

    public function changeStatus(Request $request){

        $status = $request->input('status');
        $id = $request->input('id');
        if($status ==''){
            return response()->json(['message' => 'Pick a status'], 422);
        }
        if (!$id) {
            return response()->json(['error' => 'Something went wrong'], 422);
        }
        $idsToUpdate = DB::select("
            WITH RECURSIVE descendants AS (
                SELECT id FROM 0_customer_relationships WHERE id = ?
                UNION ALL
                SELECT cr.id
                FROM 0_customer_relationships cr
                INNER JOIN descendants d ON cr.relation_id = d.id
            )
            SELECT id FROM descendants
        ", [$id]);

        $allIds = collect($idsToUpdate)->pluck('id')->toArray();

        $descendants = array_filter($allIds, fn($childId) => $childId != $id);
        $hasChildren = !empty($descendants);

        if ($status == 1) {
            if ($hasChildren) {
                CustomerRelationships::whereIn('id', $allIds)
                    ->where('inactive', 0)
                    ->update(['inactive' => 1, 'auto_inactive' => 1]);
    
                User::whereIn('entity_id', $allIds)
                    ->where('type', Entity::RELATIONSHIP)
                    ->where('inactive', 0)
                    ->update(['inactive' => 1, 'auto_inactive' => 1]);
            } else {
                CustomerRelationships::where('id', $id)->where('inactive', 0)->update(['inactive' => 1]);
                User::where('entity_id', $id)
                    ->where('type', Entity::RELATIONSHIP)
                    ->where('inactive', 0)
                    ->update(['inactive' => 1]);
            }
        } else {
            if ($hasChildren) {
                CustomerRelationships::whereIn('id', $allIds)
                    ->where('auto_inactive', 1)
                    ->update(['inactive' => 0, 'auto_inactive' => 0]);
    
                User::whereIn('entity_id', $allIds)
                    ->where('type', Entity::RELATIONSHIP)
                    ->where('auto_inactive', 1)
                    ->update(['inactive' => 0, 'auto_inactive' => 0]);
            } else {
                CustomerRelationships::where('id', $id)->update(['inactive' => 0]);
                User::where('entity_id', $id)
                    ->where('type', Entity::RELATIONSHIP)
                    ->update(['inactive' => 0]);
            }
        }
    
        return response()->json([
            'message' => 'Status Changed Successfully',
            'success' => true
        ], 200);
    }

    public function addErpCustomerRelationship($data)
    {
        try {
            $attributes = CustomerRelationshipType::select('field_attributes', 'id', 'reference_prefix')->where('parent', 0)->first();
            $fields = DB::table('dms_erp_customer_fields')->select('dms_field', 'erp_field')->get();
            $dmsData = [];
            foreach ($fields as $mapping) {
                $dmsField = $mapping->dms_field;
                $erpField = $mapping->erp_field;

                if (isset($data[$erpField])) {
                    $dmsData[$dmsField] = $data[$erpField];
                }
            }

            $attributeNames = array_column(json_decode($attributes->field_attributes, true), 'keyword');
            $result_array = array_intersect_key($dmsData, array_flip($attributeNames));
            $dmsData = array_merge($dmsData, ['entity_data' => $result_array]);

            $relationships = new CustomerRelationships();
            $relationships->name = $dmsData['name'];
            $relationships->type = $attributes->id;
            $relationships->relation_id = $dmsData['relation_id'] ?? 0;
            $relationships->reference = $dmsData['reference'];
            $relationships->remarks = $dmsData['remarks'] ?? '';
            $relationships->entity_data = json_encode($dmsData['entity_data'])??'';
            $relationships->save();

            return response()->json([
                'success' => true,
                'message' => 'Customer relationship added successfully.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to add customer relationship. Please try again.',
                'error' => $e->getMessage()
            ], 500);
        }


    }

    public function updateErpCustomerRelationship($data,$id)
    {
        try {
        $ref = DB::table('0_debtors_master')->select('debtor_ref')->where('debtor_no',$id)->first();
        $refrence = $ref->debtor_ref;

        $relation = CustomerRelationships::where('reference',$refrence)->where('relation_id',0)->first();

        $attributes = CustomerRelationshipType::select('field_attributes', 'id', 'reference_prefix')->where('parent', 0)->first();
        $fields = DB::table('dms_erp_customer_fields')->select('dms_field', 'erp_field')->get();
        $dmsData = [];

        foreach ($fields as $mapping) {
            $dmsField = $mapping->dms_field;
            $erpField = $mapping->erp_field;

            if (isset($data[$erpField])) {
                $dmsData[$dmsField] = $data[$erpField];
            }
        }
        $attributeNames = array_column(json_decode($attributes->field_attributes, true), 'keyword');
        $result_array = array_intersect_key($dmsData, array_flip($attributeNames));

        if($relation)
        {
            $relation->name = $dmsData['name'];
            $relation->remarks = $dmsData['remarks'];
            $existingEntityData = json_decode($relation->entity_data, true) ?? [];
            foreach ($result_array as $key => $value) {
                $existingEntityData[$key] = $value;
            }
            $relation->entity_data = json_encode($existingEntityData)??'';
            $relation->save();
            return response()->json([
                'success' => true,
                'message' => 'Customer relationship updated successfully.'
            ], 200);
        }else{
            $data['debtor_ref'] = $refrence;
            return $this->addErpCustomerRelationship($data);
        }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update customer relationship. Please try again.',
                'error' => $e->getMessage()
            ], 500);
        }

    }
    
    public function getApplicantSponsorData(Request $request){
         try{
            $inputs = $request->all();
            if( !isset($inputs['type']) || !isset($inputs['id']) || !isset($inputs['service_id']) )
                return response()->json(['error' => 'Please choose a Relation type or Relation'], 422);
            
            $user = Auth::user();
            if($user->type == Entity::RELATIONSHIP && $user->entity_id != ''){
                    $userRelation = DB::table('0_customer_relationships')
                    ->where('id', $user->entity_id)
                    ->first();
                    $userTypeId = $userRelation->type;
            }
            
            if (!($user->hasPermission(Permissions::SA_DMS_MANAGE_OWN) ||
                $user->hasPermission(Permissions::SA_DMS_MANAGE_DEP) ||
                $user->hasPermission(Permissions::SA_DMS_MANAGE_ALL))) {
                return response()->json(['errors' => 'No permission for Menus'], 403);
            }
            //own permission
            if (
                    $user->hasPermission(Permissions::SA_DMS_MANAGE_OWN) &&
                    (
                        $inputs['id'] != $user->entity_id ||
                        $inputs['type'] != $userTypeId
                    )
                ) {
                  return response()->json(['errors' => 'You do not have permission here.'], 403);
                }
            //dep permission
            $relationParents = DB::table('0_customer_relationships')
                    ->where('id', $inputs['id'])
                    ->first();
            if($user->hasPermission(Permissions::SA_DMS_MANAGE_DEP)){
                $heirarchyArray = array_map('trim', explode(',', $relationParents->hierarchy_parent_ids));
                if ( $inputs['id'] != $user->entity_id && !in_array($user->entity_id, $heirarchyArray)) {
                    return response()->json(['errors' => 'You do not have permission here.'], 403);
                }
            } 
                
            $serviceDetails = DB::table('0_dms_services as sev')->select('sev.applicant_sponsor_fields as fields','relation_type')->where('id', $inputs['service_id'])->first();
            if (!$serviceDetails || $serviceDetails->relation_type != $inputs['type']) {
                return response()->json(['error' => 'Service not found'], 403);
            }
            $relationshipConfig = [];
            if($serviceDetails->fields){
                $relationshipConfig = json_decode($serviceDetails->fields, true);
            }
            
            $sponsorFields = [];
            $applicantFields = [];
            $sponsorType = null;
            foreach ($relationshipConfig as $fields){
                 if ($fields['type'] === 'sponsor') {
                    $sponsorType = $fields['relation_type'];
                    $sponsorFields = $fields;
                }elseif($fields['type'] === 'applicant') {
                    $applicantFields = $fields;
                }
            }
            
            $sponsorData = [];
            if (!empty($sponsorFields) && $sponsorType !== null && $relationParents->relation_id) {
                $sponsorRecord = DB::table('0_customer_relationships')
                    ->select('entity_data')
                    ->where('id', $relationParents->relation_id)
                    ->where('type', $sponsorType)
                    ->first();

                if ($sponsorRecord && $sponsorRecord->entity_data) {
                    $decodedSponsorData = json_decode($sponsorRecord->entity_data, true);
                    if (!empty($sponsorFields['fields'])) {
                        foreach ($sponsorFields['fields'] as $field) {
                            $key = $field['keyword'] ?? null;
                            if ($key) {
                                $sponsorData[$key] = $decodedSponsorData[$key] ?? null;
                            }
                        }
                    }
                }
            }
            
            $applicantData = [];
            if (!empty($applicantFields)) {
                $applicantRecord = DB::table('0_customer_relationships')
                    ->select('entity_data')
                    ->where('id', $inputs['id'])
                    ->where('type', $inputs['type'])
                    ->first();

                if ($applicantRecord && $applicantRecord->entity_data) {
                    $decodedApplicantData = json_decode($applicantRecord->entity_data, true);
                    if (!empty($applicantFields['fields'])) {
                        foreach ($applicantFields['fields'] as $field) {
                            $key = $field['keyword'] ?? null;
                            if ($key) {
                                $applicantData[$key] = $decodedApplicantData[$key] ?? null;
                            }
                        }
                    }
                }
            }
            return response()->json(['sponsor'   => $sponsorData ?: null,'applicant' => $applicantData ?: null], 200);
        }catch(Exception $e){
            return response()->json(['error' => 'Something went wrong. Please try again later.'], 500);
        }
    }

}
