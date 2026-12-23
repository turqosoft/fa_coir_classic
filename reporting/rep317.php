<?php
/**********************************************************************
 Copyright (C) YIS.
 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 ***********************************************************************/
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ? 'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';
// ----------------------------------------------------------------
// Title: In pass
// ----------------------------------------------------------------
$path_to_root = "..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once ($path_to_root . "/taxes/tax_calc.inc");

include_once ($path_to_root . "/includes/db/inventory_db.inc");

// ----------------------------------------------------------------------------------------------------
print_inpass();

// ----------------------------------------------------------------------------------------------------

function get_issue_stuffing_order_header($issue_no)
{
    $sql = "SELECT soi.*, loc.location_name, soi.issue_date as ord_date, soi.so_stuffed_id as trans_no
    FROM
    ".TB_PREF."stuffing_order_issue soi,  ".TB_PREF."locations loc
        
    WHERE 1=1 AND soi.trans_type= ". ST_STUFFINGORDER_ISSUE_RETURN. " AND soi.issue_no=". $issue_no . " AND loc.loc_code = soi.loc_code LIMIT 1";
    
    $result = db_query($sql, "could not get delivery header");
//     error_log("rep316:::get_issue_stuffing_order_header():11111::SQL::".$sql);
    return db_fetch($result);
}

function get_issue_stuffing_order_details($issue_no)
{
    $sql = "SELECT soit.*
    FROM
    ".TB_PREF."stuffing_order_issue_items soit
    WHERE 1=1 AND soit.qty_issued > 0  AND soit.issue_id=". $issue_no;
//     error_log("rep316:::get_transfer_details():22222::SQL::".$sql);
    
    return db_query($sql, "could not get delivery header");
}


function print_inpass()
{
    global $path_to_root, $show_po_item_codes;

    include_once ($path_to_root . "/reporting/includes/pdf_report.inc");

    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $currency = $_POST['PARAM_2'];
    $comments = $_POST['PARAM_3'];
    $orientation = $_POST['PARAM_5'];

    $fno = explode("-", $from);
    $tno = explode("-", $to);
    $from = min($fno[0], $tno[0]);
    $to = max($fno[0], $tno[0]);

    if (! $from || ! $to)
        return;

    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();

    // $cols = array(2, 280, 420, 520);
    // $aligns = array('left','right', 'right');
    $cols = array(
        2,
        450,
        475
    );
    // (_("Item"), _("Units"), _("Qty"));
    $aligns = array(
        'left',
        'left',
        'right'
    );

    $params = array(
        'comments' => $comments
    );
    $cur = get_company_Pref('curr_default');
    if ($email == 0)
        $rep = new FrontReport(_('In Pass'), "IssueReturn", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);

    for ($i = $from; $i <= $to; $i ++) {
        $myrow = get_issue_stuffing_order_header($i);
        if ($email == 1) {
            $rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
            $rep->title = _('In Pass');
            $rep->filename = "Inpass" . $i . ".pdf";
        }
        //$rep->SetHeaderType('Header4_InPass_issue_return');
        $rep->SetHeaderType('Header4_Issue_Return_Inpass');
        $rep->currency = $cur;
        $rep->Font();
        $rep->Info($params, $cols, null, $aligns);

        $contacts = null;
        $rep->SetCommonData($myrow, null, null, null, ST_STUFFINGORDER_ISSUE_RETURN, $contacts);
        $rep->NewPage();
        $rep->row = 800;
//         $supplier = get_supplier_name($myrow['supplier_id']);
        $rep->row = 785;
//         $rep->TextCol(1, 3, $supplier, 5);
        $rep->row = 670;
        $category_name = '';
        // $slno = 0;

        $currentrow = 0;

        $transfer_items = get_issue_stuffing_order_details($i);

        while ($myrow_items = db_fetch($transfer_items)) {

            $slno ++;
            $item = get_item($myrow_items['stock_id']);
            $rep->Font();

            $currentrow = $rep->row;
            $rep->TextColLines(0, 1, $slno . ". (" . $myrow_items['stock_id'] . ")" . strtoupper(htmlspecialchars_decode($item['description'])), - 2);

            $newrow = $rep->row;
            $rep->row = $currentrow;
            $DisplayQty = number_format2(abs($myrow_items['return_qty']), 2);
            $rep->TextCol(2, 3, $DisplayQty . " " . $item['units'], - 2);
//             $currentrow = $rep->row;
            $rep->row = $newrow;
//             $rep->NewLine(3);
            $rep->NewLine(.5);
        }

        /*
         * Print duplicate copy
         */
        $rep->row = 375;
        $rep->TextCol(1, 2, $supplier, - 2);

        $rep->row = 260;

        $transfer_items = get_issue_stuffing_order_details($i);
        while ($myrow_items = db_fetch($transfer_items)) {
            $slno ++;
            $item = get_item($myrow_items['stock_id']);
            $rep->Font();

            $currentrow = $rep->row;
            $rep->TextColLines(0, 1, $slno . ". (" . $myrow_items['stock_id'] . ") " . strtoupper(htmlspecialchars_decode($item['description'])), - 2);
            $rep->row = $currentrow;
            $DisplayQty = number_format2(abs($myrow_items['return_qty']), 2);
            $rep->TextCol(2, 3, $DisplayQty . " " . $item['units'], - 2);
            $currentrow = $rep->row;
            $rep->NewLine(3);
        }

        if ($email == 1) {
            $myrow['DebtorName'] = $myrow['supp_name'];

            if ($myrow['reference'] == "")
                $myrow['reference'] = $myrow['order_no'];
            $rep->End($email);
        }
    }

    if ($email == 0)
        $rep->End();
}

?>