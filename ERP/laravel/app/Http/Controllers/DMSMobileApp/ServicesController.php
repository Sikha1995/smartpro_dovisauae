<?php
namespace App\Http\Controllers\DMSMobileApp;
use App\Http\Controllers\Controller;
use App\Models\Dms\Category;
use App\Models\Dms\CategoryTags;
use App\Models\Dms\Services;
use App\Models\Dms\ItemCodes;
use App\Models\Dms\Requests;
use App\Models\Dms\ServiceDocuments;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Permissions;
use Illuminate\Support\Facades\Auth;
use item;
use App\Models\Dms\CustomerRelationshipType;

class ServicesController extends Controller
{

   public function listCategories(Request $request){

        try{
            $user = Auth::user();
            $relation_id = $user->entity_id;
            $type        = $request->input('type');
            $categories = DB::table('0_category as cat')
            ->select('cat.id', 'cat.name','cat.inactive','cat.type')
            ->when($relation_id, function ($query) use ($relation_id) {
                $query->whereRaw("FIND_IN_SET(cat.id, (SELECT allowed_categories FROM 0_customer_relationships WHERE id = $relation_id))");
            })
            ->when($type,function($query) use ($type){
                $query->where('type',$type);
            })
            ->get();
            return response()->json(['data'=>$categories], 200);

        }catch(Exception $e){
                return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }

   }

   public function listCategoryTypes(){
    $type_constants = ['Company'=>COMPANY,'Individual'=>INDIVIDUAL];
    return response()->json(['data'=>$type_constants], 200);
   }

