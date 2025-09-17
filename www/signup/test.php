<?php
echo "Test file accessed successfully!\n";
echo "Request URI: " . $_SERVER['REQUEST_URI'] . "\n";
echo "Query String: " . ($_SERVER['QUERY_STRING'] ?? 'none') . "\n";
echo "HTTPS: " . ($_SERVER['HTTPS'] ?? 'off') . "\n";
echo "Host: " . $_SERVER['HTTP_HOST'] . "\n";
?>