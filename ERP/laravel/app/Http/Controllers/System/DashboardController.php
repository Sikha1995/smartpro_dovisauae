<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use DateTime;
use Illuminate\Http\Request;
use App\Models\Dms\Documents;
use App\Models\Dms\CustomerRelationshipType;

class DashboardController extends Controller {

    /**
     * Show the dashboard
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $dateFormat = getNativeDateFormat();
        $inputs = $request->validate([
            'date' => "nullable|date_format:{$dateFormat}",
            'priority_date' => "nullable|date_format:{$dateFormat}"
        ]);
        $date = $inputs['date'] ?? date($dateFormat);
        $priority_date = $inputs['priority_date'] ?? date($dateFormat);
        $monthName = (new DateTime($date))->format('F');
        $docs_expired_builder = Documents::getExpiredDocuments();
        $docs_expired_count   = $docs_expired_builder->count();
        $listAllrelations     = CustomerRelationshipType::getAllRelationshipTypes();
        return view('system.dashboard.user', compact('user', 'date','priority_date', 'monthName','docs_expired_count','listAllrelations'));
    }
}