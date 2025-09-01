<?php
namespace App\Http\Controllers\DMSMobileApp;
use App\Http\Controllers\Controller;
use App\Models\Dms\CustomerRelationships;
use App\Models\Dms\Requests;
use App\Models\Entity;
use App\Models\System\Attachment;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Exception;
use App\Models\Dms\RequestDocuments;
use App\Models\Dms\RequestItems;
use App\Models\CustomWorkStatus;
use App\Models\CustomStatusUpdates;
use Illuminate\Support\Facades\Auth;
use App\Permissions;
use App\Models\MetaReference;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\Dms\CustomerRelationshipType;

class RequestController extends Controller
{
    public function placeRequest(Request $request){
        try{

            $user = Auth::user();
            if(!$user->hasPermission(Permissions::SA_PLACE_UPDATE_CANCEL_REQUESTS))
            return response()->json(['errors' =>'No permission for Menus'], 403);
            $inputs = $request->validate([
                'service_id'     => "required|integer",  // Added regex validation for name directly
                'relation_id'    => "required|integer",
                'price'          => 'required|numeric',
                'comments'       =>  'nullable|string',
                'request_documents.*.document_id' => "bail|integer|exists:0_dms_documents,id",
                'sponsor_documents.*.document_id' => "bail|integer|exists:0_dms_documents,id",
                'request_items'  => 'required|array|min:1',
                'request_items.*.item_code'       => "bail|required|string|exists:0_item_codes,item_code",
                'additional_item_codes' => 'nullable|array',
                'additional_item_codes.*' => 'bail|required|string|exists:0_item_codes,item_code',
                'sponsor_id'    => 'nullable|integer',
                'applicant' => 'nullable|array',
                'sponsor'   => 'nullable|array',
                'attachments.*' => 'nullable|file|mimetypes:application/pdf,image/jpeg,image/jpg,image/png,image/gif,application/zip,application/x-zip-compressed,multipart/x-zip|max:5120',
            ]);

            $applicantSponsorFieldsWithValue = null;
            if (array_key_exists('applicant', $inputs) || array_key_exists('sponsor', $inputs)) {
                $applicantSponsorFieldsWithValue = $this->storeApplicantSponsorFieldsWithValue($inputs);
            }
            $customer_relation = CustomerRelationships::where('id', $inputs['relation_id'])->first();
            if ($customer_relation && $inputs['sponsor_id'] !== null) {
                if ($customer_relation->relation_id != $inputs['sponsor_id']) {
                    throw ValidationException::withMessages([
                        'sponsor_id' => ['Sponsor ID does not match the current relation sponsor.'],
                    ]);
                }
            }
            
            //DB::transaction(function () use ($inputs) { need to uncomment to remove duplicate entries
            DB::beginTransaction();
             if(!empty($inputs['request_items'])){
                 $itemCodes = array_column($inputs['request_items'], 'item_code');
                 $totalPrice = $this->totalPrice($itemCodes,$inputs['service_id']);
             }

            $requests = new Requests();
            $requests->service_id = $inputs['service_id'];
            $requests->relation_id = $inputs['relation_id'];
            $requests->price  = round($totalPrice, 2);
            $requests->comments  = $inputs['comments']??'';
            $requests->created_by = $user->id;
            if ($applicantSponsorFieldsWithValue) {
               $requests->applicant_sponsor_fields = json_encode($applicantSponsorFieldsWithValue);
            }
            $requests->created_at = now();

            $requests->reference = MetaReference::getNext(
                Requests::DMS_REQUEST,
                null,
                array(
                   'date' => Today(),
                    'dimension' => 0
                ),true
            );
            $response = $requests->save();

            if($response){
                if ($request->hasFile('attachments')) {
                    $attachmentFiles = $request->file('attachments');

                    $additionalDocTypeId = DB::table('0_dms_document_types')
                        ->where('is_additional_document', 1)
                        ->value('id');

                    if (!$additionalDocTypeId) {
                        return response()->json(['error' => 'Additional document type not configured.'], 500);
                    }

                    $storedPaths = [];
                    foreach ($attachmentFiles as $file) {
                        $storedPaths[] = [
                            'path' => $file->store("docs/dms/{$additionalDocTypeId}")
                        ];
                    }

                    $documentId = DB::table('0_dms_documents')->insertGetId([
                        'doc_type' => $additionalDocTypeId,
                        'relation_id' => $inputs['relation_id'],
                        'file' => json_encode($storedPaths),
                        'created_at' => now(),
                        'created_by' => $user->id
                    ]);
                    DB::table('0_dms_request_documents')->insert([
                        'request_id' => $requests->id,
                        'document_id' => $documentId,
                    ]);
                }

                $missing = $this->validateAndSaveDocuments(
                    $inputs['request_documents'] ?? [],
                    $requests->service_id,
                    0,
                    $requests->id
                );

                if ($missing) {
                            DB::rollBack();
                    return response()->json([
                        'message' => 'Some required documents are missing for request.',
                    ], 422);
                }

                $missingSponsor = $this->validateAndSaveDocuments(
                    $inputs['sponsor_documents'] ?? [],
                    $requests->service_id,
                    1, 
                    $requests->id
                );

                if ($missingSponsor) {
                    return response()->json([
                        'message' => 'Some required documents are missing for sponsor.',
                    ], 422);
                }

                if(!empty($inputs['request_items'])){
                    foreach($inputs['request_items'] as $item){
                        $requestItems = new RequestItems();
                        $requestItems->request_id = $requests->id;
                        $requestItems->item_code  = $item['item_code'];
                        $requestItems->save();
                    }
                }
                if(!empty($inputs['additional_item_codes'])){
                    foreach($inputs['additional_item_codes'] as $code){
                        $requestItems = new RequestItems();
                        $requestItems->request_id = $requests->id;
                        $requestItems->item_code  = $code;
                        $requestItems->save();
                    }
                }

                $initialStatusUpdate = CustomWorkStatus::where('is_initial', 1)->where('active',1)->orderBy('created_at', 'desc')->first();
                if($initialStatusUpdate){
                     CustomStatusUpdates::create([
                        'type' => Requests::DMS_REQUEST,
                        'trans_no' => $requests->id,
                        'status' => $initialStatusUpdate->id,
                        'created_by' => $user->id,
                    ]);
                }
            }
            DB::commit();
            return response()->json(['message'=>'Request Placed'], 200);
            //});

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

    public function storeApplicantSponsorFieldsWithValue(array $inputs){
        
        $applicantSponsorFields = [];
        $applicantId = $inputs['relation_id'] ?? null;
        $applicantRelationType = CustomerRelationships::where('id', $applicantId)->value('type');

        if (isset($inputs['applicant']) && is_array($inputs['applicant'])) {
            $applicantFields = [];
            foreach ($inputs['applicant'] as $key => $value) {
                $applicantFields[] = [
                    'keyword' => $key,
                    'value' => $value
                ];
            }
            $applicantSponsorFields[] = [
                'type' => 'applicant',
                'relation_type' => (int)$applicantRelationType,
                'fields' => $applicantFields
            ];
        }

        $sponsorType = null;
        $sponsorId = $inputs['sponsor_id'] ?? null;
        if ($sponsorId) {
            $sponsorType = CustomerRelationships::where('id', $sponsorId)->value('type');
        }
        if (isset($inputs['sponsor']) && is_array($inputs['sponsor'])) {
            $sponsorFields = [];
            foreach ($inputs['sponsor'] as $key => $value) {
                $sponsorFields[] = [
                    'keyword' => $key,
                    'value' => $value
                ];
            }
            $applicantSponsorFields[] = [
                'type' => 'sponsor',
                'relation_type' => (int)$sponsorType,
                'fields' => $sponsorFields
            ];
        }

        return $applicantSponsorFields;
    }

    function validateAndSaveDocuments(array $documents, int $serviceId, $is_sponsor, int $requestId)
    {
        $requiredDocuments = DB::table('0_dms_service_documents')
            ->select('document', 'is_required', 'copy_type')
            ->where('service_id', $serviceId)
            ->where('is_sponsor',$is_sponsor)
            ->get();

        $requiredDocTypes = $requiredDocuments
            ->filter(fn($doc) => $doc->is_required == 1 && $doc->copy_type == 0)
            ->pluck('document')
            ->toArray();
        $providedDocTypes = [];
        foreach ($documents as $document) {
            $docType = DB::table('0_dms_documents')->where('id', $document['document_id'])->value('doc_type');
            if ($docType) {
                $providedDocTypes[] = $docType;
            }
        }
        $missing = array_diff($requiredDocTypes, $providedDocTypes);

        if (!empty($missing)) {
            return $missing; // Return missing list to caller
        }

        // Save provided documents
        foreach ($documents as $document) {
            $doc = new RequestDocuments();
            $doc->request_id = $requestId;
            $doc->document_id = $document['document_id'];
            $doc->is_sponsor = $is_sponsor; 
            $doc->save();
        }

        return null; 
    }

    public function listRequests(Request $request){
        try{
            $user = Auth::user();
            $userId = $user->id;
            if ($user->type == Entity::RELATIONSHIP){
                $userRelationId = $user->entity_id;
            }else{
                $userRelationId = '';
            }

            if(!$user->hasPermission(Permissions::SA_DMS_LIST_REQUEST))
            {
                return response()->json(['errors' =>'No permission for Menus'], 403);
            }
            $type = Requests::DMS_REQUEST;
            $builder = DB::table('0_dms_requests as req')->select('req.price','req.reference','svce.name as service_name','cr.name as entity_name','req.id','cs.name as status','cs.color as status_color')
                     ->leftJoin('0_dms_services as svce','svce.id','req.service_id')
                     ->leftJoin('0_customer_relationships as cr','cr.id','req.relation_id')
                     ->leftJoin('0_custom_status_updates as s', function($join) use ($type) {
                        $join->on('s.id', '=', DB::raw("(
                        SELECT s1.id
                        FROM `0_custom_status_updates` s1
                        WHERE s1.trans_no = req.id AND s1.type = {$type} and s1.line_id IS NULL
                        ORDER BY s1.created_at DESC
                        LIMIT 1
                        )"));
                     })
                    ->leftJoin('0_custom_work_status as cs', 'cs.id', '=', 's.status')
                    ->where('req.status',1)
                    ->groupBy('req.id');
//                    ->orderByDesc('req.id');

            if($user->hasPermission(Permissions::SA_DMS_MANAGE_DEP)){
                $builder ->where(function ($query) use ($userId,$userRelationId) {

                    $query->where('req.created_by', $userId)
                        ->orWhereRaw('FIND_IN_SET(?, cr.hierarchy_parent_ids) > 0', [$userRelationId])
                        ->orWhere('req.relation_id', $userRelationId);
                });
            }

            if(!$user->hasPermission(Permissions::SA_DMS_MANAGE_DEP) && $user->hasPermission(Permissions::SA_DMS_MANAGE_OWN)){
                $builder ->where(function ($query) use ($userId,$userRelationId) {
                    $query->where('req.created_by', $userId)
                        ->orWhere('req.relation_id', $userRelationId);
                });
            }

            if ($request->has('reference') && !empty($request->input('reference'))) {
                $builder->where('req.reference', 'LIKE', '%'.$request->input('reference').'%');
            }

            if ($request->has('asc') && $request->input('asc') == 1) {
                $builder->orderBy('req.created_at', 'asc');
            } else {
                $builder->orderBy('req.created_at', 'desc');
            }

            $results = $builder->paginate(25);
            return response()->json(['data'=>$results], 200);
        } catch(Exception $e){
            return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }

    }

    public function getRequestCount(Request $request){ 
        try{
            $user = Auth::user();
            $userId = $user->id;
            $userRelationId = $user->entity_id;

            $startDate = $request->input('from_date');
            $endDate = $request->input('to_date');

            if ($startDate && $endDate) {
                // Validate provided dates
                $validator = Validator::make($request->all(), [
                    'from_date' => 'required|date',
                    'to_date' => 'required|date|after_or_equal:from_date',
                ]);

                if ($validator->fails()) {
                    return response()->json(['error' => $validator->errors()], 422);
                }

                $startDate = Carbon::parse($startDate)->startOfDay();
                $endDate = Carbon::parse($endDate)->endOfDay();

                // Check if range exceeds 1 month
                if ($startDate->diffInDays($endDate) > 31) {
                    return response()->json(['error' => 'Date range should not exceed 1 month.'], 422);
                }
            } else {
                // No date range provided: default to last 1 month
                $startDate = now()->subMonth()->startOfDay();
                $endDate = now()->endOfDay();
            }
    
            // Check if date range is over 1 month
            if ($startDate->diffInDays($endDate) > 31) {
                return response()->json(['error' => 'Date range should not exceed 1 month.'], 422);
            }
            $builder = DB::table('0_dms_requests as req')
                ->leftJoin('0_dms_services as svce', 'svce.id', 'req.service_id')
                ->leftJoin('0_customer_relationships as cr', 'cr.id', 'req.relation_id')
                ->where('req.status', 1);

            if ($user->hasPermission(Permissions::SA_DMS_MANAGE_DEP)) {
                $builder->where(function ($query) use ($userId, $userRelationId) {
                    $query->where('req.created_by', $userId)
                        ->orWhereRaw('FIND_IN_SET(?, cr.hierarchy_parent_ids) > 0', [$userRelationId])
                        ->orWhere('req.relation_id', $userId);
                });
            }

            if (!$user->hasPermission(Permissions::SA_DMS_MANAGE_DEP) && $user->hasPermission(Permissions::SA_DMS_MANAGE_OWN)) {
                $builder->where(function ($query) use ($userId) {
                    $query->where('req.created_by', $userId)
                        ->orWhere('req.relation_id', $userId);
                });
            }


            $builder->whereBetween('req.created_at', [$startDate, $endDate]);

            // Get total count
            $totalCount = $builder->count();

            $perDateCounts = $builder
                ->select(DB::raw('DATE(req.created_at) as date'), DB::raw('COUNT(*) as count'))
                ->groupBy(DB::raw('DATE(req.created_at)'))
                ->pluck('count', 'date');

            return response()->json([
                'total_count' => $totalCount,
                'per_date_counts' => $perDateCounts
            ], 200);
        } catch (Exception $e) {
            return response()->json(['error' => 'An error occurred while counting requests.'], 500);
        }
    }

    public function getUsersCount(Request $request)
    {
        try {
            $user = Auth::user();
            $userRelationId = $user->entity_id;
            $results = [];

            if (is_null($userRelationId)) {
                $types   = DB::table('0_customer_relationship_types')->get();
                // Super Admin: show all types
                foreach ($types as $type) {
                    $count = DB::table('0_customer_relationships')
                        ->where('type', $type->id)
                        ->count();

                    $results[] = [
                        'type_id'   => $type->id,
                        'type_name' => $type->name,
                        'count'     => $count,
                    ];
                }
            } else {
                if(!$user->hasPermission(Permissions::SA_DMS_MANAGE_DEP))
                return response()->json(['data' => $results,'message' => 'No permission for menu'], 200);
                // Find the current user’s relationship and type
                $userRelation = DB::table('0_customer_relationships')
                    ->where('id', $userRelationId)
                    ->first();

                if (!$userRelation) {
                    return response()->json(['error' => 'User relation not found.'], 404);
                }
                $userTypeId = $userRelation->type;
                $types = CustomerRelationshipType::getRelationshipTypesHierarchy($userTypeId);

                // Recursively collect all descendant IDs
                $descendantIds = $this->getAllDescendants($userRelationId);

                foreach ($types as $type) {
                    if ($type->id === $userTypeId) {
                        continue;
                    }

                    $count = DB::table('0_customer_relationships')
                        ->whereIn('id', $descendantIds)
                        ->where('type', $type->id)
                        ->count();

                    $results[] = [
                        'type_id'   => $type->id,
                        'type_name' => $type->name,
                        'count'     => $count,
                    ];
                }
            }

            return response()->json(['data' => $results], 200);

        } catch (Exception $e) {
            return response()->json(['error' => 'An error occurred while counting requests.'], 500);
        }
    }

    private function getAllDescendants($parentId)
    {
        $allDescendants = collect();
        $queue          = collect([$parentId]);

        while ($queue->isNotEmpty()) {
            $currentId = $queue->shift();

            $children = DB::table('0_customer_relationships')
                ->where('relation_id', $currentId)
                ->pluck('id');

            foreach ($children as $childId) {
                if (!$allDescendants->contains($childId)) {
                    $allDescendants->push($childId);
                    $queue->push($childId);
                }
            }
        }

        return $allDescendants;
    }


    
    public function viewRequest(Request $request){
        try{
            $user = Auth::user();
            $id = $request->input('id');
            $model = Requests::find($id);
            if(!$model){
                return response()->json([
                    'success' => false,
                    'message' => 'Could not find the Request.',
                ], 403);
            }
            if(!$user->hasPermission(Permissions::SA_DMS_LIST_REQUEST))
            return response()->json(['errors' =>'No permission for Menus'], 403);
            $results = DB::table('0_dms_requests as req')->select('req.price','req.reference','req.created_at','svce.name as service_name','cr.name as entity_name','req.id','req.comments','req.relation_id as entity_id','cr.type as relation_type')
                     ->leftJoin('0_dms_services as svce','svce.id','req.service_id')
                     ->leftJoin('0_customer_relationships as cr','cr.id','req.relation_id')
                    ->where('req.id',$id)
                    ->where('status',1)
                    ->get();

            $type = Requests::DMS_REQUEST;
            $statuses = (new \App\Models\CustomStatusUpdates)->getStatusLog($id,$type);
            $latestStatus = $statuses->first();
            $docsResponse = (new \App\Http\Controllers\Sales\DmsRequestsController)->getDocuments($request);
            $docsContent = $docsResponse->getData();
            $files = $docsContent->success ? $docsContent->uploadedFiles : [];
            $applicantSponsorFields = json_decode($model->applicant_sponsor_fields, true) ?? [];
            $relationTypeIds = [];
            foreach ($applicantSponsorFields as $entry) {
                if (!empty($entry['relation_type'])) {
                    $relationTypeIds[] = $entry['relation_type'];
                }
            }
            $relationTypeIds = array_unique($relationTypeIds);
            $relationTypeNames = [];
            if (!empty($relationTypeIds)) {
                $relationTypeNames = DB::table('0_customer_relationship_types')->whereIn('id', $relationTypeIds)->pluck('name', 'id')->toArray();
            }

            // Assign fields and names
            $applicant = [];
            $sponsor = [];
            $applicantRelationType = null;
            $applicantRelationTypeName = null;
            $sponsorRelationType = null;
            $sponsorRelationTypeName = null;

            foreach ($applicantSponsorFields as $entry) {
                if ($entry['type'] === 'applicant') {
                    $applicant = $entry['fields'];
                    $applicantRelationType = $entry['relation_type'] ?? null;
                    $applicantRelationTypeName = $applicantRelationType ? ($relationTypeNames[$applicantRelationType] ?? null) : null;
                }
                if ($entry['type'] === 'sponsor') {
                    $sponsor = $entry['fields'];
                    $sponsorRelationType = $entry['relation_type'] ?? null;
                    $sponsorRelationTypeName = $sponsorRelationType ? ($relationTypeNames[$sponsorRelationType] ?? null) : null;
                }
            }

            if ($results->count() > 0) {
                $results[0]->applicant = [
                    'relation_type'      => $applicantRelationType,
                    'relation_type_name' => $applicantRelationTypeName,
                    'fields'             => $applicant,
                ];
                $results[0]->sponsor = [
                    'relation_type'      => $sponsorRelationType,
                    'relation_type_name' => $sponsorRelationTypeName,
                    'fields'             => $sponsor,
                ];
            }

            return response()->json(['id'=>$id,'data'=>$results,'latest_status' => $latestStatus,'files' => $files], 200);
        }catch(Exception $e){
            return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }
    }

    public function getSmartProReqStatus(Request $request)
    {
        $validatedData = $request->validate([
            'req_id' => 'required|integer|exists:0_dms_requests,id',
            'line_id' => 'integer|exists:0_dms_request_items,id',
        ]);
        try {
            $id = $validatedData['req_id'];
            $lineId = $validatedData['line_id'];
            $type = Requests::DMS_REQUEST;
            $data = (new \App\Models\CustomStatusUpdates)->getStatusLog($id,$type,$lineId);
            $data = collect($data)->reverse()->values();
            return response()->json(['statuses' => $data], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'An error occurred while fetching status data.',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function cancelRequest(Request $request)
    {
        $validatedData = $request->validate([
            'id' => 'required|integer|exists:0_dms_requests,id',
        ]);
        try {
            $user = Auth::user();
            if(!$user->hasPermission(Permissions::SA_PLACE_UPDATE_CANCEL_REQUESTS))
            {
                return response()->json(['errors' =>'No permission for Menus'], 403);
            }
            $id = $validatedData['id'];
            $requestRecord = DB::table('0_dms_requests')
                ->where('id', $id)
                ->where('converted_to_job', '0')
                ->update([
                    'status' => '0',
                ]);

            if (!$requestRecord) {
                throw new \Exception('Request already Received by Center , Contact Administrator ');
            }

            return response()->json([
                'success' => true,
                'message' => 'Request cancelled successfully',
                'data' => [
                    'id' => $id
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'An error occurred while cancelling request.',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function listRequestItems(Request $request)
    {
        $validatedData = $request->validate([
            'id' => 'required|integer|exists:0_dms_requests,id',
        ]);
        $id = $validatedData['id'];

        //Get the service_id for this request
        $serviceId = DB::table('0_dms_requests')
            ->where('id', $id)
            ->value('service_id');
            
        //Fetch request items joined with item_codes and ordered by item_order
        $items = DB::table('0_dms_request_items as i')
            ->select('i.id', 'sm.description as service_name','ic.item_code')
            ->leftJoin('0_stock_master as sm', 'sm.stock_id', '=', 'i.item_code')
            ->leftJoin('0_dms_item_codes as ic', function ($join) use ($serviceId) {
                $join->on('ic.item_code', '=', 'i.item_code')
                     ->where('ic.service_id', '=', $serviceId);
            })
            ->where('i.request_id', $id)
            ->orderBy('ic.item_order')
            ->get();
        $type = Requests::DMS_REQUEST;
        $response = $items->map(function ($item) use ($id, $type) {
            return [
                'id' => $item->id,
                'service_name' => $item->service_name,
                'item_code' => $item->item_code,
                'status_log' => (new \App\Models\CustomStatusUpdates)->getStatusLog($id, $type, $item->id)
            ];
        });

        return response()->json(['items' => $response], 200);
    }

    public function totalPrice(array $itemCodes, int $serviceId): float
    {
        $linkedItemCodes = DB::table('0_dms_item_codes as item')
            ->where('item.service_id', $serviceId)
            ->whereIn('item.item_code', $itemCodes)
            ->pluck('item.item_code')
            ->toArray();

        $additionalItemCodes = array_diff($itemCodes, $linkedItemCodes);

        $linkedTotal = DB::table('0_dms_services as srv')
                ->select([
                    DB::raw('SUM(sm.govt_fee + sm.bank_service_charge + sm.bank_service_charge_vat + item.price) AS price')
                ])
                ->leftJoin('0_dms_item_codes as item', 'item.service_id', '=', 'srv.id')
                ->leftJoin('0_stock_master as sm', 'sm.stock_id', '=', 'item.item_code')
                ->where('srv.id', $serviceId)
                ->whereIn('item.item_code', $linkedItemCodes)
                ->value('price');

        $additionalTotal = 0;

        if (!empty($additionalItemCodes)) {
            $additionalItems = DB::table('0_stock_master as sm')
                ->select(
                    'sm.stock_id as item_code',
                    'sm.description',
                    'p.price',
                    DB::raw('SUM(sm.govt_fee + sm.bank_service_charge + sm.bank_service_charge_vat) AS gov_charge')
                )
                ->join('0_prices as p', 'p.stock_id', '=', 'sm.stock_id')
                ->whereIn('sm.stock_id', $additionalItemCodes)
                ->groupBy('sm.stock_id', 'sm.description', 'p.price')
                ->get();

            foreach ($additionalItems as $item) {
                $additionalTotal += ($item->price + $item->gov_charge);
            }
        }
        return $linkedTotal + $additionalTotal;
    }

}
?>
