<?php
/*
 * 21122017::Ticket#508: Ability to print inventory location transfer as outpass
 * 02092019::Feature#100::Inventory Transfer
 * 06092019::Feature#100::Inventory Transfer
 */
$page_security = 'SA_ITEMSTRANSVIEW';
$path_to_root="../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");
include_once($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");

include_once($path_to_root . "/includes/db/inventory_db.inc");
include_once($path_to_root . "/includes/db/comments_db.inc");
include_once($path_to_root . "/includes/sysnames.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Location Transfers"), false, false, "", $js);
}
//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();

date_cells(_("From:"), 'AfterDate', '', null, -30);
date_cells(_("to:"), 'ToDate');

locations_list_cells(_("from location:"), 'from', null, true);
locations_list_cells(_("into location:"), 'StockLocation', null, true);
if (!isset($_POST['filterType']))
    $_POST['filterType'] = 0;
end_row();
start_row();
loc_transfer_list_cells(_("Trans Type:"), 'filterType', $_POST['filterType'], true);
stock_items_list_cells(_("Item:"), 'stock_id', null, true);
text_cells(_("Reference:"), 'reference');

submit_cells('SearchLandings', _("Search"),'',_('Select documents'), 'default');

end_row();
end_table();

//---------------------------------------------------------------------------------------------
function trans_view($row)//Need to be implemented
{
    if($row['type'] == ST_LOCSEND){
        return get_trans_view_str(ST_LOCSEND, $row["id"]);
    } else {
        return get_trans_view_str(ST_LOCTRANSFER, $row["id"]);
    }
}

function prt_link($row)
{
    
    if($row['type'] == ST_LOCSEND){
        if (wf_is_approved(ST_LOCSEND, $row['id']))
            //return print_document_link($row['trans_no'], _("Print Out Pass"), true, ST_LOCSEND, ICON_PRINT);
            return print_document_link($row['id'], _("Print Out Pass"), true, ST_LOCSEND, ICON_PRINT);
        else
            return "";
    }else{
        if (wf_is_approved(ST_LOCTRANSFER, $row['id']))
            return print_document_link($row['id'], _("Print In Pass"), true, ST_LOCTRANSFER, ICON_PRINT);
        else 
            return "";
    }
}

function prt_a4_link($row)
{
    
    if($row['type'] == ST_LOCSEND){
        if (wf_is_approved(ST_LOCSEND, $row['id']))
            //return print_document_link($row['trans_no'], _("Print Out Pass"), true, ST_LOCSEND, ICON_PRINT);
            return print_document_link($row['id'], _("Print Out Pass a4"), true, ST_LOCSEND, ICON_PRINT);
            else
                return "";
    }else{
        if (wf_is_approved(ST_LOCTRANSFER, $row['id']))
            return print_document_link($row['id'], _("Print In Pass a4"), true, ST_LOCTRANSFER, ICON_PRINT);
            else
                return "";
    }
}

function reference($row)
{
    return $row['reference'];
}

function tran_date($row)
{
    return $row['tran_date'];
}
function notes($row)
{
    return $row['notes'];
}
function from_loc($row)
{
    $location = get_location_name($row['from_loc']);
    return $location;
}
function to_loc($row)
{
    $location = get_location_name($row['to_loc']);
    return $location;
}
function purpose($row)
{
    
   $movement_type = get_movement_type($row['adj_type']);
    return $movement_type['name'];
}

