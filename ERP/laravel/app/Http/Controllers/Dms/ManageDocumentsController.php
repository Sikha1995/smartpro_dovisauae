<?php

namespace App\Http\Controllers\Dms;
use App\Http\Controllers\Controller;
use App\Models\Dms\AutoPopulateDocumentData;
use App\Models\Dms\CustomerRelationships;
use App\Models\Dms\CustomerRelationshipType;
use App\Models\Dms\DocumentTypes;
use App\Models\Dms\Documents;
use App\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use DateTime;
use Carbon\Carbon;
use GuzzleHttp\Client;

class ManageDocumentsController extends Controller
{

   /**
    * Display a listing of the resource.
    *
    * @return \Illuminate\Http\Response
    */

   public function index(Request $request) {

      abort_unless($request->user()->hasAnyPermission(
            Permissions::SA_DMS_DOCUMENTS

      ), 403);

      $builder   = $this->documentsBuilder($request);
      $doc_details = $builder->paginate(10);
      $entities    =  CustomerRelationships::where('inactive',0)->get();
      $docTypes = DocumentTypes::get();
      $relationTypes = CustomerRelationshipType::where('inactive',0)->get();

      return view('dms.manageDocuments', compact('doc_details','entities','docTypes','relationTypes'));

   }

      /**
    * Builder for display documents.
    *
    * @return \Illuminate\Http\Response
    */
   public function documentsBuilder(Request $request){
        $builder   = Documents::query()
        ->from('0_dms_documents as docs')
        ->leftJoin('0_dms_document_types as doc_types','doc_types.id','docs.doc_type')
        ->leftJoin('0_document_types_relation_types as dt_rt','dt_rt.document_type','doc_types.id')
        ->leftJoin('0_customer_relationship_types as rt','rt.id','dt_rt.relation_type')
        ->leftJoin('0_customer_relationships as cr','cr.id','docs.relation_id');

        $builder->select('docs.id','docs.issued_on','docs.expires_on','docs.reference',
            'doc_types.name as document_type_name',
            'cr.name as entity_name','docs.file',
            'doc_types.id as doc_type_id',
            'rt.name as entity_type_name',
            'rt.id as entity_type_id',
            'cr.id as entity_id',
            'docs.created_at',
            'docs.updated_at'
            );
        $builder->groupBy('docs.id');
        if($request->input('entity_id')){
        $builder = $builder->where('docs.relation_id', $request->entity_id);
        }
        if($request->input('relation_type')){
        $builder = $builder->where('dt_rt.relation_type', $request->relation_type);
        }

        if ($request->input('document_type')) {
        $builder = $builder->where('docs.doc_type', $request->document_type);
        }

        if ($request->input('reference')) {
        $builder = $builder->where('docs.reference', 'like', '%'.$request->reference.'%');
        }

        if ($request->input('issued_on')) {
        $issuedOn = \Carbon\Carbon::createFromFormat(dateformat(), $request->issued_on)->toDateString();
        $builder = $builder->where('docs.issued_on', $issuedOn );
        }

        if ($request->input('expires_on')) {
        $expiresOn = \Carbon\Carbon::createFromFormat(dateformat(), $request->expires_on)->toDateString();
        $builder = $builder->whereDate('docs.expires_on', $expiresOn);
        }

        if($request->input('expired_status')){
            $builder =  $builder->where('docs.expires_on', '<', DB::raw('NOW()'));

        }
        if($request->input('expiry_status')){
            $builder->where('docs.expires_on', '>', DB::raw('NOW()'))
            ->where('docs.expires_on', '<=', DB::raw('DATE_ADD(NOW(), INTERVAL 30 DAY)'));
        }
        return $builder;

   }


   /**
    * Display upload view.
    *
    * @return \Illuminate\Http\Response
    */
   public function documentUpload(){
      $relationTypes = CustomerRelationshipType::relationshipTypes();
      return view('dms.documentUpload',compact('relationTypes'));
   }



   /**
    * Returns the query builder for document types
    *
    * @param string $relationType
    * @return \Illuminate\Database\Eloquent\Builder
    */
   public function loadDocTypes($relationType){
   $docTypes = DocumentTypes::where('relationship_type',$relationType)->get();
   return response()->json([
      'data' => $docTypes
   ], 201);

   }

