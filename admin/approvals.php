<?php
/**********************************************************************
    Copyright (C) YIS.
 	YIS::Added::27032017::Ticket#222-Process transactions so that it can go to next level
 	08042017::Ticket#243 - Workflow authorization Phase 2 changes
 	17042017::Ticket#257-Pagenation not working in Approve Transactions screen
 	21042017::Ticket#263-Show person name in approval items listing
 	03052017::Ticket#269-New exclusive access setup for Inbox Tab 
 	26052017::Ticket#281-Associate Service order to Workflow approval
 	27052017::Ticket#282- Approval Inbox - Filter by Project
 	28052017::Ticket#283- Approval Inbox - Filter by Supplier, Customer
 	21092017::Ticket#417-Ability to validate and approve/reject a service order issue. - Add SO Issue to workflow approval
 	28122017::Ticket#514: Show Sales Order Reference in column in Approval list
 	02012018::Ticket#531: Show person name/project/sales order info against Service Order Issue in Inbox
 	07122018::Ticket#982: Show reference column in approval inbox
 	02092019::Feature#100::Inventory Transfer
 	16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 	30052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery
***********************************************************************/
$page_security = 'SA_INBOXAPPROVE';
$path_to_root="../";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");
include_once($path_to_root . "/purchasing/includes/db/po_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/work_orders_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/sto_db.inc");

include_once($path_to_root . "/inventory/includes/db/issuing_materials_db.inc");
//include_once($path_to_root . "/inventory/includes/db/receive_loc_transfer_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Approve Transactions"), false, false, "", $js);
}

simple_page_mode(true);
//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

//---------------------------------------------------------------------------------------------
//02092019::Feature#3::Inventory Transfer
function view_controls()
{
    global $selected_id;
    global $systypes_array;
    
    start_table(TABLESTYLE_NOBORDER);
    start_row();
    wf_transactions_status_cells(_("Status:"), 'transstatus');
    wf_transactions_list_cells("Transactions:", 'transypes', $_POST['transypes']);
    //text_cells(_(" Person:"), 'person');
    dimensions_list_cells(_("Project:"), 'dimension', null, true, 'All Projects');
    
    text_cells(_("Project: "), 'dimension_str');
    
    end_row();
    start_row();
    
    //Filter panel
    date_cells(_("Due From:"), 'TransAfterDate', '', null, -30);
    date_cells(_("Due To:"), 'TransToDate', '', null, 1);
    supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);
    customer_list_cells(_("Customer:"), 'customer_id',null, true);
    
    submit_cells('SearchOrders', _("Search"),'',_('Select documents'), 'default');
    end_row();
    end_table(1);
    
    $sql = get_sql_for_wf_trans();
    $cols = array(
            _("#") => array('fun'=>'case_id'),
            _("Transaction#") => array('fun'=>'trans_no'),
            _("Ref.") => array('fun'=>'ref'),
            _("Type") => array('fun'=>'trans_type'),
            _("Date") => array('fun'=>'trans_date'),
            _("Person/Location") => array('fun'=>'person'),
            _("Project") => array('fun'=>'project'),
            _("Sales Order") => array('fun'=>'sales_order'),
            _("Status") => array('fun'=>'trans_status'),
            _("Updated On") => array('fun'=>'trans_updated'),
            _("Updated By") => array('fun'=>'trans_updated_by'),
            _("Select") => array('insert'=>true, 'fun'=>'select_link', align=>'center')
    );
    $table =& new_db_pager('orders_tbl', $sql, $cols);
    $table->width = "80%";
    display_db_pager($table);
    
    
    start_table(TABLESTYLE2);
    
    if ($selected_id != -1)
    {
        hidden('trans_id', $selected_id);
        hidden('selected_id', $selected_id);
        $myrow = get_wf_trans_info($selected_id);
    
        $_POST['trans_type'] = $systypes_array[$myrow["type_id"]];
        $_POST['trans_status'] = $myrow["case_status"];
        $_POST['trans_no'] = $myrow["trans_no"];
        $_POST['created_date'] = $myrow["created_date"];
        //$_POST['memo'] = $myrow["memo"]; //Don't show previous comments.
        $_POST['memo'] = '';
    }
    else
    {
        hidden('trans_id', '');
    }
    echo '<br>';

    label_row(_("Case #:"), ($selected_id==-1?'':$selected_id));
    hidden('trans_type');
    label_row(_("Type:"), $_POST['trans_type']);
    hidden('trans_no');
    label_row(_("Transaction #:"), $_POST['trans_no']);
    hidden('created_date');
    label_row(_(" Date:"), sql2date($_POST['created_date']));
    wf_transactions_status_cells(_(" Status:"), 'trans_status');
    textarea_row(_("Memo:"), 'memo', null, 30, 4);
    end_table(1);
    
    submit_center('ProcessValidate', _("Process"), true, '', 'default');
    
}
//---------------------------------------------------------------------------------------------

