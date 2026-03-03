<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "Debug wrapper started<br>\n";
flush();

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    echo "ERROR [$errno]: $errstr in $errfile on line $errline<br>\n";
    flush();
    return false;
});

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        echo "FATAL ERROR: " . $error['message'] . " in " . $error['file'] . " on line " . $error['line'] . "<br>\n";
        flush();
    }
});

echo "Including export-pdf.php...<br>\n";
flush();

include '/var/www/html/public/pages/export-pdf.php';

echo "<br>\nScript completed successfully<br>\n";
