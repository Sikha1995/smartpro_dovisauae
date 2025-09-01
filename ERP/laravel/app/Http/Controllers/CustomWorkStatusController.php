<?php

namespace App\Http\Controllers;

use App\Models\Dms\Requests;
use App\Permissions;
use Illuminate\Http\Request;
use App\Models\CustomWorkStatus;
use Auth;
use Illuminate\Support\Facades\DB;

class CustomWorkStatusController extends Controller
{
    public function index()
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_MANAGE_CUSTOM_WORK_STATUS), 403);
        $customWorkStatuses = CustomWorkStatus::all();
        return view('system.customWorkStatus', [
        'customWorkStatuses' => $customWorkStatuses
        ]);
    }

    public function store(Request $request)
    {
         
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_MANAGE_CUSTOM_WORK_STATUS), 403);
        $validatedData = $this->validateCustomWorkStatus($request);

        // Create a new CustomWorkStatus
        $customWorkStatus = CustomWorkStatus::create([
            'name' => $validatedData['name'],
            'custom_remark' => $validatedData['custom_remark'] ?? null,
            'email_notification' => $validatedData['email_notification'] ?? false,
            'sms_notification' => $validatedData['sms_notification'] ?? false,
            'is_initial' => $validatedData['is_initial_status'] ?? false,
            'is_completion' => $validatedData['is_completion_status'] ?? false,
            'active' => $request->active,
            'color'  => $validatedData['color'] ?? null,
            'updated_by' => Auth::user()->id
        ]);

        // Return a success response
        return response()->json([
            'message' => 'Custom Work Status created successfully!',
            'data' => $customWorkStatus
        ], 201);
    }

    public function show($id)
    {
        $status = CustomWorkStatus::findOrFail($id);
        return response()->json($status);
    }

    public function update(Request $request, $id)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_MANAGE_CUSTOM_WORK_STATUS), 403);
        $validatedData = $this->validateCustomWorkStatus($request);

        $customWorkStatus = CustomWorkStatus::findOrFail($id);

        $customWorkStatus->update([
            'name' => $validatedData['name'],
            'custom_remark' => $validatedData['custom_remark'] ?? null,
            'email_notification' => $validatedData['email_notification'] ?? false,
            'sms_notification' => $validatedData['sms_notification'] ?? false,
            'is_initial' => $validatedData['is_initial_status'] ?? false,
            'is_completion' => $validatedData['is_completion_status'] ?? false,
            'active' => $request->active,
            'color'  => $validatedData['color'] ?? null,
            'updated_by' => Auth::user()->id
        ]);

        return response()->json([
            'message' => 'Custom Work Status updated successfully!',
            'data' => $customWorkStatus
        ]);
    }

    public function getCustomStatusOptions(Request $request)
    {
        $statuses = CustomWorkStatus::where('active', 1)->get();
        return response()->json(['statuses' => $statuses]);
    }
    
    private function validateCustomWorkStatus(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'custom_remark' => 'nullable|string|max:255',
            'email_notification' => 'nullable|boolean',
            'sms_notification' => 'nullable|boolean',
            'is_initial_status' => 'nullable|boolean',
            'is_completion_status' => 'nullable|boolean',
            'color' => ['nullable', 'string', 'max:50', 'regex:/^#[0-9a-fA-F]{6}$|^rgba?\([^)]+\)$|^[a-z]+$/'],
        ]);
    }


}