   public function listItemcodes(Request $request){

        try{
            $search_key = $request->input('search');
            $item_codes = DB::table('0_stock_master as sm')
                ->select(
                    'sm.stock_id as item_code',
                    'sm.description',
                    'p.price',
                    DB::raw('SUM(sm.govt_fee + sm.bank_service_charge + sm.bank_service_charge_vat) AS gov_charge')
                )
                ->join('0_prices as p', 'p.stock_id', '=', 'sm.stock_id')
                ->when($request->input('search'), function($query, $search_key) {
                    return $query->where('sm.description', 'like', '%' . $search_key . '%')
                    ->orWhere('sm.stock_id', 'like', '%' . $search_key . '%');
                })
                ->groupBy('sm.stock_id')
                ->get();

            return response()->json(['data'=>$item_codes], 200);
        }catch(Exception $e){
            return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }
    }

public function addService(Request $request){
    DB::beginTransaction(); 
    try{
        $user = Auth::user();

        if(!$user->hasPermission(Permissions::SA_DMS_SERVICE_CREATE))
            return response()->json(['errors' =>'No permission for Menus'], 403);
        $inputs = $request->validate([
            'name'           => "required|string",  // Added regex validation for name directly
            'relation_type'  => "required|integer",
            'category_id'    => 'required|integer',
            'price'          => 'required|numeric',
            'tags'           =>  'nullable|string',
            'service_documents.*.document'      => "bail|integer|exists:0_dms_document_types,id",
            'item_codes.*.item_code'      => "bail|string|exists:0_item_codes,item_code",
            'item_codes.*.price'      => "nullable|numeric",
            'item_codes.*.item_order'      => "nullable|integer",
            'item_codes.*.estimate_time' => 'nullable|integer',
            'service_documents.*.is_required'    => "integer|nullable",
            'service_documents.*.copy_type'      => "integer|nullable",
            'sponsor_documents.*.document'      => "bail|integer|exists:0_dms_document_types,id",
            'sponsor_documents.*.is_required'    => "integer|nullable",
            'sponsor_documents.*.copy_type'      => "integer|nullable",
            'applicant_data' => 'nullable|array',
            'sponsor_data'   => 'nullable|array',
            'estimate_time'  => 'nullable|integer',


        ]);

        $applicantSponsorFields = null;
        if (array_key_exists('applicant_data', $inputs) || array_key_exists('sponsor_data', $inputs)) {
            $applicantSponsorFields = $this->storeApplicantSponsorFields($inputs);
        }
        $service = new Services();
        $service->name = $inputs['name'];
        $service->category_id = $inputs['category_id'];
        $service->relation_type = $inputs['relation_type'];
        $service->price = $inputs['price'];
        $service->tags  = $inputs['tags']??'';
        $service->created_by = $user->id;
        $service->applicant_sponsor_fields = !empty($applicantSponsorFields) ? json_encode($applicantSponsorFields) : null;
        $service->estimate_time = $inputs['estimate_time'] ?? null;
        $response = $service->save();
       if($response){

            if(!empty($inputs['item_codes'])){
                foreach($inputs['item_codes'] as $code){
                    $itemCodes = new ItemCodes();
                    $itemCodes->service_id =  $service->id;
                    $itemCodes->item_code  = $code['item_code'];
                    $itemCodes->item_order = $code['item_order'] ?? null;
                    $itemCodes->price  = $code['price'] ?? 0;
                    $itemCodes->estimate_time = $code['estimate_time'] ?? null;
                    $itemCodes->save();
                }
            }

            if(!empty($inputs['service_documents'])){
                foreach($inputs['service_documents'] as $row){
                    $serviceDocuments = new ServiceDocuments();
                    $serviceDocuments->service_id = $service->id;
                    $serviceDocuments->document   = $row['document'];
                    $serviceDocuments->is_required = $row['is_required'];
                    $serviceDocuments->copy_type   = $row['copy_type'];
                    $serviceDocuments->save();
                }
            }

            if(!empty($inputs['sponsor_documents'])){
                foreach($inputs['sponsor_documents'] as $row){
                    $serviceDocuments = new ServiceDocuments();
                    $serviceDocuments->service_id = $service->id;
                    $serviceDocuments->document   = $row['document'];
                    $serviceDocuments->is_required = $row['is_required'];
                    $serviceDocuments->copy_type   = $row['copy_type'];
                    $serviceDocuments->is_sponsor   = 1;
                    $serviceDocuments->save();
                }
            }

            DB::commit();
            return response()->json(['message'=>'Service added Successfully'], 200);
       }
    }catch (ValidationException $e) {
        DB::rollBack();
        return response()->json([
            'errors' => $e->validator->errors(),
        ], 422);
    }
    catch(Exception $e){
        DB::rollBack();
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }

}