   /**
    * Stores the uploaded document
    *
    * @param Request $request
    * @return Response
    */
   public function store(Request $request) {

    abort_unless(
        authUser()->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_DOCUMENTS),
        403
    );
    $docType = $request->input('doc_type');
    $docTypeModel = DocumentTypes::find($docType);
    $rules = [
         'docRelationType' => 'bail|required|integer|exists:0_customer_relationship_types,id',
         'doc_type' => 'bail|required|integer|exists:0_dms_document_types,id',
         'relation_id' => 'bail|required|integer|exists:0_customer_relationships,id',
         'issued_on' => 'nullable|date_format:j-M-Y',
         'expires_on' => 'nullable|date_format:j-M-Y',
         'reference' => 'nullable|string',
         'file.*' => 'nullable|file|mimetypes:application/pdf,image/jpeg,image/jpg,image/png,image/gif,application/zip,application/x-zip-compressed,multipart/x-zip|max:5120'
    ];
    if ($docTypeModel->is_required) {
        $rules['file'] = 'required';
    }
    $inputs = $request->validate($rules);
        $relationId = $request->input('relation_id');
        $status = $this->getDocumentStatus($docType, $relationId);
        if ($status === 'Active') {
            $docTypeModel = DocumentTypes::find($docType);
            return response()->json([
                'success' => false,
                'message' => 'Document "' . $docTypeModel->name . '" is still active and not within upload period.'
            ], 422);
        }
       
       $storedPaths = [];
       $uploadedFiles = $request->file('file');
        if (!empty($uploadedFiles) && is_array($uploadedFiles)) {
            foreach ($uploadedFiles as $uploadedFile) {
                $storedPaths[] = [
                    'path' => $uploadedFile->store("docs/dms/{$inputs['doc_type']}")
                ];
            }
        }

       $inputs['file'] = json_encode($storedPaths);

