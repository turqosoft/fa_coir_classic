<?php

$page_security = 'SA_MANUFTRANSVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/includes/session.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);
page(_($help_context = "View Packing Order"), true, false, "", $js);

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");

include_once($path_to_root . "/manufacturing/includes/db/pack_db.inc");

include_once($path_to_root . "/manufacturing/includes/pack_order_issue_ui.inc");

//-------------------------------------------------------------------------------------------------

if ($_GET['trans_no'] != "")
{
	$pk_order_no = $_GET['trans_no'];
}

//-------------------------------------------------------------------------------------------------
function display_pak($pak_order_no)
{
    $myrow = get_pack_order($pak_order_no);
    br(1);
    start_table(TABLESTYLE);
    $th = array(_("Order #"), _("Sales Reference"), _("Project"),
            _("Location"), _("Order Date"), _("Due Date"));
    table_header($th);
    
    start_row();
    label_cell($myrow["pk_order_no"]);
    label_cell($myrow["reference"]);
    //label_cell(get_trans_view_str(ST_WORKORDER,$myrow["workorder_id"]));
    //label_cell($myrow["stock_id"] . " - " . $myrow["description"]);
    label_cell($myrow["dimension_id"]);
    label_cell($myrow["location_name"]);
    label_cell(sql2date($myrow["pk_order_date"]));
    label_cell(sql2date($myrow["pk_due_date"]));
    end_row();
    
    comments_display_row(ST_PACKING, $pak_order_no);
    
    end_table(1);
    
}

//-------------------------------------------------------------------------------------------------
function display_pak_details($pack_order_no)
{
    $result = get_pack_order_details($pack_order_no);
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no items for this order."));
    }
    else
    {
        start_table(TABLESTYLE);
        $th = array(_("Item"), _("Quantity"), _("Packed Quantity"), _("Units"), _("Package"), _("Packed Package"), _("Package Units"));
        
        table_header($th);
        
        $j = 1;
        $k = 0; //row colour counter
        
        $total_cost = 0;
        
        while ($myrow = db_fetch($result))
        {
            
            alt_table_row_color($k);
            
            label_cell($myrow["stock_id"]  . " - " . $myrow["description"]);
            qty_cell($myrow["quantity"], false, get_qty_dec($myrow["stock_id"]));
            qty_cell($myrow["pkd_quantity"], false, get_qty_dec($myrow["stock_id"]));
            label_cell($myrow["units"]);
            qty_cell($myrow["package_quantity"], false, get_qty_dec($myrow["stock_id"]));
            qty_cell($myrow["pkd_package_quantity"], false, get_qty_dec($myrow["stock_id"]));
            label_cell($myrow["packages"]);
            end_row();
            
            $j++;
            If ($j == 12)
            {
                $j = 1;
                table_header($th);
            }//end of page full new headings if
        }//end of while
        
        end_table();
    }
}

function diaplay_packing($pk_order_no)
{
    echo("<br>");
    display_heading("Packing Details");
    
    $result = get_pack_order_packing($pk_order_no);
    
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no items for this packing."));
    }
    else
    {
        start_table(TABLESTYLE);
        $th = array(_("Item"), _("Packed Quantity"), _("Units"), _("Packed Package"), _("Package Units"), _("Packed Date"));
        
        table_header($th);
        
        $j = 1;
        $k = 0; //row colour counter
        
        $total_cost = 0;
        
        while ($myrow = db_fetch($result))
        {
            
            alt_table_row_color($k);
            
            label_cell($myrow["stock_id"]  . " - " . $myrow["description"]);
            qty_cell($myrow["quantity"], false, get_qty_dec($myrow["stock_id"]));
            label_cell($myrow["units"]);
            qty_cell($myrow["package_quantity"], false, get_qty_dec($myrow["stock_id"]));
            label_cell($myrow["packages"]);
            label_cell(sql2date($myrow["pk_date"]));
            end_row();
            
            $j++;
            If ($j == 12)
            {
                $j = 1;
                table_header($th);
            }//end of page full new headings if
        }//end of while
        
        end_table();
    }
    
}
//-------------------------------------------------------------------------------------------------

display_heading($systypes_array[ST_PACKING] . " # " . $pk_order_no);

display_pak($pk_order_no);

display_heading2(_("Paking Order Items"));

display_pak_details($pk_order_no);

display_pk_order_previous_issues($pk_order_no);

diaplay_packing($pk_order_no);
//-------------------------------------------------------------------------------------------------

echo "<br>";

end_page(true, false, false, ST_PACKING, $wo_issue_no);