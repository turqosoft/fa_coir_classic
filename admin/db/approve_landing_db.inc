<?php
//----------------------------------------------------------------------------------------
//15082017::Ticket#358 - Multi step GRN to trap errors entered by the receiver
//01092017::Added - Ticket#393: Multi Step GRN for Service Order
function get_sql_for_item_landings($order_no=0, $outstanding=false, $approved=false)
{
    $sql = "SELECT ".TB_PREF."landing_items.* FROM ".TB_PREF."landing_items WHERE 1=1";
    
    if ($order_no != 0)
        $sql .= " AND order_no=".db_escape($order_no);
        if ($outstanding)
            $sql .= " AND qty_landed - qty_approved > 0";
            
            if (!$approved)
                $sql .= " AND approved = 0";
                $sql .= " ORDER BY landing_no";
                
                error_log(sprintf(_("YIS::po_db.inc::get_sql_for_landed_po_items()::SQL::: %s"), $sql));
                
                return $sql;
}

function get_sql_for_landings($order_type=0, $all=false)//By default return only un-approved landings
{
    $sql = "SELECT DISTINCT li.order_no, li.landing_type , ".TB_PREF."suppliers.supp_name,  ".TB_PREF."suppliers.supp_account_no,".TB_PREF."suppliers.tax_included,
            ".TB_PREF."suppliers.gst_no AS tax_id,".TB_PREF."suppliers.curr_code, ".TB_PREF."suppliers.payment_terms,
            ".TB_PREF."locations.location_name, ".TB_PREF."suppliers.address, ".TB_PREF."suppliers.contact, ".TB_PREF."suppliers.tax_group_id,
                IF(li.landing_type=18, po.reference, so.reference) as reference,
                IF(li.landing_type=18, po.ord_date, so.ord_date) as orddate,
                IF(li.landing_type=18, po.required_by, so.required_by) as requiredby,
                IF(li.landing_type=18, po.dimension_id, so.dimension_id) as dimensionid 
            FROM ".TB_PREF."landing_items li
            LEFT JOIN ".TB_PREF."suppliers ON li.supplier_id=".TB_PREF."suppliers.supplier_id
            LEFT JOIN ".TB_PREF."locations ON ".TB_PREF."locations.loc_code=li.loc_code
            LEFT JOIN ".TB_PREF."purch_orders as po ON po.order_no=li.order_no
            LEFT JOIN ".TB_PREF."service_orders as so ON so.order_no=li.order_no
            WHERE 1=1";
    
    if ($order_type != 0)
    {
        $sql .= " AND li.landing_type = $order_type";
    }
    
    if (!$all)
        $sql .= " AND li.approved = 0";
    
        error_log(sprintf(_("!!!!!!!!!!!!YIS::approve_landing_db.inc::get_sql_for_landings()::SQL::: %s"), $sql));
        return $sql;
}

function get_landings_for_orderdetailitem($order_detail_item, $order_type=0, $approved=false)
{
    $sql = "SELECT ".TB_PREF."landing_items.* FROM ".TB_PREF."landing_items WHERE po_detail_item = ".db_escape($order_detail_item);
    
    if ($order_type != 0)
    {
        $sql .= " AND landing_type = " . $order_type;
    }
    
    if (!$approved)
    {
        $sql .= " AND approved = 0";
    }
    
    $sql .= " ORDER BY landing_no";
        
    error_log(sprintf(_("YIS::approve_landing_db.inc::get_landings_for_orderdetailitem()::SQL::: %s"), $sql));
        
    $result = db_query($sql, "could not get landing for order detail item");
    return $result;
}


