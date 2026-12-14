<?php
// Website Settings has been removed from the SweetCrumbs admin panel.
// Redirect visitors to dashboard.
session_start();
header("Location: dashboard.php");
exit();
?>
