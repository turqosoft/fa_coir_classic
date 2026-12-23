<?php
/**********************************************************************
 YIS::Added::26092017::Print Service order detail with Material list
 12122017::Ticket#484: Service Order Report Enhancement - Material planning details
 02012018::Ticket#529: New Custom Service Order Report
 07042019::Ticket#4:Overlapping lines in Service Order Summary report
 ***********************************************************************/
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

include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");


//----------------------------------------------------------------------------------------------------

print_so();

//----------------------------------------------------------------------------------------------------
function get_so($order_no)
{
   	$sql = "SELECT ".TB_PREF."service_orders.*, ".TB_PREF."suppliers.supp_name,  "
   		.TB_PREF."suppliers.supp_account_no,".TB_PREF."suppliers.tax_included,".TB_PREF."suppliers.gst_no AS tax_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."suppliers.payment_terms, ".TB_PREF."locations.location_name,
   		".TB_PREF."suppliers.address, ".TB_PREF."suppliers.contact, ".TB_PREF."suppliers.tax_group_id
		FROM ".TB_PREF."service_orders, ".TB_PREF."suppliers, ".TB_PREF."locations
		WHERE ".TB_PREF."service_orders.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = into_stock_location
		AND ".TB_PREF."service_orders.order_no = ".db_escape($order_no);
   	
   //error_log(sprintf(_("YIS::rep410.php::get_so()::SQL#***:: %s "), $sql));
   	$result = db_query($sql, "The order cannot be retrieved");
    return db_fetch($result);
}

//Comment::YIS::Modified::4122014::Added packages
//06042017::Ticket#238-Added item_size, item_base, item_color
function get_so_details($order_no)
{
	$sql = "SELECT ".TB_PREF."service_order_details.*, units, packages, item_size, item_color, item_base, ".TB_PREF."stock_category.description AS category_description
		FROM ".TB_PREF."stock_category, ".TB_PREF."service_order_details
		LEFT JOIN ".TB_PREF."stock_master
		ON ".TB_PREF."service_order_details.item_code=".TB_PREF."stock_master.stock_id
		WHERE order_no =".db_escape($order_no). " and ".TB_PREF."stock_category.category_id=".TB_PREF."stock_master.category_id";
	$sql .= " ORDER BY so_detail_item";
	//error_log(sprintf(_("YIS::rep410.php::get_so_details()::SQL#***:: %s "), $sql));
	return db_query($sql, "Retreive order Line Items");
}

