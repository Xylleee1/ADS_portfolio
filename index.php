<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/definitions.php';
require __DIR__ . '/app/content.php';
require __DIR__ . '/app/public-view.php';
securityHeaders();
header('Cache-Control: no-store');
[$s,$sections] = publicData();
$preview = input('preview',$_GET)==='1' && localCmsAccess();
if (!empty($s['maintenance']) && !$preview) {
    http_response_code(503);
    publicHeader($s,$sections);
    echo '<main id="main" class="wrap detail"><h1>'.h($s['maintenance_message'] ?: 'Portfolio temporarily unavailable.').'</h1></main>';
    publicFooter($s,$sections,'',true);
    exit;
}
$projects = portfolioRows('projects');
$categories = choices('project_categories');
$contactToken = !empty($s['contact_enabled']) && sectionVisible($sections, $s, 'contact') ? contactCsrf() : '';
publicHeader($s,$sections,'','',$preview);
?>
<main id="main" tabindex="-1">
<?php foreach ($sections as $key=>$section): if (!sectionVisible($sections,$s,$key)) continue; ?>
<section id="<?=h($key)?>" class="portfolio-section section-<?=h($key)?>"><div class="wrap">
  <?php if ($key==='home'):
      $name = $s['full_name'] ?: (($s['display_name'] ?? '') ?: $s['brand_name']);
      $heroImage = (int)($s['hero_id'] ?? 0);
      $statistics = !empty($s['stats_visible']) && sectionVisible($sections,$s,'projects') ?
        rows('SELECT c.name,COUNT(p.id) AS count FROM hero_stat_categories h JOIN project_categories c ON c.id=h.category_id LEFT JOIN projects p ON p.category_id=c.id AND p.published=1 GROUP BY c.id,c.name,c.sort_order HAVING COUNT(p.id)>0 ORDER BY c.sort_order,c.id') : [];
  ?>
    <div class="hero-grid">
      <div class="hero-copy">
        <?php if ($title=($s['hero_title'] ?? '') ?: (($s['professional_title'] ?? '') ?: ($s['tagline'] ?? ''))): ?><p class="eyebrow hero-label"><span></span><?=h($title)?></p><?php endif; ?>
        <?php if (!empty($s['greeting'])): ?><p class="greeting"><?=h($s['greeting'])?></p><?php endif; ?>
        <h1><?=h($name)?></h1>
        <?php if (!empty($s['headline'])): ?><p class="hero-headline"><?=h($s['headline'])?></p><?php endif; ?>
        <?php if (!empty($s['intro'])): ?><p class="hero-intro"><?=h($s['intro'])?></p><?php endif; ?>
        <div class="button-row"><?php actionLink($s,$sections,'primary',true); actionLink($s,$sections,'secondary',false); ?></div>
        <?php socialLinks('hero-social'); ?>
      </div>
      <?php if ($heroImage): ?>
        <div class="portrait-frame"><span class="portrait-stamp" aria-hidden="true"><?=h(initials($name))?></span><div class="portrait-mat"><?=assetTag($heroImage,$s['hero_alt'] ?? '')?></div></div>
      <?php else: ?><div class="portrait-frame monogram" aria-hidden="true"><span><?=h(initials($name))?></span></div><?php endif; ?>
    </div>
    <?php if ($statistics): ?><dl class="stats"><?php foreach ($statistics as $stat): ?><div><dt><?=h($stat['name'])?></dt><dd><?=h($stat['count'])?></dd></div><?php endforeach; ?></dl><?php endif; ?>

  <?php elseif ($key==='projects'): ?>
    <?php sectionHead($section['title']); ?>
    <?php if (!$projects): ?><p class="empty">No projects have been published yet.</p><?php else: ?>
      <div class="filters" role="group" aria-label="Project category" data-project-filters hidden>
        <button type="button" data-category="" aria-pressed="true">All projects</button>
        <?php foreach ($categories as $cat=>$category): if (!in_array($cat,array_column($projects,'category_id'))) continue; ?>
          <button type="button" data-category="<?=h($cat)?>" aria-pressed="false"><?=h($category)?></button>
        <?php endforeach; ?>
      </div>
      <p class="sr-only" role="status" data-project-count></p>
      <div class="project-grid"><?php foreach ($projects as $item) projectCard($item); ?></div>
    <?php endif; ?>

  <?php elseif ($key==='about'): ?>
    <div class="about-grid"><div>
      <?php sectionHead($section['title']); ?>
      <p class="about-name"><?=h($s['full_name'])?></p>
      <?php if (!empty($s['professional_title'])): ?><p class="eyebrow"><?=h($s['professional_title'])?></p><?php endif; ?>
      <?php foreach (['bio_short','bio_detail','interests'] as $field): if (!empty($s[$field])): ?><p class="preline"><?=h($s[$field])?></p><?php endif; endforeach; ?>
      <?php socialLinks(); ?>
    </div><div class="about-side">
      <?php if (!empty($s['profile_id'])): ?><div class="about-picture"><?=assetTag($s['profile_id'],$s['profile_alt'] ?? '','', 'loading="lazy"')?></div><?php endif; ?>
      <?php if (!empty($s['university']) || !empty($s['program']) || !empty($s['specialization']) || !empty($s['education_status'])): ?>
        <div class="education"><h3>Education</h3>
        <?php foreach (['university','program','specialization','education_status'] as $field): if (!empty($s[$field])): ?><p class="<?=$field === 'program' ? 'degree-name' : ''?>"><?=nl2br(h($s[$field]))?></p><?php endif; endforeach; ?></div>
      <?php endif; ?>
    </div></div>

  <?php elseif ($key==='services'): ?>
    <?php sectionHead($section['title'],$s['services_note'] ?? ''); ?>
    <div class="service-grid"><?php foreach (rows('SELECT * FROM services WHERE visible=1 ORDER BY sort_order,id') as $service): ?>
      <article class="service"><?=icon($service['icon'])?><h3><?=h($service['name'])?></h3>
      <?php if ($service['description']): ?><p><?=h($service['description'])?></p><?php endif; ?>
      <?php if ($service['details']): ?><details><summary>Service details</summary><p class="preline"><?=h($service['details'])?></p></details><?php endif; ?></article>
    <?php endforeach; ?></div>

  <?php elseif ($key==='skills'): ?>
    <?php sectionHead($section['title'],$s['skills_note'] ?? ''); ?>
    <div class="skill-list"><?php foreach (rows('SELECT * FROM skill_categories WHERE visible=1 ORDER BY sort_order,id') as $category):
        $skills = rows('SELECT * FROM skills WHERE visible=1 AND category_id=? ORDER BY sort_order,id',[$category['id']]);
        if (!$skills) continue; ?>
      <div><h3><?=h($category['name'])?></h3><ul><?php foreach ($skills as $skill): ?><li><?=assetTag($skill['image_id'],'','', 'loading="lazy"')?><?=h($skill['name'])?><?php if ($skill['proficiency']): ?><small><?=h($skill['proficiency'])?></small><?php endif; ?></li><?php endforeach; ?></ul></div>
    <?php endforeach; ?></div>

  <?php elseif ($key==='resume'): ?>
    <div class="resume-grid"><div>
      <?php sectionHead($section['title']); ?>
      <?php $resume = !empty($s['resume_id']) ? row('SELECT id,mime,created_at FROM media WHERE id=?',[$s['resume_id']]) : null; ?>
      <?php if ($resume): ?>
        <p>Last updated <time datetime="<?=h(substr($resume['created_at'],0,10))?>"><?=h(date('M j, Y',strtotime($resume['created_at'])))?></time></p>
        <div class="button-row">
          <?php if (!empty($s['resume_view'])): ?><a class="button primary" href="<?=mediaUrl($resume['id'])?>" target="_blank" rel="noopener"><?=h($s['resume_view'])?></a><?php endif; ?>
          <?php if (!empty($s['resume_download'])): ?><a class="button" href="<?=mediaUrl($resume['id'],true)?>"><?=h($s['resume_download'])?></a><?php endif; ?>
        </div>
      <?php else: ?><p class="empty">A résumé is currently unavailable.</p><?php endif; ?>
    </div>
    <?php if ($resume): ?><div class="resume-preview">
      <?php if ($resume['mime']==='application/pdf'): ?><iframe src="<?=mediaUrl($resume['id'])?>" title="Résumé preview" loading="lazy"></iframe>
      <?php else: ?><a href="<?=mediaUrl($resume['id'])?>"><?=assetTag($resume['id'],'Résumé preview','', 'loading="lazy"')?></a><?php endif; ?>
    </div><?php endif; ?></div>

  <?php elseif ($key==='contact'): ?>
    <div class="contact-grid"><div>
      <?php sectionHead($section['title'],$s['contact_description'] ?? ''); ?>
      <address>
        <?php if (!empty($s['show_email']) && !empty($s['email'])): ?><a href="mailto:<?=h($s['email'])?>"><?=icon('mail')?><?=h($s['email'])?></a><?php endif; ?>
        <?php if (!empty($s['show_phone']) && !empty($s['phone'])): ?><a href="tel:<?=h(preg_replace('/[^+0-9]/','',$s['phone']))?>"><?=h($s['phone'])?></a><?php endif; ?>
        <?php if (!empty($s['show_location']) && !empty($s['location'])): ?><span><?=h($s['location'])?></span><?php endif; ?>
      </address>
      <?php socialLinks(); ?>
    </div>
    <?php if (!empty($s['contact_enabled'])): ?>
      <form class="contact-form" action="api/contact.php" method="post" data-contact>
        <input type="hidden" name="csrf" value="<?=h($contactToken)?>">
        <div class="trap" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="form-pair"><label>Full name<input name="name" required maxlength="150" autocomplete="name"></label><label>Email address<input name="email" type="email" required maxlength="254" autocomplete="email"></label></div>
        <label>Subject<input name="subject" required maxlength="150"></label>
        <label>Message<textarea name="message" required maxlength="5000" rows="5"></textarea></label>
        <button class="button primary" type="submit"><?=h(($s['submit_label'] ?? '') ?: 'Send message')?></button>
        <p class="form-feedback" role="status"></p>
      </form>
    <?php endif; ?></div>
  <?php endif; ?>
</div></section>
<?php endforeach; ?>
</main>
<?php publicFooter($s,$sections); ?>
