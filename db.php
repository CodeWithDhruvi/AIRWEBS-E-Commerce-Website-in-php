<?php
$conn = new mysqli("localhost", "root", "", "airwebs");

                        if ($conn->connect_error) {
                            die("Connection failed: " . $conn->connect_error);
                        }
?>