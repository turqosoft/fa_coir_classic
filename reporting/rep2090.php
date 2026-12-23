<?php
/**********************************************************************
 YIS::Added::11032017::Print Purchase Order Detailed with images
 06042017::Ticket#240-Prepared by and Approved by apprearing only on the last page.
 10042017::Ticket#248-Require rate in PO detailed report
 10042017::Ticket#250-Show size in Purchase Order detailed report
 08052017::Ticket#240: Purchase Order Detailed Report - Prepared By and Approved by appearing only on the last page
 19062017::Ticket#304-Show item image for Service invoice
 23062017::Ticket#315-Purchase order line item name changing to ;QUOT
 10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
 28082018::Ticket#835: Purchase order detailed report with images and price details
 ***********************************************************************/
/*
 * YIS::Modified::04082016::#60 Additional charges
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

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/purchasing/includes/po_class.inc");

//----------------------------------------------------------------------------------------------------

print_po();

//----------------------------------------------------------------------------------------------------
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
   	
   	$result = db_query($sql, "The order cannot be retrieved");
    return db_fetch($result);
}

//Comment::YIS::Modified::4122014::Added packages
function get_po_details($order_no)
{
    $sql = "SELECT ".TB_PREF."purch_order_details.*, units, packages, item_size, ".TB_PREF."stock_category.description AS category_description
		FROM ".TB_PREF."stock_category, ".TB_PREF."purch_order_details
		LEFT JOIN ".TB_PREF."stock_master
		ON ".TB_PREF."purch_order_details.item_code=".TB_PREF."stock_master.stock_id
		WHERE order_no =".db_escape($order_no). " and ".TB_PREF."stock_category.category_id=".TB_PREF."stock_master.category_id";
    $sql .= " ORDER BY po_detail_item";
    
    return db_query($sql, "Retreive order Line Items");
}


function print_po()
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
	$cols = array(4, 60, 225, 300, 350, 400, 480, 515);

	// $headers in doctext.inc
	$aligns = array('left',	'left',	'right', 'right', 'left', 'right', 'right');

	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');
	//HSN Size
	$hsnsize = get_company_pref('hsn_size');
	//Show HSN on sales reports
	$show_hsn = get_company_pref('show_purchase_hsn');
	$hsn = '';
	

	if ($email == 0)
		$rep = new FrontReport(_('PURCHASE ORDER'), "PurchaseOrderBulk", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

	for ($i = $from; $i <= $to; $i++)
	{
		$myrow = get_po($i);
		$cart = new purch_order();
		$cart->trans_type = ST_PURCHORDER;
		$cart->order_no = $i;
		read_po($i, $cart);
		
		$baccount = get_default_bank_account($cart->curr_code);
		$params['bankaccount'] = $baccount['id'];

		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			$rep->title = _('PURCHASE ORDER');
			$rep->filename = "PurchaseOrder" . $i . ".pdf";
		}
		$rep->SetHeaderType('Purchase_Header2_Detail');
		
		$rep->currency = $cur;
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);

		$contacts = get_supplier_contacts($cart->supplier_id, 'order');
		$rep->SetCommonData($myrow, null, $myrow, $baccount, ST_PURCHORDER, $contacts);
		$rep->NewPage();

		$SubTotal = 0;
		$items = $prices = array();

		$current_category = "";
		
		$currentrow = 0;
		$nextrow = 0;
		
		$start = true;
		
		foreach ($cart->line_items as $line){
		    if (!$start)
		    {
		      $rep->NewPage();//Print each line item in a new page
		    } else {
		      $start = false;
		    }
		            
		    $hsn = '';
		    $item_info = get_item_short_info($line->stock_id);
		    if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
		        $hsn = "(HSN:";
		        $hsn .= substr($item_info[hscode], 0, $hsnsize);
		        $hsn .= ")";
		    }
		    
		    $Net = round2(($line->price * $line->quantity), user_price_dec());
		    $prices[] = $Net;
		    $items[] = $line->stock_id;
		    
		    if ($current_category != $item_info['category']) {
		        $rep->Font('bold');
		        $rep->fontSize += 2;
		        $rep->TextColLines(0, 5, htmlspecialchars_decode($item_info['category']) . $hsn, -2);
		        $rep->fontSize -= 2;
		        //$rep->NewLine(1);
		        $current_category = $item_info['category'];
		    }
		    $rep->Font();
		    
		    $SubTotal += $Net;
		    $dec2 = 0;
		    $DisplayPrice = price_decimal_format($line->price,$dec2);
		    $DisplayQty = number_format2($line->quantity,get_qty_dec($line->stock_id));
		    $DisplayNet = formatInIndianStyle($Net);
		    $currentrow = $rep->row;
		    
		    $description = '';
		    $description = $item_info['description'];
            $rep->TextColLines(0, 3, 
                    strtoupper(htmlspecialchars_decode($description)), - 2);
            
            if ($line->unit_weight > 0)
            {
                $DisplayWeight = price_decimal_format($line->price,$dec2);
                $rep->TextCol(0, 3, "Weight : " . $DisplayWeight . " Kg", - 2);
                $rep->NewLine(1);
            }
            
            $nextrow = $rep->row;
            $rep->row = $currentrow;
            $rep->TextCol(3, 4, $DisplayQty, - 2);
            $rep->TextCol(4, 5, " " . $item_info['units'], - 2);

            if ($line->price > 0)
            {
                $rep->TextCol(5, 6, $DisplayPrice, - 2);
                $rep->TextCol(6, 7, $DisplayNet, - 2);
            }
            $rep->row = $nextrow;
            $rep->TextColLines(0, 5, $line->line_comments, - 2);
            $rep->NewLine(1);

            $img_height = 200;
            /*
             * Now print the image of the product if available
             */
            $image = company_path(). "/images/" . item_img_name($line->stock_id) . ".jpg";
            if (file_exists($image))
            {
                $rep->AddImage($image, $rep->cols[0], $rep->row - $img_height, 0, $img_height);
                $rep->row -= $img_height;
                $rep->NewLine();
            }
		}
		// -----------------------------------------------------------------------
		
		if ($cart->Comments != "")
		{
			$rep->NewLine();
			$rep->TextColLines(1, 5, $cart->Comments, -2);
		}
		
		
		if ($SubTotal > 0)
		{
    		$DisplaySubTot = formatInIndianStyle($SubTotal);
    		$rep->row = $rep->bottomMargin + (22 * $rep->lineHeight);
    		$doctype = ST_PURCHORDER;
    		$rep->TextCol(1, 5, _("                                        " . "Sub-total"), -2);
    		$rep->TextCol(6, 7,	$DisplaySubTot, -2);
    		$rep->NewLine();
    		
    		$tax_items = get_tax_for_items($items, $prices, 0, $cart->tax_group_id, $cart->tax_included,  null);
    		
    		$first = true;
    		foreach($tax_items as $tax_item)
    		{
    			if ($tax_item['Value'] == 0)
    				continue;
    			//$DisplayTax = number_format2($tax_item['Value'], $dec);
    			$DisplayTax = formatInIndianStyle($tax_item['Value']);
    
    			$tax_type_name = $tax_item['tax_type_name'];
    
    			if ($cart->tax_included)
    			{
    				if (isset($alternative_tax_include_on_docs) && $alternative_tax_include_on_docs == 1)
    				{
    					if ($first)
    					{
    						$rep->TextCol(1, 5, _("                                        Total Tax Excluded"), -2);
    						//$rep->TextCol(6, 7,	number_format2($sign*$tax_item['net_amount'], $dec), -2);
    						$rep->TextCol(6, 7,	formatInIndianStyle($sign*$tax_item['net_amount']), -2);
    						$rep->NewLine();
    					}
    					$rep->TextCol(1, 5, "                                        " . $tax_type_name, -2);
    					$rep->TextCol(6, 7,	$DisplayTax, -2);
    					$first = false;
    				}
    				else
    					$rep->TextCol(1, 5, _("Included") . " " . $tax_type_name . _("Amount") . ": " . $DisplayTax, -2);
    			}
    			else
    			{
    				$SubTotal += $tax_item['Value'];
    				$rep->TextCol(1, 5, "                                        " . $tax_type_name, -2);
    				$rep->TextCol(6, 7,	$DisplayTax, -2);
    			}
    			$rep->NewLine();
    		}
		}
		if ($myrow["service_charge"] > 0)
		{
			$rep->NewLine();
			$DisplayServiceCharge = price_format($cart->service_charge);
			$rep->TextCol(1, 5, _("                                        " . "Less Service Charge"), - 2);
			$rep->TextCol(6, 7,	$DisplayServiceCharge, -2);
		}
		if ($myrow["passing_charge"] > 0)
		{
			$rep->NewLine();
			$DisplayPassingCharge = price_format($cart->passing_charge);
			$rep->TextCol(1, 5, _("                                        " . "Less Landing/Passing Charge"), - 2);
			$rep->TextCol(6, 7,	$DisplayPassingCharge, -2);
		}
		
		$rep->NewLine();
		$DisplayTotal = formatInIndianStyle(round($SubTotal - $cart->service_charge - $cart->passing_charge));
		
		if ($SubTotal > 0)
		{
    		$rep->Font('bold');
    		$rep->TextCol(1, 5, _("                                        " . "TOTAL PO Value"), - 2);
    		$rep->TextCol(6, 7,	$DisplayTotal, -2);
    		
            $words = no_to_words(round($SubTotal  - $cart->service_charge - $cart->passing_charge));
    		if ($words != "")
    		{
    			$rep->NewLine(1);
    			//Remove the last &
    			if (substr(trim($words), -1) == "&")
    				$words = substr($words, 0, strlen(trim($words)) - 1);
    			$rep->TextColLines(0, 4, "In Words: " . $cart->curr_code . ":" . ucfirst($words) . "only", -2);
    		}
		}
		
		$rep->Font();
		if ($email == 1)
		{
		    //$myrow['DebtorName'] = $cart->supplier_name;
			if ($cart->reference == "") $cart->reference = $cart->order_no;
			$rep->End($email);
		}
	}
	if ($email == 0)
		$rep->End();
}

?>