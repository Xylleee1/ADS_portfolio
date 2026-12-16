<?php
declare(strict_types=1);

function publicData(): array {
    try {
        $s = settings();
        if (empty($s['site_name'])) abortPage(503, 'Import the portfolio seed data to finish installation.');
        return [$s,sections()];
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        abortPage(503, 'The portfolio database is unavailable.');
    }
}
function publicNav(array $s, array $sections): array {
    return array_values(array_filter(rows('SELECT * FROM navigation_items WHERE visible=1 ORDER BY sort_order,id'), fn($item)=>$item['section_key'] ? sectionVisible($sections,$s,$item['section_key']) : httpUrl($item['url'])));
}
function navLinks(array $navigation, string $prefix): void {
    foreach ($navigation as $item) {
        $key = $item['section_key'];
        $href = $key ? $prefix.'#'.$key : $item['url'];
        echo '<a href="' . h($href) . '"' . ($key && !$prefix ? ' data-section="' . h($key) . '"' : '') . '>' . h($item['name']) . '</a>';
    }
}
function socialLinks(string $class = ''): void {
    $social = rows('SELECT * FROM social_links WHERE visible=1 ORDER BY sort_order,id');
    if (!$social) return;
    echo '<ul class="social-list '.h($class).'">';
    foreach ($social as $link) {
        if (!httpUrl($link['url'])) continue;
        echo '<li><a href="'.h($link['url']).'">'.icon($link['icon']).h($link['name']).'</a></li>';
    }
    echo '</ul>';
}
function publicStyle(array $s): string {
    $fonts = ['sans'=>'"Segoe UI",system-ui,sans-serif','serif'=>'Georgia,"Times New Roman",serif','mono'=>'Consolas,monospace'];
    $vars=[];
    foreach (['accent','bg','surface','text','muted'] as $color) {
        $value = $s['color_'.$color] ?? APPEARANCE_DEFAULTS['color_'.$color];
        if (preg_match('/^#[0-9a-f]{6}$/iD',$value)) $vars[] = '--light-'.$color.':'.$value;
    }
    foreach (['font_size'=>['base-size',16,22],'content_width'=>['max-width',860,1500],'section_space'=>['space',48,130],'card_radius'=>['radius',0,28]] as $key=>[$variable,$min,$max]) {
        $vars[] = '--'.$variable.':'.max($min,min($max,(int)($s[$key] ?? APPEARANCE_DEFAULTS[$key]))).'px';
    }
    $vars[] = '--body-font:'.($fonts[$s['font'] ?? ''] ?? $fonts['sans']);
    $vars[] = '--heading-font:'.($fonts[$s['heading_font'] ?? ''] ?? $fonts['serif']);
    return implode(';',$vars);
}
function publicHeader(array $s,array $sections,string $title='',string $prefix='',bool $preview=false,string $description=''): void {
    $theme = in_array($s['theme'] ?? '',['light','dark','system'],true) ? $s['theme'] : 'light';
    $title = $title ?: (($s['seo_title'] ?? '') ?: $s['site_name']);
    $description = $description ?: ($s['seo_description'] ?? '');
    $nav = !empty($s['maintenance']) && !$preview ? [] : publicNav($s,$sections);
    $home = $prefix ?: (sectionVisible($sections,$s,'home') ? '#home' : '#top');
    ?>
    <!doctype html>
    <html lang="en" data-theme="<?=h($theme)?>" style="<?=h(publicStyle($s))?>">
    <head>
      <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?=h($title)?></title>
      <?php if ($description): ?><meta name="description" content="<?=h($description)?>"><?php endif; ?>
      <?php if (!empty($s['keywords'])): ?><meta name="keywords" content="<?=h($s['keywords'])?>"><?php endif; ?>
      <?php if ($preview || empty($s['seo_index']) || !empty($s['maintenance'])): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
      <meta property="og:title" content="<?=h($prefix ? $title : (($s['og_title'] ?? '') ?: $title))?>">
      <?php if ($og = (($prefix ? $description : ($s['og_description'] ?? '')) ?: $description)): ?><meta property="og:description" content="<?=h($og)?>"><?php endif; ?>
      <?php if (!empty($s['og_id']) && empty($s['maintenance'])): ?><meta property="og:image" content="<?=mediaUrl($s['og_id'])?>"><?php endif; ?>
      <?php if (!empty($s['favicon_id'])): ?><link rel="icon" href="<?=mediaUrl($s['favicon_id'])?>"><?php endif; ?>
      <link rel="stylesheet" href="assets/portfolio.css?v=2"><script src="assets/portfolio.js" defer></script>
    </head>
    <body id="top">
      <a class="skip" href="#main">Skip to content</a>
      <header class="site-header"><div class="wrap header-inner">
        <a class="brand" href="<?=h($home)?>"><span class="brand-mark"><?=assetTag($s['logo_id'] ?? null,'') ?: h(initials($s['brand_name']))?></span><span><?=h($s['brand_name'])?></span></a>
        <?php if ($nav): ?>
          <button class="menu-trigger" type="button" aria-expanded="false" aria-controls="site-nav" data-menu><?=icon('menu')?> <span>Menu</span></button>
          <nav id="site-nav" class="site-nav" aria-label="Main navigation"><?php navLinks($nav,$prefix); ?></nav>
        <?php endif; ?>
      </div></header>
      <?php if ($preview): ?><div class="preview-banner">Owner preview</div><?php endif; ?>
    <?php
}
function publicFooter(array $s,array $sections,string $prefix='',bool $maintenance=false): void {
    ?>
    <footer class="site-footer"><div class="wrap">
      <div class="footer-head"><div><strong><?=h(($s['display_name'] ?? '') ?: $s['brand_name'])?></strong>
      <?php if (!empty($s['footer_note']) && !$maintenance): ?><p><?=h($s['footer_note'])?></p><?php endif; ?></div>
      <?php if (!$maintenance && !empty($s['footer_social'])) socialLinks(); ?></div>
      <?php if (!$maintenance && !empty($s['footer_nav'])): ?><nav class="footer-links" aria-label="Quick links"><?php navLinks(publicNav($s,$sections),$prefix); ?></nav><?php endif; ?>
      <div class="footer-bottom"><p>© <?=date('Y')?> <?=h(($s['full_name'] ?? '') ?: $s['brand_name'])?>. <?=h($s['copyright'] ?? '')?></p>
      <?php if (!$maintenance): ?><div class="footer-links">
        <?php if (!empty($s['privacy'])): ?><a href="privacy.php">Privacy policy</a><?php endif; ?>
        <?php if (!empty($s['terms'])): ?><a href="terms.php">Terms and conditions</a><?php endif; ?>
        <?php if (!empty($s['footer_top'])): ?><a href="#top">Back to top</a><?php endif; ?>
      </div><?php endif; ?></div>
    </div></footer>
    <?php if (localCmsAccess() && input('preview', $_GET) !== '1'): ?>
      <a class="cms-shortcut" href="cms/index.php" aria-label="Open portfolio CMS"><?=icon('code')?> CMS</a>
    <?php endif; ?>
    </body></html>
    <?php
}
function sectionHead(string $title, string $description=''): void {
    echo '<div class="section-head"><h2>'.h($title).'</h2>'.($description?'<p>'.h($description).'</p>':'').'</div>';
}
function projectIcon(string $category): string {
    if (str_contains(strtolower($category),'mobile')) return 'mobile';
    if (str_contains(strtolower($category),'desktop')) return 'desktop';
    return 'web';
}
function tags(array $items): void {
    if ($items) echo '<ul class="tags">'.implode('',array_map(fn($item)=>'<li>'.h($item).'</li>',$items)).'</ul>';
}
function projectCard(array $item): void {
    $category = $item['category'] ?? '';
    $symbol = projectIcon($category);
    ?>
    <article class="project-card" data-project data-featured="<?=(int)$item['featured']?>" data-category="<?=(int)$item['category_id']?>">
      <a class="project-visual <?=$symbol?>" href="project.php?id=<?=(int)$item['id']?>" aria-label="<?=h($item['name'])?>">
        <?=assetTag($item['cover_id'],$item['cover_alt'],'','loading="lazy"') ?: '<span class="project-symbol">'.icon($symbol).'</span>'?>
      </a>
      <div class="project-copy">
        <p class="eyebrow"><?=h($category)?><?=$item['featured']?' · Featured':''?></p>
        <h3><a href="project.php?id=<?=(int)$item['id']?>"><?=h($item['name'])?></a></h3>
        <?php if ($item['description']): ?><p><?=h($item['description'])?></p><?php endif; ?>
        <?php tags(technologies((int)$item['id'])); ?>
      </div>
    </article>
    <?php
}
function actionLink(array $s,array $sections,string $slot,bool $primary): void {
    $url = $s[$slot.'_url'] ?? '';
    $label = $s[$slot.'_label'] ?? '';
    if (empty($s[$slot.'_visible']) || !$label || !destination($url) || ($url[0]==='#' && !sectionVisible($sections,$s,substr($url,1)))) return;
    echo '<a class="button'.($primary?' primary':'').'" href="'.h($url).'">'.h($label).'</a>';
}
