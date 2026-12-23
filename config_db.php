<?php

/*
 * Connection Information for the database
 * $def_coy - the default company that is pre-selected on login
 *
 * 'host' - the computer ip address or name where the database is. The default is 'localhost' assuming that the web server is also the sql server.
 *
 * 'dbuser' - the user name under which the company database should be accessed.
 * NB it is not secure to use root as the dbuser with no password - a user with appropriate privileges must be set up.
 *
 * 'dbpassword' - the password required for the dbuser to authorise the above database user.
 *
 * 'dbname' - the name of the database as defined in the RDMS being used. Typically RDMS allow many databases to be maintained under the same server.
 * 'tbpref' - prefix on table names, or '' if not used. Always use non-empty prefixes if multiply company use the same database.
 */
$def_coy = 0;

$tb_pref_counter = 0;
$remote = true;
$env = "PROD";

if ($remote && $env == "PROD") {
    $username = 'root';
    $password = 'Yukti123';
    $hostname = 'mysql5.6';
    $port = '3306';
    $db = 'classic_prod_r01v01l01';
} elseif ($remote && $env == "UAT") {
    $username = "root";
    $password = 'Yukti123';
    $hostname = 'mysql5651';//Docker host name
    $db = 'classic-uat-db';
} else {
    $username = 'root';
    $password = 'Yukti123';
    $hostname = 'mysql5651';
    $port = '3308';
    $db = 'classic-prod-26112021';
}

// E-Mail params
$smtp_user = "AKIAW4TU6QW5WVWABFI2";
$smtp_password = 'BK6mZ5UKdhXWD38lhp2CH2tj59SXgqZ1XD5bwkV1ko2E';
$smtp_host = 'email-smtp.ap-south-1.amazonaws.com';
$smtp_port = 587;
$smtp_secure = 'tls';
$smtp_sentfrom_email = 'info@turqosoft.com';
$smtp_sentfrom_name = 'berryERP';

// Adlinks SMS configuration
$senderId = "CCFERP";
$authKey = "1566Ao98dpW8i62Q5d32bbb1";
$route = "4";
$country = "91";
$dltteid = "1207161526973043557";

$new_dltteid = "1207163963189721582";
$modify_dltteid = "1207163963162127991";
$delete_dltteid = "1207163963202267983";

$db_connections = array(
    0 => array(
        'name' => 'Classic Coir Factory',
        'host' => $hostname,
        'port' => $port,
        'dbuser' => $username,
        'dbpassword' => $password,
        'dbname' => $db,
        'tbpref' => '0_',
        'collation' => 'utf8mb4_xx'
    )
);
?>
