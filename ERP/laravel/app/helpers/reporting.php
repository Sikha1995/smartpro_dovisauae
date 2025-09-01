<?php

use App\Models\Sales\CustomerTransaction;
use App\Models\Sales\SalesOrder;

/**
 * Constructs the URL parameters for printing a document.
 * 
 * @param int $doc_no
 * @param int $type_no
 * @param int $email
 * @param int $extra
 * @param bool $voided
 * @param bool $is_not_watermarked
 * @param int $sms
 * @return array|null
 */
function print_document_url_params(
    $doc_no,
    $type_no,
    $email=0,
    $extra=0,
    $voided=false,
    $is_not_watermarked=false,
    $sms=0
)
{
    $def_orientation = (user_def_print_orientation() == 1 ? 1 : 0);

	switch ($type_no)
	{
		case SalesOrder::QUOTE:
			$rep = 111;
			// from, to, currency, email, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email, 
				'PARAM_4' => '',
				'PARAM_5' => $def_orientation);
			break;
		case SalesOrder::ORDER:
			$rep = 109;
			// from, to, currency, email, quote, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email, 
				'PARAM_4' => 0, 
				'PARAM_5' => '',
				'PARAM_6' => $def_orientation);
			break;
		case CustomerTransaction::DELIVERY :
			$rep = 110;
			// from, to, email, packing slip, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => $email,
				'PARAM_3' => $extra,
				'PARAM_4' => '',
				'PARAM_5' => $def_orientation);
			break;
		case CustomerTransaction::INVOICE : // Sales Invoice
		case CustomerTransaction::CREDIT : // Customer Credit Note
			$rep = $type_no == CustomerTransaction::CREDIT ? 113 : 107;
			// from, to, currency, email, paylink, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email, 
				'PARAM_4' => '',
				'PARAM_5' => '', 
				'PARAM_6' => $rep == 107 ? '' : $def_orientation,
                'PARAM_8' => (int)((bool)$is_not_watermarked),
				'PARAM_9' => (int)((bool)$sms)
            );
			if ($rep == 107)
				$ar['PARAM_7'] = $def_orientation;
			break;
		case ST_PURCHORDER :
			$rep = 209;
			// from, to, currency, email, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email, 
				'PARAM_4' => '',
				'PARAM_5' => $def_orientation);
			break;
		case CustomerTransaction::PAYMENT:
			$rep = 112;
			// from, to, currency, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email,
				'PARAM_4' => '',
				'PARAM_5' => $def_orientation,
				'PARAM_6' => $voided,
				'PARAM_9' => (int)((bool)$sms)
			);
			break;
        case CustomerTransaction::REFUND:
            $rep = 116;
            // from, to, currency, comments, orientation
            $ar = array(
                'PARAM_0' => $doc_no, 
                'PARAM_1' => $doc_no, 
                'PARAM_2' => '', 
                'PARAM_3' => $email,
                'PARAM_4' => '',
                'PARAM_5' => $def_orientation,
                'PARAM_6' => $voided
            );
            break;
		case ST_SUPPAYMENT :
			$rep = 210;
			// from, to, currency, email, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email, 
				'PARAM_4' => '',
				'PARAM_5' => $def_orientation);
			break;
		case ST_WORKORDER :
			$rep = 409;
			// from, to, email, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => $email, 
				'PARAM_3' => '', 
				'PARAM_4' => $def_orientation);
			break;
		case 'ST_PAYSLIP' :
		    $rep = 889;
		    // from, to, email, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no,  
				'PARAM_1' => $def_orientation);
			break;
		case ST_DIMENSION :
			$rep = 501;
			// from, to, email, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => 1, 
				'PARAM_3' => '', 
				'PARAM_4' => $def_orientation);
			break;
		default:
			return null;
	}

    return array('rep' => $rep, 'params' => $ar);
}

/**
 * Constructs the URL for printing a document from constructed params array.
 * 
 * @param int $rep
 * @param array $pars
 * @param string $dir
 * @return string
 */
function print_document_url($rep, $pars, $dir = '')
{
	$url = $dir == ''
        ? erp_url('/ERP' . ($rep == '107' ? '/invoice_print/index.php' : '/reporting/prn_redirect.php')).'?'
        : $dir;

	foreach($pars as $par => $val) {
		$pars[$par] = "$par=".urlencode($val);
	}
	$pars[] = 'REP_ID='.urlencode($rep);

	$url .= implode ('&', $pars);

    return $url;
}

/**
 * Constructs the URL for printing a document.
 * 
 * @param int $doc_no
 * @param int $type_no
 * @param int $email
 * @param int $extra
 * @param bool $voided
 * @param bool $is_not_watermarked
 * @param int $sms
 * @return string
 */
function get_print_url_for_document(
    $doc_no,
    $type_no,
    $email=0,
    $extra=0,
    $voided=false,
    $is_not_watermarked=false,
    $sms=0
)
{
    $result = print_document_url_params(
        $doc_no,
        $type_no,
        $email,
        $extra,
        $voided,
        $is_not_watermarked,
        $sms
    );

    if (!is_array($result)) {
        return $result;
    }

    return print_document_url($result['rep'], $result['params']);
}