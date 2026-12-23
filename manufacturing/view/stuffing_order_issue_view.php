 <?php
/**********************************************************************
    Copyright (C) YIS.
    16092019::Feature#4:Packing and Stuffing
***********************************************************************/

$page_security = 'SA_MANUFTRANSVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/sales/includes/cart_class.inc");

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");

include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_delivery_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/stuffing_order_issues_db.inc");

include_once($path_to_root . "/includes/current_user.inc");
include_once($path_to_root . "/includes/ui/ui_view.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 600);

page(_($help_context = "View Stuffing Order Issue"), true, false, "", $js);


if ($_GET['trans_no'] != "")
{
    $issue_no = $_GET['trans_no'];
}
display_heading(sprintf(_("Stuffing Order Issue #%d"),$issue_no));

function display_stuffing_order_issue($issue_id)
{
    $myrow = get_stuffing_order_issued($issue_id,ST_STUFFINGORDER_ISSUE);
    
    
    $stoh = get_stuffing_order_header($myrow["so_stuffed_id"], ST_SALESORDER_STUFFING);
    
    br(1);
    start_table(TABLESTYLE);
    $th = array(_("Issue #"), _("Reference"), _("For Stuffing Order #"),_("Stuffing Order Ref"),
        _("From Location"),  _("To Location"),  _("Date of Issue"));
    table_header($th);
    
    start_row();
    label_cell($myrow["issue_no"]);
    label_cell($myrow["reference"]);
    label_cell(get_manufacturing_trans_view_str(ST_SALESORDER_STUFFING, $myrow["so_stuffed_id"]));
    label_cell($stoh["reference"]);
    
    label_cell($myrow["location_name"]);
    
    label_cell(get_location_name($stoh["loc_code"]));
    label_cell(sql2date($myrow["issue_date"]));
    end_row();
    start_row();
//     label_cell($myrow["notes"]);
    comments_display_row(ST_STUFFINGORDER_ISSUE, $issue_id);
    end_row();
    
    end_table(1);
}
function display_stuffing_order_issue_items_view($issue_id)
{
    $result = get_stuffing_order_issue_items($issue_id);
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no items for this issue."));
    }
    else
    {
        start_table(TABLESTYLE);
        $th = array(_("SI#"), _("Item"), _("Issued Quantity"), _("Returned Quantity"), _("Units") );
        
        table_header($th);
        
        $j = 1;
        $k = 0; //row colour counter
        
        $slno = 0;
        while ($issue_item = db_fetch($result))
        {
            $slno++;
            alt_table_row_color($k);
            label_cell($slno);
            label_cell($issue_item["stock_id"]."-".$issue_item["description"]);
            label_cell($issue_item["qty_issued"]);
            label_cell($issue_item["return_qty"]);
            label_cell($issue_item["units"]);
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

display_stuffing_order_issue($issue_no);

display_heading2(_("Items for this Issue"));

display_stuffing_order_issue_items_view($issue_no);

// display_heading2(_("Issues"));
// display_wo_issues($woid);

//-------------------------------------------------------------------------------------------------

echo "<br>";

end_page(true, false, false, ST_STUFFINGORDER_ISSUE, $issue_no);
?>
