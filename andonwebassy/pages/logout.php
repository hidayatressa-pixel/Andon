<?php
/**
 * Logout - Destroy Session
 */

session_start();
session_destroy();

header('Location: ../login.php', true, 302);
exit;
?>