    public function listServices(Request $request){

        try{
            $user = Auth::user();
            if(!$user->hasPermission(Permissions::SA_DMS_MANAGE_SERVICE))
                return response()->json(['errors' =>'No permission for Menus'], 403);

            if (!($user->hasPermission(Permissions::SA_DMS_MANAGE_OWN) ||
                $user->hasPermission(Permissions::SA_DMS_MANAGE_DEP) ||
                $user->hasPermission(Permissions::SA_DMS_MANAGE_ALL))) {
                return response()->json(['errors' => 'No permission for Menus'], 403);
            }

            $category_id = $request->input('category_id');
            $tag      = $request->input('category_tag');
            $search_key = $request->input('search_key');
            $inputRelationType = $request->input('relation_type');
            $perPage = $request->input('per_page', 12);

            $entityId = $user->entity_id;
            $allowedCategories = [];
            $permissionBasedRelationTypes = [];
            if(is_null($entityId)){
                if($inputRelationType){
                    $permissionBasedRelationTypes = [$inputRelationType];
                }
            }
            else { 
                $userRelationship = DB::table('0_customer_relationships')
                    ->where('id', $entityId)
                    ->first();

                $relationType = $userRelationship->type ?? null;

                // Get topmost parent ID
                $topmostParentId = !empty($userRelationship->hierarchy_parent_ids)
                    ? explode(',', $userRelationship->hierarchy_parent_ids)[0]
                    : $entityId;

                // Fetch topmost parent's allowed categories
                $topParent = DB::table('0_customer_relationships')->where('id', $topmostParentId)->first();
                $allowedCategories = $topParent && $topParent->allowed_categories
                    ? array_filter(explode(',', $topParent->allowed_categories))
                    : [];

                // Determine relation types based on permission
                if ($user->hasPermission(Permissions::SA_DMS_MANAGE_ALL)) {
                    $permissionBasedRelationTypes = [];
                } elseif ($user->hasPermission(Permissions::SA_DMS_MANAGE_OWN)) {
                    $permissionBasedRelationTypes = [$relationType];
                } elseif ($user->hasPermission(Permissions::SA_DMS_MANAGE_DEP)) {
                    $allTypes = DB::table('0_customer_relationship_types')->get();
                    $descendantIds = $this->getAllRelationTypeDescendants($allTypes, $relationType);
                    $permissionBasedRelationTypes = array_merge([$relationType], $descendantIds);
                }
            }

            $services = DB::table('0_dms_services as sev')->select('sev.name','types.name as relationtype','sev.id','cat.name as category_name',DB::raw('(SELECT GROUP_CONCAT(tag_name ORDER BY id SEPARATOR ", ")FROM 0_dms_category_tags WHERE FIND_IN_SET(id, sev.tags)) as tag_names'), DB::raw('SUM(sm.govt_fee + sm.bank_service_charge + sm.bank_service_charge_vat) + sev.price AS price'))
                ->leftJoin('0_dms_item_codes as c', 'c.service_id', '=', 'sev.id')
                ->leftJoin('0_stock_master as sm', 'sm.stock_id', '=', 'c.item_code')
                ->leftjoin('0_customer_relationship_types as types','types.id','sev.relation_type')
                ->leftJoin('0_category as cat', 'cat.id', 'sev.category_id')
                ->where('sev.inactive',0)
                
                ->when($category_id,function($query,$category_id){
                    return $query->where('sev.category_id',$category_id);
                })
                ->when($tag,function($query,$tag){
                return $query->whereRaw("FIND_IN_SET(?, sev.tags)", [$tag]);
                })
                ->when(!$category_id && !empty($allowedCategories), function ($query) use ($allowedCategories) {
                return $query->whereIn('sev.category_id',$allowedCategories);
                })
                ->when(!empty($permissionBasedRelationTypes), function ($query) use ($inputRelationType, $permissionBasedRelationTypes) {
                    if ($inputRelationType && in_array($inputRelationType, $permissionBasedRelationTypes)) {
                        return $query->where('sev.relation_type', $inputRelationType);
                    } elseif (!$inputRelationType) {
                        return $query->whereIn('sev.relation_type', $permissionBasedRelationTypes);
                    } else {
                        return $query->whereRaw('1 = 0'); 
                    }
                })
                ->when($search_key,function($query,$search_key){
                    return $query->where('sev.name', 'like', '%' . $search_key . '%');
                })
                ->groupBy('sev.id')
                ->paginate($perPage);

            return response()->json(['data'=>$services], 200);
        }catch(Exception $e){
            return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }
    }

