<?php

namespace App\Http\Controllers\DMSMobileApp;

use App\Http\Controllers\Controller;
use App\Models\Dms\CustomerRelationships;
use App\Models\Dms\Documents;
use App\Models\Entity;
use App\Models\Sales\Customer;
use App\Permissions;
use Barryvdh\DomPDF\Facade as PDF;
use Carbon\Carbon;
use DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;


class ExportController extends Controller
{
    //Export functionality
    public function exportRelationshipsCsv(Request $request)
    {
        try {
            $inputs = $request->all();
            $user = Auth::user();
    
            if (!$user->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIPS))
                return response()->json(['errors' => 'No permission for Menus'], 403);
    
            if ($user->type == Entity::SALESMAN) {
                $get_related_customers = Customer::whereIn('salesman_id', [$user->entity_id])->pluck('debtor_ref');
                if ($get_related_customers->isEmpty()) {
                    return response()->json(['data' => []], 200);
                }
                $relation_ids = CustomerRelationships::whereIn('reference', $get_related_customers)
                                ->pluck('id')
                                ->toArray();
            } else {
                $relation_ids = $inputs['relation_id'] ?? $user->entity_id;
            }
    
            $builder = CustomerRelationships::getRelationshipHierarchy($relation_ids, $inputs);
            $records = $builder->get();
    
            // Prepare the data
            $data = []; 
    
            $relationTypesMap = $this->getRelationTypesMap(); // fetch once

            foreach ($records as $record) {
                $parents = $this->getParentHierarchy($record->id);

                $row = [];

                foreach ($parents as $parent) {
                    // Dynamically map type
                    $relationName = $relationTypesMap[$parent->type] ?? 'Relation';

                    $row[ucfirst($relationName) . ' Name'] = $parent->name;
                }

                // Add the current record (Dependent, Employee, Customer, etc.)
                $currentRelationName = $relationTypesMap[$record->type] ?? 'Relation';
                $row[ucfirst($currentRelationName) . ' Name'] = $record->name;

                $row['Status'] = $record->inactive ? 'INACTIVE' : 'ACTIVE';

                $data[] = $row;
            }
    
            // Determine export type
        $exportType = $inputs['export_type'] ?? 'csv'; // Default to CSV if not specified

        if ($exportType === 'pdf') {
            // Generate PDF using dompdf (adjust the view and data as needed)
            $pdf = PDF::loadView('exports.customer_relationships_pdf', compact('data'));
            return $pdf->download('customer_relationships.pdf');
        } else {
            // Generate CSV
            $response = new StreamedResponse(function () use ($data) {
                $handle = fopen('php://output', 'w');

                // Dynamically build headers
                $headers = [];
                foreach ($data as $row) {
                    $headers = array_merge($headers, array_keys($row));
                }
                $headers = array_unique($headers);

                fputcsv($handle, $headers);

                foreach ($data as $row) {
                    $csvRow = [];
                    foreach ($headers as $header) {
                        $csvRow[] = $row[$header] ?? '';
                    }
                    fputcsv($handle, $csvRow);
                }

                fclose($handle);
            });

            $response->headers->set('Content-Type', 'text/csv');
            $response->headers->set('Content-Disposition', 'attachment; filename="customer_relationships.csv"');

            return $response;
        }
    
        } catch (\Exception $e) {
            return response()->json(['error' => 'An error occurred while exporting data.'], 500);
        }
    }

    private function getRelationTypesMap()
    {
        return DB::table('0_customer_relationship_types')
                ->pluck('name', 'id')
                ->toArray();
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

    public function exportDocumentsCsv(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user->hasPermission(Permissions::SA_DMS_DOCUMENTS))
                return response()->json(['errors' => 'No permission for Menus'], 403);

            $params = $request->all();
            $params['entity_id'] = $params['entity_id'] ?? $user->entity_id;
            $params['for_export'] = true;
 
            $documents = Documents::getDocumentsWithRelationship($params);

            // Prepare data
            $data = [];

            foreach ($documents as $doc) {
                $expiryDate = $doc->expires_on ? Carbon::parse($doc->expires_on) : null;
                $today = Carbon::today();
                $notifyBefore = $doc->notify_before;
                $notifyBeforeUnit = $doc->notify_before_unit;

                // Calculate status
                $expiryCheckDate = null;
                if ($notifyBeforeUnit == 'day') {
                    $expiryCheckDate = $today->copy()->addDays($notifyBefore);
                } elseif ($notifyBeforeUnit == 'week') {
                    $expiryCheckDate = $today->copy()->addWeeks($notifyBefore);
                } elseif ($notifyBeforeUnit == 'month') {
                    $expiryCheckDate = $today->copy()->addMonths($notifyBefore);
                }

                if (!empty($expiryDate) && $expiryDate < $today) {
                    $status = 'Expired';
                } elseif (!empty($expiryDate) && $expiryCheckDate && $expiryDate->between($today, $expiryCheckDate)) {
                    $status = 'Expiry';
                } else {
                    $status = 'Active';
                }

                // Build row
                $row = [
                    'Doc Reference' => $doc->reference,
                    'Category' => strtoupper($doc->entity_type_name),
                    'Name' => $doc->entity_name,
                    'Doc Type' => $doc->document_type_name,
                    'Issue Date' => $doc->issued_on,
                    'Expiry Date' => $doc->expires_on,
                    'Status' => strtoupper($status),
                ];

                $data[] = $row;
            }

            // Determine export type
        $exportType = $params['export_type'] ?? 'csv'; // Default to CSV if not specified

        if ($exportType === 'pdf') {
            // Generate PDF using injected PDF instance
            $pdf = PDF::loadView('exports.document_list_pdf', compact('data'));
            return $pdf->download('document_list.pdf');
        } else {
            // Generate CSV (as in your original code)
            $response = new StreamedResponse(function () use ($data) {
                $handle = fopen('php://output', 'w');

                // Dynamically build headers
                $headers = [];
                foreach ($data as $row) {
                    $headers = array_merge($headers, array_keys($row));
                }
                $headers = array_unique($headers);

                fputcsv($handle, $headers);

                foreach ($data as $row) {
                    $csvRow = [];
                    foreach ($headers as $header) {
                        $csvRow[] = $row[$header] ?? '';
                    }
                    fputcsv($handle, $csvRow);
                }

                fclose($handle);
            });

            $response->headers->set('Content-Type', 'text/csv');
            $response->headers->set('Content-Disposition', 'attachment; filename="document_list.csv"');

            return $response;
        }

        } catch (\Exception $e) {
            return response()->json(['error' => 'An error occurred while exporting data.'], 500);
        }
    }
}
