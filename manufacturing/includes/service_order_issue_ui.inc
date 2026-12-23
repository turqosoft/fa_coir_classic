<?php
/**********************************************************************
 YIS::Added::25022017
 10032017::Use Dimension Units to auto calculate quantity required and wastage option
 29072017::Ticket#361:: Capture item weight in Service Order Transactions
 11102017::Ticket#442: Show consolidated view of issued items in Service Order issue - NEW
 12102017::Ticket#427: Service Order Issue - Add wastage & Round values
 02012018::Ticket#530: Show wastage % in Issued item list
 18012018::Ticket#558: Ability to modify service order issues
 26092018::Ticket#869: Handle supplier stock v2 - Popup to show supplier item stock
 ***********************************************************************/

function issue_so_options_controls()
{
    global $Refs;

    echo "<br>";
    start_table();
    ref_row(_("Reference:"), 'ref', '', $Refs->get_next(ST_SOISSUE));

    if (!isset($_POST['IssueType']))
        $_POST['IssueType'] = 0;

        yesno_list_row(_("Type:"), 'IssueType', $_POST['IssueType'],
                _("Return Items to Location"), _("Issue Items to Service order"));

        locations_list_row(_("From Location:"), 'Location');
        workcenter_list_row(_("To Work Centre:"), 'WorkCentre');

        date_row(_("Issue Date:"), 'date_');

        textarea_row(_("Memo"), 'memo_', null, 50, 3);

        end_table(1);
}

//29072017::Ticket#361:: Capture item weight in Service Order Transactions
function add_to_so_issue(&$order, $new_item, $new_item_qty, $standard_cost, $wastage=0, $unit_weight=0)
{
    if ($order->find_cart_item($new_item))
        display_error(_("For Part :") . $new_item . " " . "This item is already on this issue.  You can change the quantity issued of the existing line if necessary.");
    else
        $order->add_to_cart (count($order->line_items), $new_item, $new_item_qty, 0, $standard_cost, "", $wastage, $unit_weight);
}

//11102017::Ticket#442: Show consolidated view of issued items in Service Order issue - NEW
function display_so_items_current_issues_summary($title) {
    display_heading($title);
    if ($_SESSION['selected_so_detail_item_issue'])
    {
        $so_item_info = get_so_item($_SESSION['selected_so_detail_item_issue']);
        //Item in service order
        $so_order = $so_item_info["order_no"];
        
        $current_issues = get_service_order_additional_issues_summary($so_order, $_SESSION['selected_so_detail_item_issue']);
        
        div_start('current_issue_table');
        
        start_table(TABLESTYLE, "width=100% colspan=7");
        $th = array(_("Category"), _("Item"), _("Quantity"), _("Unit"), _("Weight(Kg)"));
        if ( count($order->line_items)) $th[] = '';
        
        table_header($th);
        $k = 0;  //row colour counter
        while ($issue_item = db_fetch($current_issues)) {
            start_row();
            label_cell($issue_item["category"]);
            label_cell("(".$issue_item["stock_id"].")".$issue_item["description"]);
            qty_cell($issue_item["issued_qty"]);
            label_cell($issue_item["units"]);
            qty_cell($issue_item["issued_weight"]);
            end_row();
        }
        end_table();
        div_end();
    }
}

