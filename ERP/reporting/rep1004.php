<?php
/**********************************************************************
 * Direct Axis Technology L.L.C.
 * Released under the terms of the GNU General Public License, GPL,
 * as published by the Free Software Foundation, either version 3
 * of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
 ***********************************************************************/
$page_security = 'SA_SALESANALYTIC';
// ----------------------------------------------------------------
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");

//------------------------------------------------------------------

print_report();

//----------------------------------------------------------------------------------------------------

function print_report()
{
    global $path_to_root, $systypes_array;

    $date = $_POST['PARAM_0'];
    $cost_center = $_POST['PARAM_1'];
    $destination = $_POST['DESTINATION'];
    $comments = "";

    if ($destination)
        include_once($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $page = 'A4';
    $orientation = "P";
    $dec = user_price_dec();

    $rep = new FrontReport(trans('Daily Report'), "DailyReport", $page, 9, $orientation);

    $cols = [
        [
            'key' => 'sl_no',
            'title' => 'Sl. No',
            'align' => 'left',
            'width' => 10
        ],
        [
            'key' => 'key',
            'title' => 'Description',
            'align' => 'left',
            'width' => 65
        ],
        [
            'key' => 'value',
            'title' => 'Value',
            'align' => 'right',
            'width' => 25
        ]
    ];

    $colInfo = new ColumnInfo($cols, $page, $orientation);
    $report = get_daily_report($date, $date, $cost_center);
    $dec = user_price_dec();

    $params = array(0 => $comments,
        1 => array('text' => trans('Period'), 'from' => $date, 'to' => '')
    );

    $rep->Font();
    $rep->Info($params, $colInfo->cols(), $colInfo->headers(), $colInfo->aligns());
    $rep->NewPage();

    $count = count($report);
    foreach ($report as $k => $chunk) {
        if (empty($chunk)) {
            continue;
        }

        $sl_no = 1;
        foreach ($chunk as $pair) {
            $rep->TextCol($colInfo->x1('sl_no'), $colInfo->x2('sl_no'), $sl_no++);
            $rep->TextCol($colInfo->x1('key'), $colInfo->x2('key'), $pair['key']);
            $rep->AmountCol($colInfo->x1('value'), $colInfo->x2('value'), $pair['value'], $dec);
            $rep->NewLine();

            if ($rep->row < $rep->bottomMargin + $rep->lineHeight) {
                $rep->Line($rep->row - 2);
                $rep->NewPage();
            }
        }

        if ($k + 1 != $count) {
            $rep->Line($rep->row + 4);
            $rep->NewLine();
        }
    }

    $rep->End();
}


