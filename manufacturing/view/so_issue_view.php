<?php
/**********************************************************************
 YIS::Added::28022017
 25102017::Ticket#451: Show service order material issue delivery in View service order
 18012018::Ticket#557: Show service issue comments in View Issue
 ***********************************************************************/
$page_security = 'SA_MANUFTRANSVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/includes/session.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);
page(_($help_context = "View Service Order Issue"), true, false, "", $js);

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/manufacturing.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");

//-------------------------------------------------------------------------------------------------

if ($_GET['trans_no'] != "")
{
	$so_issue_no = $_GET['trans_no'];
}

//-------------------------------------------------------------------------------------------------
//19122017::Ticket#504: Restructure Issue Items to service order screen
//18012018::Ticket#557: Show service issue comments in View Issue
function display_so_issue($issue_no)
{
    $myrow = get_service_order_issue($issue_no);

	br(1);
    start_table(TABLESTYLE);
    $th = array(_("Issue #"), _("Reference"), _("For Service Order #"),
    	_("From Location"), _("To Work Centre"), _("Date of Issue"));
    table_header($th);

	start_row();
	label_cell($myrow["issue_no"]);
	label_cell($myrow["reference"]);
	label_cell(get_trans_view_str(ST_SERVICEORDER,$myrow["order_no"]));
	//label_cell($myrow["stock_id"] . " - " . $myrow["description"]);
	label_cell($myrow["location_name"]);
	label_cell($myrow["WorkCentreName"]);
	label_cell(sql2date($myrow["issue_date"]));
	end_row();

    comments_display_row(ST_SOISSUE, $issue_no);

	end_table(1);

	is_voided_display(28, $issue_no, _("This issue has been voided."));
}

//-------------------------------------------------------------------------------------------------
//25102017::Ticket#451: Show service order material issue delivery in View service order
//19122017::Ticket#504: Restructure Issue Items to service order screen
function display_so_issue_details($issue_no)
{
    $result = get_service_order_issue_details($issue_no);

    if (db_num_rows($result) == 0)
    {
    	display_note(_("There are no items for this issue."));
    }
    else
    {
        start_table(TABLESTYLE);
        $th = array(_("For Item"), _("Issued Item"), _("Issued Quantity"), _("Units"), _("Issued Weight(Kg)"), _("Released Quantity"), _("Released Weight(Kg)"));

        table_header($th);

        $j = 1;
        $k = 0; //row colour counter

        $total_cost = 0;

        while ($myrow = db_fetch($result))
        {

			alt_table_row_color($k);

			$item_info = get_item($myrow["soitemcode"]);
			label_cell($item_info["stock_id"]  . " - " . $item_info["description"]);
			
        	label_cell($myrow["stock_id"]  . " - " . $myrow["description"]);
        	qty_cell($myrow["qty_issued"] + (.01*$myrow["qty_issued"]*$myrow["wastage"]), false, get_qty_dec($myrow["stock_id"]));
			label_cell($myrow["units"]);
			qty_cell($myrow["unit_weight_issued"] + (.01*$myrow["unit_weight_issued"]*$myrow["weight_wastage"]), false, get_qty_dec($myrow["stock_id"]));
			//Get the quantity delivered
			$delivery_details = get_service_order_deliveries($myrow["issue_detail_no"]);
			if (db_num_rows($delivery_details) > 0)
			{
			    $delivery_detail = db_fetch($delivery_details);
			    qty_cell($delivery_detail["delivered_qty"]);
			    qty_cell($delivery_detail["delivered_weight"]);
			} else {
			    qty_cell(0);
			    qty_cell(0);
			}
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

display_heading($systypes_array[ST_SOISSUE] . " # " . $so_issue_no);

display_so_issue($so_issue_no);

display_heading2(_("Items for this Issue"));

display_so_issue_details($so_issue_no);

//-------------------------------------------------------------------------------------------------

echo "<br>";

end_page(true, false, false, ST_SOISSUE, $so_issue_no);

?>

