<?php
/*
 * 25012018::Ticket#562: Save Return Reason & Print Service Order Returns
 */

$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ? 'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';

$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/db/crm_contacts_db.inc");
// include_once($path_to_root . "/taxes/tax_calc.inc");
// include_once($path_to_root . "/hrm/employee_db.inc");
// include_once($path_to_root . "/purchasing/includes/db/po_db.inc");
// include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");

// include_once($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
// include_once($path_to_root . "/includes/db/inventory_db.inc");
// include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");
//----------------------------------------------------------------------------------------------------

print_so_return_material();

//----------------------------------------------------------------------------------------------------
function get_so_return_header($return_id)
{
    $sql = "SELECT pr.*, so.reference, salesorder_so.reference as debtor_ref, supplier.supp_name, returned_by as created_by, return_notes as notes 
        FROM ".TB_PREF."purchase_returns pr, ".TB_PREF."service_orders so";
    $sql .= " LEFT JOIN ".TB_PREF."sales_orders as salesorder_so ON so.sales_order = salesorder_so.order_no";
    $sql .= " LEFT JOIN ".TB_PREF."suppliers as supplier ON so.supplier_id = supplier.supplier_id";
    $sql .= " WHERE pr.order_type = " . ST_SERVICEORDER;
    $sql .= " AND pr.order_no = so.order_no";
    $sql .= " AND pr.id = " . db_escape($return_id);
    
    error_log(sprintf(_("YIS::rep4111.php::get_return_header()::SQL::: %s"), $sql));
    
    $result = db_query($sql, "could not get return header");
    return db_fetch($result);
}

function get_so_return_details($return_id)
{
    $sql = "SELECT pr.*, pri.*, pr.id as prid, pri.id as priid, so.reference as so_ref, sum(quantity) as tot_qty, sum(weight) as tot_weight FROM " . TB_PREF ."purchase_returns as pr, ". TB_PREF ."purchase_return_items as pri
    , ". TB_PREF ."service_orders as so
            WHERE pri.returns_id = pr.id AND so.order_no = pr.order_no
                AND pr.order_type = " . ST_SERVICEORDER . " AND pr.id = " . db_escape($return_id);
    $sql .= " GROUP BY pri.item_code";
        
    error_log(sprintf(_("YIS::rep4111.php::get_so_return_details()::SQL::: %s"), $sql));
    $result = db_query($sql, "could not get SO material return details.");
    return $result;
}

function print_so_return_material()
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
    
    $cols = array(2, 280, 420, 520);
    $aligns = array('left','right', 'right');
    
    $params = array('comments' => $comments);
    
    $cur = get_company_Pref('curr_default');
    
    $rep = new FrontReport(_('Out Pass'), "SoReleaseDetail", user_pagesize(), 9, $orientation);
    for ($i = $from; $i <= $to; $i++)
    {
        $myrow = get_so_return_header($i);
        
        $rep->SetHeaderType('Header2_OutPass');
        $rep->currency = $cur;
        $rep->Font();
        $rep->Info($params, $cols, $headers, $aligns);
        
        $contacts = get_supplier_contacts($myrow['supplier_id'], 'order');
        $rep->SetCommonData($myrow, null, null, null, ST_RETURN, $contacts);
        $rep->NewPage();
        
        $result = get_so_return_details($i);
        
        $rep->row = 670;
        $category_name = '';
        $slno = 0;
        while ($myrow2=db_fetch($result))
        {
            if ($rep->row <= $rep->bottomMargin + (40 * $rep->lineHeight))
            {
                $rep->NewPage();
                $rep->row = 670;
            }
            $dec2 = 0;
            $rate = 0;
            
            $slno++;
            $item = get_item($myrow2['item_code']);
            
                $currentrow = $rep->row;
                $rep->TextColLines(0, 1, $slno . ". (" . $myrow2['item_code']. ") " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
                
                $rep->row = $currentrow;
                //$rep->TextCol(1, 2,	$uom, -2);
                $DisplayQty = number_format2($myrow2['tot_qty'],2);
                //$rep->TextCol(2, 3,	$DisplayQty, -2);
                
                $rep->TextCol(1, 2,	$DisplayQty . " " . $item['units'], -2);
                
                $DisplayWht = number_format2($myrow2['tot_weight'],2);
                
                if ($myrow2['tot_weight'] > 0 && $item['units'] != 'Kg')
                {
                    $rep->TextCol(2, 3,	$DisplayWht, -2);
                }
                
                
                $currentrow = $rep->row;
                $rep->NewLine(3);
        }
        
        $result = get_so_return_details($i);
        
        $rep->row = 260;
        $category_name = '';
        $slno = 0;
        while ($myrow2=db_fetch($result))
        {
            $dec2 = 0;
            $rate = 0;
            
            $slno++;
            
            $item = get_item($myrow2['item_code']);
            
            $currentrow = $rep->row;
            $rep->TextColLines(0, 1, $slno . ". (" . $myrow2['item_code']. ") " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
            
            $rep->row = $currentrow;
            //$rep->TextCol(1, 2,	$uom, -2);
            $DisplayQty = number_format2($myrow2['quantity'],2);
            //$rep->TextCol(2, 3,	$DisplayQty, -2);
            
            $rep->TextCol(1, 2,	$DisplayQty . " " . $item['units'], -2);
            
            $DisplayWht = number_format2($myrow2['weight'],2);
            
            if ($myrow2['weight'] > 0 && $item['units'] != 'Kg')
            {
                $rep->TextCol(2, 3,	$DisplayWht, -2);
            }
            
            
            $currentrow = $rep->row;
            $rep->NewLine(3);
        }
    }
    $rep->End();
}
