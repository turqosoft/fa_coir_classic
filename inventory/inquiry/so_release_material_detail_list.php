<?php
/*
 * NEW::18042018::Ticket#608: Return excess/damaged raw materials delivered to suppliers
 */
$page_security = 'SA_LANDINGANALYTIC';
$path_to_root="../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");
include_once($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Service Order Deliveries for Return"), false, false, "", $js);
}
if (isset($_GET['order_number']))
{
	$order_number = $_GET['order_number'];
}

//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchLandings')) 
{
	$Ajax->activate('orders_tbl');
} elseif (get_post('_order_number_changed')) 
{
	$disable = get_post('order_number') !== '';

	$Ajax->addDisable(true, 'OrdersAfterDate', $disable);
	$Ajax->addDisable(true, 'OrdersToDate', $disable);
	$Ajax->addDisable(true, 'StockLocation', $disable);
	$Ajax->addDisable(true, '_SelectStockFromList_edit', $disable);
	$Ajax->addDisable(true, 'SelectStockFromList', $disable);

	if ($disable) {
		$Ajax->addFocus(true, 'order_number');
	} else
		$Ajax->addFocus(true, 'OrdersAfterDate');

	$Ajax->activate('orders_tbl');
}
//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();

date_cells(_("From:"), 'LandingAfterDate', '', null, -30);
date_cells(_("to:"), 'LandingToDate');

locations_list_cells(_("into location:"), 'StockLocation', null, true);

stock_items_list_cells(_("Item:"), 'SelectStockFromList', null, true);

end_row();
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();

text_cells(_("Service Order Ref#:"), 'so_ref');
supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);

submit_cells('SearchLandings', _("Search"),'',_('Select documents'), 'default');
end_row();
end_table(1);
//---------------------------------------------------------------------------------------------
if (isset($_POST['order_number']))
{
	$order_number = $_POST['order_number'];
}

if (isset($_POST['SelectStockFromList']) &&	($_POST['SelectStockFromList'] != "") &&
	($_POST['SelectStockFromList'] != ALL_TEXT))
{
 	$selected_stock_item = $_POST['SelectStockFromList'];
}
else
{
	unset($selected_stock_item);
}

//---------------------------------------------------------------------------------------------
// function trans_view($trans)
// {
// 	return get_trans_view_str(ST_PURCHORDER, $trans["order_no"]);
// }

//06032017::Show project info
// function project($trans)
// {
//     if ($trans["dimension_id"] != 0)
//     {
//         $dimension_string = get_dimension_string($trans["dimension_id"]);
//         if (!$dimension_string)
//             $dimension_string = "NIL";
//         else 
//             return $dimension_string;
//     } else {
//         return "NIL";
//     }
// }
// function project($trans)
// {
//     if ($trans["dimension"] != NULL && strlen($trans["dimension"]) > 0)
//         return $trans["dimension"];
//     else 
//         return "NIL";
// }

// function sales_order($row)
// {
//     return $row['sales_ref'];
// }

// function project_description($trans)
// {
//     if ($trans["dimension_id"] != 0)
//     {
//         $dimension_string = get_dimension_description($trans["dimension_id"]);
//         if (!$dimension_string)
//             $dimension_string = "NIL";
//             else
//         return $dimension_string;
//     } else {
//         return "NIL";
//     }
// }

// function landing_view($row)
// {
//     return $row['id'];
// }
// function landing_type($row)
// {
//     if ($row[landing_type] == ST_PURCHORDER)
//     {
//         return "Purchase Order";
//     } else if ($row['landing_type'] == ST_SERVICEORDER)
//     {
//         return "Service Order";
//     }
// }
// function qty($row)
// {
//     return $row['qty_landed'];
// }
// function qty_approved($row)
// {
//     return $row['qty_approved'];
// }
// function wht($row)
// {
//     return $row['unit_weight_landed'];
// }
// function wht_approved($row)
// {
//     return $row['unit_weight_approved'];
// }
// function amount($row)
// {
//     $rate = 0;
//     if ($row[landing_type] == ST_PURCHORDER)
//     {
//         $result = get_po_item($row['po_detail_item']);
//         $rate = $result['unit_price'];
//     } else if ($row['landing_type'] == ST_SERVICEORDER)
//     {
//         $result = get_so_item($row['po_detail_item']);
//         $rate = $result['unit_service_price'];
//     }
//     return $rate * $row['qty_landed'];
// }

//////////
// function delivery_no($row)
// {
//     return $row['id'];
// }
// function reference($row)
// {
//     return $row['reference'];
// }
// function service_order($row)
// {
//     return get_trans_view_str(ST_SERVICEORDER, $row["order_no"]);
//     //return $row['order_no'];
// }
// function supplier($row)
// {
//     return $row['supp_name'];
// }
// function location($row)
// {
//     return $row['location_name'];
// }
// function delivery_date($row)
// {
//     return $row['date_delivered'];
// }
function prt_link($row)
{
    return print_document_link($row['id'], _("Delivery Report"), true, ST_SOISSUE, ICON_PRINT);
}

//30012018::Ticket#559: Ability to modify service order Deliveries
function edit_link($row)
{
    if ($_SESSION['wa_current_user']->can_access(SA_RELEASE_SO))
    {
        return pager_link( _("Edit"),
                "/inventory/so_delivery_from_material_list.php?SONumber=".$row["order_no"]."&ModifyDeliveryNumber=" . $row['id'], ICON_EDIT);
    }
}


//---------------------------------------------------------------------------------------------
function delivery_no($row)
{
    return $row['delivery_no'];
}
function delivery_ref($row)
{
    return $row['reference'];
}
function service_order($row)
{
    //return $row['soreference'];
    return get_trans_view_str(ST_SERVICEORDER, $row["order_no"]);
}
function service_order_ref($row)//Not working
{
    return $row['soreference'];
}

function supplier($row)
{
    return $row['supp_name'];
}
function location($row)
{
    return $row['loc_code'];
}
function delivery_date($row)
{
    return $row['date_delivered'];
}
function item($row)
{
    $item = get_item($row['stock_id']);
    return $item['description'];
    //return $row['soitem'];
}
function quantity($row)
{
    $item = get_item($row['stock_id']);
    return $row['qty_delivered'] . " " . $item['units'];
}
function weight($row)
{
    return $row['weight_delivered'];
}
function return_link($row)
{
    return pager_link( _("Return items preiviously released."),
            "/inventory/so_return_against_delivery.php?ReturnDeliveryNumber=" . $row["delivery_no"] . "&stock_id=" . $row['stock_id'] . "&SONumber=" . $row['order_no'], ICON_RECEIVE);
}
//---------------------------------------------------------------------------------------------

$sql = get_sql_for_so_delivered_items(0);
//$sql = get_sql_for_delivery(0, true);
//$sql = get_sql_for_landings();

$cols = array(
        _("Delivery#") => array('fun'=>'delivery_no', 'ord'=>''),
        _("Ref.") => array('fun'=>'delivery_ref'),
        _("Service Order") => array('fun'=>'service_order'),
        _("Service Ref.") => array('fun'=>'service_order_ref'),
        _("Supplier") => array('fun'=>'supplier'),
        _("Location") => array('fun'=>'location'),
        _("Delivery Date") => array('fun'=>'delivery_date', 'type'=>'date'),
        _("Item") => array('fun'=>'item'),
        _("Quantity") => array('fun'=>'quantity'),
        _("Weight") => array('fun'=>'weight'),
        array('insert'=>true, 'fun'=>'return_link')
);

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