    private function getAllRelationTypeDescendants($allTypes, $parentId)
    {
        $descendants = [];

        foreach ($allTypes as $type) {
            if ($type->parent == $parentId) {
                $descendants[] = $type->id;
                $descendants = array_merge($descendants, $this->getAllRelationTypeDescendants($allTypes, $type->id));
            }
        }

        return $descendants;
    }
public function updateService(Request $request){
    try{

        $user = Auth::user();
        if(!$user->hasPermission(Permissions::SA_DMS_SERVICE_CREATE))
            return response()->json(['errors' =>'No permission for Menus'], 403);
        $inputs = $request->validate([
            'name'           => "required|string",
            'relation_type'  => "required|integer",
            'category_id'    => 'required|integer',
            'price'          => 'required|numeric',
            'tags'           => 'nullable|string',
            'service_documents.*.document'      => "bail|integer|exists:0_dms_document_types,id",
            'item_codes.*.item_code'      => "bail|string|exists:0_item_codes,item_code",
            'item_codes.*.price'      => "nullable|numeric",
            'item_codes.*.item_order'      => "nullable|integer",
            'item_codes.*.estimate_time' => 'nullable|integer',
            'service_documents.*.is_required'    => "integer|nullable",
            'service_documents.*.copy_type'      => "integer|nullable",
            'sponsor_documents.*.document'      => "bail|integer|exists:0_dms_document_types,id",
            'sponsor_documents.*.is_required'    => "integer|nullable",
            'sponsor_documents.*.copy_type'      => "integer|nullable",
            'applicant_data' => 'nullable|array',
            'sponsor_data'   => 'nullable|array',
            'estimate_time' => 'nullable|integer'
        ]);


        $applicantSponsorFields = null;
        if (array_key_exists('applicant_data', $inputs) || array_key_exists('sponsor_data', $inputs)) {
            $applicantSponsorFields = $this->storeApplicantSponsorFields($inputs);
        }

        $service_id    = $request->id;
        $service = Services::find($service_id);
        $service->name = $inputs['name'];
        $service->category_id = $inputs['category_id'];
        $service->relation_type = $inputs['relation_type'];
        $service->price = $inputs['price'];
        $service->tags  = $inputs['tags']??'';
        $service->updated_by = $user->id;
        $service->updated_at = now();
        $service->applicant_sponsor_fields = !empty($applicantSponsorFields) ? json_encode($applicantSponsorFields) : null;
        $service->estimate_time = $inputs['estimate_time'] ?? null;
        $response = $service->save();
       if($response){

            if(!empty($inputs['item_codes'])){
                ItemCodes::where('service_id',$service_id)->delete();
                foreach($inputs['item_codes'] as $code){
                    $itemCodes = new ItemCodes();
                    $itemCodes->service_id =  $service->id;
                    $itemCodes->item_code  = $code['item_code'];
                    $itemCodes->item_order = $code['item_order'] ?? null;
                    $itemCodes->price  = $code['price'] ?? 0;
                    $itemCodes->estimate_time = $code['estimate_time'] ?? null;
                    $itemCodes->save();
                }
            }

            if(!empty($inputs['service_documents'])){
                ServiceDocuments::where('service_id',$service_id)->where('is_sponsor',0)->delete();
                foreach($inputs['service_documents'] as $row){
                    $serviceDocuments = new ServiceDocuments();
                    $serviceDocuments->service_id = $service->id;
                    $serviceDocuments->document   = $row['document'];
                    $serviceDocuments->is_required = $row['is_required'];
                    $serviceDocuments->copy_type   = $row['copy_type'];
                    $serviceDocuments->save();

                }
            }

            if(!empty($inputs['sponsor_documents'])){
                ServiceDocuments::where('service_id',$service_id)->where('is_sponsor',1)->delete();
                foreach($inputs['sponsor_documents'] as $row){
                    $serviceDocuments = new ServiceDocuments();
                    $serviceDocuments->service_id = $service->id;
                    $serviceDocuments->document   = $row['document'];
                    $serviceDocuments->is_required = $row['is_required'];
                    $serviceDocuments->copy_type   = $row['copy_type'];
                    $serviceDocuments->is_sponsor  = 1;
                    $serviceDocuments->save();
                }
            }

            return response()->json(['message'=>'Service updated Successfully'], 200);

        }
    }catch (ValidationException $e) {
        return response()->json([
            'errors' => $e->validator->errors(),
        ], 422);
    }
    catch(Exception $e){
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }
}

public function viewService(Request $request){
try{
    $user = Auth::user();
        if(!$user->hasPermission(Permissions::SA_DMS_MANAGE_SERVICE))
            return response()->json(['errors' =>'No permission for Menus'], 403);
    $id = $request->input('id');
    $service = DB::table('0_dms_services as service')
               ->select('service.name','service.category_id','cat.name as category_name',
               'service.relation_type','ct.name as relation_type_name','service.tags', DB::raw('SUM(sm.govt_fee + sm.bank_service_charge + sm.bank_service_charge_vat) + service.price AS price'),'service.estimate_time')
               ->leftJoin('0_dms_item_codes as c', 'c.service_id', '=', 'service.id')
               ->leftJoin('0_stock_master as sm', 'sm.stock_id', '=', 'c.item_code')
               ->leftJoin('0_category as cat','cat.id','service.category_id')
               ->leftJoin('0_customer_relationship_types as ct','ct.id','service.relation_type')
                              ->where('service.inactive',0)
               ->where('service.id',$id)->first();
    if (!$service) {
    return response()->json(['message' => 'Service not found'], 404);
    }

    $service_tags = CategoryTags::whereIn('id',explode(',',$service->tags))->pluck('tag_name','id');
    $related_documents = DB::table('0_dms_service_documents as dt_service')
    ->select('dt_service.document as document_type_id', 'dt.name as document_type_name','dt_service.is_required','dt_service.copy_type')
    ->leftJoin('0_dms_document_types as dt', 'dt.id', '=', 'dt_service.document')
    ->where('dt_service.service_id',$id)->where('dt_service.is_sponsor',0)
    ->get();

    // Sponsor documents
    $sponsor_documents = DB::table('0_dms_service_documents as dt_service')
    ->select('dt_service.document as document_type_id', 'dt.name as document_type_name', 'dt_service.is_required', 'dt_service.copy_type')
    ->leftJoin('0_dms_document_types as dt', 'dt.id', '=', 'dt_service.document')
    ->where('dt_service.service_id', $id)
    ->where('dt_service.is_sponsor', 1)
    ->get();


    $related_item_codes = DB::table('0_dms_item_codes as item')
            ->select('item.item_code','sm.description','item.price','item.item_order',DB::raw('SUM(sm.govt_fee + sm.bank_service_charge + sm.bank_service_charge_vat) AS gov_charge'),'item.estimate_time')
            ->leftJoin('0_stock_master as sm','sm.stock_id','item.item_code')
            ->where('item.service_id',$id)
            ->groupBy('item.id')
            ->get();

        $related_custom_fields = DB::table('0_dms_services as sev')->select('sev.applicant_sponsor_fields')->where('sev.id', $id)->first();

        $fieldData = [];
        if ($related_custom_fields && $related_custom_fields->applicant_sponsor_fields) {
            $fieldData = json_decode($related_custom_fields->applicant_sponsor_fields, true);
        }
        $relationTypeNames = DB::table('0_customer_relationship_types')->pluck('name', 'id')->toArray();

        $applicant_data = [];
        $sponsor_data = [];

        foreach ($fieldData as $entry) {
            if (($entry['type'] ?? '') === 'applicant') {
                $applicant_data = [
                    'relation_type' => $entry['relation_type'] ?? null,
                    'relation_type_name' => $relationTypeNames[$entry['relation_type']] ?? '',
                    'fields' => $entry['fields'] ?? [],
                ];
            }
            if (($entry['type'] ?? '') === 'sponsor') {
                $sponsor_data = [
                    'relation_type' => $entry['relation_type'] ?? null,
                    'relation_type_name' => $relationTypeNames[$entry['relation_type']] ?? '',
                    'fields' => $entry['fields'] ?? [],
                ];
            }
        }

        $documents_array = [];
        foreach ($related_documents as $doc) {
            $documents_array[] = [
                'document_type_id' => $doc->document_type_id,
                'document_type_name' => $doc->document_type_name,
                'document_type_is_required' => $doc->is_required,
                'document_type_copy_type'   => $doc->copy_type
             ];
        }

        $sponsor_documents_array = [];
        foreach ($sponsor_documents as $doc) {
            $sponsor_documents_array[] = [
                'document_type_id' => $doc->document_type_id,
                'document_type_name' => $doc->document_type_name,
                'document_type_is_required' => $doc->is_required,
                'document_type_copy_type' => $doc->copy_type
            ];
        }

        $item_codes_array = [];
        foreach ($related_item_codes as $item) {
            $item_codes_array[] = [

                'item_code' => $item->item_code,
                'description' => $item->description,
                'price'       => $item->price,
                'gov_charge'     => $item->gov_charge,
                'item_order' => $item->item_order,
                'estimate_time' => $item->estimate_time
            ];
        }

        $service->related_documents = $documents_array;
        $service->sponsor_documents = $sponsor_documents_array;
        $service->related_item_codes = $item_codes_array;
        $service->related_tags       = $service_tags;
        $service->applicant_data = empty($applicant_data) ? (object)[] : $applicant_data;
        $service->sponsor_data = empty($sponsor_data) ? (object)[] : $sponsor_data;
        $service->additional_document = $user->hasPermission(Permissions::SA_MANAGE_ADDITIONAL_DOCUMENTS_ON_SMARTPRO);
        $service->additional_item = $user->hasPermission(Permissions::SA_MANAGE_ADDITIONAL_ITEMS_ON_SMARTPRO);
        return response()->json(['data'=>$service], 200);
    }catch(Exception $e){
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }

}

public function deleteService(Request $request){
try{
        $id = $request->input('id');
        $service = Services::find($id);
        if(!$service)
        {
            return response()->json(['message' => 'Service not found','success',false], 404);
        }
        $request_exist= Requests::where('service_id',$id)->exists();
        if($request_exist)
            return response()->json(['message' => 'Request exists on this service'], 422);

        ItemCodes::where('service_id',$id)->delete();
        ServiceDocuments::where('service_id',$id)->delete();
        $service->delete();
        return response()->json(['message'=>'Service Deleted Successfully','success' => true], 200);
   }catch(Exception $e){
    return response()->json(['error' => 'An error occurred while fetching data.'], 500);
   }

}

public function listCategoryTags(Request $request){
    try{
        $category_id = $request->input('category_id');
        $tags = DB::table('0_dms_category_tags as tags')
        ->select('tags.tag_name','tags.id')
        ->when($category_id, function ($query) use ($category_id) {
            $query->whereRaw("FIND_IN_SET(tags.id, (SELECT tags FROM 0_category WHERE id = $category_id))");
        })
        ->get();
        return response()->json(['data'=>$tags], 200);

    }catch(Exception $e){
    return response()->json(['error' => 'An error occurred while fetching data.'], 500);
   }

}

public function storeApplicantSponsorFields(array $inputs)
{
    $result = [];
    $applicantType = $inputs['relation_type'] ?? null;
    $applicantDataInput = $inputs['applicant_data'] ?? [];
    if (is_array($applicantDataInput) && !empty($applicantDataInput) && $applicantType) {
        $fields = [];
        foreach ($applicantDataInput as $keyword) {
            if (!empty($keyword)) {
                $fields[] = ['keyword' => $keyword];
            }
        }
        if (!empty($fields)) {
            $result[] = [
                'type' => 'applicant',
                'relation_type' => (int)$applicantType,
                'fields' => $fields
            ];
        }
    }


    $sponsorType = CustomerRelationshipType::where('id', $applicantType)->value('parent');
    $sponsorDataInput = $inputs['sponsor_data'] ?? [];
    if (is_array($sponsorDataInput) && !empty($sponsorDataInput) && $sponsorType) {
        $fields = [];
        foreach ($sponsorDataInput as $keyword) {
            if (!empty($keyword)) {
                $fields[] = ['keyword' => $keyword];
            }
        }
        if (!empty($fields)) {
            $result[] = [
                'type' => 'sponsor',
                'relation_type' => (int)$sponsorType,
                'fields' => $fields
            ];
        }
    }
  return $result;
}
}