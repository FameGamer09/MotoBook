<?php

declare(strict_types=1);

require_once __DIR__.'/includes/functions.php';

$destination = ! empty($_SESSION['admin_id']) ? '../admin/dashboard' : '../login';

header('Location: '.$destination, true, 302);
exit;
