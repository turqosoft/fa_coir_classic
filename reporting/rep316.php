<?php
/*
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 */

$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';

$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");
include_once($path_to_root . "/hrm/employee_db.inc");
include_once($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");

include_once($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
include_once($path_to_root . "/includes/db/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");


//----------------------------------------------------------------------------------------------------

print_so_release_material();

//----------------------------------------------------------------------------------------------------
function get_issue_stuffing_order_header($issue_no)
{
    $sql = "SELECT soi.*, soi.issue_date as ord_date, soi.so_stuffed_id as trans_no
    FROM
    ".TB_PREF."stuffing_order_issue soi,  ".TB_PREF."locations loc
        
    WHERE 1=1 AND soi.trans_type= ". ST_STUFFINGORDER_ISSUE . " AND soi.issue_no=". $issue_no . " AND loc.loc_code = soi.loc_code LIMIT 1";
    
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

function print_so_release_material()
{
    global $path_to_root, $show_po_item_codes;
    
    include_once($path_to_root . "/reporting/includes/pdf_report.inc");
    
    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $currency = $_POST['PARAM_2'];
    $comments = $_POST['PARAM_3'];
    $orientation = $_POST['PARAM_5'];
    
    if (!$from || !$to) return;
    
    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();
    
//     $cols = array(2, 260, 420, 460, 510);
    $cols = array(2, 350, 400, 450, 520);
    $aligns = array('left','left', 'right', 'right', 'right');
    $headers = array('              Item',' ', ' ', ' Quantity', ' ');
    
    
    $params = array('comments' => $comments);
    
    $cur = get_company_Pref('curr_default');
    
    $rep = new FrontReport(_('Out Pass'), "IssueItems", user_pagesize(), 9, $orientation);
    for ($i = $from; $i <= $to; $i++)
    {
        $myrow = get_issue_stuffing_order_header($i);
        
        $rep->SetHeaderType('Header4_OutPass_issue_stuffing_order');
        $rep->currency = $cur;
        $rep->Font();
        $rep->Info($params, $cols, $headers, $aligns);
        
        $contacts = null;
        $rep->SetCommonData($myrow, null, null, null, ST_STUFFINGORDER_ISSUE, null);
        $rep->NewPage();
        $supplier =  get_supplier_name( $myrow ['supplier_id'] );
        
        $rep->row = 590;
        $category_name = '';
        $slno = 0;
        $issue_items = get_issue_stuffing_order_details($i);
        while ($myrow_items = db_fetch($issue_items))
        {
            if ($rep->row < $rep->bottomMargin + (10 * $rep->lineHeight))
                $rep->NewPage();
            $slno++;
            
            $item = get_item($myrow_items['stock_id']);
            
            $currentrow = $rep->row;
            $rep->TextColLines(0, 3, $slno . ". (" . $myrow_items['stock_id']. ") " . $item['description'], -2);
            $next_line = $rep->row;
            $rep->row = $currentrow;
            $DisplayQty = number_format2(abs($myrow_items['qty_issued']),2);
            
            $rep->TextCol(3, 4,	$DisplayQty . " " . $item['units'], -2);
            $rep->row = $next_line;
            $rep->newline(.5);
        }
        
    }
    if ($email == 0)
        $rep->End();
}