function select_link($row)
{
    return button('Edit'.$row["case_id"], _("Select"), _("Select"), ICON_EDIT);
}
function case_id($row)
{
    return $row["case_id"];
}

//21042017::Ticket#263-Show person name in approval items listing
//26052017::Ticket#281-Associate Service order to Workflow approval
//21092017::Ticket#417-Ability to validate and approve/reject a service order issue. - Add SO Issue to workflow approval
//02012018::Ticket#531: Show person name/project/sales order info against Service Order Issue in Inbox
//30052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery
function person($row) {
    switch ($row["type_id"])
    {
        case ST_SALESQUOTE:
        case ST_SALESORDER:
            $cust_details = get_customer_details_from_order($row["type_id"], $row["trans_no"]);
            return $cust_details["name"];
            break;
        case ST_SALESINVOICE:
        case ST_CUSTCREDIT:
        case ST_CUSTPAYMENT:
        case ST_CUSTDELIVERY:
            $cust_details = get_customer_details_from_trans($row["type_id"], $row["trans_no"]);
            return $cust_details["name"];
            break;
        case ST_PURCHORDER:
            $supp_details = get_supplier_details_from_order($row["trans_no"]);
            return $supp_details["supp_name"];
            break;
        case ST_SUPPAYMENT:
        case ST_SUPPCREDIT:
        case ST_SUPPINVOICE:
            $supp_details = get_supplier_details_from_trans($row["type_id"], $row["trans_no"]);
            return $supp_details["supp_name"];
            break;
        case ST_SUPPRECEIVE:
            $supp_details = get_supplier_details_from_grn($row["trans_no"]);
            return $supp_details["supp_name"];
            break;
        case ST_SERVICEORDER:
            $supp_details = get_supplier_details_from_service_order($row["trans_no"]);
            return $supp_details["supp_name"];
            break;
        case ST_SOISSUE:
            $so_issue = get_service_order_issue($row["trans_no"]);
            $supp_details = get_supplier($so_issue["supplier_id"]);
            return $supp_details["supp_name"];
            break;
        case ST_DELIVER:
            $so_delivery = get_so_deliveries($row["trans_no"]);
            $record = db_fetch($so_delivery);
            $issue_no = $record['issue_no'];
            $so_issue = get_service_order_issue($issue_no);
            $supp_details = get_supplier($so_issue["supplier_id"]);
            return $supp_details["supp_name"];
            break;
        case ST_ISSUEMATERIAL:
            $header = get_material_issue($row["trans_no"]);
            $supp_details = get_supplier($header["supplier_id"]);
            return $supp_details["supp_name"];
            break;
        case ST_SALESORDER_STUFFING:
            $sto = get_sales_order_stuffing($row["trans_no"]);
            $supplier = get_supplier($sto['supplier_id']);
            return $supplier["supp_name"];
            break;
        case ST_LOCSEND:
            $sto = get_send_location($row["trans_no"]);
            $location = $sto['to_location_name'];
            return $location;
            break;
        default:
            return "NA";
    }
}

//02012018::Ticket#531: Show person name/project/sales order info against Service Order Issue in Inbox
function project($row) {
    $dimension = '';
    if ($row['dimension_id'] != 0)
        $dimension = get_dimension_string($row['dimension_id']);
    
        switch ($row["type_id"])
        {
            case ST_SOISSUE:
                $so_issue = get_service_order_issue($row["trans_no"]);
                //Get the project associated with this order
                $so_info = get_so_info($so_issue['order_no']);
                $dimension_id = $so_info['dimension_id'];
                if ($dimension_id > 0)
                {
                    $dimension = get_dimension_string($dimension_id);
                }
                break;
        }
        
    return $dimension;
}

