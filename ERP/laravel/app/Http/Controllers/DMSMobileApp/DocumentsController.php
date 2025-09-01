<?php
namespace App\Http\Controllers\DMSMobileApp;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Dms\ManageDocumentsController;
use App\Models\Dms\DocumentTypes;
use App\Models\Dms\Documents;
use Illuminate\Support\Facades\Validator;
use Exception;
use Carbon\Carbon;
use App\Permissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Dms\CustomerRelationshipType;
class DocumentsController extends Controller
{

 public function getDocumentTypes(Request $request){
    try{
        $user = Auth::user();
        if(!$user->hasPermission(Permissions::SA_DMS_DOCUMENT_TYPES))
        return response()->json(['errors' =>'No permission for Menus'], 403);
        $relationshipType = $request->input('relation_type');
        $sponsor = $request->input('sponsor');
        if($sponsor == 1){
            $parentRelationshipType = CustomerRelationshipType::where('id', $relationshipType)->value('parent');
            if($parentRelationshipType !=0){
                $relationshipType = $parentRelationshipType;
            }
        }
        $docTypes = DocumentTypes::select('0_dms_document_types.id as id', 'name', 'notify_before_unit', 'notify_before', 'is_required as attachment_required','issue_date_required', 'expire_date_required')
                    ->when($relationshipType, function($query) use ($relationshipType) {
                        return $query->join('0_document_types_relation_types as dtr', 'dtr.document_type', '=', '0_dms_document_types.id')
                                    ->where('dtr.relation_type', $relationshipType)
                                    ->groupBy('0_dms_document_types.id');
                    })
                    ->when(!empty($request->name), function ($query) use ($request) {
                        return $query->where('name', 'like', '%' . $request->name . '%');
                    })->get();
                    foreach ($docTypes as $doc) {
                        $relationTypeIds = DB::table('0_document_types_relation_types')
                                            ->where('document_type', $doc->id)
                                            ->pluck('relation_type');

            $relationTypes = CustomerRelationshipType::whereIn('id', $relationTypeIds)
                                ->select('id', 'name','full_name')
                                ->get();

            $doc->relation_types = $relationTypes;
        }
        return response()->json(['data'=> $docTypes], 200);
    }catch(Exception $e){
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }
 }

 public function listDocuments(Request $request){
    try{
        $user = Auth::user();
        if(!$user->hasPermission(Permissions::SA_DMS_DOCUMENTS))
        return response()->json(['errors' =>'No permission for Menus'], 403);
        $documents = [];
        if($request->input('entity_id') == '-1')
        return response()->json(['message'=> 'No Data Found' ], 200);
        //$controller = app(ManageDocumentsController::class);
        //$builder = $controller->documentsBuilder($request);
        $params = $request->all();
        $params['entity_id'] = $params['relation_id']??$user->entity_id;
        $documents = Documents::getDocumentsWithRelationship($params);

        //$documents = $builder->paginate(25);
                foreach($documents as $doc){
                    $fileArray = json_decode($doc->file, true);
                    $urls = [];
                    if (is_array($fileArray)) {
                        foreach ($fileArray as &$fileItem) {
                            if (isset($fileItem['path'])) {
                                $urls[] = route('api.file.view', [
                                    'type' => 'document',
                                    'file' => ltrim($fileItem['path'], '/')
                                ]);
                            }
                        }
                        $doc->file = $urls;
                    }
            $expiryDate = $doc->expires_on ? Carbon::parse($doc->expires_on) : null;
            $today = Carbon::today();
            $notifyBefore = $doc->notify_before;
            $notifyBeforeUnit = $doc->notify_before_unit;


            // Check if the document is expiring within 30 days
            $expiryCheckDate = '';
            if ($notifyBeforeUnit == 'day') {
                $expiryCheckDate = $today->copy()->addDays($notifyBefore);
            } elseif ($notifyBeforeUnit == 'week') {
                $expiryCheckDate = $today->copy()->addWeeks($notifyBefore);
            } elseif ($notifyBeforeUnit == 'month') {
                $expiryCheckDate = $today->copy()->addMonths($notifyBefore);
            }
            if (!empty($expiryDate) && $expiryDate<$today) {
                $doc->document_status = 'Expired';
            }elseif(!empty($expiryDate) && $expiryDate->between($today, $expiryCheckDate)){
                $doc->document_status = 'Expiry';
            }else{
                $doc->document_status = 'Active';
            }

        }

        $statusCounts = Documents::getDocumentStatusCounts($params['entity_id']);
        return response()->json(['data'=> $documents,
            'uploaded_docs' => $statusCounts->total_count,
            'expired_docs' => $statusCounts->expired_count,
            'expiry_docs' => $statusCounts->about_to_expire_count
        ], 200);
    }catch(Exception $e){
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }

 }

