<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require __DIR__.'/definitions.php';
require __DIR__.'/content.php';
require __DIR__.'/public-view.php';
securityHeaders();
[$s,$sections] = publicData();
if (!empty($s['maintenance']) || empty($s[$key])) abortPage(404, 'Page not found.');
publicHeader($s,$sections,$title.' | '.$s['brand_name'],'index.php');
?>
<main id="main" class="wrap detail"><h1><?=h($title)?></h1><div class="detail-text preline"><?=h($s[$key])?></div></main>
<?php publicFooter($s,$sections,'index.php'); ?>
