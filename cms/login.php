<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
securityHeaders();
header('Cache-Control: no-store');
if (!localCmsAccess()) abortPage(403, 'CMS access is not enabled for this deployment.');
redirect('index.php');
