<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/definitions.php';
require __DIR__ . '/../app/content.php';
require __DIR__ . '/../app/cms-view.php';
securityHeaders();
header('Cache-Control: no-store');
if (!localCmsAccess()) abortPage(403, 'CMS access is not enabled for this deployment.');
sessionReady();
$s = settings();
$page = input('page',$_GET) ?: 'hero';
$pages = cmsPages();
$extra = ['project-categories'=>'Project Categories','skill-categories'=>'Skill Categories','gallery'=>'Project Screenshot'];
$titles = array_merge(...array_values($pages)) + $extra;
if (!isset($titles[$page])) abortPage(404, 'Settings page not found.');
$activePage = ['project-categories'=>'projects','skill-categories'=>'skills','gallery'=>'projects'][$page] ?? $page;
$id = requestId('edit');
$add = !$id && input('add',$_GET) === '1';
$flash = $_SESSION['cms_flash'] ?? '';
unset($_SESSION['cms_flash']);
$title = $titles[$page];
$recordTypes = records();
if (isset($recordTypes[$page]) && ($id || $add)) $title = ($id?'Edit ':'Add ') . strtolower($recordTypes[$page][1]);
$unread = (int)row('SELECT COUNT(*) AS count FROM contact_messages WHERE is_read=0')['count'];
$descriptions = [
 'hero'=>'Edit the introduction, portrait, links, and project counts visitors see first.',
 'about'=>'Manage your biography, education, and profile image.',
 'projects'=>'Manage case studies, media, technologies, and publication.',
 'appearance'=>'Control the public portfolio’s theme, typography, and spacing.',
 'sections'=>'Lower display order values appear first. Hidden sections are also removed from navigation.',
 'messages'=>'Read and manage messages submitted through the portfolio.',
 'navigation'=>'Edit the built-in links and manage external navigation.',
];
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title><?=h($title)?> | Portfolio Studio</title>
<link rel="stylesheet" href="../assets/cms.css?v=2"><script src="../assets/cms.js?v=2" defer></script></head>
<body>
<a href="#main" class="skip">Skip to settings</a>
<header class="studio-header">
  <button type="button" class="button quiet menu-toggle" aria-controls="sidebar" aria-expanded="false" data-menu><?=icon('menu')?><span>Settings</span></button>
  <a class="cms-brand" href="index.php"><span class="cms-mark"><?=assetTag($s['logo_id'] ?? null,'','../') ?: icon('code')?></span><span>Portfolio Studio</span></a>
  <div class="studio-tools"><a class="button view-link" href="../index.php">View portfolio</a></div>
</header>
<div class="studio-layout">
  <aside class="sidebar" id="sidebar"><nav aria-label="Settings sections">
    <?php foreach ($pages as $group=>$links): ?>
      <div class="sidebar-group"><p><?=h($group)?></p>
      <?php foreach ($links as $key=>$name): ?>
        <a href="<?=h(cmsUrl($key))?>"<?=$key===$activePage?' aria-current="page"':''?>><?=h($name)?><?php if ($key==='messages' && $unread): ?> <span class="unread"><?=$unread?></span><?php endif; ?></a>
      <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </nav></aside>
  <main id="main" class="studio-main" tabindex="-1">
    <div class="page-title"><h1><?=h($title)?></h1><?php if (!$id && !$add && isset($descriptions[$page])): ?><p><?=h($descriptions[$page])?></p><?php endif; ?></div>
    <?php if ($flash): ?><p class="flash" role="status"><?=h($flash)?></p><?php endif; ?>
    <?php
    if (!$id && !$add) {
        foreach (groups()[$page] ?? [] as $group=>[$heading,$fields]) {
            $values = $s;
            if (isset(SECTION_GROUPS[$group])) $values['section_title'] = sections()[SECTION_GROUPS[$group]]['title'];
            if ($group==='stats') $values['stat_categories'] = array_column(rows('SELECT category_id FROM hero_stat_categories'),'category_id');
            cmsForm($heading,$fields,$values,['action'=>'settings','page'=>$page,'group'=>$group]);
        }
    }
    if ($page==='appearance'): ?>
        <section class="panel"><div class="panel-title"><h2>Appearance preview</h2></div><iframe class="appearance-preview" title="Portfolio with saved appearance settings" src="../index.php?preview=1"></iframe></section>
        <?php commandForm('Restore default appearance',['action'=>'appearance-reset'],'Restore the original appearance settings?');
    elseif ($page==='sections'): renderSectionSettings();
    elseif ($page==='messages'): renderInbox();
    elseif (isset($recordTypes[$page])): renderRecords($page,$id,$add);
    endif; ?>
  </main>
</div>
<dialog data-confirm-dialog><form method="dialog"><h2>Confirm changes</h2><p data-confirm-text></p><div class="actions"><button class="button quiet" value="cancel" autofocus>Cancel</button><button class="button danger" value="confirm">Confirm</button></div></form></dialog>
</body></html>
