<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require __DIR__.'/definitions.php';
require __DIR__.'/content.php';
require __DIR__.'/public-view.php';
securityHeaders();
header('Cache-Control: no-store');
[$s,$sections] = publicData();
$preview = input('preview',$_GET)==='1' && localCmsAccess();
if (!$preview && (!empty($s['maintenance']) || !sectionVisible($sections,$s,$type))) abortPage(404, 'Page not found.');
$id = requestId();
$item = $id ? (portfolioRows($type,$preview,$id)[0] ?? null) : null;
if (!$item) abortPage(404, 'Page not found.');
publicHeader($s,$sections,$item['name'].' | '.$s['brand_name'],'index.php',$preview,$item['description']);
$project = true;
?>
<main id="main" class="wrap detail" tabindex="-1">
  <a class="back-link" href="index.php#<?=$type?>">Back to <?=$type?></a>
  <header class="detail-head">
    <?php $meta = array_filter([$item['category'],$item['status']]);
      if ($meta): ?><p class="eyebrow"><?=h(implode(' · ',$meta))?></p><?php endif; ?>
    <h1><?=h($item['name'])?></h1>
    <?php if ($item['description']): ?><p class="detail-excerpt"><?=h($item['description'])?></p><?php endif; ?>
    <?php if ($project) tags(technologies($id)); ?>
  </header>
  <?=assetTag($item['cover_id'],$item['cover_alt'],'','class="detail-cover"')?>
  <?php if ($text=$item['details']): ?><div class="detail-text preline"><?=h($text)?></div><?php endif; ?>
  <?php if ($project): ?>
    <?php if ($item['role_name'] || $item['completed_on']): ?><dl class="detail-facts">
      <?php if ($item['role_name']): ?><div><dt>Development role</dt><dd><?=h($item['role_name'])?></dd></div><?php endif; ?>
      <?php if ($item['completed_on']): ?><div><dt>Completion date</dt><dd><?=h(date('M j, Y',strtotime($item['completed_on'])))?></dd></div><?php endif; ?>
    </dl><?php endif; ?>
    <div class="button-row">
      <?php foreach (['github_url'=>'GitHub repository','demo_url'=>'Live demo'] as $key=>$label): if (httpUrl($item[$key])): ?><a class="button" href="<?=h($item[$key])?>"><?=h($label)?></a><?php endif; endforeach; ?>
    </div>
    <?php $images = rows('SELECT * FROM project_images WHERE project_id=? ORDER BY sort_order,id',[$id]);
      if ($images): ?><section class="detail-gallery"><h2>Screenshots</h2><div>
      <?php foreach ($images as $image): ?><figure><a href="<?=mediaUrl($image['image_id'])?>" target="_blank" rel="noopener"><?=assetTag($image['image_id'],$image['alt'],'','loading="lazy"')?></a><?php if ($image['caption']): ?><figcaption><?=h($image['caption'])?></figcaption><?php endif; ?></figure><?php endforeach; ?>
      </div></section><?php endif; ?>
  <?php endif; ?>
</main>
<?php publicFooter($s,$sections,'index.php'); ?>
