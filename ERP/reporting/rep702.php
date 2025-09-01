<?php
/**********************************************************************
    Direct Axis Technology L.L.C.
	Released under the terms of the GNU General Public License, GPL, 
	as published by the Free Software Foundation, either version 3 
	of the License, or (at your option) any later version.
    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  
    See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
***********************************************************************/
$page_security = 'SA_GLANALYTIC';
// ----------------------------------------------------------------
// $ Revision:	2.0 $
// Creator:	Joe Hunt
// date_:	2005-05-19
// Title:	List of Journal Entries
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/includes/ui/ui_view.inc");

//----------------------------------------------------------------------------------------------------

print_list_of_journal_entries();

//----------------------------------------------------------------------------------------------------

function print_list_of_journal_entries()
{
    global $path_to_root, $systypes_array;

    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $systype = $_POST['PARAM_2'];
    $comments = $_POST['PARAM_3'];
	$orientation = $_POST['PARAM_4'];
	$destination = $_POST['PARAM_5'];
	if ($destination)
		include_once($path_to_root . "/reporting/includes/excel_report.inc");
	else
		include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();

    $params =   array( 	0 => $comments,
    				    1 => array('text' => trans('Period'), 'from' => $from,'to' => $to),
                    	2 => array(
                            'text' => trans('Type'),
                            'from' => $systype
                                ? implode(", ", array_map(fn($type) => $systypes_array[$type], $systype))
                                : trans('All'),
                            'to' => ''));

    
    $cols = [];
    $cols[] = [
        "key" => 'type',
        "width" => 110,
        "title" => trans('Type/Account'),
        "align" => "left",
         "type" => "TextCol"
    ];
    $cols[] = [
        "key" => 'reference',
        "width" => 150,
        "title" => trans('Reference').'/'.trans('Account Name'),
        "align" => "left",
        "type" => "TextCol"
    ];
    $cols[] = [
        "key" => 'tran_date',
        "width" => 100,
        "title" => trans('Date/Dim.'),
        "align" => "left",
        "type" => "TextCol"
    ];
    $cols[] = [
        "key" => 'memo',
        "width" => 180,
        "title" => trans('Person/Item/Memo'),
        "align" => "left",
        "type" => "TextCol"
    ];
    $cols[] = [
        "key" => 'debit',
        "width" => 60,
        "title" => trans('Debit'),
        "align" => "right",
        "type" => "TextCol"
    ];
    $cols[] = [
        "key" => 'credit',
        "width" => 60,
        "title" =>  trans('Credit'),
        "align" => "right",
        "type" => "TextCol"
    ];
    $page = user_pagesize();
    $totalWidth = array_sum(array_column($cols, 'width'));
    if ($totalWidth > 470) {
        $orientation = 'L';

        if ($totalWidth > 860) {
            $page = 'A2';
        }

        else if ($totalWidth > 725) {
            $page = 'A3';
        }
    }
    $colInfo = new ColumnInfo($cols, $page, $orientation);

    $rep = new FrontReport(trans('List of Journal Entries'), "JournalEntries", $page, 9, $orientation);
   
    $rep->Font();
    $rep->Info($params, $colInfo->cols(), $colInfo->headers(), $colInfo->aligns());
    $rep->NewPage();

    $trans = get_gl_transactions($from, $to, -1, null, 0, 0, $systype);

    $typeno = $type = 0;
    $debit = $credit = 0.0;
    $totdeb = $totcre = 0.0;
    while ($myrow=db_fetch($trans))
    {
        if ($type != $myrow['type'] || $typeno != $myrow['type_no'])
        {
            if ($typeno != 0)
            {
                $rep->Line($rep->row += 6);
                $rep->NewLine();
                $rep->AmountCol($colInfo->x1('debit'), $colInfo->x2('debit'), $debit, $dec);
                $rep->AmountCol($colInfo->x1('credit'), $colInfo->x2('credit'), abs($credit), $dec);
            	$totdeb += $debit;
            	$totcre += $credit;
            	$debit = $credit = 0.0;
				$rep->Line($rep->row -= 4);
                $rep->NewLine();
            }
            $typeno = $myrow['type_no'];
            $type = $myrow['type'];
            $TransName = $systypes_array[$myrow['type']];
            $rep->TextCol($colInfo->x1('type'), $colInfo->x2('type'),	$TransName . " # " . $myrow['type_no']);
            $rep->TextCol($colInfo->x1('reference'), $colInfo->x2('reference'),	get_reference($myrow['type'], $myrow['type_no']));
            $rep->DateCol($colInfo->x1('tran_date'), $colInfo->x2('tran_date'),	$myrow['tran_date'], true);
            $memo = get_comments_string($myrow['type'], $myrow['type_no']);
            $rep->TextCol($colInfo->x1('memo'), $colInfo->x2('memo'),	$memo);
            $rep->NewLine();
        }
        $rep->TextCol($colInfo->x1('type'), $colInfo->x2('type'),	$myrow['account']);
        $rep->TextCol($colInfo->x1('reference'), $colInfo->x2('reference'),	$myrow['account_name']);
        $rep->TextCol($colInfo->x1('memo'), $colInfo->x2('memo'),	$myrow['person_name'], -2);
        $dim_str = get_dimension_string($myrow['dimension_id']);
        $dim_str2 = get_dimension_string($myrow['dimension2_id']);
        if ($dim_str2 != "")
        	$dim_str .= "/".$dim_str2;
        $rep->TextCol($colInfo->x1('tran_date'), $colInfo->x2('tran_date'),	$dim_str, -2);
        if ($myrow['amount'] > 0.0) {
        	$debit += $myrow['amount'];
            $rep->AmountCol($colInfo->x1('debit'), $colInfo->x2('debit'), abs($myrow['amount']), $dec);
        }    
        else {
        	$credit += $myrow['amount'];
            $rep->AmountCol($colInfo->x1('credit'), $colInfo->x2('credit'), abs($myrow['amount']), $dec);
        }    
        $rep->NewLine(1, 2);
    }
	if ($typeno != 0)
	{
		$rep->Line($rep->row += 6);
		$rep->NewLine();
        $rep->AmountCol($colInfo->x1('debit'), $colInfo->x2('debit'), $debit, $dec);
        $rep->AmountCol($colInfo->x1('credit'), $colInfo->x2('credit'), abs($credit), $dec);
		$totdeb += $debit;
		$totcre += $credit;
		$rep->Line($rep->row -= 4);
		$rep->NewLine();
        $rep->TextCol(0, 4, trans("Total"));
        $rep->AmountCol($colInfo->x1('debit'), $colInfo->x2('debit'), $totdeb, $dec);
        $rep->AmountCol($colInfo->x1('credit'), $colInfo->x2('credit'), abs($totcre), $dec);
		$rep->Line($rep->row -= 4);
	}
    $rep->End();
}

