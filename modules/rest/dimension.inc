<?php
//List of Projects
function dimension_list($inactive=0)
{
    $sql = "SELECT id, name FROM ".TB_PREF."dimensions WHERE 1=1";
    if ($inactive == 0)
        $sql .= " AND closed = 0";
        $result = db_query($sql, "could not get dimension list");
        
        $item_index = 0;
        while ($data = db_fetch($result, "error"))
        {
            $info[$item_index]['id']					= $data['id'];
            $info[$item_index]['name']					= $data['name'];
            $item_index++;
        }
        return $info;
}