//26052017::Ticket#281-Associate Service order to Workflow approval
//21092017::Ticket#417: Ability to validate and approve/reject a service order issue. - Add SO issue
//28082019::Feature#2::Material Tracking
//02092019::Feature#3::Inventory Transfer
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
function trans_no($row)
{
    switch ($row["type_id"])
    {
        case ST_SALESQUOTE:
            return get_customer_trans_view_str(ST_SALESQUOTE, $row["trans_no"]);
            break;
        case ST_SALESORDER:
            return get_customer_trans_view_str(ST_SALESORDER, $row["trans_no"]);
            break;
        case ST_SALESINVOICE:
        case ST_CUSTCREDIT:
        case ST_CUSTPAYMENT:
        case ST_CUSTDELIVERY:
        case ST_PURCHORDER:
        case ST_SUPPAYMENT:
        case ST_SUPPCREDIT:
        case ST_SUPPINVOICE:
        case ST_SUPPRECEIVE:
        case ST_SERVICEORDER:
        case ST_WORKORDER:
        case ST_SOISSUE:
            return get_trans_view_str($row["type_id"], $row["trans_no"]);
            break;
        case ST_ISSUEMATERIAL:
            return get_trans_view_str(ST_ISSUEMATERIAL, $row["trans_no"]);
            break;
        case ST_LOCSEND:
            return get_trans_view_str(ST_LOCSEND, $row["trans_no"]);
            break;
        case ST_SALESORDER_STUFFING:
            return get_manufacturing_trans_view_str(ST_SALESORDER_STUFFING, $row["trans_no"]);
            break;
        default:
            return $row["trans_no"];
    }

}

//07122018::Ticket#982: Show reference column in approval inbox - NEW
//28082019::Feature#2::Material Tracking
//02092019::Feature#3::Inventory Transfer
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
function ref($row)
{
    switch ($row["type_id"])
    {
        case ST_SALESQUOTE:
            $header = get_sales_order_header($row["trans_no"], ST_SALESQUOTE);
            return get_customer_trans_view_str(ST_SALESQUOTE, $row["trans_no"], $header['reference']);
            break;
        case ST_SALESORDER:
            $header = get_sales_order_header($row["trans_no"], ST_SALESORDER);
            return get_customer_trans_view_str(ST_SALESORDER, $row["trans_no"], $header['reference']);
            break;
        case ST_SALESINVOICE:
        case ST_CUSTCREDIT:
        case ST_CUSTPAYMENT:
        case ST_CUSTDELIVERY:
            $cust_trans = get_customer_trans($row["trans_no"], $row["type_id"]);
            return get_trans_view_str($row["type_id"], $row["trans_no"], $cust_trans['reference']);
            break;
            
        case ST_PURCHORDER:
            $header = get_po_info($row["trans_no"]);
            return get_trans_view_str($row["type_id"], $row["trans_no"], $header['reference']);
            break;
            
        case ST_SUPPRECEIVE:
            $header = get_grn_batch($row["trans_no"]);
            return get_trans_view_str($row["type_id"], $row["trans_no"], $header['reference']);
            break;
            
        case ST_SUPPINVOICE:
        case ST_SUPPAYMENT:
        case ST_SUPPCREDIT:
            $header = get_supp_trans($row["trans_no"], $row["type_id"]);
            return get_trans_view_str($row["type_id"], $row["trans_no"], $header['reference']);
            break;
            
        
        case ST_SERVICEORDER:
            $header = get_service_order($row["trans_no"]);
            return get_trans_view_str($row["type_id"], $row["trans_no"], $header['reference']);
            break;
        case ST_WORKORDER:
            $header = get_work_order($row["trans_no"]);
            return get_trans_view_str($row["type_id"], $row["trans_no"], $header['reference']);
            break;
        case ST_SOISSUE:
            $header = get_service_order_issue($row["trans_no"]);
            return get_trans_view_str($row["type_id"], $row["trans_no"], $header['reference']);
            break;
        case ST_ISSUEMATERIAL:
            $header = get_material_issue($row["trans_no"]);
            return get_trans_view_str(ST_ISSUEMATERIAL, $row["trans_no"], $header['reference']);
            break;
        case ST_LOCSEND:
            $header = get_send_location($row["trans_no"]);
            return get_trans_view_str(ST_LOCSEND, $row["trans_no"], $header['reference']);
            break;
        case ST_SALESORDER_STUFFING:
            $header = get_sales_order_stuffing($row["trans_no"]);
            return get_manufacturing_trans_view_str(ST_SALESORDER_STUFFING, $row["trans_no"], $header['reference']);
            break;
        default:
            return $row["trans_no"];
    }
    
}


