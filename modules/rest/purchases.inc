<?php
//List of Suppliers
function supplier_list($inactive=0)
{
    $sql = "SELECT supplier_id, supp_name FROM ".TB_PREF."suppliers WHERE 1=1";
    if ($inactive == 0)
        $sql .= " AND inactive = 0";
        $result = db_query($sql, "could not get supplier list");
        
        $item_index = 0;
        while ($data = db_fetch($result, "error"))
        {
            $info[$item_index]['supplier_id']					= $data['supplier_id'];
            $info[$item_index]['supp_name']					= $data['supp_name'];
            $item_index++;
        }
        return $info;
}
