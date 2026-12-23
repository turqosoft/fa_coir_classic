<?php
/*
 * 07102019::Feature#100::Inventory Transfer :: NEW
 */

global $systypes_array;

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
function get_transfer_header($trans_no)
{
    $sql = "SELECT ilt.*, ilt.from_loc as fromloc, ilt.to_loc as toloc 
    FROM
    ".TB_PREF."inv_loc_transfer ilt
    
    WHERE 1=1 AND ilt.type= ". ST_LOCTRANSFER . " AND ilt.id=". $trans_no . " LIMIT 1";
    
    $result = db_query($sql, "could not get delivery header");
    return db_fetch($result);
}

function get_transfer_details($trans_no)
{
    $sql = "SELECT
    iltd.*
    FROM
    ".TB_PREF."inv_loc_transfer_details iltd
    
    WHERE 1=1  AND iltd.send_qty > 0  AND iltd.type= ". ST_LOCTRANSFER . " AND iltd.transfer_id=". $trans_no;
    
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
    
    $cols = array(2, 260, 350, 400, 460, 520);
    //          (_("Item"), _("Units"), _("Qty"), _("Rate"), _("Total"));
    $aligns = array('left','left', 'right', 'right', 'right', 'right');
    
    $params = array('comments' => $comments);
    
    $cur = get_company_Pref('curr_default');
    
    
    
    if ($email == 0)
    {
        $rep = new FrontReport(_('In Pass'), "InvMovement", user_pagesize(), 9, $orientation);
    }
    for ($i = $from; $i <= $to; $i++)
    {
        $myrow = get_transfer_header($i);
        
//         $rep->SetHeaderType('Header2_OutPass');
        $rep->SetHeaderType('Header4_OutPass_loc_transfer');
        $rep->currency = $cur;
        $rep->Font();
        $rep->Info($params, $cols, $headers, $aligns);
        
        $contacts = null;
        $rep->SetCommonData($myrow, null, null, null, ST_LOCTRANSFER, $contacts);
        $rep->NewPage();
        
        $rep->row = 800;
        //$rep->TextCol(4, 5,	$myrow['reference'], -2);
        
        $trans_comments = get_comments(ST_LOCTRANSFER, $i);
        $comments_row = db_fetch($trans_comments);
        $comment_supplier = $comments_row['memo_'];
        
        $rep->row = 785;
//         $rep->TextCol(1, 2,	$comment_supplier, -2);
        
        $rep->row = 670;
        $category_name = '';
        $slno = 0;
        
        $transfer_items = get_transfer_details($i);
        while ($myrow_items = db_fetch($transfer_items))
        {
            if ($myrow_items['receive_qty'] > 0)
            {
                $slno++;
            
                $item = get_item($myrow_items['stock_id']);
                
                $currentrow = $rep->row;
                $rep->TextColLines(0, 1, $slno . ". (" . $myrow_items['stock_id']. ") " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
                $next_line = $rep->row;
                $rep->row = $currentrow;
                //$rep->TextCol(1, 2,	$uom, -2);
                $DisplayQty = number_format2(abs($myrow_items['receive_qty']),2);
                //$rep->TextCol(2, 3,	$DisplayQty, -2);
                
                $rep->TextCol(2, 3,	$DisplayQty . " " . $item['units'], -2);
                $rep->row = $next_line;
                $rep->newline(1.5);
            }
        }
        
        $rep->row = 375;
//         $rep->TextCol(1, 2,	$comment_supplier, -2);
        
        $slno = 0;
        $rep->row = 260;
        
        $transfer_items = get_transfer_details($i);
        while ($myrow_items = db_fetch($transfer_items))
        {
            if ($myrow_items['receive_qty'] > 0)
            {
                $slno++;
                $item = get_item($myrow_items['stock_id']);
                $currentrow = $rep->row;
                $rep->TextColLines(0, 1, $slno . ". (" . $myrow_items['stock_id']. ") " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
                $next_line = $rep->row;
                $rep->row = $currentrow;
                //$rep->TextCol(1, 2,	$uom, -2);
                $DisplayQty = number_format2(abs($myrow_items['receive_qty']),2);
                //$rep->TextCol(2, 3,	$DisplayQty, -2);
                
                $rep->TextCol(2, 3,	$DisplayQty . " " . $item['units'], -2);
                $rep->row = $next_line;
                $rep->newline(1.5);
            }
        }
        
        if ($email == 1)
        {
            $myrow['DebtorName'] = $myrow['supp_name'];
            
            if ($myrow['reference'] == "")
                $myrow['reference'] = $myrow['order_no'];
                $rep->End($email);
        }
    }
    if ($email == 0)
        $rep->End();
}
