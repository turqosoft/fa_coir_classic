<?php
/**********************************************************************
    Copyright (C) YIS
    Added::31032017::Ticket#196 - View dimension details
    13062017::Ticket#302-Format Project inquiry page and provide link to edit order transactions
***********************************************************************/
$page_security = 'SA_DIMENSION';
$path_to_root = "..";
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/manufacturing.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/admin/db/tags_db.inc");
include_once($path_to_root . "/dimensions/includes/dimensions_db.inc");
include_once($path_to_root . "/dimensions/includes/checklist_db.inc");
include_once($path_to_root . "/dimensions/includes/dimensions_ui.inc");

include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/work_orders_db.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");
include_once($path_to_root . "/purchasing/includes/db/supp_trans_db.inc");
include_once($path_to_root . "/purchasing/includes/db/invoice_db.inc");

include_once($path_to_root . "/gl/includes/db/gl_db_trans.inc");


//---------------------------------------------------------------------------------------

if (isset($_GET['trans_no']) && $_GET['trans_no'] != "")
{
    $id = $_GET['trans_no'];
}

if (isset($_POST['Show']))
{
    $id = $_POST['trans_no'];
    $Ajax->activate('_page_body');
}
//---------------------------------------------------------------------------------------
page(_($help_context = "Project Details for ". " # " . $id), false, false, "", $js);


//-------------------------------------------------------------------------------------
display_heading($systypes_array[ST_DIMENSION] . " # " . $id);

br(1);
$myrow = get_dimension($id);

if (strlen($myrow[0]) == 0)
{
    echo _("The dimension number sent is not valid.");
    exit;
}
start_table(TABLESTYLE);

$th = array(_("#"), _("Reference"), _("Name"), _("Type"), _("Date"), _("Due Date"));
table_header($th);

start_row();
label_cell($myrow["id"]);
label_cell($myrow["reference"]);
label_cell($myrow["name"]);
label_cell($myrow["type_"]);
label_cell(sql2date($myrow["date_"]));
label_cell(sql2date($myrow["due_date"]));
end_row();

comments_display_row(ST_DIMENSION, $id);

end_table();

if ($myrow["closed"] == true)
{
    display_note(_("This dimension is closed."));
}


start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();


if (!isset($_POST['TransFromDate']))
    $_POST['TransFromDate'] = begin_fiscalyear();
    if (!isset($_POST['TransToDate']))
        $_POST['TransToDate'] = Today();
        date_cells(_("from:"), 'TransFromDate');
        date_cells(_("to:"), 'TransToDate');
        submit_cells('Show',_("Show"), '', false);

        end_row();

        end_table();
        hidden('trans_no', $id);
        end_form();

        
        //A L L  O R D E R S
        //SALES
        echo "<center>";
        echo "<br><table cellspacing=7><tr valign=top><td>";
        display_heading2(_("Sales Orders"));
        display_sales_orders($id, $_POST['TransFromDate'], $_POST['TransToDate']);
        echo "</td></tr></table>";
        echo "<br></center>";
        //PURCHASE
        echo "<center>";
        echo "<br><table cellspacing=7>";
        echo "<tr valign=top><td>";
        display_heading2(_("Purchase Orders"));
        display_purchase_orders($id, $_POST['TransFromDate'], $_POST['TransToDate']);
        echo "</td></tr></table>";
        echo "<br></center>";
        //SERVICE
        echo "<center>";
        echo "<br><table cellspacing=7><tr valign=top><td>";
        display_heading2(_("Service Orders"));
        display_service_orders($id, $_POST['TransFromDate'], $_POST['TransToDate']);
        echo "</td></tr></table>";
        echo "<br></center>";
        //WORK
        echo "<center>";
        echo "<br><table cellspacing=7><tr valign=top><td>";
        display_heading2(_("Work Orders"));
        display_work_orders($id, $_POST['TransFromDate'], $_POST['TransToDate']);
        echo "</td></tr></table>";
        echo "<br></center>";
        
        /*
         * CHECKLIST
         */
        echo "<center>";
        echo "<br><table cellspacing=7><tr valign=top><td>";
        display_heading(_("Checklist"));
        display_checklist($id);
        echo "</td></tr></table>";
        echo "<br></center>";
        
        /*
         * SALES ORDER ITEM STATUS
         */
        echo "<center>";
        echo "<br><table cellspacing=7><tr valign=top><td>";
        display_heading(_("Sales Order Items Status"));
        display_sales_order_items_status($id);
        echo "</td></tr></table>";
        echo "<br></center>";
        

        // display_dimension_balance($id, $_POST['TransFromDate'], $_POST['TransToDate']);
        // br(1);
        /*
         * SALES TRANSACTIONS & PAYMENTS
         */
        echo "<center>";
        echo "<br><table cellspacing=7><tr valign=top><td>";
        display_heading2(_("Sales Transactions"));
        display_sales_transactions($id, $_POST['TransFromDate'], $_POST['TransToDate']);
        echo "</td><td>";
        display_heading2(_("Sales Payments"));
        display_sales_payments($id, $_POST['TransFromDate'], $_POST['TransToDate']);
        echo "</td></tr></table>";
        echo "<br></center>";


        /*
         * PURCHASE
         */
        echo "<center>";
        echo "<br><table cellspacing=7>";
        echo "<tr valign=top><td>";
        display_heading2(_("Purchase Orders"));
        display_purchase_orders($id, $_POST['TransFromDate'], $_POST['TransToDate']);
        echo "</td><td>";
        display_heading2(_("Purchase Delivery"));
        display_purchase_deliveries($id, $_POST['TransFromDate'], $_POST['TransToDate']);
        echo "</td></tr>";
        
        echo "<tr valign=top><td>";
        display_heading2(_("Purchase Transactions"));
        display_purchase_invoicecredits($id, $_POST['TransFromDate'], $_POST['TransToDate']);
        echo "</td><td>";
        display_heading2(_("Purchase Payments"));
        display_purchase_payments($id, $_POST['TransFromDate'], $_POST['TransToDate']);
        echo "</td></tr>";
        
        echo "</table>";
        echo "<br></center>";
        
        /*
         * WORK ORDER DETAILS - Will fill the page, so think before enabling
         */
//         echo "<center>";
//         echo "<br><table cellspacing=7><tr valign=top><td>";
//         display_heading2(_("Work Order Details"));
//         display_work_order_details($id, $_POST['TransFromDate'], $_POST['TransToDate']);
//         echo "</td></tr></table>";
//         echo "<br></center>";

        /*
         * RECEIPTS & PAYMENTS
         */
        echo "<center>";
        echo "<br><table cellspacing=7><tr valign=top><td>";
        display_heading2(_("Receipts & Payments"));
        display_receipts_and_payments(100,100);
        echo "</td></tr></table>";
        echo "<br></center>";
        
//--------------------------------------------------------------------------------------------

end_page();

?>