       unset($inputs['docRelationType']);
        if ($inputs['issued_on']) {
            $inputs['issued_on'] = new DateTime($inputs['issued_on']);
        }
        if ($inputs['expires_on']) {
            $inputs['expires_on'] = new DateTime($inputs['expires_on']);
        }
    $inputs['created_by'] = auth()->user()->id;
   $document = Documents::create($inputs);
   //Event::dispatch(new DocumentUploaded($document));
   return response()->json([
      'msg' => 'OK',
       'document_id' => $document->id
   ], 201);
   }

    /**
    * Delete the uploaded document
    *
    * @param Request $request id
    * @return Response
    */
   public function destroy($id){
      abort_unless(
          authUser()->hasPermission(Permissions::SA_DMS_DOCUMENTS),
          403
      );

      abort_unless($document = Documents::find($id), 404, "Could not find the record");
      if(!$document = Documents::find($id))
      return response()->json([
        'success' => false,
        'message' => 'Could not find the document.',
    ], 422);

      if (Storage::exists($document->file)) {
          Storage::delete($document->file);
      }
      $document->delete();
      return response()->json([
        'success' => true,
        'message' => 'Document Deleted Successfully.',
    ], 200);
  }


  /**
    * Edit view of the uploaded document
    *
    * @param Request $request
    * @return Response
    */
  public function documentUpdateView($id) {

   abort_unless(
       authUser()->hasPermission(Permissions::SA_DMS_DOCUMENTS),
       403
   );
   $document  = $this->documentDataWithRelationship($id);
   $document->issued_on = Carbon::createFromFormat('Y-m-d', $document->issued_on)->format('d-M-Y');
   $document->expires_on = $document->expires_on ? Carbon::createFromFormat('Y-m-d', $document->expires_on)->format('d-M-Y'): '';
   $entities  =  CustomerRelationships::where('inactive',0)->get();
   $docTypes  = DocumentTypes::get();
   $relationTypes = CustomerRelationshipType::relationshipTypes();

   if($document){
       return view('dms.documentUpload',compact('document','entities','docTypes','relationTypes'));
   }
  }

   public function documentDataWithRelationship($id){
         $query = "WITH RECURSIVE Hierarchy AS (
                -- Anchor member: get the top-level relationships
                SELECT
                    r.id AS id,
                    r.name AS name,
                    r.relation_id AS relation_id,
                    dt.relationship_type AS type_id,
                    t.name AS type,
                     t.name AS type_name,
                    CAST(r.id AS CHAR(255)) AS PATH,
                    d.doc_type,
                    d.id AS doc_id,
                    dt.name AS doc_name,
                    d.expires_on,
                    d.issued_on,
                    d.reference,
                    dt.id as doc_type_id

                FROM
                    `0_customer_relationships` r
                LEFT JOIN
                    `0_customer_relationship_types` t

                ON
                    r.type = t.id

					 LEFT JOIN `0_dms_documents` d
					 ON d.relation_id = r.id

					 LEFT JOIN 0_dms_document_types dt
					 ON dt.id = d.doc_type
                WHERE
                    r.relation_id = 0

                UNION ALL

                -- Recursive member: traverse the hierarchy
                SELECT
                    c.id AS id,
                    c.name AS name,
                    c.relation_id AS relation_id,
                    dt.relationship_type AS type_id,
                    t.name as type,
                    t.name AS type_name,         -- Join with customer_relationship_types to get the type name
                    CONCAT(h.path, '-', c.id) AS PATH,
                    d.doc_type,
                    d.id AS doc_id,
                    dt.name AS doc_name,
                    d.expires_on,
                    d.issued_on,
                    d.reference,
                    dt.id as doc_type_id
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
               LEFT JOIN `0_dms_documents` d
					ON d.relation_id=c.id
					LEFT JOIN 0_dms_document_types dt
					 ON dt.id = d.doc_type

            )
            -- Final select to get the hierarchical data
            SELECT
                id,
                name,
                relation_id,
                type_id,
                type,
                type_name,
                PATH,
                doc_type,
                doc_id,
                doc_name,
                expires_on,
                issued_on,
                reference,
                doc_type_id
            FROM
                Hierarchy
            WHERE doc_id = $id
            ORDER BY
                path
               ";
   $result = DB::select(DB::raw($query));
   return $result[0];

   }

   public function update(Request $request,$id){

      abort_unless(
          authUser()->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_DOCUMENTS),
          403
      );

      $request->validate([
          'docRelationType' => 'bail|required|integer|exists:0_customer_relationship_types,id',
          'doc_type' => 'bail|required|integer|exists:0_dms_document_types,id',
          'relation_id' => 'bail|required|integer|exists:0_customer_relationships,id',
          'reference' => 'nullable|string',
      ]);

    $docTypeModel = DocumentTypes::find($request->input('doc_type'));
    if (!$docTypeModel) {
        return response()->json(['error' => 'Invalid document type.'], 422);
    }
      
    $document = Documents::find($id);
      if(!$document){
           return response()->json(['error' => 'Invalid document.'], 422);
        }
    
    $filesProvided = $request->hasFile('files');
    if ($docTypeModel->is_required) {
        if($filesProvided || empty($document->file) || $document->file === '[]'){
            $fileRules = [
            'files' => $docTypeModel->is_required ? 'required|array' : 'nullable|array',
            'files.*.file' => 'required|file|mimetypes:application/pdf,image/jpeg,image/jpg,image/png,image/gif,application/zip,application/x-zip-compressed,multipart/x-zip|max:5120',
        ];
        $request->validate($fileRules, [
            'files.*.file.required' => 'Each file must be provided.',
            'files.*.file.file' => 'Each item must be a valid file.',
            'files.*.file.mimetypes' => 'Only PDF and image files (jpeg, png, gif, zip) are allowed.',
        ]);
        }
    }

      $document->update([
          'relation_id'   => $request->relation_id,
          'doc_type' => $request->doc_type,
          'issued_on'     => $request->issued_on ? Carbon::createFromFormat('d-M-Y', $request->issued_on)->format('Y-m-d') : null,
          'expires_on' => $request->expires_on ? Carbon::createFromFormat('d-M-Y', $request->expires_on)->format('Y-m-d'): null,
          'reference'     => $request->reference,
          'updated_by'  => auth()->user()->id
      ]);

       if (isset($request['files']) && $request['files']) {
           $storedPaths = [];
           foreach ($request->file('files') as $fileEntry) {
               if (isset($fileEntry['file']) && $fileEntry['file'] instanceof \Illuminate\Http\UploadedFile) {
                   $storedPaths[] = [
                       'path' => $fileEntry['file']->store("docs/dms/{$request['doc_type']}")
                   ];
               }
           }
           $document->update([
               'file' => json_encode($storedPaths)
           ]);
       }
        $response = [
            'success' => true,
            'message' => 'Document updated successfully'
        ];
        return [
            'response' => $response,
            'status' => 200
        ];

      //return redirect()->route('documents.index')->with('success', 'Document updated successfully');
  }

      /**
     * Determines if the file exists or not
     *
     * @param Request $request
     * @return Response
     */
    public function exists(Request $request) {
      abort_unless(
          $request->user()->hasPermission(Permissions::SA_DMS_DOCUMENTS),
          403
      );

      $inputs = $request->validate([
          'relation_id' => 'bail|required|integer|exists:0_customer_relationships,id',
          'doc_type' => 'bail|required|integer|exists:0_dms_document_types,id'
      ]);

      $document = Documents::ofEntity($inputs['relation_id'])->ofType($inputs['doc_type'])->first();

      abort_if(!$document, 404);

      return response('', 204);
  }


       /**
     * populate filter Data
     *
     * @param Request $request
     * @return Response
     */

     public function populateFilterData($type)
     {
      $filterTypeOptions = DB::table('0_customer_relationships as rel')->select('rel.name','rel.id')->join('0_customer_relationship_types as type','type.id','rel.type')
                           ->where('rel.type',$type)
                           ->where('type.inactive',0)
                           ->get();
      $filterDocOptions  = DB::table('0_dms_document_types as doc_type')->select('doc_type.name','doc_type.id')->join('0_customer_relationship_types as type','type.id','doc_type.relationship_type')
                           ->where('doc_type.relationship_type',$type)->where('type.inactive',0)->get();


      return response()->json([
         'Typesdata' => $filterTypeOptions,
         'Docsdata'  => $filterDocOptions

      ], 201);

     }

     public function getDocumentStatus($docType, $relationId)
    {
        $existingDoc = Documents::where('relation_id', $relationId)
            ->where('doc_type', $docType)
            ->orderBy('expires_on', 'desc')
            ->first();

        if (!$existingDoc || !$existingDoc->expires_on) {
            return null;
        }

        $expiryDate = Carbon::parse($existingDoc->expires_on);
        $today = Carbon::today();

        $docTypeModel = DocumentTypes::find($docType);
        $notifyBefore = $docTypeModel->notify_before ?? 0;
        $notifyBeforeUnit = $docTypeModel->notify_before_unit ?? 'day';

        switch ($notifyBeforeUnit) {
            case 'day':
                $notifyDate = $today->copy()->addDays($notifyBefore);
                break;
            case 'week':
                $notifyDate = $today->copy()->addWeeks($notifyBefore);
                break;
            case 'month':
                $notifyDate = $today->copy()->addMonths($notifyBefore);
                break;
            default:
                $notifyDate = $today;
        }

        if ($expiryDate->lt($today)) {
            return 'Expired';
        } elseif ($expiryDate->between($today, $notifyDate)) {
            return 'Expiry';
        } else {
            return 'Active';
        }
    }
    
    public function listAutoPopulateDocuments(){
        abort_unless(
          authUser()->hasPermission(Permissions::SA_MANAGE_DOC_RELATION_DATA_MAPPING),
          403
      );
        $mappings = AutoPopulateDocumentData::with(['relationType', 'documentType'])->get();
        $relationTypes = CustomerRelationshipType::active()->get();
        $documentTypes = DocumentTypes::all();
        return view('dms.autoPopulateData',compact('relationTypes','documentTypes','mappings'));
    }
    
    public function getAutoPopulateDocumentData(Request $request){
        $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png',
            'relationshipType' => 'required',
            'documentType' => 'required',
        ]);

        $file = $request->file('file');

        $client = new Client();

        try {
            $response = $client->request('POST', 'https://tools.acodax.ai/api/kyc-extractor', [
                'headers' => [
                    'X-Acodax-Api-Key' => '4920948230lkafljafkljalkfjsldkfjlsdkfjlsdkfjppow',
                ],
                'multipart' => [
                    [
                        'name'     => 'file',
                        'contents' => fopen($file->getRealPath(), 'r'),
                        'filename' => $file->getClientOriginalName(),
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to connect to document extraction service.',
                'error' => $e->getMessage()
            ], 500);
        }

        $data = json_decode($response->getBody(), true);
        $relation = CustomerRelationshipType::findOrFail($request->relationshipType);
        $fieldAttributes = json_decode($relation->field_attributes, true);
        return response()->json([
            'success' => true,
            'message' => 'Document processed successfully.',
            'keys' => array_keys($data ?? []),
            'fields' => $fieldAttributes,
        ]);
    }

    public function storeAutoPopulateDocumentData(Request $request){
        $request->validate([
            'relation_type_id' => 'required|int',
            'document_type_id' => 'required|int',
            'mappings' => 'required|array' // this is your JSON from frontend
            ]);
            
        $fieldMapping = AutoPopulateDocumentData::updateOrCreate(
            [
                'relation_type_id' => $request->relation_type_id,
                'document_type_id' => $request->document_type_id,
            ],
            [
                'mappings' => json_encode($request->mappings)
            ]
            );

        return response()->json(['success' => true, 'message' => 'Mapping saved']);
    }
    
    public function deleteMapping($id)
    {
        $mapping = AutoPopulateDocumentData::findOrFail($id);
        $mapping->delete();

        return redirect()->back()->with('success', 'Mapping deleted successfully.');
    }
    
    public function extractAndFill(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png',
            'relation_type_id' => 'required|integer',
            'document_type_id' => 'required|integer',
        ]);
         $file = $request->file('file');
         $client = new Client();
        try {
             $apiKey = env('KYC_EXTRACTOR_API_KEY');
             $apiUrl = env('KYC_EXTRACTOR_API_URL');
             $response = $client->request('POST', $apiUrl, [
                'headers' => [
                    'X-Acodax-Api-Key' => $apiKey,
                ],
                'multipart' => [
                    [
                        'name'     => 'file',
                        'contents' => fopen($file->getRealPath(), 'r'),
                        'filename' => $file->getClientOriginalName(),
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error connecting to extractor API'], 500);
        }

        if ($response->getStatusCode() !== 200) {
            return response()->json(['message' => 'AI extraction failed'], 500);
        }

        $extractedData = json_decode($response->getBody(), true);

        // Fetch saved mappings
        $mapping = AutoPopulateDocumentData::where([
            'relation_type_id' => $request->relation_type_id,
            'document_type_id' => $request->document_type_id,
        ])->first();

        if (!$mapping) {
            return response()->json(['message' => 'No mapping found for this relation & document.'], 422);
        }

        $mappedFields = json_decode($mapping->mappings, true);
        // Map AI response to relation fields
        $relationData = [];
        foreach ($mappedFields as $relationField => $docKey) {
            $relationData[$relationField] = isset($extractedData[$docKey]) ? $extractedData[$docKey] : null;
        }

        return response()->json([
            'relation_data' => $relationData
        ]);
        
    }
    
    public function scanDocTypeList(Request $request){
        $relationTypeId = $request->relation_type_id;
        if (empty($relationTypeId)) {
            return response()->json([
                'status' => 'Error',
                'message' => 'Relation Type ID is required.'
            ], 400); // 400 Bad Request
        }
        $relationTypeExists = CustomerRelationshipType::where('id', $relationTypeId)->exists();
        if (!$relationTypeExists) {
            return response()->json([
                'status' => 'Error',
                'message' => 'Invalid Relation Type ID provided.'
            ], 422);
        }
        $documentTypes = DB::table('0_dms_autopopulate_documentdata')
            ->join('0_dms_document_types', '0_dms_document_types.id', '=', '0_dms_autopopulate_documentdata.document_type_id')
            ->select('0_dms_document_types.id', '0_dms_document_types.name')
            ->where('0_dms_autopopulate_documentdata.relation_type_id', $relationTypeId)
            ->distinct()
            ->get();
        return response()->json(['status' => 'Success','data' => $documentTypes]);
    }
    

}