function print_so()
{
	global $path_to_root, $show_po_item_codes;

	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$email = $_POST['PARAM_2'];
	$comments = $_POST['PARAM_3'];
	$orientation = $_POST['PARAM_4'];
	
	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec();

	//$this->headers = array(_("Code"), _("Item Description"), _("No. & Package"), _("Quantity"), _("Rate"),  _("Amount(". $this->currency . ")"));
	//$cols = array(4, 60, 225, 300, 350, 400, 480, 515); //Original
	$cols = array(4, 60, 280, 355, 418, 488);

	// $headers in doctext.inc
	//$aligns = array('left',	'left',	'right', 'right', 'left', 'right', 'right');//Original
	$aligns = array('left',	'left',	'left', 'right', 'right', 'right');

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
		$myrow = get_so($i);
		$baccount = get_default_bank_account($myrow['curr_code']);
		$params['bankaccount'] = $baccount['id'];

		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			$rep->title = _('PURCHASE ORDER');
			$rep->filename = "ServiceOrder" . $i . ".pdf";
		}
		
		//$rep->SetHeaderType('Uccoir_Header2');
		$rep->SetHeaderType('Uccoir_Header3');
		
		$rep->currency = $cur;
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);
		$contacts = get_supplier_contacts($myrow['supplier_id'], 'order');
		$rep->SetCommonData($myrow, null, $myrow, $baccount, ST_SERVICEORDER, $contacts);
		$rep->NewPage();
		$result = get_so_details($i);
		$SubTotal = 0;
		$items = $prices = array();

		$current_category = "";//Comment::YIS::Added::20112013::Add Category description to Quote PDF reports
		
		$currentrow = 0;
		$nextrow = 0;
		$start = true;
		
		while ($myrow2=db_fetch($result))
		{
		    $quantity_ordered = 0;
		    $hsn = '';
		    $item_info = get_item_short_info($myrow2['item_code']);
		    if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
		        $hsn = "(HSN:";
		        $hsn .= substr($item_info[hscode], 0, $hsnsize);
		        $hsn .= ")";
		    }
		    
			//$Net = round2(($myrow2["unit_service_price"] * $myrow2["quantity_ordered"]), user_price_dec());
			$Net= round2(get_item_line_price_total($myrow2['item_code'], $myrow2["quantity_ordered"], $myrow2["unit_service_price"]), user_price_dec());
			$quantity_ordered = $myrow2["quantity_ordered"];
			
			if ($rep->row < $rep->bottomMargin + (19 * $rep->lineHeight))
			    $rep->NewPage();
			    
			$prices[] = $Net;
			$items[] = $myrow2['item_code'];
				if ($current_category != $myrow2['category_description']) {
				    $rep->fontSize += 3;
					$rep->Font('bold');
					$rep->TextColLines(0, 5, htmlspecialchars_decode($myrow2['category_description']) . $hsn, -2);
					$current_category = $myrow2['category_description'];
					$rep->fontSize -= 3;
					$rep->Font();
				}
				
			$SubTotal += $Net;
			$dec2 = 0;
			$DisplayPrice = price_decimal_format($myrow2["unit_service_price"],$dec2);
			$DisplayQty = number_format2($myrow2["quantity_ordered"],get_qty_dec($myrow2['item_code']));
			//$DisplayNet = formatInIndianStyle($Net);
			$DisplayNet= number_format2($Net,get_qty_dec($myrow2['item_code']));
			$DisplayWeightQty = number_format2($myrow2["unit_weight_ordered"],get_qty_dec($myrow2['item_code']));
			
			//$rep->TextCol(0, 1,	$myrow2['item_code'], -2);
			$currentrow = $rep->row;
				
			$description = '';
			$description = $myrow2['description'];
			
			if ($rep->row < $rep->bottomMargin + (19 * $rep->lineHeight))
			    $rep->NewPage();
				
			$rep->TextColLines(0, 2, strtoupper(htmlspecialchars_decode($description)), -2);
			$nextrow = $rep->row;
			
			$rep->row = $currentrow;
			
// 			$pkgs = $myrow2['packages'];
// 			if ($myrow2['pkg_quantity_ordered'] > 1)
// 			    $pkgs .= "s";
// 			$rep->TextCol(2, 3,	$myrow2['pkg_quantity_ordered'] . " " . strtoupper($pkgs), -2);
			
            if ($DisplayWeightQty > 0)
                $rep->TextCol(2, 3,	$DisplayWeightQty. "Kg", -2);
			
			//$rep->TextCol(3, 4,	$DisplayQty . " ", -2);
			$rep->TextCol(3, 4,	$DisplayQty . " " . $myrow2['units'], -2);
			
			//$rep->TextCol(4, 5,	" " . $myrow2['units'], -2);
			//$rep->TextCol(4, 5,	$DisplayPrice . "/" . $myrow2['units'] . " ", -2);
			if ($DisplayPrice > 0)
			{
			     $rep->TextCol(4, 5,	$DisplayPrice . "/" . get_item_service_rate_uom($myrow2['item_code']). " ", -2);
			
			     $rep->TextCol(5, 6,	$DisplayNet, -2);
			}
			
			//Print Item size
			
			$rep->row = $nextrow;
			//$rep->NewLine();
			//$rep->TextColLines(0, 3, "Size: " . $myrow2['item_size'] . "(" . $item_info['m_size'] . " " . $item_info['m_units'] . ")", -2);
			
			$current_line_comments = $myrow2['comments'];
// 			if ($current_line_comments != "")
// 			{
// 			    $print_comment = false;
// 			    $commentList = preg_split("/\\r\\n|\\r|\\n/", $current_line_comments);
// 			    foreach($commentList as $commentLine) 
// 			    {
// 			        $commentLine = trim(htmlspecialchars_decode($commentLine));
// 			        $comment = explode(":", $commentLine);
// 			        if (strtoupper($comment[0]) == "WARP")
// 			        {
// 			            if (strlen(trim($comment[1])) > 0)
// 			            {
// 			                $print_comment = true;
// 			            }
// 			            $comment_key = "Warp:";
// 			        } else if (strtoupper($comment[0]) == "WEFT"){
// 			            $comment_key = "Weft:";
// 			        }  else if (strtoupper($comment[0]) == "WEIGHT"){
// 			            $comment_key = "Weight:";
// 			        } else {
// 			            $comment_key = $comment[0];
// 			        }
			        
