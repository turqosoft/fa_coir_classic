<?php
/*
 * 01112017::Ticket#459: Service Order Material Release Report - NEW
 * 07112017::Ticket#467: Format In-pass & Out-pass per format provided.
 * 20122017::Ticket#507: Combine same item and quantitiets in Service order outpass
 * 19042018::Ticket#608: Return excess/damaged raw materials delivered to suppliers
 * 26052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery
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
function get_delivery_header($delivery_no)
{
    $sql = "SELECT ".TB_PREF."issue_items_delivery.order_type, id, date_delivered as delivery_date, delivered_by as created_by, memo as notes, supplier.supplier_id, supplier.supp_name,salesorder_so.reference as debtor_ref,
    so.supplier_id as delivery_supplier_id,so.reference, location.location_name FROM ".TB_PREF."issue_items_delivery ";
    
    $sql .= " LEFT JOIN ".TB_PREF."locations as location ON location.loc_code = ".TB_PREF."issue_items_delivery.loc_code
                LEFT JOIN ".TB_PREF."service_orders as so ON so.order_no = ".TB_PREF."issue_items_delivery.order_no
                LEFT JOIN ".TB_PREF."suppliers as supplier ON so.supplier_id = supplier.supplier_id
                LEFT JOIN ".TB_PREF."sales_orders as salesorder_so ON so.sales_order = salesorder_so.order_no";
    
    $sql .= " WHERE 1=1";
    $sql .= " AND id = " . db_escape($delivery_no);
    
    //error_log(sprintf(_("YIS::rep4105.php::get_delivery_header()::SQL::: %s"), $sql));
    
    $result = db_query($sql, "could not get delivery header");
    return db_fetch($result);
}

function get_so_release_details($delivery_id)
{
    $sql = "SELECT sum(siid.qty_delivered) as qty_delivered, sum(siid.weight_delivered) as weight_delivered, sii.stock_id 
            FROM ".TB_PREF."so_issue_items_delivery siid, ".TB_PREF."issue_items_delivery iid, ".TB_PREF."so_issue_items as sii
            WHERE 
            siid.delivery_no = iid.id
            AND
            sii.issue_detail_no = siid.issue_detail_no
            AND
            iid.id = " . db_escape($delivery_id) .
            " GROUP BY sii.stock_id";
        
    //error_log(sprintf(_("YIS::rep4105.php::get_so_release_details()::SQL::: %s"), $sql));
    
    $result = db_query($sql, "could not get SO material release details.");
    return $result;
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
    
    //$cols = array(2, 260, 350, 400, 460, 520);
    //          (_("Item"), _("Units"), _("Qty"), _("Rate"), _("Total"));
    //$aligns = array('left','left', 'right', 'right', 'right', 'right');
    
    $cols = array(2, 280, 420, 520);
    $aligns = array('left','right', 'right');
    
    
    
    $params = array('comments' => $comments);
    
    $cur = get_company_Pref('curr_default');
    
    
    if ($email == 0)
    {
        $rep = new FrontReport(_('Out Pass'), "SoReleaseDetail", user_pagesize(), 9, $orientation);
    }
    for ($i = $from; $i <= $to; $i++)
    {
        $myrow = get_delivery_header($i);
        
        //Check if this is a return or release, set the header accordingly
        $result = get_so_release_details($i);
        $negative = false;
        while ($myrow2=db_fetch($result))
        {
            if ($myrow2['qty_delivered'] < 0)
                $negative = true;
        }
        if ($negative)
        {
            $rep->SetHeaderType('Header2_OutPass_Return');
        } else {
            $rep->SetHeaderType('Header2_OutPass');
        }
        $rep->currency = $cur;
        $rep->Font();
        $rep->Info($params, $cols, $headers, $aligns);
        
        $contacts = get_supplier_contacts($myrow['supplier_id'], 'order');
        $rep->SetCommonData($myrow, null, null, null, ST_DELIVER, $contacts);
        $rep->NewPage();
        
        $result = get_so_release_details($i);
        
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
            
            $item = get_item($myrow2['stock_id']);
            
                $currentrow = $rep->row;
                $rep->TextColLines(0, 1, $slno . ". (" . $myrow2['stock_id']. ") " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
                
                $rep->row = $currentrow;
                //$rep->TextCol(1, 2,	$uom, -2);
                $DisplayQty = number_format2(abs($myrow2['qty_delivered']),2);
                //$rep->TextCol(2, 3,	$DisplayQty, -2);
                
                $rep->TextCol(1, 2,	$DisplayQty . " " . $item['units'], -2);
                
                $DisplayWht = number_format2(abs($myrow2['weight_delivered']),2);
                
                if (abs($myrow2['weight_delivered']) > 0 && $item['units'] != 'Kg')
                {
                    $rep->TextCol(2, 3,	$DisplayWht, -2);
                }
                
                
                $currentrow = $rep->row;
                $rep->NewLine(3);
        }
        
        //18122017::Ticket#496: Service order delivery report - Out Pass - Print duplicate copy in bottom half
        
        $result = get_so_release_details($i);
        
        $rep->row = 260;
        $category_name = '';
        $slno = 0;
        while ($myrow2=db_fetch($result))
        {
            $dec2 = 0;
            $rate = 0;
            
            $slno++;
            
            $item = get_item($myrow2['stock_id']);
            
            $currentrow = $rep->row;
            $rep->TextColLines(0, 1, $slno . ". (" . $myrow2['stock_id']. ") " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
            
            $rep->row = $currentrow;
            //$rep->TextCol(1, 2,	$uom, -2);
            $DisplayQty = number_format2(abs($myrow2['qty_delivered']),2);
            //$rep->TextCol(2, 3,	$DisplayQty, -2);
            
            $rep->TextCol(1, 2,	$DisplayQty . " " . $item['units'], -2);
            
            $DisplayWht = number_format2(abs($myrow2['weight_delivered']),2);
            
            if (abs($myrow2['weight_delivered']) > 0 && $item['units'] != 'Kg')
            {
                $rep->TextCol(2, 3,	$DisplayWht, -2);
            }
            
            
            $currentrow = $rep->row;
            $rep->NewLine(3);
        }
    }
    $rep->End();
}
