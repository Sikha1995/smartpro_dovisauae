<?php
$path_to_root = "..";
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/prefs/sysprefs.inc");
include_once($path_to_root . "/includes/db/connect_db.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/helpers.php");
include_once($path_to_root.'/BarcodeGenerator/BarcodeGenerator.php');
include_once($path_to_root.'/BarcodeGenerator/BarcodeGeneratorPNG.php');

/**
 * 0 => ST_JOURNAL
 * 1 => ST_BANKPAYMENT
 * 2 => ST_BANKDEPOSIT
 */
if (empty($_GET['voucher_id']) || !preg_match('/^[1-9][0-9]*-(0|1|2)*$/', $_GET['voucher_id'])) {
    http_response_code(404);
    die("The requested resource could not be found.");
}

$array = explode("-", $_GET['voucher_id']);
$voucher_id = $array[0];
$type = $array[1];

ob_start();
include('content.php');
$content = ob_get_clean();

try {
    $mpdf = app(\Mpdf\Mpdf::class);
    $mpdf->WriteHTML($content);
    $mpdf->Output("invoice-".$myrow['reference'].".pdf", \Mpdf\Output\Destination::INLINE);
}
catch (ErrorException $e) {
    die("Error occurred while preparing PDF");
}