 public function getDocuments(Request $request){
    try {
        $user = Auth::user();
        if (!$user->hasPermission(Permissions::SA_DMS_DOCUMENTS)) {
            return response()->json(['errors' => 'No permission for Menus'], 403);
        }

        $params = $request->all();

        // Super Admin case (entity_id is null)
        if (is_null($user->entity_id)) {
            $params['entity_id'] = null; // No entity restriction
            $params['relation_recursive'] = true; 
            $params['super_admin'] = true;
        } 
        // DEP permission → show own + related
        elseif ($user->hasPermission(Permissions::SA_DMS_MANAGE_DEP)) {
            $params['entity_id'] = $user->entity_id;
            $params['relation_recursive'] = true;
            $params['super_admin'] = false;
        } 
        elseif ($user->hasPermission(Permissions::SA_DMS_MANAGE_OWN)) {
            // Only own docs (disable recursion later in SQL)
            $params['entity_id'] = $user->entity_id;
            $params['relation_recursive'] = false;
        } 
        else {
            return response()->json(['errors' => 'No permission for documents'], 403);
        }
        $documents = Documents::getExpiringDocuments($params);
        
        foreach ($documents as $doc) {
             if (!empty($doc->file)) {
                $files = json_decode($doc->file, true); 
                $fileUrls = [];

                if (is_array($files)) {
                    foreach ($files as $fileObj) {
                        if (isset($fileObj['path'])) {
                            $fileUrls[] = route('api.file.view', [
                                'type' => 'document',
                                'file' => $fileObj['path']
                            ]);
                        }
                    }
                }
                $doc->file = $fileUrls;
            } else {
                $doc->file = [];
            }
            $expiryDate = Carbon::parse($doc->expires_on);
            $today = Carbon::today();

            if ($expiryDate < $today) {
                $doc->document_status = 'Expired';
            } else {
                $doc->document_status = 'Expiry';
            }
        }

        return response()->json(['data' => $documents], 200);
    } catch (Exception $e) {
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }
 }

 public function getDocumentsCount(Request $request){
    try{
        $user = Auth::user();
        if(!$user->hasPermission(Permissions::SA_DMS_DOCUMENTS))
            return response()->json(['errors' =>'No permission for Menus'], 403);

        $entity_id=$user->entity_id;
        $documents_counts = Documents::getDocumentStatusCounts($entity_id);
        return response()->json(['data' => ['expired' => (int) $documents_counts->expired_count,'about_to_expire' => (int) $documents_counts->about_to_expire_count,
            'new' => (int) $documents_counts->new_count]],200);
    }
    catch(Exception $e){
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }
 }

