<?php
/**********************************************************************
 * 14082017::Ticket#354 - Auto calculation of raw materials to meet a sales order
 * 16122017::Ticket#486: Increase number of decimals in stock master management
***********************************************************************/
$page_security = 'SA_SALESPRICE';
if (!@$_GET['popup'])
	$path_to_root = "..";
else	
	$path_to_root = "../..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/sales/includes/db/sales_types_db.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");

include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");

include_once($path_to_root . "/includes/manufacturing.inc");

if (!@$_GET['popup'])
	page(_($help_context = "Product Data Sheet"));

//---------------------------------------------------------------------------------------------------

check_db_has_bom_stock_items(_("There are no manufactured or kit items defined in the system."));
	
check_db_has_workcentres(_("There are no work centres defined in the system. BOMs require at least one work centre be defined."));
	
simple_page_mode(true);
$selected_component = $selected_id;
//---------------------------------------------------------------------------------------------------
$input_error = 0;

global $datasheet_types;

if (isset($_GET['stock_id']))
{
    $_POST['stock_id'] = $_GET['stock_id'];
    $selected_parent =  $_GET['stock_id'];
}

//---------------------------------------------------------------------------------------------------
//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
function display_datasheet_items($selected_parent)
{
    global $datasheet_types, $datasheet_criteria;
    
    echo br();
    
    //$result = get_bom($selected_parent);
    $result = get_datasheet_item($selected_parent);
    div_start('bom');
    start_table(TABLESTYLE, "width=60%");
    $th = array(_("Code"), _("Description"), _("Units"), _("Category"), _("Item Class"), _("Quantity Criteria"), _("Quantity"), _("Weight Criteria"), _("Weight"), '','');
    table_header($th);
    
    $k = 0;
    while ($myrow = db_fetch($result))
    {
        
        alt_table_row_color($k);
        
        label_cell($myrow["component"]);
        label_cell($myrow["description"]);
        label_cell($myrow["units"]);
        
        $item_result = get_item($myrow["component"]);
        $category_description = $item_result['category_description'];
        $item_class = $datasheet_types[$item_result['item_class']];
        
        label_cell($category_description);
        
        label_cell($item_class);
        //label_cell($datasheet_types[$myrow['ItemClass']]);
        
        label_cell($datasheet_criteria[$myrow['quantity_criteria']]);
        label_cell($myrow["quantity"] . "%");
        //qty_cell($myrow["quantity"], false, get_qty_dec($myrow["component"]));
        
        label_cell($datasheet_criteria[$myrow['weight_criteria']]);
        //qty_cell($myrow["weight"], false, get_qty_dec($myrow["component"]));
        label_cell($myrow["weight"] . "%");
        
        edit_button_cell("Edit".$myrow['id'], _("Edit"));
        delete_button_cell("Delete".$myrow['id'], _("Delete"));
        end_row();
        
    } //END WHILE LIST LOOP
    end_table();
    div_end();
}

//--------------------------------------------------------------------------------------------------
//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
function on_submit($selected_parent, $selected_component=-1)
{
    $success = false;
    if (!check_num('quantity', 0))
    {
        display_error(_("The quantity entered must be numeric and greater than zero."));
        set_focus('quantity');
        return $success;
    }
    
    if ($selected_component != -1)
    {
        update_datasheet_item($selected_parent, $selected_component, input_num('quantity'), input_num('weight'), $_POST['quantity_criteria'], $_POST['weight_criteria']);
        display_notification(_('Selected component has been updated'));
        $Mode = 'RESET';
        $success = true;
    }
    else
    {
        
        /*Selected component is null cos no item selected on first time round
         so must be adding a record must be Submitting new entries in the new
         component form */
        
        //need to check not recursive bom component of itself!
        if (!check_for_recursive_datasheet($selected_parent, $_POST['component']))
        {
            
            /*Now check to see that the component is not already on the bom */
            if (!is_component_already_on_datasheet($_POST['component'], $selected_parent))
            {
                add_datasheet_item($selected_parent, $_POST['component'], input_num('quantity'), input_num('weight'), $_POST['quantity_criteria'], $_POST['weight_criteria']);
                display_notification(_("A new component part has been added to the datasheet for this item."));
                $Mode = 'RESET';
                $success = true;
            }
            else
            {
                /*The component must already be on the bom */
                display_error(_("The selected component is already on this datasheet. You can modify it's quantity but it cannot appear more than once on the same datasheet."));
            }
            
        } //end of if its not a recursive bom
        else
        {
            display_error(_("The selected component is a parent of the current item. Recursive Data Pages are not allowed."));
        }
    }
    return $success;
}

