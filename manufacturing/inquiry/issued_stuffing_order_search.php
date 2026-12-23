<?php
/**********************************************************************
 Copyright (C) YIS.
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 ***********************************************************************/
$path_to_root = "../..";

include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");
include_once($path_to_root . "/admin/db/attachments_db.inc");

include_once($path_to_root . "/sales/includes/cart_class.inc");
include_once($path_to_root . "/includes/ui/db_pager_view.inc");
include_once($path_to_root . "/manufacturing/includes/db/stuffing_order_issues_db.inc");

$page_security = 'SA_SALESSTUFFING';

// if (isset($_GET['type']) && $_GET['type'] == ST_SALESORDER_STUFFING)
//     $trans_type = ST_SALESORDER_STUFFING;
if (isset($_GET['type']) && $_GET['type'] == ST_SALESORDER_STUFFING)
    $trans_type = ST_SALESORDER_STUFFING;
    
    
    
    $_SESSION['page_title'] = _($help_context = "Search Stuffing Order Issued Items ");
    
    if (!@$_GET['popup'])
    {
        $js = "";
        if ($use_popup_windows)
            $js .= get_js_open_window(900, 600);
            if ($use_date_picker)
                $js .= get_js_date_picker();
                page($_SESSION['page_title'], false, false, "", $js);
    }
    
    $selected_customer = -1;
    
    //---------------------------------------------------------------------------------------------
    
    if (!@$_GET['popup'])
        start_form();
        
        start_table(TABLESTYLE_NOBORDER);
        start_row();
        ref_cells(_("Order#:"), 'OrderNumber', '',null, '', true);
        ref_cells(_("Order Ref"), 'OrderReference', '',null, '', true);
        
        date_cells(_("Stuffing from:"), 'StuffingAfterDate', '', null, -180);
        date_cells(_("to:"), 'StuffingToDate', '', null, 1);
        
        locations_list_cells(_("At Location:"), 'StockLocation', null, true, true);
        
        end_row();
        end_table();
        
        start_table(TABLESTYLE_NOBORDER);
        start_row();
        stock_items_list_cells(_("Item:"), 'SelectStockFromList', null, true, true);
        
        $item_result = get_item(get_post('SelectStockFromList'));
        $category_description = $item_result['category_description'];
        if ($category_description != '')
            label_cell("Category : " . $category_description);
            
            
            submit_cells('SearchStuffing', _("Search"),'',_('Select documents'), 'default');
            
            end_row();
            end_table(1);
            
            //	Query format functions
            //
            function order_reference($row)
            {
                return $row['orderref'];
            }
            function issue_view_link($row)
            {
                $issue_type = $row['issue_type'];
                if($issue_type == 0)
                    return  get_manufacturing_trans_view_str(ST_STUFFINGORDER_ISSUE, $row['issue_no']);
                else
                    return  get_manufacturing_trans_view_str(ST_STUFFINGORDER_ISSUE_RETURN, $row['issue_no']);
            }
            function view_link($row)
            {
                return  get_manufacturing_trans_view_str(ST_SALESORDER_STUFFING, $row['order_no']);
            }
            function stuffing_reference($row)
            {
                return $row['ref'];
            }
            function issue_reference($row)
            {
                return $row['reference'];
            }
            function stuffing_date($row)
            {
                return $row['issue_date'];
            }
            function supp($row)
            {
                $supplier_id = $row['supplier_id'];
                
                return get_supplier_name($supplier_id);
            }
            function issue_type($row)
            {
                $issue_type = $row['issue_type'];
                if($issue_type == 0)
                    $issue_type_name = 'Issue Items to Stuffing Order';
                else 
                    $issue_type_name = 'Return Items to Location';
                return $issue_type_name;
            }
            
            
            function prt_link($row)
            {
                // if (wf_is_approved (ST_STUFFINGORDER_ISSUE, $row["trans_no"]))
                if($row['issue_type'] == 0){
                    return print_document_link($row['issue_no'], _("Print Out Pass"), true, ST_STUFFINGORDER_ISSUE, ICON_PRINT);
                } else {
                    return "";
                }
//                     else
//                         return "";
            }
            
            function wf_status($row)
            {
                return get_wf_status(ST_SALESORDER_STUFFING, $row["order_no"]);
            }
            
            function return_link($row)
            {
                if($row['issue_type'] == 0){
//                 if (wf_is_approved(ST_SALESORDER_STUFFING, $row["order_no"])) {
//                     return pager_link( _("Return"), "/manufacturing/stuffing_order_issue.php?$order_no =".$row["order_no"]."&issue_no=" .$row["issue_no"], ICON_RECEIVE);
                    return pager_link(_('Return'),"/manufacturing/stuffing_order_issue.php?trans_no=" .$row["order_no"]."&issue_no=" .$row["issue_no"], ICON_RECEIVE);
                    
                } else {
                    return print_document_link($row['issue_no'], _("Print In Pass"), true, ST_STUFFINGORDER_ISSUE_RETURN, ICON_PRINT);
                }
            }
            
            //---------------------------------------------------------------------------------------------
            //	Stuffing inquiry table
            //
            $sql = get_sql_for_issued_stuffing_order();
            
            $cols = array(
                _("Issue #") => array('fun'=>'issue_view_link', 'ord' => ''),
                _("Issue Reference") => array('fun'=>'issue_reference'),
                
                _("Stuffing Order #") => array('fun'=>'view_link', 'ord' => ''),
                _("Stuffing Reference") => array('fun'=>'stuffing_reference'),
                
                _("Date") => array('fun'=>'stuffing_date', 'type' =>  'date', 'ord' => ''),
                _("Supplier") => array('fun'=>'supp'),
                _("Issue Type") => array('fun'=>'issue_type'),
                array('insert'=>true, 'fun'=>'prt_link'),
                array('insert'=>true, 'fun'=>'return_link'),
//                 array('insert'=>true, 'fun'=>'wf_status')
            );
            
            
            //array_append($cols, array(_("Status") => array('insert'=>true, 'fun'=>'wf_status')));
            
            $table =& new_db_pager('orders_tbl', $sql, $cols);
            //$table->set_marker('check_overdue', _("Marked items are overdue."));
            
            $table->width = "80%";
            
            display_db_pager($table);
            
            if (!@$_GET['popup'])
            {
                end_form();
                end_page();
            }
            ?>
