<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
function viewallorders($userID = NULL)
{
    global $orders, $errorMsg, $success;

    if ($userID) {
        // parse database config
        //$config = parse_ini_file('/var/www/private/db-config.ini');
        
        // if (!$config) {
        //     $errorMsg = "Failed to read database config file.";
        //     $success = false;
        //     return;
        // } 

        //My local database config (TO BE REMOVED)
        $servername = "localhost";
        $username = "root";
        $password = "";
        //-----------------------------
        
        // // make sql database connection
        // $conn = new mysqli(
        //     $config['servername'],
        //     $config['username'],
        //     $config['password'],
        //     $config['dbname']
        // );

        //My local database connection (TO BE REMOVED)
        $conn = new mysqli($servername, $username, $password, "Local-WebSys-Project");
        //-----------------------------
        
        // check connection
        if ($conn->connect_error) {
            $errorMsg = "Connection failed: " . $conn->connect_error;
            $success = false;
            return;
        }

        // query to get orders
        $sql = "SELECT * FROM orders WHERE userid = '$userID'";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();

        // retrieve existing orders
        $orders = [];
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $orders[] = [
                    'ordernum' => $row['ordernum'],
                    'orderamt' => $row['orderamt'],
                    'orderdate' => $row['orderdate'],
                    'orderstatus' => $row['orderstatus']
                ];
            }
            $success = true;
        } else {
            $errorMsg = "No past or present orders were found.";
            $success = false;
        }

        // close connection
        $stmt->close();
        $conn->close();
        $success = true;
        return $orders;
    }
    else {
        $Orders = $_SESSION['orders'] ?? [];
        return $Orders;
    }

}

?>