//28122017::Ticket#514: Show Sales Order Reference in column in Approval list
//02012018::Ticket#531: Show person name/project/sales order info against Service Order Issue in Inbox
function sales_order($row)
{
    switch ($row["type_id"])
    {
        case ST_SALESQUOTE:
        case ST_SALESORDER:
        case ST_SALESINVOICE:
        case ST_CUSTCREDIT:
        case ST_CUSTPAYMENT:
        case ST_CUSTDELIVERY:
            return "NA";
            break;
        case ST_PURCHORDER:
            $po = get_po_info($row["trans_no"]);
            if ($po['sales_order'] > 0)
            {
                $so = get_sales_order_header($po['sales_order'], ST_SALESORDER);
                return $so['reference'];
            } else {
                return "NA";
            }
            break;
        case ST_SUPPAYMENT:
        case ST_SUPPCREDIT:
        case ST_SUPPINVOICE:
        case ST_SUPPRECEIVE:
            return "NA";
            break;
        case ST_SERVICEORDER:
            $seo = get_so_info($row["trans_no"]);
            if ($seo['sales_order'] > 0)
            {
                $so = get_sales_order_header($seo['sales_order'], ST_SALESORDER);
                return $so['reference'];
            } else {
                return "NA";
            }
            break;
        case ST_WORKORDER:
            $wo = get_work_order($row["trans_no"]);
            if ($wo['sales_order_id'] > 0)
            {
                $so = get_sales_order_header($wo['sales_order_id'], ST_SALESORDER);
                return $so['reference'];
            } else {
                return "NA";
            }
            break;
        case ST_SOISSUE:
            $so_issue = get_service_order_issue($row["trans_no"]);
            $so_info = get_so_info($so_issue['order_no']);
            $sales_orer = $so_info['sales_order'];
            if ($sales_orer > 0)
            {
                $so = get_sales_order_header($sales_orer, ST_SALESORDER);
                return $so['reference'];
            } else {
                return "NA";
            }
            break;
        case ST_SALESORDER_STUFFING:
            $so_ref = get_so_ref_detals_for_stuffing($row["trans_no"]);
            return $so_ref;
            break;
        default:
            return "NA";
    }
}
function trans_type($row)
{
    global $systypes_array;

    return $systypes_array[$row["type_id"]];
    //return $row["type_id"];
}
function trans_date($row)
{
    return sql2date($row["created_date"]);
}
function trans_status($row)
{
    global $wf_status_array;
    //return $row["case_status"];
    return $wf_status_array[$row["case_status"]];
}
function trans_updated($row)
{
    return sql2date($row["revised_date"]);
}
function trans_updated_by($row)
{
    return $row["revised_user"];
}

//----------------------------------------------------------------------------------------
function process_workflow()
{
    global $selected_id;


    if ($selected_id != -1)
    {
        $ret = update_wf_details($_POST['selected_id'], $_POST['trans_status'], $_POST['memo']);


        if ($ret)
        {
            display_notification_centered(_("Transaction status updated."));
            unset($_POST['trans_type']);
            unset($_POST['trans_no']);
            unset($_POST['created_date']);
            unset($_POST['trans_status']);

            unset($_POST['memo']);

            $_POST['selected_id'] = -1;
            $selected_id = -1;
        }
        else {
            display_error(_("Transaction status could not be updated."));
            set_focus('trans_status');
        }
    } else {
        display_error(_("Please select a transaction to process."));
    }

}
//----------------------------------------------------------------------------------------
if (isset($_POST['ProcessValidate']))
{
    process_workflow();
    $Ajax->activate('_page_body');
}
//---------------------------------------------------------------------------------------------
view_controls();

//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
{
	end_form();
	end_page();
}	
?>