function item($row)
{
    $item_info = get_item($row['stock_id']);
    return "(".$row['stock_id'].")".$item_info['description'];
}
function quantity($row)
{
    return abs($row['send_qty']);
}
function recv_qty($row)
{
    $returned_qty = 0;
    if($row['type'] == ST_LOCSEND){
        $return_items = get_received_loc($row['trans_det_id']);
        if (db_num_rows($return_items) > 0) {
            $myrow = db_fetch($return_items);
            $returned_qty = $myrow['received_qty'];
        }
        return $returned_qty;
    } else {
        return abs($row['receive_qty']);
    }
}
function unit($row)
{
    $item_info = get_item($row['stock_id']);
    return $item_info['units'];
}
function return_link($row)
{
    $sent_qty  = $row['send_qty'];
    
    if($row['type'] == ST_LOCSEND){
        if (wf_is_approved (ST_LOCSEND, $row["trans_no"]))
        {
            $return_items = get_received_loc($row['trans_det_id']);
            if (db_num_rows($return_items) > 0) {
                $myrow = db_fetch($return_items);
                $returned_qty = $myrow['received_qty'];
            }
            if ($returned_qty < $sent_qty) {
                return pager_link( _("Receive"),
                    "/inventory/receive_location_transfer.php?ISNumber=" . $row["transfer_id"], ICON_RECEIVE);
            } else {
                return "";
            }
        }
        else {
            return "Receive";
        }
    }
//     if($row['type'] == ST_LOCTRANSFER){
//         return print_document_link($row['trans_no'], _("Print In Pass"), true, ST_LOCTRANSFER, ICON_PRINT);
//     }

    
}
function wf_status($row)
{
    return get_wf_status(ST_LOCSEND, $row["trans_no"]);
}
function systype_name($row)
{
    global $systypes_array;
    return $systypes_array[$row['type']];
}


//---------------------------------------------------------------------------------------------
//02092019::Feature#100::Inventory Transfer - NEW
// $sql = get_sql_for_item_movements($_POST['AfterDate'], $_POST['ToDate'], 0);

// $cols = array(
//         _("Trans#") => array('fun'=>'trans_no', 'ord'=>''),
//         _("Date") => array('fun'=>'tran_date', 'type'=>'date'),
//         _("Supplier/Notes") => array('fun'=>'notes'),
//         _("From Location") => array('fun'=>'from_loc'),
//         _("To Location") => array('fun'=>'to_loc'),
//        _("Purpose") => array('fun'=>'purpose'),
//         _("Item") => array('fun'=>'item'),
//         _("Transfer Qty") => array('fun'=>'quantity'),
//         _("Unit") => array('fun'=>'unit'),
       
//         array('insert'=>true, 'fun'=>'prt_link'),
//     array('insert'=>true, 'fun'=>'return_link'),
//     array('insert'=>true, 'fun'=>'wf_status')
// );
$sql = get_sql_for_item_movements($_POST['AfterDate'], $_POST['ToDate'], 0);

$cols = array(
    _("#") => array('fun'=>'trans_view', 'ord'=>''),
    _("Ref.") => array('fun'=>'reference', 'ord'=>''),
    _("Date") => array('fun'=>'tran_date', 'type'=>'date'),
    _("Type") => array('fun'=>'systype_name', 'ord'=>''),
    _("Supplier/Notes") => array('fun'=>'notes'),
    _("From Location") => array('fun'=>'from_loc'),
    _("To Location") => array('fun'=>'to_loc'),
    _("Purpose") => array('fun'=>'purpose'),
    _("Item") => array('fun'=>'item'),
    _("Transfer Qty") => array('fun'=>'quantity'),
    _("Receive Qty") => array('fun'=>'recv_qty'),
    _("Unit") => array('fun'=>'unit'),
    
    array('insert'=>true, 'fun'=>'prt_link'),
    array('insert'=>true, 'fun'=>'prt_a4_link'),
    array('insert'=>true, 'fun'=>'return_link'),
    array('insert'=>true, 'fun'=>'wf_status')
);
if ($_POST['filterType'] == ALL_TEXT)
    $cols[_("RB")] = 'skip';

//array_append($cols, array(_("Status") => array('insert'=>true, 'fun'=>'wf_status')));

//---------------------------------------------------------------------------------------------------

$table =& new_db_pager('orders_tbl', $sql, $cols, null, null, 0, 'li.landing_no');

$table->width = "80%";

display_db_pager($table);

if (!@$_GET['popup'])
{
	end_form();
	end_page();
}	
?>
