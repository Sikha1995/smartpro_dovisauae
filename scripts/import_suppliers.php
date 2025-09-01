<?php

use App\Models\Purchase\Supplier;
use Symfony\Component\Console\Application as ConsoleApplication;

$path_to_root = "../ERP";

require_once __DIR__ . "/../ERP/includes/console_session.inc";
require_once __DIR__ . "/../ERP/includes/ui/ui_globals.inc";

try {
    $inputs = _validateArguments();
    
    $data = _importSuppliers(_parseCsv($inputs['filePath']));
    _storeImportedSuppliers($data);
    return;
}

catch (Throwable $e) {
    (new ConsoleApplication)->renderThrowable($e, new Symfony\Component\Console\Output\ConsoleOutput());
}

/*
 |--------------------------------------------------------------------------------------
 |--------------------------------------------------------------------------------------
 */

/**
 * Return error to the console
 *
 * @param string $msg
 * @return void
 */
function _err($msg) {
    echo "Err: " . $msg;
    exit(1);
}

/**
 * Check if the file is a csv and is readable text
 *
 * @param string $filePath
 * @return boolean
 */
function _isFileImportable(string $filePath): bool
{
    // Check for .csv extension
    $fileInfo = pathinfo($filePath);
    if (strtolower($fileInfo['extension']) !== 'csv') {
        return false;
    }

    // Open the file in read-only binary mode
    $handle = fopen($filePath, 'rb');
    if (!$handle) {
        return false; // Error opening the file
    }

    // Read the header portion of the file
    $header = fgetcsv($handle, 1000);
    fclose($handle);

    if (!$header || !is_array($header)) {
        return false;
    }

    $expected = [
        'Ref',
        'Name'
    ];
    $header = array_flip(_clean_header($header));

    foreach ($expected as $k) {
        if (!isset($header[$k])) {
            echo "Could not find the header: {$k} in the csv\n";
            return false;
        }
    }

    return true;
}

/**
 * Parses the csv file and return the array
 *
 * @param string $filePath
 * @return array
 */
function _parseCsv(string $filePath): array
{
    // detect the line endings automatically
    ini_set('auto_detect_line_endings', TRUE);
    
    $data = [];
    $header = [];
    // read the csv
    if (($handle = fopen($filePath, "r")) !== false) {
        while (($row = fgetcsv($handle, 1000)) !== false) {
            if (!$header) {
                $header = _clean_header($row);
                continue;
            }

            $_row = [];
            foreach ($header as $i => $k) {
                $_row[$k] = $row[$i];
            }

            $data[] = $_row;
        }

        fclose($handle);
    }

    return $data;
}

/**
 * Import the suppliers
 *
 * @param array $data
 * @return void
 */
function _importSuppliers($data)
{
    $defaults = [
        'supp_name' => '',
        'supp_ref' => '',
        'address' => '',
        'supp_address' => '',
        'gst_no' => '',
        'website' => '',
        'supp_account_no' => '',
        'bank_account' => '',
        'credit_limit' => 0,
        'dimension_id' => 0,
        'dimension2_id' => 0,
        'curr_code' => pref('company.curr_default'),
        'payment_terms' => DB::table('0_payment_terms')->orderBy('terms', 'asc')->first()->terms_indicator,
        'payable_account' => pref('gl.creditors_act'),
        'purchase_account' => '',
        'payment_discount_account' => pref('gl.pyt_discount_act'),
        'notes' => '',
        'tax_group_id' => DB::table('0_tax_groups')->first()->id,
        'tax_included' => 0
    ];

    $result = DB::transaction(function () use ($data, $defaults) {
        array_walk($data, function (&$row) use ($defaults) {
            $suppData = array_merge($defaults, [
                'supp_name' => $row['Name'],
                'supp_ref' => $row['Ref'],
            ]);

            $supplier = new Supplier($suppData);

            $supplier->save();

            $person_id = DB::table('0_crm_persons')->insertGetId([
                'ref' => $supplier->supp_ref,
                'name' => $row['Contact Person'] ?? $supplier->supp_name,
                'name2' => '',
                'address' => $supplier->address,
                'phone' => $row['Mobile'] ?? '',
                'phone2' => '',
                'fax' => '',
                'email' => '',
                'lang' => '',
                'notes' => ''
            ]);

            DB::table('0_crm_contacts')->insert([
                'type' => 'supplier',
                'action' => 'general',
                'entity_id' => $supplier->supplier_id,
                'person_id' => $person_id
            ]);

            $row['supplier_id'] = $supplier->supplier_id;
        });

        return $data;
    });
   

    return $result;
}

/**
 * Store the imported suppliers
 *
 * @param array $data
 * @return void
 */
function _storeImportedSuppliers($data)
{
    $filePath = storage_path("logs/imported_suppliers.csv");
    $handle = fopen($filePath, 'wb');

    if (!$handle) {
        return _err("Error opening the file for writing");
    }

    fputcsv($handle, array_keys($data[0]));

    foreach ($data as $row) {
        fputcsv($handle, $row);
    }

    fclose($handle);
}

/**
 * Validate the command line arguments
 *
 * @return array
 */
function _validateArguments()
{
    global $argv;

    // Check if there's at least one argument passed (excluding the script name)
    if (!isset($argv[1])) {
        return _err("No arguments were passed.\n Argument 1: file path is required");
    }

    $filePath = $argv[1];

    if (!file_exists($filePath)) {
        return _err("The file path '{$filePath}' does not exists");
    }

    if (!is_readable($filePath)) {
        return _err("Access denied while trying to read the file path: '{$filePath}'");
    }

    if (!_isFileImportable($filePath)) {
        return _err("The file '{$filePath}' must be a valid csv file");
    }

    return [
        'filePath' => $filePath
    ];
}

function _clean_header($header) {
    return array_map(
        function ($str) {
            $bom = pack('H*','EFBBBF');
            $str = preg_replace("/^$bom/", '', $str);
            return $str;
        },
        $header
    );
}