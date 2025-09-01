<?php

use App\Models\EntityGroup;
use App\Models\EntityGroupCategory;

$path_to_root = "../..";
$page_security = 'HRM_EDIT_EMPLOYEE'; 

require_once $path_to_root . "/includes/session.inc";
require_once $path_to_root . "/hrm/db/shifts_db.php";
require_once $path_to_root . "/hrm/db/employees_db.php";
require_once $path_to_root . "/hrm/db/emp_jobs_db.php";
require_once $path_to_root . "/hrm/db/banks_db.php";
require_once $path_to_root . "/hrm/db/countries_db.php";
require_once $path_to_root . "/hrm/helpers/editEmployeeHelpers.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (data_get($_POST, 'action') ==  'update_date_of_join') {
        EditEmployeeHelper::handleUpdateDateOfJoinRequest();
    } else {
        EditEmployeeHelper::handleUpdateEmployeeRequest();
    }
}

$editingEmployeeId = (!empty($_GET['id']) && preg_match('/^\d{1,15}$/', $_GET['id'])) ? $_GET['id'] : null;
$employee = $editingEmployeeId ? getEmployee($editingEmployeeId) : [];
$week_offs = json_decode($employee['week_offs'] ?? "[]", true);
$supervisor_ids = json_decode($employee['supervisor_id'] ?? "[]", true);

$weekdays = [
    ["abbr" => "Mon", "name" => "Monday"],
    ["abbr" => "Tue", "name" => "Tuesday"],
    ["abbr" => "Wed", "name" => "Wednesday"],
    ["abbr" => "Thu", "name" => "Thursday"],
    ["abbr" => "Fri", "name" => "Friday"],
    ["abbr" => "Sat", "name" => "Saturday"],
    ["abbr" => "Sun", "name" => "Sunday"]
];

$bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$maritalStatuses = [
    "S" => "Single",
    "M" => "Married",
    "W" => "Widowed",
    "D" => "Divorced"
];
$paymentModes = [
    "C" => "Cash",
    "B" => "WPS Transfer"
];

$homeCountry = $GLOBALS['SysPrefs']->prefs['home_country'];
$flowGroups = EntityGroup::whereCategory(EntityGroupCategory::WORK_FLOW_RELATED)->get();

echo view('hr.employees.edit', [
    'editingEmployeeId' => $editingEmployeeId,
    'employee' => $employee,
    'weekdays' => $weekdays,
    'bloodGroups' => $bloodGroups,
    'maritalStatuses' => $maritalStatuses,
    'paymentModes' => $paymentModes,
    'homeCountry' => $homeCountry,
    'flowGroups' => $flowGroups,
    'week_offs' => $week_offs,
    'supervisor_ids' => $supervisor_ids,
    'employees' => app(\App\Http\Controllers\Hr\EmployeeController::class)->builder()->get()
])->render();