//----------------------------------------------------------------------------------------------------

if ($Mode=='ADD_ITEM' || $Mode=='UPDATE_ITEM') 
{
    $selected_parent = $_POST['stock_id'];
    $success = on_submit($selected_parent, $selected_id);
    if ($success)
        $Mode = 'RESET';
}

//--------------------------------------------------------------------------------------------------
//New code
if ($Mode == 'Delete')
{
    delete_datasheet_item($selected_id);
    
    display_notification(_("The component item has been deleted from this datasheet"));
    $Mode = 'RESET';
}

if ($Mode == 'RESET')
{
    $selected_id = -1;
    unset($_POST['quantity']);
}
//New code ends here
//------------------------------------------------------------------------------------------------------

if (list_updated('stock_id')) {
	//$Ajax->activate('price_table');//Comment::Rosh::Add::02022014::Commented
	//$Ajax->activate('price_details');//Comment::Rosh::Add::02022014::Commented
	$Ajax->activate('_page_body');//Comment::Rosh::Add::02022014
}

//---------------------------------------------------------------------------------------------------
//New Code
display_datasheet_items($selected_parent);

//--------------------------------------------------------------------------------------
//echo '<br>';
echo br();

start_table(TABLESTYLE2);

if ($selected_id != -1)
{
    if ($Mode == 'Edit') {
        //editing a selected component from the link to the line item
        $myrow = get_component_from_datasheet($selected_id);
        
        $_POST['component'] = $myrow["component"];
//         $_POST['quantity'] = number_format2($myrow["quantity"], get_qty_dec($myrow["component"]));
//         $_POST['weight'] = number_format2($myrow["weight"], get_qty_dec($myrow["component"]));
        $_POST['quantity'] = number_format2($myrow["quantity"], 5);
        $_POST['weight'] = number_format2($myrow["weight"], 5);
        
        $_POST['quantity_criteria'] = $myrow["quantity_criteria"];
        $_POST['weight_criteria'] = $myrow["weight_criteria"];
        
        label_row(_("Component:"), $myrow["component"] . " - " . $myrow["description"]);
    }
    hidden('selected_id', $selected_id);
}
else
{
    start_row();
    label_cell(_("Component:"), "class='label'");
    
    echo "<td>";
    echo stock_component_items_list('component', $selected_parent, null, false, true);
    if (get_post('_component_update'))
    {
        $Ajax->activate('quantity');
        $Ajax->activate('category_desc');
        $Ajax->activate('item_class');
    }
    echo "</td>";
    end_row();
}
hidden('stock_id', $selected_parent);

$item_result = get_item(get_post('component'));
$uom = $item_result["units"];

$category_description = $item_result['category_description'];
$_POST['category_desc'] = $item_result['category_description'];
$_POST['item_class'] = $datasheet_types[$item_result['item_class']];//$datasheet_types[$item_result['item_class']]

text_row(_("UOM:"), 'uom', $uom, 75, 100);

text_row(_("Category:"), 'category_desc', null, 75, 100);

text_row(_("Item Class:"), 'item_class', null, 75, 100);

// $dec = get_qty_dec(get_post('component'));
// $_POST['quantity'] = number_format2(input_num('quantity',1), $dec);

datasheet_criteria_list_cells(_("Quantity Criteria:"), 'quantity_criteria', null);
qty_row(_("% Quantity:"), 'quantity', null, null, null, 5);

datasheet_criteria_list_cells(_("Weight Criteria:"), 'weight_criteria', null);
qty_row(_("% Weight(Kg):"), 'weight', 0.0, null, null, 5);

end_table(1);
submit_add_or_update_center($selected_id == -1, '', 'both');


//New code ends here

//------------------------------------------------------------------------------------------------

hidden('selected_id', $selected_id);
if (@$_GET['popup'])
{
	hidden('_tabs_sel', get_post('_tabs_sel'));
	hidden('popup', @$_GET['popup']);
}

end_form();
if (!@$_GET['popup'])
	end_page(@$_GET['popup'], false, false);
?>
