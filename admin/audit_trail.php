<?php
/**********************************************************************
 * Added 26/11/2017 - Audit Trail Inquiry
 * 22012018::Ticket#561: New access permission for Audit Trail
 * 27032018::Ticket#636: Deleting sales/purchase order not written to Audit Trail
***********************************************************************/
$page_security = 'SA_AUDITTRAIL';
$path_to_root="../";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");
include_once($path_to_root . "/admin/db/workflow_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");


include_once($path_to_root . "/includes/db/audit_trail_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Audit Trail"), false, false, "", $js);
}

simple_page_mode(true);
//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

//---------------------------------------------------------------------------------------------
function view_controls()
{
    global $selected_id;
    global $systypes_array;
    
    start_table(TABLESTYLE_NOBORDER);
    start_row();
    wf_transactions_list_cells("Transactions:", 'transypes', $_POST['transypes']);
    //text_cells(_(" Person:"), 'person');
    //dimensions_list_cells(_("Project:"), 'dimension', null, true, 'All Projects');
    
    audittrail_action_list_cells(_("Action:"), 'tran_action', null, false);
    //text_cells(_("Project: "), 'dimension_str');
    
    
    users_id_list_cells(_("User:"), 'user', null, true, 'All Users');
    
    //Filter panel
    date_cells(_("From:"), 'TransAfterDate', '', null, -30);
    date_cells(_("To:"), 'TransToDate', '', null, 1);
    submit_cells('SearchOrders', _("Search"),'',_('Select documents'), 'default');
    end_row();
    start_row();
//     supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);
//     customer_list_cells(_("Customer:"), 'customer_id',null, true);
    
//     submit_cells('SearchOrders', _("Search"),'',_('Select documents'), 'default');
    end_row();
    end_table(1);
    
    //$sql = get_sql_for_wf_trans();
    $sql = get_sql_for_audit_trail();
    
    $cols = array(
            _("#") => array('fun'=>'id'),
            _("Transaction#") => array('fun'=>'trans_no'),
            _("Ref.") => array('fun'=>'reference'),
            _("Type") => array('fun'=>'trans_type'),
            _("Person") => array('fun'=>'person'),
            //_("Sales Order") => array('fun'=>'sales_order'),
            //_("Project") => array('fun'=>'project'),
            _("Transaction Date") => array('fun'=>'trans_date'),
            _("Created On") => array('fun'=>'created_on'),
            _("Created By") => array('fun'=>'created_by'),
            _("Action") => array('fun'=>'action')
    );
    $table =& new_db_pager('orders_tbl', $sql, $cols);
    $table->width = "80%";
    display_db_pager($table);
}
//---------------------------------------------------------------------------------------------
function id($row)
{
    return $row["id"];
}
//27032018::Ticket#636: Deleting sales/purchase order not written to Audit Trail
function trans_no($row)
{
    global $audit_actions_array;
    if ($audit_actions_array[$row["action"]] != 'DELETE')
    {
        switch ($row["type"])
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
            case ST_LOCSEND:
            case ST_LOCTRANSFER:
            case ST_SALESORDER_STUFFING:
            case ST_PURCHASERETURNS:
            case ST_PURCHASEREPLACE:
            case ST_JOURNAL:
            case ST_BANKPAYMENT:
            case ST_BANKDEPOSIT:
                return get_trans_view_str($row["type"], $row["trans_no"]);
                break;
            default:
                return $row["trans_no"];
        }
    } else {
        return $row["trans_no"];
    }
    
}
//27032018::Ticket#636: Deleting sales/purchase order not written to Audit Trail
function reference($row)
{
    global $audit_actions_array;
    if ($audit_actions_array[$row["action"]] != 'DELETE')
    {
        switch ($row["type"])
        {
            case ST_SALESQUOTE:
                return get_customer_trans_view_str(ST_SALESQUOTE, $row["trans_no"], get_reference(ST_SALESQUOTE, $row["trans_no"]));
                break;
            case ST_SALESORDER:
                return get_customer_trans_view_str(ST_SALESORDER, $row["trans_no"], get_reference(ST_SALESORDER, $row["trans_no"]));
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
            case ST_LOCSEND:
            case ST_LOCTRANSFER:
            case ST_SALESORDER_STUFFING:
            case ST_PURCHASERETURNS:
            case ST_PURCHASEREPLACE:
                return get_trans_view_str($row["type"], $row["trans_no"], get_reference($row["type"], $row["trans_no"]));
                break;
            default:
                return $row["trans_no"];
        }
    } else {
        return get_reference($row["type"], $row["trans_no"]);
    }
    
}
function trans_type($row)
{
    global $systypes_array;
    
    return $systypes_array[$row["type"]];
}
function person($row) {
    error_log("Type : " . $row["type"]);
    switch ($row["type"])
    {
        case ST_SALESQUOTE:
        case ST_SALESORDER:
            $cust_details = get_customer_details_from_order($row["type"], $row["trans_no"]);
            return $cust_details["name"];
            break;
        case ST_SALESINVOICE:
        case ST_CUSTCREDIT:
        case ST_CUSTPAYMENT:
        case ST_CUSTDELIVERY:
            $cust_details = get_customer_details_from_trans($row["type"], $row["trans_no"]);
            return $cust_details["name"];
            break;
        case ST_PURCHORDER:
            $supp_details = get_supplier_details_from_order($row["trans_no"]);
            return $supp_details["supp_name"];
            break;
        case ST_PURCHASERETURNS:
        case ST_PURCHASEREPLACE:
            $supp_details = get_supplier_details_from_retunnreplace($row["trans_no"]);
            return $supp_details["supp_name"];
            break;
//         case ST_SALESORDER_STUFFING:
//             $supp_details = get_supplier_details_from_stuffing_order($row["trans_no"]);
//             return $supp_details["supp_name"];
//             break;
        case ST_SERVICEORDER:
            $supp_details = get_so_info($row["trans_no"]);
            return $supp_details["supp_name"];
            break;
        case ST_SUPPAYMENT:
        case ST_SUPPCREDIT:
        case ST_SUPPINVOICE:
            $supp_details = get_supplier_details_from_trans($row["type"], $row["trans_no"]);
            return $supp_details["supp_name"];
            break;
        case ST_SUPPRECEIVE:
            $supp_details = get_supplier_details_from_grn($row["trans_no"]);
            return $supp_details["supp_name"];
            break;
//Enable this only after Service Order is implemented
//         case ST_SERVICEORDER:
//             $supp_details = get_supplier_details_from_service_order($row["trans_no"]);
//             return $supp_details["supp_name"];
//             break;
//         case ST_SOISSUE:
//             $supp_details = get_supplier($row["person_id"]);
//             //$supp_details = get_supplier_details_from_service_order($row["trans_no"]);
//             return $supp_details["supp_name"];
//             break;
        default:
            return "NA";
    }
}

