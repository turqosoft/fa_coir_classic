<?php
/**********************************************************************
    Copyright (C) FrontAccounting, LLC.
	Released under the terms of the GNU General Public License, GPL,
	as published by the Free Software Foundation, either version 3
	of the License, or (at your option) any later version.
    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
    See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
***********************************************************************/
/*
 * YIS::New::17092017::Ticket#415 Landing Report
 * 07112017::Ticket#467: Format In-pass & Out-pass per format provided.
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


//----------------------------------------------------------------------------------------------------

print_landing_report();

//----------------------------------------------------------------------------------------------------
function get_landing_header($landing_no)
{
    $sql = "SELECT landing_type, landing_no, landing_date, landing_notes as notes, ".TB_PREF."landing_items.created_by, supplier.supplier_id, supplier.supp_name, 
    lander.supplier_id as lander_supplier_id, lander.supp_name as landed_by, IF (landing_type=" . ST_PURCHORDER . ", po.reference, so.reference) AS reference,
		IF (landing_type=" . ST_PURCHORDER . ", salesorder_po.reference, salesorder_so.reference) AS debtor_ref,location.location_name FROM ".TB_PREF."landing_items ";
    
    $sql .= " LEFT JOIN ".TB_PREF."suppliers as supplier ON ".TB_PREF."landing_items.supplier_id = supplier.supplier_id
                LEFT JOIN ".TB_PREF."suppliers as lander ON ".TB_PREF."landing_items.landed_by = lander.supplier_id
                LEFT JOIN ".TB_PREF."locations as location ON location.loc_code = ".TB_PREF."landing_items.loc_code
                LEFT JOIN ".TB_PREF."purch_orders as po ON po.order_no = ".TB_PREF."landing_items.order_no
                LEFT JOIN ".TB_PREF."service_orders as so ON so.order_no = ".TB_PREF."landing_items.order_no
                LEFT JOIN ".TB_PREF."sales_orders as salesorder_po ON po.sales_order = salesorder_po.order_no
                LEFT JOIN ".TB_PREF."sales_orders as salesorder_so ON so.sales_order = salesorder_so.order_no";
    
    $sql .= " WHERE 1=1";
    $sql .= " AND landing_no = " . db_escape($landing_no);
    $sql .= " GROUP BY ".TB_PREF."landing_items.landing_no ORDER BY ".TB_PREF."landing_items.landing_no";
    
    error_log(sprintf(_("YIS::po_db.inc::get_landing_header()::SQL::: %s"), $sql));
    
    $result = db_query($sql, "could not get landing header");
    return db_fetch($result);
}

function get_landing_line_details($landing_no)
{
    $sql = "SELECT ".TB_PREF."landing_items.*,
		supplier.supp_name, IF (landing_type=" . ST_PURCHORDER . ", po.reference, so.reference) AS reference,
		location.location_name
        FROM ".TB_PREF."landing_items ";
    
    $sql .= " LEFT JOIN ".TB_PREF."suppliers as supplier ON ".TB_PREF."landing_items.supplier_id = supplier.supplier_id
                LEFT JOIN ".TB_PREF."locations as location ON location.loc_code = ".TB_PREF."landing_items.loc_code
                LEFT JOIN ".TB_PREF."purch_orders as po ON po.order_no = ".TB_PREF."landing_items.order_no
                LEFT JOIN ".TB_PREF."service_orders as so ON so.order_no = ".TB_PREF."landing_items.order_no";
    
    $sql .= " WHERE 1=1";
    $sql .= " AND landing_no = " . db_escape($landing_no);
    $sql .= " ORDER BY id";
    
    error_log(sprintf(_("YIS::po_db.inc::get_landing_line_details()::SQL::: %s"), $sql));
    
    $result = db_query($sql, "could not get landing details");
    return $result;
}


function get_po($order_no)
{
   	$sql = "SELECT ".TB_PREF."purch_orders.*, ".TB_PREF."suppliers.supp_name,  "
   		.TB_PREF."suppliers.supp_account_no,".TB_PREF."suppliers.tax_included,".TB_PREF."suppliers.gst_no AS tax_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."suppliers.payment_terms, ".TB_PREF."locations.location_name,
   		".TB_PREF."suppliers.address, ".TB_PREF."suppliers.contact, ".TB_PREF."suppliers.tax_group_id
		FROM ".TB_PREF."purch_orders, ".TB_PREF."suppliers, ".TB_PREF."locations
		WHERE ".TB_PREF."purch_orders.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = into_stock_location
		AND ".TB_PREF."purch_orders.order_no = ".db_escape($order_no);
   	
    error_log(sprintf(_("YIS::rep2092.php::get_po()::SQL:: %s "), $sql));
   	$result = db_query($sql, "The order cannot be retrieved");
    return db_fetch($result);
}

//Comment::YIS::Modified::4122014::Added packages
function get_po_details($order_no)
{
	$sql = "SELECT ".TB_PREF."purch_order_details.*, units, packages, ".TB_PREF."stock_category.description AS category_description
		FROM ".TB_PREF."stock_category, ".TB_PREF."purch_order_details
		LEFT JOIN ".TB_PREF."stock_master
		ON ".TB_PREF."purch_order_details.item_code=".TB_PREF."stock_master.stock_id
		WHERE order_no =".db_escape($order_no). " and ".TB_PREF."stock_category.category_id=".TB_PREF."stock_master.category_id";
	$sql .= " ORDER BY po_detail_item";
	
	error_log(sprintf(_("YIS::rep2092.php::get_po_details()::SQL:: %s "), $sql));
	return db_query($sql, "Retreive order Line Items");
}

function amount($landing_type, $po_detail_item, $quantity_landed)
{
    $rate = 0;
    if ($landing_type== ST_PURCHORDER)
    {
        $result = get_po_item($po_detail_item);
        $rate = $result['unit_price'];
    } else if ($landing_type== ST_SERVICEORDER)
    {
        $result = get_so_item($po_detail_item);
        $rate = $result['unit_service_price'];
    }
    return $rate * $quantity_landed;
}


function print_landing_report()
{
	global $path_to_root, $show_po_item_codes;

	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$currency = $_POST['PARAM_2'];
	$email = $_POST['PARAM_3'];
	$comments = $_POST['PARAM_4'];
	$orientation = $_POST['PARAM_5'];

	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec();

	//$cols = array(4, 60, 225, 300, 340, 385, 450, 515);
	//$cols = array(4, 60, 225, 300, 350, 400, 480, 515);

	// $headers in doctext.inc
	//$aligns = array('left',	'left',	'right', 'right', 'left', 'right', 'right');
	//$cols = array(2, 250, 290, 350, 420, 480, 520);
	//$cols = array(2, 260, 350, 400, 460, 520);
	//          (_("Item"), _("Units"), _("Qty"), _("Rate"), _("Total"));
	

	//$aligns = array('left','left', 'right', 'right', 'right', 'right');
	
	
	$cols = array(2, 280, 420, 520);
	$aligns = array('left','right', 'right');
	
	

	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');
	

	if ($email == 0)
		$rep = new FrontReport(_('LANDING REPORT'), "LandingBulk", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

	for ($i = $from; $i <= $to; $i++)
	{
	    $myrow = get_landing_header($i);
	    
	    $baccount = get_default_bank_account($myrow['curr_code']);
	    $params['bankaccount'] = $baccount['id'];
		
		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			$rep->title = _('LANDING REPORT');
			$rep->filename = "LandingReport" . $i . ".pdf";
		}
		
		//$rep->SetHeaderType('Landing_Header');
		$rep->SetHeaderType('Header2_InPass');
		
		$rep->currency = $cur;
		$rep->Font();
		$rep->Info($params, $cols, $headers, $aligns);
		
		$contacts = get_supplier_contacts($myrow['supplier_id'], 'order');
		$rep->SetCommonData($myrow, null, null, $baccount, ST_LANDING, $contacts);
		$rep->NewPage();
		
		$result = get_landing_line_details($i);
		
		$SubTotal = 0;
		$items = $prices = array();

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
		    
		    if ($myrow2[landing_type] == ST_PURCHORDER)
		    {
		        $landing_result = get_po_item($myrow2['po_detail_item']);
		        $rate = $landing_result['unit_price'];
		        $uom = $landing_result['units'];
		        $items[] = $landing_result['item_code'];
		    } else if ($myrow2['landing_type'] == ST_SERVICEORDER)
		    {
		        $landing_result= get_so_item($myrow2['po_detail_item']);
		        $msize = $landing_result['m_size'];
		        $munit = $landing_result['m_units'];
		        $rate = $landing_result['unit_service_price'];
		        $uom = $landing_result['units'];
		        $items[] = $landing_result['item_code'];
		    }
		    
// 		    if ($category_name == '' || $category_name != $landing_result['categoryname'])
// 		    {
// 		        $category_name = $landing_result['categoryname'];
// 		        $rep->Font('bold');
// 		        $rep->fontSize += 3;
// 		        $rep->TextColLines(0, 1, strtoupper(htmlspecialchars_decode($category_name)), -2);
// 		        $rep->fontSize -= 3;
// 		        $rep->Font();
// 		        $rep->NewLine(1);
// 		    }
		    
		    $currentrow = $rep->row;
		    $rep->TextColLines(0, 1, $slno . ". (" . $landing_result['item_code'] . ") " . strtoupper(htmlspecialchars_decode($myrow2['description'])), -2);
		    
		    $rep->row = $currentrow;
		    //$rep->TextCol(1, 2,	$uom, -2);
		    $DisplayQty = number_format2($myrow2['qty_landed'],2);
		    //$rep->TextCol(2, 3,	$DisplayQty, -2);
		    
		    if ($myrow2[landing_type] == ST_PURCHORDER)
		    {
		      $rep->TextCol(1, 2,	$DisplayQty . " " . $uom, -2);
		    } else {
		        if ($uom != $munit)
		        {
		            $rep->TextCol(1, 2,	$DisplayQty . " " . $uom . "(" . number_format2($myrow2['qty_landed'] * $msize, 2) . " " . $munit . ")", -2);
		        } else {
		            $rep->TextCol(1, 2,	$DisplayQty . " " . $uom, -2);
		        }
		    }
		    
		    $DisplayWht = number_format2($myrow2['unit_weight_landed'],2);
		    if ($myrow2['unit_weight_landed'] > 0 && $uom != 'Kg')
		    {
		      $rep->TextCol(2, 3,	$DisplayWht, -2);
		    }
		    
		    $Net = round2((($myrow2[landing_type] == ST_PURCHORDER) ? $rate* $myrow2['qty_landed'] : $rate* $myrow2['qty_landed'] * round2($msize, 2)), user_price_dec());
		    
		    $prices[] = $Net;
		    $SubTotal += $Net;
		    
		    $DisplayPrice = price_decimal_format($rate,$dec2);
		    //$rep->TextCol(3, 4,	$DisplayPrice, -2);
		    
		    $DisplayNet = formatInIndianStyle($Net);
		    //$rep->TextCol(4, 5,	$DisplayNet, -2);
		    
		    $currentrow = $rep->row;
		    $rep->NewLine(3);
		}
		
// 		$DisplaySubTot = formatInIndianStyle($SubTotal);
// 		$rep->row = $rep->bottomMargin + (22 * $rep->lineHeight);
// 		$rep->TextCol(0, 1, _("                                        " . "Sub-total"), -2);
// 		$rep->TextCol(5, 6,	$DisplaySubTot, -2);
		
// 		$rep->NewLine(2);
// 		if ($myrow[landing_type] == ST_PURCHORDER)//Show taxes
// 		{
// 		    $supplier = get_supplier($myrow['supplier_id']);
// 		    $tax_items = get_tax_for_items($items, $prices, 0, $supplier['tax_group_id'], $supplier['tax_included'],  null);
// 		    $first = true;
		    
// 		    foreach($tax_items as $tax_item)
// 		    {
// 		        if ($tax_item['Value'] == 0)
// 		            continue;
// 		            //$DisplayTax = number_format2($tax_item['Value'], $dec);
// 		            $DisplayTax = formatInIndianStyle($tax_item['Value']);
		            
// 		            $tax_type_name = $tax_item['tax_type_name'];
		            
// 		            if ($supplier['tax_included'])
// 		            {
// 		                if (isset($alternative_tax_include_on_docs) && $alternative_tax_include_on_docs == 1)
// 		                {
// 		                    if ($first)
// 		                    {
// 		                        $rep->TextCol(0, 1, _("                                        Total Tax Excluded"), -2);
// 		                        $rep->TextCol(5, 6,	formatInIndianStyle($sign*$tax_item['net_amount']), -2);
// 		                        $rep->NewLine();
// 		                    }
// 		                    $rep->TextCol(0, 1, "                                        " . $tax_type_name, -2);
// 		                    $rep->TextCol(5, 6,	$DisplayTax, -2);
// 		                    $first = false;
// 		                }
// 		                else
// 		                    $rep->TextCol(1, 5, _("Included") . " " . $tax_type_name . _("Amount") . ": " . $DisplayTax, -2);
// 		            }
// 		            else
// 		            {
// 		                $SubTotal += $tax_item['Value'];
// 		                $rep->TextCol(0, 1, "                                        " . $tax_type_name, -2);
// 		                $rep->TextCol(5, 6,	$DisplayTax, -2);
// 		            }
// 		            $rep->NewLine();
// 		    }
// 		}
		
// 		$DisplayTotal = formatInIndianStyle(round($SubTotal));
// 		$rep->Font('bold');
// 		$rep->TextCol(0, 1, _("                                        " . "TOTAL Landed Value"), - 2);
// 		$rep->TextCol(5, 6,	$DisplayTotal, -2);
		
// 		$rep->row = $rep->bottomMargin + (12 * $rep->lineHeight);
// 		$words = no_to_words(round($SubTotal));
// 		if ($words != "")
// 		{
// 		    if (substr(trim($words), -1) == "&")
// 		        $words = substr($words, 0, strlen(trim($words)) - 1);
//             $rep->TextColLines(0, 4, "In Words: Rupees " . ":" . ucfirst($words) . "only", -2);
// 		}
		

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

?>