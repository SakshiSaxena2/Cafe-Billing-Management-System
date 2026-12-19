
<?php
$servername = "localhost";
    $username = "root";
    $password = "";
    $database = "cafemanagement";
     $conn = mysqli_connect($servername, $username, $password, $database);
      if(mysqli_connect_errno()){
        echo "Failed to connect to database";
        echo mysqli_connect_error();
        exit();
    }

    ?>
   