//28032017::Show current issues associated with service order items
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
//11102017::Ticket#442: Show consolidated view of issued items in Service Order issue - Do not use this, Use the summary view
//16102017::Ticket#427: Service Order Issue - Add wastage & Round values
//19122017::Ticket#504: Restructure Issue Items to service order screen
//02012018::Ticket#530: Show wastage % in Issued item list
function display_so_items_current_issues($order_no, $title) {
    //Get information about the currently selected so detai item
    display_heading($title);
    if ($order_no) {
       // $so_item_info = get_so_item($_SESSION['selected_so_detail_item_issue']);
        $so_item_info = get_so_item_details($order_no);
        
        div_start('current_issue_table');
        
        start_table(TABLESTYLE, "width=100% colspan=7");
        $th = array(_("Issue#"), _("Reference"), _("Issue Date"), _("Location"), _("For Item"), _("Category"), _("Issue Item"), _("Issued Quantity"), _("Wastage %"), _("Quantity"), _("Delivered Quantity"), _("Unit"), _("Issued Weight(Kg)"),  _("Wastage %"), _("Weight(Kg)"),  _(" Delivered (Kg)"));
        if ( count($order->line_items)) $th[] = '';
        
        //table_header($th);
        $k = 0;  //row colour counter
        
        while ($so_item=db_fetch($so_item_info))
        {
            
            $current_issues = get_service_order_additional_issues($order_no, $so_item['so_detail_item']);
            
            if (db_num_rows($current_issues) > 0)
            {
                table_header($th);
            }
            
            while ($issue_item = db_fetch($current_issues)) {
                start_row();
                label_cell($issue_item["issue_no"]);
                label_cell($issue_item["reference"]);
                label_cell(sql2date($issue_item["issue_date"]));
                label_cell(get_location_name($issue_item["loc_code"]));
                
                //label_cell(($issue_item["qty_issued"] > 0 ? "ISSUE":"RETURN"));
                label_cell("(". $so_item['item_code'] . ")". $so_item['name']);
                
                $item = get_item($issue_item["stock_id"]);
                label_cell($item["category_description"]);
                label_cell("(".$issue_item["stock_id"].")".$item["description"]);
                qty_cell($issue_item["qty_issued"], "align=right");
                qty_cell($issue_item["wastage"], "align=right");
                qty_cell($issue_item["qty_issued"]+(.01*$issue_item["qty_issued"]*$issue_item["wastage"]), "align=right");
                qty_cell($issue_item["qty_delivered"], "align=right");
                label_cell($item["units"]);
                
                //qty_cell($issue_item["qty_issued"]+ (.01 * $issue_item["wastage"] * $issue_item["qty_issued"])); //qty_issued already has the wastage added to it in the db, so don't add again
               // qty_cell($issue_item["qty_issued"]);
                qty_cell($issue_item["unit_weight_issued"], "align=right");
                qty_cell($issue_item["weight_wastage"], "align=right");
                qty_cell($issue_item["unit_weight_issued"]+(.01*$issue_item["unit_weight_issued"]*$issue_item["weight_wastage"]), "align=right");
                qty_cell($issue_item["unit_weight_delivered"], "align=right");
                end_row();
            }
            
        }
        
        end_table();
        div_end();
    }
}