// 			        if ($print_comment == true)
// 			        {
// 			            $rep->NewLine(1.5);
// 			            if (strtoupper($comment[0]) == "WARP")
// 			            {
// 			                 $name_image = company_path() . "/images/" . "warp.png";
// 			                 $rep->addPngFromFile($name_image, $ccol+45, $rep->row-5, 25, 15);
// 			                 $rep->TextCol(1, 3,	htmlspecialchars_decode($comment[1]), -2);
// 			            }
// 			            else if (strtoupper($comment[0]) == "WEFT")
// 			            {
// 			                $name_image = company_path() . "/images/" . "weft.png";
// 			                $rep->addPngFromFile($name_image, $ccol+45, $rep->row-5, 25, 15);
// 			                $rep->TextCol(1, 2,	htmlspecialchars_decode($comment[1]), -2);
// 			            }
// 			            else if (strtoupper($comment[0]) == "WEIGHT")
// 			            {
// 			                $name_image = company_path() . "/images/" . "weight.png";
// 			                $rep->addPngFromFile($name_image, $ccol+45, $rep->row-5, 25, 15);
// 			                $rep->TextCol(1, 3,	htmlspecialchars_decode($comment[1]), -2);
// 			            } else {
// 			                $rep->TextCol(0, 3,	" " . htmlspecialchars_decode($comment_key) . " " . htmlspecialchars_decode($comment[1]), -2);
// 			            }
// 			        }
// 			    }
// 			}
// 			$rep->NewLine();
		}
		
		/*
		 * Uncomment this if Actual material requirements needs to be displayed
		 */
// 		$rep->NewLine();
// 		$rep->fontSize += 3;
// 		$rep->Font('bold');
// 		$rep->TextCol(0, 5,	"Material Requirements", -2);
// 		$rep->fontSize -= 3;
// 		$rep->Font();
// 		$rep->NewLine();
		
// 		//Print material requirement for the whole order
// 		$service_order = new service_order();
// 		read_so($i, $service_order);
// 		$material_list = $service_order->get_material_requirements();
		
// 		//Iterate through material list array and print the information
// 		foreach ($material_list as $key => $value)
// 		{
//             $currow = $rep->row;
//             $item = get_item($value['component']);
//             $rep->TextColLines(0, 2, strtoupper(htmlspecialchars_decode($item['description'])), -2);
// 		    $rep->row = $currow;
		    
