<?php
/**********************************************************************
 * 17102016::#88 - Ability to add notes to sales & Purchase transactions
 * 13092017::Ticket#408: Ability to generate email notification on entering notes for a sales order
***********************************************************************/
$page_security = 'SA_SALESORDER';
$path_to_root = "..";
include($path_to_root . "/includes/session.inc");

page(_($help_context = "Notes"));

include($path_to_root . "/includes/ui.inc");
include($path_to_root . "/includes/db/emailer_db.inc");

//simple_page_mode(true);

if (isset($_GET['OrderNumber']) && is_numeric($_GET['OrderNumber'])) {
    $help_context = 'Additional Notes For Sales Order';
    $trans_type = ST_SALESORDER;
    $trans_no = $_GET['OrderNumber'];
    $_SESSION['page_title'] = sprintf( _("Notes For Sales Order # %d"), $_GET['OrderNumber']);
} elseif (isset($_GET['QuotationNumber']) && is_numeric($_GET['QuotationNumber'])) {
    $help_context = 'Additional Notes For Sales Quotation';
    $trans_type = ST_SALESQUOTE;
    $trans_no = $_GET['OrderNumber'];
    $_SESSION['page_title'] = sprintf( _("Notes For Sales Quotation # %d"), $_GET['QuotationNumber']);
} elseif (isset($_GET['transno']) && is_numeric($_GET['transno'])) {
    $help_context = 'Additional Notes For Sales Transaction';
    $trans_type = $_GET['type'];
    $trans_no = $_GET['transno'];
    $_SESSION['page_title'] = sprintf( _("Notes For Sales Quotation # %d"), $_GET['QuotationNumber']);
} else {
    $trans_type = $_POST['trans_type'];
    $trans_no = $_POST['trans_no'];
}


if (isset($_POST['ADD_NOTES'])) 
{
    add_cust_trans_notes($_POST['trans_no'], $_POST['trans_type'], $_POST['notes']);
    add_emailer($_POST['trans_no'], $_POST['trans_type'], 4);//Action type =4 denotes notes
    $_POST['notes'] = "";
    display_notification(_("New Notes Added."));
    $Ajax->activate('_page_body');
} 

function view_link($trans_type, $trans_no)
{
    return  get_customer_trans_view_str($trans_type, $trans_no);
}


//-------------------------------------------------------------------------------------------------

//$result = get_sales_groups(check_value('show_inactive'));
$result = get_cust_trans_notes($trans_no, $trans_type);

global $systypes_array;

start_form();
start_table(TABLESTYLE, "width=60%");
$th = array(_("Sl#"), _("Transaction#"), _("Type"), _("Notes"), _("Added On"), _("By"));

table_header($th);
$k = 0; 

while ($myrow = db_fetch($result)) 
{
	
	alt_table_row_color($k);
		
    label_cell($myrow["id"]);
    //label_cell($myrow["trans_no"]);
    label_cell(view_link($myrow["trans_type"], $myrow["trans_no"]));
    $trans_type_name = $systypes_array[$myrow["trans_type"]];
    
    label_cell($trans_type_name);
    label_cell($myrow["notes"]);
    label_cell(sql2date($myrow["notes_date"]));
    $user_info = get_user($myrow["created_user_id"]);
    $user_name = $user_info["real_name"];
    label_cell($user_name);
	end_row();
}

end_table(1);

//-------------------------------------------------------------------------------------------------

start_table(TABLESTYLE2);

hidden('trans_no', $trans_no);
hidden('trans_type', $trans_type);
textarea_row(_("New Note:"), 'notes', null, 100, 8);

end_table(1);

submit_center( 'ADD_NOTES', _('Add Notes'), true, '',  'default');


end_form();

end_page();
?>
