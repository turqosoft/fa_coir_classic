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
include_once ($path_to_root . "/manufacturing/includes/db/sto_db.inc");


$page_security = 'SA_SALESSTUFFING';

// if (isset($_GET['type']) && $_GET['type'] == ST_SALESORDER_STUFFING)
//     $trans_type = ST_SALESORDER_STUFFING;
if (isset($_GET['type']) && $_GET['type'] == ST_SALESORDER_STUFFING)
    $trans_type = ST_SALESORDER_STUFFING;
    
    
    
    $_SESSION['page_title'] = _($help_context = "Stuffings");
    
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
            function view_link($row)
            {
                return  get_manufacturing_trans_view_str(ST_SALESORDER_STUFFING, $row['order_no']);
            }
            function stuffing_reference($row)
            {
                return $row['reference'];
            }
            function stuffing_date($row)
            {
                return $row['tran_date'];
            }
            function supp($row)
            {
                $supplier_id = $row['supplier_id'];
                
                return get_supplier_name($supplier_id);
            }
            

                function edit_link($row)
                {
                    if (@$_GET['popup'])
                        return '';
                        return pager_link( _("Edit"),
                            "/manufacturing/stuffing_order_entry.php?" . SID
                            . "ModifyStuffingNumber=" . $row["order_no"], ICON_EDIT);
                }




            function prt_link($row)
            {
                global $trans_type;
              
                    return print_document_link($row['order_no'], _("Print"), true, ST_SALESORDER_STUFFING, ICON_PRINT);
            }
            
            function issue_link($row)
            {
                if (wf_is_approved(ST_SALESORDER_STUFFING, $row["order_no"])) {
//                     error_log("inside if-##########--");
                    return pager_link(_('Issue'),"/manufacturing/stuffing_order_issue.php?trans_no=" .$row["order_no"]);
                } else {
//                     error_log("inside else-###########--");
                    return "PA";
                }
            }
            function wf_status($row)
            {
                return get_wf_status(ST_SALESORDER_STUFFING, $row["order_no"]);
            }
            function invoice_link($row)
            {
            return pager_link( _("Invoice"),
                "/inventory/return_issued_materials.php?ISNumber=" . $row["trans_no"], ICON_RETURN);
            }
            
            function sales_orders($row)
            {
                $result = get_sales_orders_in_sto($row["order_no"]);
                while ($myrow = db_fetch($result)) {
                    $so_ref .= $myrow['reference'] . ",";
                }
                return $so_ref;
            }
            //---------------------------------------------------------------------------------------------
            //	Stuffing inquiry table
            //
            $sql = get_sql_for_stuffing_order();
            
            $cols = array(
                _("Stuffing #") => array('fun'=>'view_link', 'ord' => ''),
                _("Stuffing Reference") => array('fun'=>'stuffing_reference'),
                _("Date") => array('fun'=>'stuffing_date', 'type' =>  'date', 'ord' => ''),
                _("Sales Orders") => array('fun'=>'sales_orders'),
                _("Supplier") => array('fun'=>'supp'),
                array('insert'=>true, 'fun'=>'edit_link'),
                array('insert'=>true, 'fun'=>'prt_link'),
//                 _("Issue") =>array('insert'=>true, 'fun'=>'issue_link'),
//                 _("Invoice") =>array('insert'=>true, 'fun'=>'invoice_link'),
                array('insert'=>true, 'fun'=>'wf_status')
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
