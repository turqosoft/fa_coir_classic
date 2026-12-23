<?php
/**********************************************************************
 22082017::Ticket#350: New Purchase Order and Service Order report with malayalam titles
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

include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");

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
   	
   error_log(sprintf(_("YIS::rep410.php::get_so()::SQL#***:: %s "), $sql));
   	$result = db_query($sql, "The order cannot be retrieved");
    return db_fetch($result);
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
    
    $cols = array(4, 60, 280, 355, 418, 488);
    $aligns = array('left',	'left',	'left', 'right', 'right', 'right');
    $params = array('comments' => $comments);
    $cur = get_company_Pref('curr_default');
    $hsnsize = get_company_pref('hsn_size');//HSN Size
    $show_hsn = get_company_pref('show_purchase_hsn');//Show HSN on sales reports
    $hsn = '';
    
    if ($email == 0)
    {
        $rep = new FrontReport(_('PURCHASE ORDER'), "PurchaseOrderBulk", user_pagesize(), 9, $orientation);
    }
    if ($orientation == 'L')
    {
        recalculate_cols($cols);
    }
    
    for ($i = $from; $i <= $to; $i++)
    {
        $myrow = get_so($i);
        $cart = new service_order();
        
        $cart->trans_type = ST_SERVICEORDER;
        $cart->order_no = $i;
        read_so($i, $cart);
        
        $baccount = get_default_bank_account($cart->curr_code);
        $params['bankaccount'] = $baccount['id'];
        
        if ($email == 1)
        {
            $rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
            $rep->title = _('PURCHASE ORDER');
            $rep->filename = "ServiceOrder" . $i . ".pdf";
        }
        
        $rep->SetHeaderType('Uccoir_Header2');
        //$rep->SetHeaderType('Purchase_Header2');
        
        $rep->currency = $cur;
        $rep->Font();
        $rep->Info($params, $cols, null, $aligns);
        $contacts = get_supplier_contacts($cart->supplier_id, 'order');
        $rep->SetCommonData($myrow, null, $myrow, $baccount, ST_SERVICEORDER, $contacts);
        $rep->NewPage();
        $SubTotal = 0;
        $items = $prices = array();
        
        $current_category = "";
        
        $currentrow = 0;
        $nextrow = 0;
        
        $current_line_comments = '';
        
        foreach ($cart->line_items as $line)
        {
            if ($current_line_comments == '')
                $current_line_comments = $line->comments;
            if ($line->comments != $current_line_comments)
            {
                if ($current_line_comments!= "")
                {
                    //$rep->NewLine(1);
                    $commentList = preg_split("/\\r\\n|\\r|\\n/", $current_line_comments);
                    foreach($commentList as $commentLine) {
                        $commentLine = trim(htmlspecialchars_decode($commentLine));
                        if ($rep->row < $rep->bottomMargin + (19 * $rep->lineHeight))
                        {
                            $rep->NewPage();
                        }
                        
                        $comment = explode(":", $commentLine);
                        
                        error_log(sprintf(_("@@@@@@@YIS::rep4101.php::print_so()::Comment:: %s "), $comment[0]));
                        
                        if ($comment[0] == "Warp")
                        {
                            $rep->TextColLines(0, 3, "Warp1:", -2);
                        } else {
                            $rep->TextColLines(0, 3, $commentLine, -2);
                        }
                    }
                    
                    $rep->NewLine(2);
                }
            }
            
            
            $hsn = '';
            $item_info = get_item_short_info($line->stock_id);
            // 		    if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {//Get the SAC code associated with the service for this item instead
            // 		        $hsn = "(HSN:";
            // 		        $hsn .= substr($item_info[hscode], 0, $hsnsize);
            // 		        $hsn .= ")";
            // 		    }
            
            //$Net = round2(($line->price * $line->quantity), user_price_dec());
            $Net= round2(get_item_line_price_total($line->stock_id, $line->quantity, $line->price), user_price_dec());
            $prices[] = $Net;
            $items[] = $line->stock_id;
            
            if ($current_category != $item_info['category'])
            {
                $rep->fontSize += 3;
                $rep->Font('bold');
                $rep->TextColLines(0, 5, htmlspecialchars_decode(strtoupper($item_info['category'])) . $hsn, -2);
                $current_category = $item_info['category'];
                $rep->fontSize -= 3;
                $rep->NewLine();
            }
            $rep->Font();
            
            $SubTotal += $Net;
            $dec2 = 0;
            $DisplayPrice = price_decimal_format($line->price,$dec2);
            $DisplayQty = number_format2($line->quantity,get_qty_dec($line->stock_id));
            $DisplayWeightQty = number_format2($line->unit_weight,get_qty_dec($line->stock_id));
            
            $DisplayNet = formatInIndianStyle($Net);
            $currentrow = $rep->row;
            
            $description = '';
            $description = $item_info['description'];
            
            $rep->Font('bold');
            $rep->TextColLines(0, 2, strtoupper(htmlspecialchars_decode($description)), - 2);
            $rep->Font();
            
            $nextrow = $rep->row;
            $rep->row = $currentrow;
            
            if ($DisplayWeightQty > 0)
            {
                $rep->TextCol(2, 3,	$DisplayWeightQty. "Kg", -2);
            }
            $rep->TextCol(3, 4, $DisplayQty . " " . $line->units, - 2);
            //$rep->TextCol(4, 5, $DisplayPrice . "/" . $item_info['units'] . " ", - 2);
            $rep->TextCol(4, 5,	$DisplayPrice . "/" . get_item_service_rate_uom($line->stock_id). " ", -2);
            
            $rep->TextCol(5, 6, $DisplayNet, - 2);
            
            $rep->row = $nextrow;
            $rep->NewLine();
            
//             $rep->TextColLines(0, 3,	"Warp   : " . $line->item_warp, -2);
//             $rep->TextColLines(0, 3,	"Weft   : " . $line->item_weft, -2);
//             $rep->TextColLines(0, 3,	"Weight : " . $line->item_unit_weight, -2);
            
            
            //$rep->NewLine(2);
            if ($rep->row < $rep->bottomMargin + (19 * $rep->lineHeight))
                $rep->NewPage();
        }
        
        
        /*
         * Print the line comments for the last line item.
         */
        if ($current_line_comments!= "")
        {
            //$rep->NewLine();
            $commentList = preg_split("/\\r\\n|\\r|\\n/", $current_line_comments);
            foreach($commentList as $commentLine) {
                $commentLine = trim(htmlspecialchars_decode($commentLine));
                if ($rep->row < $rep->bottomMargin + (19 * $rep->lineHeight))
                    $rep->NewPage();
                   // $rep->TextColLines(0, 3, $commentLine, -2);
                    
                    $comment = explode(":", $commentLine);
                    
                    error_log(sprintf(_("@@@@@@@YIS::rep4101.php::print_so()::Comment:: %s "), $comment[0]));
                    
                    if ($comment[0] == "Warp")
                    {
                        $image = company_path(). "/images/" . "warp" . ".jpg";
                        if (file_exists($image))
                        {
                            $rep->AddImage($image, $rep->cols[1], $rep->row - $img_height, 0, $img_height);
                        }
                        $rep->TextColLines(1, 3, $comment[1], -2);
                        //$rep->TextColLines(0, 3, "Warp:" . $comment[1], -2);
                        $rep->SetFont($currentfont, '', 10);
                    } else {
                        $rep->TextColLines(0, 3, $commentLine, -2);
                    }
                    
            }
        }
        
        
        if ($cart->Comments != "")
        {
            $rep->NewLine();
            $commentList = preg_split("/\\r\\n|\\r|\\n/", $cart->Comments);
            foreach($commentList as $commentLine) {
                $commentLine = trim(htmlspecialchars_decode($commentLine));
                if ($rep->row < $rep->bottomMargin + (19 * $rep->lineHeight))
                    $rep->NewPage();
                    $rep->TextColLines(1, 5, $commentLine, -2);
            }
        }
        $DisplaySubTot = formatInIndianStyle($SubTotal);
        $rep->row = $rep->bottomMargin + (19 * $rep->lineHeight);
        $doctype = ST_SERVICEORDER;
        
        $rep->NewLine();
        $DisplayTotal = formatInIndianStyle(round($SubTotal));
        $rep->Font('bold');
        $rep->TextCol(1, 5, _("TOTAL PO Value"), - 2);
        $rep->TextCol(5, 6,	$DisplayTotal, -2);
        
        $words = no_to_words(round($SubTotal));
        if ($words != "")
        {
            $rep->NewLine(1);
            //Remove the last &
            if (substr(trim($words), -1) == "&")
                $words = substr($words, 0, strlen(trim($words)) - 1);
                $rep->TextColLines(0, 4, "In Words: " . $cart->curr_code. ":" . ucfirst($words) . "only", -2);
        }
        
        $rep->Font();
        if ($email == 1)
        {
            //$myrow['DebtorName'] = $myrow['supp_name'];
            
            if ($cart->reference== "")
                $cart->reference = $cart->order_no;
                $rep->End($email);
        }
        
        
        
    }
    
    if ($email == 0)
    {
        $rep->End();
    }
        
            
}

?>