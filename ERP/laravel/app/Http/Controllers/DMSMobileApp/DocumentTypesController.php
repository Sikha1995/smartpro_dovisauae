<?php

namespace App\Http\Controllers\DMSMobileApp;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Permissions;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use App\Models\Dms\DocumentTypes;
use App\Models\Dms\DocumentTypesRelationTypes;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Validation\ValidationException;

class DocumentTypesController extends Controller
{
    //

    public function addDocumentType(Request $request){

       try {
            $documentTypesController = app()->make(\App\Http\Controllers\Dms\DocumentTypesController::class);
            $response = $documentTypesController->store($request);
            $statusCode = $response->status();
            $responseData = $response->getData();
            if ($statusCode === 201 && isset($responseData->type)) {
                return response()->json([
                    'success' => true,
                    'message' => 'Document Type Saved Successfully',
                    'data' => $responseData->type,
                ], 201);
            }

            return response()->json([
            'success' => false,
            'message' => 'Failed to save document type',
            ], 500);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors occurred.',
                'errors' => $e->errors(), 
            ], 422);

        } catch (HttpException $e) {
            if ($e->getStatusCode() === 403) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have the required permissions to add a document type.',
                ], 403);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while adding the document type. Please try again later.'
            ], 500);
        }
    }

    public function viewDocumentType($id)
    {
         try {

            abort_unless(authUser()->hasPermission(Permissions::SA_DMS_DOCUMENT_TYPES), 403);
            $documentType = DocumentTypes::with('documentTypesRelationTypes')->find($id);
            if (!$documentType) {
                return response()->json([
                    'success' => false,
                    'message' => 'Document Type not found.'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $documentType
            ]);

        } catch (HttpException $e) {
            if ($e->getStatusCode() === 403) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to view this document type.'
                ], 403);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while retrieving the document type.'
            ], 500);
        }
    }

    public function updateDocumentType(Request $request , $id){

        try {

            $documentTypesController = app()->make(\App\Http\Controllers\Dms\DocumentTypesController::class);
            $documentType = DocumentTypes::findOrFail($id);
            $response = $documentTypesController->update($request, $documentType);

            if ($response->status() === 200) {
                return response()->json([
                    'success' => true,
                    'message' => 'Document Type Updated Successfully',
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to update document type',
            ], 500);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors occurred.',
                'errors' => $e->errors(), 
            ], 422);

        } catch (HttpException $e) {
            if ($e->getStatusCode() === 403) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update this document type.'
                ], 403);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while updating the document type. Please try again later.'
            ], 500);
        }

    }

    public function deleteDocumentType($id){

       try {

            $documentTypesController = app()->make(\App\Http\Controllers\Dms\DocumentTypesController::class);
            $documentType = DocumentTypes::findOrFail($id);
            $response = $documentTypesController->destroy($documentType);
            if ($response->status() === 200) {
                return response()->json([
                    'success' => true,
                    'message' => 'Document Type Deleted Successfully',
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete document type',
            ], $response->status());

        } catch (HttpException $e) {
            if ($e->getStatusCode() === 403) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to delete this document type.',
                ], 403);
            }
            if ($e->getStatusCode() === 422) {
                return response()->json([
                    'success' => false,
                    'message' => 'This Document Type is already used by some of the documents.',
                ], 422);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while deleting the document type.',
            ], 500);
        }
    }

}
