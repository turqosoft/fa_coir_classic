<?php
/*
 * 12082019::Feature#2::Material Tracking - NEW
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

include_once($path_to_root . "/includes/db/comments_db.inc");
include_once($path_to_root . "/includes/sysnames.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Issued Material Movements"), false, false, "", $js);
}
//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();

date_cells(_("From:"), 'AfterDate', '', null, -30);
date_cells(_("to:"), 'ToDate');
text_cells(_("Reference:"), 'reference');
locations_list_cells(_("from location:"), 'from', null, true);


end_row();
start_row();
supplier_list_cells(_("Supplier:"), 'supplier_id', null, true, true, false, true);
locations_list_cells(_("into location:"), 'to', null, true);

stock_items_list_cells(_("Item:"), 'stock_id', null, true);
// if (list_updated('stock_id'))
//     $Ajax->activate('_page_body');

submit_cells('SearchLandings', _("Search"),'',_('Select documents'), 'default');

end_row();
end_table();

//---------------------------------------------------------------------------------------------
function trans_view($trans)//Need to be implemented
{
    return get_trans_view_str(ST_ISSUEMATERIAL, $trans["trans_no"]);
}

function trans_no($row)
{
    return $row['trans_no'];
}

function reference($row)
{
    if ($row['type'] == ST_ISSUEMATERIAL){
    return $row['reference'];
    }
}
function trans_type($row)
{
    if ($row['type'] == ST_ISSUEMATERIAL ){
    $type = 'Issued';
    return $type;
    }
} 

function notes($row)
{
    $comments = get_comments(ST_ISSUEMATERIAL, $row['trans_no']);
    $result = db_fetch($comments);
    return $result['memo_'];
}
function supplier($row)
{
    $supplier = get_supplier_name($row['supplier_id']);
    return $supplier;
}
function from_loc($row)
{
    $location = get_location_name($row['loc_from']);
    return $location;
}
function to_loc($row)
{
    $location = get_location_name($row['loc_to']);
    return $location;
}

function item($row)
{
    $item_info = get_item($row['stock_id']);
    return "(".$row['stock_id'].")".$item_info['description'];
}
function quantity($row)
{
    return abs($row['qty']);
}
function unit($row)
{
    $item_info = get_item($row['stock_id']);
    return $item_info['units'];
}
function tran_date($row)
{
    return $row['tran_date'];
}
function return_link($row)
{
    if($row['returnable'] ==1){
        if (wf_is_approved (ST_ISSUEMATERIAL, $row["trans_no"]))
        {
            return pager_link( _("Return"),
                "/inventory/return_issued_materials.php?ISNumber=" . $row["trans_no"], ICON_RECEIVE);
        } else {
            return "Returnable";
        }
    }else{
        return 'Not Returnable';
    }
    
}
function systype_name($dummy,$type)
{
    global $systypes_array;
    return $systypes_array[$type];
}

function wf_status($row)
{
    return get_wf_status(ST_ISSUEMATERIAL, $row["trans_no"]);
}

function prt_link_outpass($row)
{
    if (wf_is_approved (ST_ISSUEMATERIAL, $row["trans_no"]))
        return print_document_link($row['trans_no'], _("Print Out Pass"), true, ST_ISSUEMATERIAL, ICON_PRINT);
    else
        return "";
}


//---------------------------------------------------------------------------------------------

$sql = get_sql_for_material_movements($_POST['AfterDate'], $_POST['ToDate'],
    ST_ISSUEMATERIAL,$_POST['supplier_id'],$_POST['reference']);

$cols = array(
        _("Trans#") => array('fun'=>'trans_no', 'ord'=>''),
         _("Reference") => array('fun'=>'reference', 'ord'=>''), 
//          _("Type") => array('fun'=>'systype_name', 'ord'=>''),
        _("Date") => array('fun'=>'tran_date', 'type'=>'date'),
        _("Supplier") => array('fun'=>'supplier'),
        _("From Location") => array('fun'=>'from_loc'),
        _("To Location") => array('fun'=>'to_loc'),
      
        _("Item") => array('fun'=>'item'),
        _("Issued Qty") => array('fun'=>'quantity'),
        _("Unit") => array('fun'=>'unit'),
       
        array('insert'=>true, 'fun'=>'prt_link_outpass'),
        array('insert'=>true, 'fun'=>'return_link'),
    array('insert'=>true, 'fun'=>'wf_status')
);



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
