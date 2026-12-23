<?php
/**********************************************************************
    Copyright (C) YIS.
    02102017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery - View Stuffing
***********************************************************************/

$page_security = 'SA_SALESTRANSVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/sales/includes/cart_class.inc");

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");

include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_delivery_db.inc");

include_once($path_to_root . "/includes/current_user.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 600);

page(_($help_context = "View Stuffing"), true, false, "", $js);


if ($_GET['trans_no'] != "")
{
    $stuffing_no = $_GET['trans_no'];
}
display_heading(sprintf(_("Stuffing #%d"),$stuffing_no));


function display_stuffing_header($stuffing_no)
{
    $myrow = get_stuffing($stuffing_no);
    
    br(1);
    start_table(TABLESTYLE);
    $th = array(_("Stuffing #"), _("Reference"), _("For Order #"), _("From Location"), _("Date of Stuffing"));
    table_header($th);
    
    start_row();
    label_cell($myrow["stuffing_id"]);
    label_cell($myrow["reference"]);
    //label_cell(get_trans_view_str(ST_SALESORDER,$myrow["order_"]));
    label_cell(get_customer_trans_min_view_str(ST_SALESORDER, $myrow["order_"]));
    label_cell($myrow["loc_code"]);
    label_cell(sql2date($myrow["tran_date"]));
    end_row();
    start_row();
    label_cell($myrow["memo_"]);
    end_row();
    
    end_table(1);
}

function display_stuffing_details($stuffing_no)
{
    $result = get_stuffing_details($stuffing_no);
    
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no items for this stuffing."));
    }
    else
    {
        start_table(TABLESTYLE);
        $th = array(_("Item Code"), _("Name"), _("Quantity"), _("Units"), _("Pkg. Quantity"), _("Pkg. Units"), _("Total Quantity") );
        
        table_header($th);
        
        $j = 1;
        $k = 0; //row colour counter
        
        $total_cost = 0;
        
        while ($myrow = db_fetch($result))
        {
            
            alt_table_row_color($k);
            
            label_cell($myrow["stock_id"]);
            label_cell($myrow["description"]);
            
            qty_cell($myrow["quantity_stuffed"], false, get_qty_dec($myrow["stock_id"]));
            label_cell($myrow["units"]);

            qty_cell($myrow["package_quantity_stuffed"], false, get_qty_dec($myrow["stock_id"]));
            label_cell($myrow["packages"]);
            
            qty_cell($myrow["package_quantity_stuffed"] > 0 ? $myrow["package_quantity_stuffed"] * $myrow["quantity_stuffed"] : $myrow["quantity_stuffed"], false, get_qty_dec($myrow["stock_id"]));
            
            end_row();;
            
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

display_stuffing_header($stuffing_no);

display_heading2(_("Stuffed Item List"));

display_stuffing_details($stuffing_no);

//-------------------------------------------------------------------------------------------------

echo "<br>";

end_page(true, false, false, ST_STUFFING, $stuffing_no);
?>