 public function uploadDocuments(Request $request){
    try{
    $user = Auth::user();
    if(!$user->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_DOCUMENTS))
        return response()->json(['errors' =>'No permission for Menus'], 403);
    if($request->has('documents')){
        $uploadedDocumentIds = [];
        foreach($request['documents'] as $document){
            $documentData = $document;
            $documentType = DocumentTypes::find($documentData['doc_type']);
            if (!$documentType) {
                return response()->json(['error' => 'Invalid document type provided.'], 422);
            }
            $rules = [];

            if ($documentType->issue_date_required) {
                $rules['issued_on'] = 'required|date_format:Y-m-d';
            }
            
            if ($documentType->expire_date_required) {
                $rules['expires_on'] = 'required|date_format:Y-m-d';
            }

            $validator = Validator::make([
                'issued_on' => $documentData['issued_on'] ?? null,
                'expires_on' => $documentData['expires_on'] ?? null,
            ], $rules);
            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            $documentData['issued_on']   = isset($documentData['issued_on']) ? Carbon::createFromFormat('Y-m-d', $documentData['issued_on'])->format('j-M-Y'): NULL;
            $documentData['expires_on']   = isset($documentData['expires_on']) ? Carbon::createFromFormat('Y-m-d', $documentData['expires_on'])->format('j-M-Y'): NULL;
            $documentRequest = new Request(Arr::except($documentData, ['file']));
            if (!empty($documentData['files'])) {
                $documentRequest->files->set('file', $documentData['files']);
            }
            if(!$user->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_DOCUMENTS))
            return response()->json(['errors' =>'No permission for Menus'], 403);
            $controller = app( ManageDocumentsController::class);
            $response = $controller->store($documentRequest);
            if ($response->getStatusCode() !== 201) {
                return $response; 
            }
            $uploadedDocumentIds[] = $response->getData()->document_id;
        }
        if ($request->has('req_id')){
            foreach ($uploadedDocumentIds as $documentId) {
                DB::table('0_dms_request_documents')->insert([
                    'request_id' => $request->input('req_id'),
                    'document_id' => $documentId
                ]);
            }
        }
        return response()->json(['message'=> 'Documents uploaded Sucessfully'], 200);
    }else{
        return response()->json(['error' => 'Please uploade File'], 422);
    }

    }catch (ValidationException $e) {
        // Handle validation errors
        return response()->json([
            'errors' => $e->validator->errors(),
        ], 422);
    }
    catch(Exception $e){
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }

 }

 public function updateDocument(Request $request){
    try{
        $user = Auth::user();
        if(!$user->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_DOCUMENTS))
           return response()->json(['errors' =>'No permission for Menus'], 403);
        $id = $request->input('id');
        if(!$id)
          return response()->json(['errors' =>'Please select a document'], 422);
          $issued_on = $request->input('issued_on') ? Carbon::createFromFormat('Y-m-d', $request->input('issued_on'))->format('j-M-Y'): '';
          $expires_on = $request->input('expires_on') ? Carbon::createFromFormat('Y-m-d', $request->input('expires_on'))->format('j-M-Y'): '';
          $request->merge([
            'issued_on' => $issued_on,
            'expires_on' => $expires_on,
        ]);
          $controller = app( ManageDocumentsController::class);
          $response = $controller->update($request,$id);
          return response()->json($response,$response['status']);
    }catch (ValidationException $e) {
            // Handle validation errors
            return response()->json([
                'errors' => $e->validator->errors(),
            ], 422);

    }catch(Exception $e){
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }

 }

 public function deleteDocument(Request $request){
    try{
        $user = Auth::user();
        if(!$user->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_DOCUMENTS))
           return response()->json(['errors' =>'No permission for Menus'], 403);

       $id = $request->input('id');
       $model = Documents::find($id);
       if(!$model)
       return response()->json(['error' => 'Document not found'], 422);
       $controller = app( ManageDocumentsController::class);
       $del_response = $controller->destroy($id);
       return $del_response;
    }catch(Exception $e){
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }
 }
 
 public function latestDocument(Request $request){
    try {
        $user = Auth::user();
        if (!$user->hasPermission(Permissions::SA_DMS_DOCUMENTS)) {
            return response()->json(['errors' => 'No permission for Menus'], 403);
        }

        $relationId = $request->input('entity_id');
        if ($relationId == '-1') {
            return response()->json(['message' => 'No Data Found'], 200);
        }

        $docType = $request->input('document_type'); 
        $latest  = $request->input('latest') == '1'; 

        $query = DB::table('0_dms_documents as docs')
            ->join('0_dms_document_types as dt', 'docs.doc_type', '=', 'dt.id')
            ->join('0_customer_relationships as cr', 'docs.relation_id', '=', 'cr.id')
            ->join('0_customer_relationship_types as crt', 'cr.type', '=', 'crt.id')
            ->select(
                'docs.id as document_id',
                'docs.reference',
                'docs.issued_on',
                'docs.expires_on',
                'docs.file',
                'docs.doc_type as doc_type_id',
                'docs.created_at',
                'docs.updated_at',
                'cr.name as entity_name',
                'cr.id',
                'crt.name as entity_type_name',
                'crt.id as relation_type',
                'dt.name as document_type_name'
            )
            ->where('docs.relation_id', $relationId)
            ->whereNotNull('docs.file')
            ->where('docs.file', '!=', '[]');

        if (!empty($docType)) {
            $query->where('docs.doc_type', $docType);
        }

        if ($latest) {
             $documents = $query
                            ->orderByRaw("
                                CASE 
                                    WHEN docs.expires_on IS NULL THEN 1 
                                    ELSE 0 
                                END
                            ") 
                            ->orderByDesc(DB::raw("COALESCE(docs.expires_on, docs.updated_at)")) 
                            ->get()
                            ->groupBy('doc_type_id')
                            ->map(function ($group) {
                                return $group->first();
                            })
                            ->values();

        } else {
            $documents = $query
                        ->orderBy('docs.doc_type')
                        ->orderByDesc('docs.created_at')
                        ->get();
        }

        foreach ($documents as $doc) {
            $fileUrls = [];
            if (!empty($doc->file)) {
                $files = json_decode($doc->file, true);
                if (is_array($files)) {
                    foreach ($files as $fileObj) {
                        if (!empty($fileObj['path'])) {
                            $fileUrls[] = route('api.file.view', [
                                'type' => 'document',
                                'file' => $fileObj['path']
                            ]);
                        }
                    }
                }
            }

            $doc->file = $fileUrls;

            $expiryDate = $doc->expires_on ? Carbon::parse($doc->expires_on) : null;
            $today = Carbon::today();
            $doc->document_status = $expiryDate && $expiryDate < $today ? 'Expired' : 'Expiry';
        }

        return response()->json([
            'success' => true,
            'message' => 'Documents fetched successfully.',
            'data' => $documents
        ], 200);

    } catch (\Exception $e) {
        return response()->json(['error' => 'An error occurred while fetching data.'], 500);
    }
 }

}