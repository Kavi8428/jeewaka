<?php
// dashboard/logout.php
require_once __DIR__ . '/../proxy.php';

destroyCurrentSession();

header('Location: ../index.php');
exit();
?>