function sales_order($row)
{
        switch ($row["type"])
        {
            case ST_PURCHORDER:
                if ($row['sales_order'] != 0)
                    return get_trans_view_str(ST_SALESORDER, $row["sales_order"]);
                else 
                    return "";
                break;
            case ST_WORKORDER:
                if ($row['sales_order'] != 0)
                    return get_trans_view_str(ST_SALESORDER, $row["sales_order"]);
                else
                    return "";
                break;
            default:
                return "";
        }
                
}

function project($row) {
    if ($row['dimension_id'] != 0)
        return get_dimension_string($row['dimension_id']);
    else 
        return '';
}

function trans_date($row)
{
    return sql2date($row["gl_date"]);
}
function created_on($row)
{
    //return sql2date($row["stamp"]);
    //return $row["stamp"];
    $new_date = date("d/m/Y h:i:s", strtotime($row["stamp"]));
    return $new_date;
    
//     $date = new DateTime($row["stamp"], new DateTimeZone('GMT'));
//     $date->setTimezone(new DateTimeZone('IST'));
//     return $date->format('d-m-Y H:i:s');
}
function created_by($row)
{
    return get_user($row["user"])['real_name'];
}
function action($row)
{
    global $audit_actions_array;
    
    return $audit_actions_array[$row["action"]];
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