//18122017::Ticket#504: Restructure Issue Items to service order screen
//18012018::Ticket#558: Ability to modify service order issues
//26092018::Ticket#869: Handle supplier stock v2 - Popup to show supplier item stock
function display_product_catalog_detail_for_issue($selected_order, $selected_issue=0, $title=null) {
    
    global  $datasheet_types;
    global $Refs;
    global 	$Ajax;

    display_heading($title);//$_SESSION['selected_so_detail_item_issue']
    
    if ($selected_issue > 0)
    {
        $so_issue = get_service_order_issue($selected_issue);
        //$so_issue_details = get_service_order_issue_details($selected_issue);
        $_POST['ref'] = $so_issue['reference'];
        $_POST['Location'] = $so_issue['loc_code'];
        $_POST['WorkCentre'] = $so_issue['workcentre_id'];
        $_POST['date_'] = sql2date($so_issue['issue_date']);
        
        $comments = get_comments(ST_SOISSUE, $selected_issue);
        $comment = db_fetch($comments);
        $_POST['memo_'] = $comment['memo_'];
        $Ajax->activate('issue_tbl');
    }
    
    
    div_start('issue_tbl');
    start_table(TABLESTYLE, "width=100%");
    start_row("class='tableheader2'");
    ref_cells(_("Reference:"), 'ref', '', $Refs->get_next(ST_SOISSUE));
    locations_list_cells(_("Inventory Location:"), 'Location');
    workcenter_list_cells(_("Service Centre:"), 'WorkCentre');
    
    date_cells(_("Issue Date:"), 'date_');
    end_row();
    start_row("class='tableheader2'");
    
    textarea_cells(_("Memo"), 'memo_', null, 50, 1);
    label_cell(_("Service Order:"));
    label_cell(get_trans_view_str(ST_SERVICEORDER, $selected_order));
    label_cell(_("Supplier:"));
    
    $so_info = get_so_info($selected_order);
    label_cell($so_info['supp_name']);
    
    label_cell(view_supp_stock_status_cell($so_info['supplier_id'], _("Supplier Stock")));
    
    end_row();
    end_table(1);
    div_end();
        
    
    if ($selected_order > 0) //selected_so_detail_item_issue
    {
        $so_item_info = get_so_item_details($selected_order);
        
        
        div_start('issue_table');
        start_table(TABLESTYLE, "width=90%");
        
        $th = array(
                _("For Item"),
                _("Item Code"),
                _("Issue Item"),
                //_("Category"),
                _("Calculated Quantity"),
                _("Unit"),
                _("Issued"),
                _("Remaining"),
                _("This Issue"),
                _("Wastage %"),
                _("Calculated Weight(Kg)"),
                _("Issued(Kg)"),
                _("Remaining(Kg)"),
                _("This Issue(Kg)"),
                _("Wastage(Kg) %"),
                _("Cost")
        );
        
        //table_header($th);
        $k = $j = 0; // row colour counter
        
        $dec = user_price_dec();
        $quantity_ordered = 0;
        $weight_ordered = 0;
        
        while ($so_item=db_fetch($so_item_info))
        {
            table_header($th);
            $quantity_ordered = $so_item["quantity_ordered"];
            $weight_ordered = $so_item["unit_weight_ordered"];
            //Get the product requirements for the selected line item
            $datasheet_items = get_datasheet_item($so_item['item_code']);
            while ($datasheet_item=db_fetch($datasheet_items)) {
                $item_issue_summary = get_service_order_issue_item_summary($so_item['so_detail_item'], $datasheet_item['component']);
                
                //Get the quantity criteria
                $quantity_criteria = $datasheet_item['quantity_criteria'];
                $part_quantity = 0;
                switch ($quantity_criteria)
                {
                    case 1:
                        $part_quantity= $datasheet_item['quantity'];
                        break;
                    case 2:
                        $item_info = get_item($datasheet_item['parent']);
                        //03022018::Changed to use m_size
                        //$part_quantity= $item_info['item_length'] * $item_info['item_width'] * $quantity_ordered * $datasheet_item['quantity'] / 100;
                        $part_quantity= $item_info['m_size'] * $quantity_ordered * $datasheet_item['quantity'] * .01;
                        break;
                    case 3:
                        $item_info = get_item($datasheet_item['parent']);
                        $part_quantity= $item_info['unit_weight'] * $quantity_ordered * $datasheet_item['quantity'] * .01;
                        break;
                    case 4:
                        $part_quantity= $quantity_ordered * $datasheet_item['quantity']  * .01;
                        break;
                }
                $part_quantity = round($part_quantity);
                //$part_quantity = $part_quantity;
                $issued_quantity = round($item_issue_summary['total_qty_issued']);
                //$issued_quantity = $item_issue_summary['total_qty_issued'];
                $remaining_quantity = $part_quantity - $issued_quantity;
                
                $weight_criteria = $datasheet_item['weight_criteria'];
                $part_weight = 0;
                switch ($weight_criteria)
                {
                    case 1://Fixed
                        $part_weight= $datasheet_item['weight'];
                        break;
                    case 2://By Size
                        $item_info = get_item($datasheet_item['parent']);
                        //03022018::Changed to use m_size
                        //$part_weight= $item_info['item_length'] * $item_info['item_width'] * $quantity_ordered * $datasheet_item['weight'] / 100;
                        $part_quantity= $item_info['m_size'] * $quantity_ordered * $datasheet_item['quantity']  * .01;
                        break;
                    case 3://By Weight
                        $item_info = get_item($datasheet_item['parent']);
                        $part_weight= $item_info['unit_weight'] * $quantity_ordered * $datasheet_item['weight']  * .01;
                        break;
                    case 4://By Quantity
                        $part_weight= $quantity_ordered * $datasheet_item['weight']  * .01;
                        break;
                }
                
                $part_weight = round($part_weight);
                $issued_weight = round($item_issue_summary['total_wht_issued']);
                $remaining_weight = $part_weight - $issued_weight;
                
                $standard_cost = $datasheet_item['standard_cost'];
                $item_code = $datasheet_item['component'];
                $item_name = $datasheet_item['description'];
                $price = 0;
                $uom = $datasheet_item['units'];
                
                label_cell("(".$so_item['item_code'].")".$so_item['name']);
                view_stock_status_cell($datasheet_item['component']);
                label_cell($datasheet_item['description']);
                //label_cell($datasheet_item['category']);
                label_cell($part_quantity, "align=right");
                label_cell($uom);
                label_cell($issued_quantity, "align=right");
                label_cell($remaining_quantity, "align=right");
                
                if ($selected_issue > 0)
                {
                    $issued_items = get_service_order_issue_items($selected_issue, $so_item['so_detail_item'], $datasheet_item['component']);
                    $issued_item = db_fetch($issued_items);
                    $_POST['qty_' . $item_code . "_" . $so_item['so_detail_item']] = $issued_item['qty_issued'];
                    $_POST['qty_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual"] = $issued_item['qty_issued'] > 0 ? $issued_item['qty_issued'] : 0;
                    $_POST['qty_delivered_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual"] = $issued_item['qty_delivered'] > 0 ? $issued_item['qty_delivered'] : 0;
                    
                    $_POST['qty_wst_' . $item_code . "_" . $so_item['so_detail_item']] = $issued_item['wastage'] > 0 ? $issued_item['wastage'] : 0;
                    $_POST['qty_wst_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual"] = $issued_item['wastage'] > 0 ? $issued_item['wastage'] : 0;
                    
                    $_POST['wht_' . $item_code . "_" . $so_item['so_detail_item']] = $issued_item['unit_weight_issued'] > 0 ? $issued_item['unit_weight_issued'] : 0;
                    $_POST['wht_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual"] = $issued_item['unit_weight_issued'] > 0 ? $issued_item['unit_weight_issued'] : 0;
                    $_POST['wht_delivered_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual"] = $issued_item['unit_weight_delivered'] > 0 ? $issued_item['unit_weight_delivered'] : 0;

                    $_POST['wht_wst_' . $item_code . "_" . $so_item['so_detail_item']] = $issued_item['weight_wastage'] > 0 ? $issued_item['weight_wastage'] : 0;
                    $_POST['wht_wst_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual"] = $issued_item['weight_wastage'] > 0 ? $issued_item['weight_wastage'] : 0;
                    
                    $_POST['cost_' . $item_code . "_" . $so_item['so_detail_item']] = $issued_item['issue_cost'] > 0 ? $issued_item['issue_cost'] : 0;
                    $_POST['cost_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual"] = $issued_item['issue_cost'] > 0 ? $issued_item['issue_cost'] : 0;
                }
                
                hidden('qty_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual");
                hidden('qty_wst_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual");
                hidden('wht_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual");
                hidden('wht_wst_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual");
                hidden('cost_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual");
                hidden('qty_delivered_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual");
                hidden('wht_delivered_' . $item_code . "_" . $so_item['so_detail_item'] . "_actual");
                
                qty_cells(null, 'qty_' . $item_code . "_" . $so_item['so_detail_item'],number_format2(0, $dec),"align=right", null, $dec);
                qty_cells(null, 'qty_wst_' . $item_code . "_" . $so_item['so_detail_item'],number_format2(0, $dec),"align=right", null, $dec);
                
                label_cell(round($part_weight), "align=right");
                label_cell($issued_weight, "align=right");
                label_cell($remaining_weight, "align=right");
                //label_cell("0");
                qty_cells(null, 'wht_' . $item_code . "_" . $so_item['so_detail_item'],number_format2(0, $dec),"align=right", null, $dec);
                qty_cells(null, 'wht_wst_' . $item_code . "_" . $so_item['so_detail_item'],number_format2(0, $dec),"align=right", null, $dec);
                //label_cell($standard_cost);
                qty_cells(null, 'cost_' . $item_code . "_" . $so_item['so_detail_item'],number_format2($standard_cost, $dec),"align=right", null, $dec);
                
                alt_table_row_color($k);
                $j ++;
                If ($j == 12) {
                    $j = 1;
                    //table_header($th);
                }
            }
        }
        end_table();
        div_end();
    }
}

//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
//12102017::Ticket#427: Service Order Issue - Add wastage & Round values
function display_product_catalog_for_issue($selected_product, $title=null) {
    global  $datasheet_types;
    global $Refs;
    
    display_heading($title);//$_SESSION['selected_so_detail_item_issue']
    
    if ($_SESSION['selected_so_detail_item_issue']) //selected_so_detail_item_issue
    {
        start_table(TABLESTYLE, "width=100%");
        start_row("class='tableheader2'");
        ref_cells(_("Reference:"), 'ref', '', $Refs->get_next(ST_SOISSUE));
        if (!isset($_POST['IssueType']))
        {
            $_POST['IssueType'] = 0;
        }
        yesno_list_cells(_("Type:"), 'IssueType', $_POST['IssueType'],
                _("Return Items to Inventory"), _("Issue Items to Service order"));
        locations_list_cells(_("Inventory Location:"), 'Location');
        workcenter_list_cells(_("Service Centre:"), 'WorkCentre');
        
        date_cells(_("Issue Date:"), 'date_');
        end_row();
        start_row("class='tableheader2'");
        
        textarea_cells(_("Memo"), 'memo_', null, 50, 1);
        
        end_row();
        end_table(1);
        
        $so_item_info = get_so_item($_SESSION['selected_so_detail_item_issue']);
        
        //Get the selected Item
        $selected_item = $so_item_info["item_code"];
        $quantity_ordered = $so_item_info["quantity_ordered"];

        div_start('issue_table');
        start_table(TABLESTYLE, "width=90%");
        
        $th = array(
                _("Item Code"),
                _("Item"),
                _("Category"),
                _("Quantity"),
                _("Unit"),
                _("Issued"),
                _("Remaining"),
                _("This Issue"),
                _("Wastage %"),
                _("Weight(Kg)"),
                _("Issued(Kg)"),
                _("Remaining(Kg)"),
                _("This Issue(Kg)"),
                _("Wastage(Kg) %"),
                _("Cost")
        );
        
        table_header($th);
        $k = $j = 0; // row colour counter
        
        $dec = user_price_dec();
        
        //Get the product requirements for the selected line item
        $datasheet_items = get_datasheet_item($selected_item);
        while ($datasheet_item=db_fetch($datasheet_items)) {
            //Getthe issued quantity and issued weight for this item
            //$issue_details = get_so_item($so_detail_item)
            //$current_issues = get_service_order_additional_issues($so_order, $_SESSION['selected_so_detail_item_issue']);
            
            $item_issue_summary = get_service_order_issue_item_summary($_SESSION['selected_so_detail_item_issue'], $datasheet_item['component']);
            
            //Get the quantity criteria
            $quantity_criteria = $datasheet_item['quantity_criteria'];
            $part_quantity = 0;
            switch ($quantity_criteria)
            {
                case 1:
                    $part_quantity= $datasheet_item['quantity'];
                    break;
                case 2:
                    $item_info = get_item($datasheet_item['parent']);
                    //03022018::Changed to use m_size
                    //$part_quantity= $item_info['item_length'] * $item_info['item_width'] * $quantity_ordered * $datasheet_item['quantity'] / 100;
                    $part_quantity= $item_info['m_size'] * $quantity_ordered * $datasheet_item['quantity'] * .01;
                    break;
                case 3:
                    $item_info = get_item($datasheet_item['parent']);
                    $part_quantity= $item_info['unit_weight'] * $quantity_ordered * $datasheet_item['quantity'] * .01;
                    break;
                case 4:
                    $part_quantity= $quantity_ordered * $datasheet_item['quantity'] * .01;
                    break;
            }
            
            $part_quantity = round($part_quantity);
            
            //$part_quantity = $datasheet_item['quantity'] * $quantity_ordered;
            $issued_quantity = round($item_issue_summary['total_qty_issued']);
            $remaining_quantity = $part_quantity - $issued_quantity;
            
            $weight_criteria = $datasheet_item['weight_criteria'];
            $part_weight = 0;
            switch ($weight_criteria)
            {
                case 1://Fixed
                    $part_weight= $datasheet_item['weight'];
                    break;
                case 2://By Size
                    $item_info = get_item($datasheet_item['parent']);
                    //03022018::Changed to use m_size
                    //$part_weight= $item_info['item_length'] * $item_info['item_width'] * $quantity_ordered * $datasheet_item['weight'] / 100;
                    $part_quantity= $item_info['m_size'] * $quantity_ordered * $datasheet_item['quantity'] * .01;
                    break;
                case 3://By Weight
                    $item_info = get_item($datasheet_item['parent']);
                    $part_weight= $item_info['unit_weight'] * $quantity_ordered * $datasheet_item['weight'] * .01;
                    break;
                case 4://By Quantity
                    $part_weight= $quantity_ordered * $datasheet_item['weight'] * .01;
                    break;
            }
            
            $part_weight = round($part_weight);
            
            //$part_weight = $datasheet_item['weight'] * $quantity_ordered;
            $issued_weight = $item_issue_summary['total_wht_issued'];
            $issued_weight = round($issued_weight);
            
            $remaining_weight = $part_weight - $issued_weight;
            $standard_cost = $datasheet_item['standard_cost'];
            
            $item_code = $datasheet_item['component'];
            $item_name = $datasheet_item['description'];
            $price = 0;
            $uom = $datasheet_item['units'];
            //label_cell($datasheet_item['component']);
            view_stock_status_cell($datasheet_item['component']);
            label_cell($datasheet_item['description']);
            label_cell($datasheet_item['category']);
            label_cell($part_quantity);
            label_cell($uom);
            label_cell($issued_quantity);
            label_cell($remaining_quantity);
            //label_cell("0");
            
            qty_cells(null, 'qty_' . $item_code,number_format2(0, $dec),"align=right", null, $dec);
            qty_cells(null, 'qty_wst_' . $item_code,number_format2(0, $dec),"align=right", null, $dec);
            
            label_cell(round($part_weight));
            label_cell($issued_weight);
            label_cell($remaining_weight);
            //label_cell("0");
            qty_cells(null, 'wht_' . $item_code,number_format2(0, $dec),"align=right", null, $dec);
            qty_cells(null, 'wht_wst_' . $item_code,number_format2(0, $dec),"align=right", null, $dec);
            //label_cell($standard_cost);
            qty_cells(null, 'cost_' . $item_code,number_format2($standard_cost, $dec),"align=right", null, $dec);
            
            alt_table_row_color($k);
            
            $j ++;
            If ($j == 12) {
                $j = 1;
                table_header($th);
            }
        }
        
        end_table();
        div_end();
        
        
    }
    
    
    
    
    
}

//---------------------------------------------------------------------------------
//10032017::Added wastage and total
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
function display_so_issue_items($title, &$order)
{
    global $path_to_root;

    display_heading($title);
    div_start('items_table');
    start_table(TABLESTYLE, "width=80% colspan=7");
    $th = array(_("Item Code"), _("Item Description"), _("Quantity"), _("Wastage %"), _("Total"), _("Unit"), _("Weight(Kg)"), _("Unit Cost"), '');
    if ( count($order->line_items)) $th[] = '';

    table_header($th);
    //	$total = 0;
    $k = 0;  //row colour counter

    $id = find_submit('Edit');
    foreach ($order->line_items as $line_no=>$stock_item)
    {
        //		$total += ($stock_item->standard_cost * $stock_item->quantity);

        if ($id != $line_no)
        {
            alt_table_row_color($k);

            view_stock_status_cell($stock_item->stock_id);
            label_cell($stock_item->item_description);
            qty_cell($stock_item->quantity, false, 2);
            qty_cell($stock_item->wastage, false, 2);
            
            qty_cell($stock_item->quantity + $stock_item->quantity * $stock_item->wastage * .01, false, 2);
            label_cell($stock_item->units);
            
            qty_cell($stock_item->unit_weight, false, 2);
            amount_cell($stock_item->standard_cost);
            //			amount_cell($stock_item->standard_cost * $stock_item->quantity);

            edit_button_cell("Edit$line_no", _("Edit"),
                    _('Edit document line'));
            delete_button_cell("Delete$line_no", _("Delete"),
                    _('Remove line from document'));
            end_row();
        }
        else
        {
            so_issue_edit_item_controls($order, $line_no);
        }
    }

    if ($id == -1)
        so_issue_edit_item_controls($order);

        //	label_row(_("Total"), number_format2($total,user_price_dec()), "colspan=5", "align=right");

        end_table();
        div_end();
}

function calculate_issue_quantity($issuing_item)
{
    $issue_quantity = 0;
    
    /*
     * Auto Calculation starts
     * Try to calculate the quantity automatically here from the dimension
     */
    //Get information about the currently selected so detai item
    $so_item_info = get_so_item($_SESSION['selected_so_detail_item_issue']);
    //Item in service order
    $qty_ordered = $so_item_info["quantity_ordered"];
    //$ordered_item_dimension = $so_item_info["units_dimension"];
    $ordered_item_dimension = 1;
    $ordered_item_dimension_units = $so_item_info["dimension_units"];
    $ordered_item_units = $so_item_info["units"];
    
    $total_ordered_quantity = $qty_ordered * $ordered_item_dimension;
    
    //Raw material being issued
    $so_issue_item_info = get_item($issuing_item);
    //$issue_item_dimension = $so_issue_item_info["units_dimension"];
    $issue_item_dimension = 1;
    $issue_item_dimension_units = $so_issue_item_info["dimension_units"];
    $issue_item_units = $so_issue_item_info["units"];
    
    $issue_quantity = $total_ordered_quantity / $issue_item_dimension;
    
    return $issue_quantity;
}

//---------------------------------------------------------------------------------
//10032017::Added wastage and total
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
function so_issue_edit_item_controls(&$order, $line_no=-1)
{
    global $Ajax;
    start_row();

    $id = find_submit('Edit');
    if ($line_no != -1 && $line_no == $id)
    {
        $_POST['stock_id'] = $order->line_items[$id]->stock_id;
//         $_POST['qty'] = qty_format($order->line_items[$id]->quantity, $order->line_items[$id]->stock_id, $dec);
//         $_POST['wastage'] = qty_format($order->line_items[$id]->wastage, $order->line_items[$id]->stock_id, $dec);

        $_POST['qty'] = $order->line_items[$id]->quantity;
        $_POST['wastage'] = $order->line_items[$id]->wastage;
        
        $_POST['unit_weight'] = $order->line_items[$id]->unit_weight;
        
        $_POST['total'] = $order->line_items[$id]->quantity + .01 * $order->line_items[$id]->quantity * $order->line_items[$id]->wastage;
        
        $_POST['std_cost'] = price_format($order->line_items[$id]->standard_cost);
        $std_cost = $order->line_items[$id]->standard_cost;
        $_POST['units'] = $order->line_items[$id]->units;

        hidden('stock_id', $_POST['stock_id']);
        label_cell($_POST['stock_id']);
        label_cell($order->line_items[$id]->item_description);
        $Ajax->activate('items_table');
    }
    else
    {
        //$wo_details = get_work_order($_SESSION['issue_items']->order_id);
        //$so_details = get_service_order_details($_SESSION['issue_items']->order_id);

        stock_component_items_list_cells(null, 'stock_id', null, null, false, true);
        if (list_updated('stock_id')) {
            $Ajax->activate('units');
            $Ajax->activate('qty');
            $Ajax->activate('wastage');
            $Ajax->activate('unit_weight');
            $Ajax->activate('total');
            $Ajax->activate('std_cost');
        }

        $item_info = get_item_edit_info($_POST['stock_id']);

        $dec = $item_info["decimals"];
        $_POST['qty'] =	number_format2(0, 2);
        $_POST['wastage'] =	number_format2(0, 2);
        
        $_POST['unit_weight'] =	number_format2(0, 2);
        
        $_POST['std_cost'] = price_format($item_info["standard_cost"]);
        //$std_cost = $item_info["standard_cost"];
        $_POST['units'] = $item_info["units"];
        $_POST['total'] =	number_format2(0, 2);
    }
    
    $_POST['qty'] = number_format2(calculate_issue_quantity($_POST['stock_id']), 2);
    
    qty_cells(null, 'qty', $_POST['qty'], null, null, 2);
    qty_cells(null, 'wastage', $_POST['wastage'], null, null, 2);
    
    
    //$total_quantity = $required_units + .01 * $required_units * $_POST['wastage'];
    $total_quantity = $_POST['qty'] + .01 * $_POST['qty'] * $_POST['wastage'];
    //label_cell($total_quantity);
    $_POST['total'] = $total_quantity;
    label_cell($_POST['total'], '', 'total');
    label_cell($_POST['units'], '', 'units');
    
    qty_cells(null, 'unit_weight', $_POST['unit_weight'], null, null, 2);

    amount_cells(null, 'std_cost', $_POST['std_cost'], null, null, $dec);
    //hidden('std_cost', $std_cost);
    //amount_cell($std_cost);

    if ($id != -1)
    {
        button_cell('UpdateItem', _("Update"),
                _('Confirm changes'), ICON_UPDATE);
        button_cell('CancelItemChanges', _("Cancel"),
                _('Cancel changes'), ICON_CANCEL);
        hidden('LineNo', $line_no);
        set_focus('qty');
    }
    else
    {
        submit_cells('AddItem', _("Add Item"), "colspan=2",
                _('Add new item to document'), true);
    }

    end_row();
}

function display_so_issue_summary(&$po, $is_self=false, $editable=false)
{
    start_table(TABLESTYLE, "width=80%");
    
    start_row();
    label_cells(_("Reference"), $po->reference, "class='tableheader2'");
    
    hidden('supplier_id', $po->supplier_id);
    label_cells(_("Supplier"), $po->supplier_name, "class='tableheader2'");
    
    label_cells(_("Order Date"), $po->orig_order_date, "class='tableheader2'");
    label_cells(_("Required By"), $po->due_date, "class='tableheader2'");
    
    end_row();
    start_row();
    label_cells(_("Deliver Into Location"),
            get_location_name($po->Location), "class='tableheader2'");
    
    label_cells(_("Delivery Address"), $po->delivery_address, "class='tableheader2'", "colspan=3");
    label_cells(_("Order Comments"), $po->Comments, "class='tableheader2'", "colspan=3");
    end_row();
    
//     if (! $editable)
//         label_row(_("Delivery Address"), $po->delivery_address, "class='tableheader2'", "colspan=9");
    
//     if ($po->Comments != "")
//         label_row(_("Order Comments"), $po->Comments, "class='tableheader2'", "colspan=9");
        
    end_table(1);
}