// 		    if ($item['units'] != "Kg")
// 		      $rep->TextCol(2, 3,	$value['weight']. "Kg ", -2);
// 		    $rep->TextCol(3, 4,	$value['quantity']. " " . $item['units'] . "  ", -2);
// 		    $rep->NewLine();
// 		}
		
        if ($rep->row < $rep->bottomMargin + (22 * $rep->lineHeight))
            $rep->NewPage();
    
		if ($myrow['comments'] != "")
		{
		    $rep->NewLine();
		    $rep->TextColLines(1, 5, $myrow['comments'], -2);
		}
		
		
		$rep->NewLine();
		if ($rep->row < $rep->bottomMargin + (22 * $rep->lineHeight))
		    $rep->NewPage();
		    
		$rep->fontSize += 3;
		$rep->Font('bold');
		$rep->TextCol(0, 5,	"Material Issue", -2);
		$rep->fontSize -= 3;
		$rep->Font();
		$rep->NewLine();
		
		$so_issues = get_service_order_issue_summary($i);
		$count = 0;
		while ($so_issues_items = db_fetch($so_issues))
		{
		    if ($rep->row < $rep->bottomMargin + (22 * $rep->lineHeight))
		        $rep->NewPage();
		        
		    $count++;
// 		    $rep->row  = $tmprow;
// 		    $currow = $rep->row;
		    $item = get_item($so_issues_items['stock_id']);
// 		    $rep->TextColLines(0, 2, $count . ". " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
// 		    $tmprow = $rep->row;
// 		    $rep->row = $currow;
		    if ($item['units'] != "Kg")
		        $rep->TextCol(2, 3,	round($so_issues_items['total_wht_issued']). "Kg ", -2);
		    $rep->TextCol(3, 4,	round($so_issues_items['total_qty_issued']). " " . $item['units'] . "  ", -2);
		    //$rep->NewLine();
		    $rep->TextColLines(0, 2, $count . ". " . strtoupper(htmlspecialchars_decode($item['description'])), -2);
		}
		
		if ($rep->row <= $rep->bottomMargin + (22 * $rep->lineHeight))
		    $rep->NewPage();
		    
		$rep->row = $rep->bottomMargin + (22 * $rep->lineHeight);
		$doctype = ST_SERVICEORDER;
		
		$DisplaySubTotal = formatInIndianStyle($SubTotal);//Comment::YIS::Added::23112014::Format number in Indian style
		
		$rep->Font('bold');
		$rep->TextCol(2, 5, _("Sub Total"), - 2);
		$rep->TextCol(5, 6,	$DisplaySubTotal, -2);
		$rep->NewLine();
		
		//Tax and Total starts here
		
		$tax_items = get_tax_for_items($items, $prices, 0,
		        $myrow['tax_group_id'], $myrow['tax_included'],  null);
		$first = true;
		foreach($tax_items as $tax_item)
		{
		    if ($tax_item['Value'] == 0)
		        continue;
		        //$DisplayTax = number_format2($tax_item['Value'], $dec);
		        $DisplayTax = formatInIndianStyle($tax_item['Value']);
		        
		        $tax_type_name = $tax_item['tax_type_name'];
		        
		        if ($myrow['tax_included'])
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
		                $rep->TextCol(2, 5, $tax_type_name, -2);
		                $rep->TextCol(5, 6,	$DisplayTax, -2);
		                $first = false;
		            }
		            else
		                $rep->TextCol(1, 5, _("Included") . " " . $tax_type_name . _("Amount") . ": " . $DisplayTax, -2);
		        }
		        else
		        {
		            $SubTotal += $tax_item['Value'];
		            $rep->TextCol(2, 5, $tax_type_name, -2);
		            $rep->TextCol(5, 6,	$DisplayTax, -2);
		        }
		        $rep->NewLine();
		}
		
		//$DisplayTotal = number_format2($SubTotal, $dec);
		
		//YIS::Added::04082016::#60 - Additional charges
		if ($myrow["service_charge"] > 0)
		{
		    $rep->NewLine();
		    $DisplayServiceCharge = price_format($myrow["service_charge"]);
		    $rep->TextCol(2, 5, _("Less Service Charge"), - 2);
		    $rep->TextCol(5, 6,	$DisplayServiceCharge, -2);
		}
		if ($myrow["passing_charge"] > 0)
		{
		    $rep->NewLine();
		    $DisplayPassingCharge = price_format($myrow["passing_charge"]);
		    $rep->TextCol(2, 5, _("Less Landing/Passing Charge"), - 2);
		    $rep->TextCol(5, 6,	$DisplayPassingCharge, -2);
		}
		
		$rep->NewLine();
		
		$DisplayTotal = formatInIndianStyle(round($SubTotal - $myrow["service_charge"] - $myrow["passing_charge"]));//Comment::YIS::Added::23112014::Format number in Indian style
		if ($DisplayTotal > 0)
		{
        		//YIS::Modified::04082016::#60 Additional charges
        		$rep->Font('bold');
        		$rep->TextCol(2, 5, _("TOTAL PO Value(Rounded)"), - 2);
        		$rep->TextCol(5, 6,	$DisplayTotal, -2);
        		//		$words = price_in_words($SubTotal, ST_PURCHORDER);
        		//		if ($words != "")
        		    //		{
        		//			$rep->NewLine(1);
        		//			$rep->TextCol(1, 7, $myrow['curr_code'] . ": " . $words, - 2);
        		//		}
        		
        		//Added by YIS
        		$words = no_to_words(round($SubTotal  - $myrow["service_charge"] - $myrow["passing_charge"]));
        		if ($words != "")
        		{
        		    $rep->NewLine(1);
        		    //Remove the last &
        		    if (substr(trim($words), -1) == "&")
        		        $words = substr($words, 0, strlen(trim($words)) - 1);
        		        //$rep->TextCol(0, 7, "In Words: Rupees " . $words . "only", - 2);//Comment::YIS::Added::091182013
        		        //Comment::YIS::Updated::04122014
        		        $rep->TextColLines(0, 4, "In Words: " . $myrow['curr_code'] . ":" . ucfirst($words) . "only", -2);
        		}
		}//if ($DisplayTotal > 0)
		//Tax and total ends here
		
		$rep->Font();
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