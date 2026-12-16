<?php
declare(strict_types=1);

const APPEARANCE_DEFAULTS = [
  'theme' => 'light',
  'color_accent' => '#5035b6',
  'color_bg' => '#f8f7f3',
  'color_surface' => '#ffffff',
  'color_text' => '#1a1725',
  'color_muted' => '#575265',
  'font' => 'sans',
  'heading_font' => 'serif',
  'font_size' => '16',
  'content_width' => '1240',
  'section_space' => '92',
  'card_radius' => '12'
];

function f(string $label, string $type = 'text', int $max = 150, bool $required = false, array $options = []): array {
    return compact('label', 'type', 'max', 'required', 'options');
}
function choices(string $table): array {
    return array_column(rows("SELECT id,name FROM $table ORDER BY sort_order,name"), 'name', 'id');
}
function iconChoices(): array { return ['code'=>'Code','web'=>'Browser','mobile'=>'Mobile','desktop'=>'Desktop','link'=>'Link','file'=>'Document','mail'=>'Mail']; }
function cmsPages(): array {
    return [
      'Portfolio content' => ['hero'=>'Home / Hero','about'=>'About Me','services'=>'Services','skills'=>'Technical Skills','projects'=>'Projects','resume'=>'Résumé'],
      'Website settings' => ['general'=>'General Settings','navigation'=>'Navigation','appearance'=>'Appearance','sections'=>'Section Management','contact'=>'Contact Information','social'=>'Social Media Links','footer'=>'Footer','seo'=>'SEO Settings'],
      'Communication' => ['messages'=>'Contact Messages'],
    ];
}
function groups(): array {
    $image = fn($label) => f($label, 'image');
    $check = fn($label) => f($label, 'check');
    $area = fn($label, $max = 6000) => f($label, 'area', $max);
    $select = fn($label,$opts) => f($label,'select',0,true,$opts);
    $section = fn($key) => ['section_title'=>f('Section title','text',150,true)];
    $font = ['sans'=>'Segoe UI / system sans','serif'=>'Georgia / serif','mono'=>'Consolas / monospace'];
    return [
      'general'=>[
        'identity'=>['Website identity',['site_name'=>f('Website name','text',150,true),'brand_name'=>f('Brand name','text',150,true),'tagline'=>f('Website tagline')]],
        'branding'=>['Branding',['logo_id'=>$image('Logo'),'favicon_id'=>$image('Favicon')]],
        'maintenance'=>['Website status',['maintenance'=>$check('Enable maintenance mode'),'maintenance_message'=>$area('Maintenance message',500)]],
      ],
      'hero'=>[
        'hero-text'=>['Hero content',['greeting'=>f('Greeting'),'headline'=>f('Headline','text',250),'hero_title'=>f('Professional title'),'intro'=>$area('Short introduction',1000)]],
        'hero-image'=>['Hero image',['hero_id'=>$image('Hero image'),'hero_alt'=>f('Image alternative text','text',250)]],
        'primary'=>['Primary button',['primary_label'=>f('Button label'),'primary_url'=>f('Button destination','destination',500),'primary_visible'=>$check('Show primary button')]],
        'secondary'=>['Secondary button',['secondary_label'=>f('Button label'),'secondary_url'=>f('Button destination','destination',500),'secondary_visible'=>$check('Show secondary button')]],
        'stats'=>['Project statistics',['stats_visible'=>$check('Show project statistics'),'stat_categories'=>f('Categories to count','multi',0,false,choices('project_categories'))]],
      ],
      'about'=>[
        'personal'=>['Personal information',['full_name'=>f('Full name','text',150,true),'display_name'=>f('Display name'),'professional_title'=>f('Professional title')]],
        'bio'=>['Biography',$section('about')+['bio_short'=>$area('Short biography',1500),'bio_detail'=>$area('Detailed biography'),'interests'=>$area('Professional interests',1500)]],
        'education'=>['Educational background',['university'=>f('University'),'program'=>f('Program'),'specialization'=>f('Major or specialization'),'education_status'=>f('Educational status')]],
        'profile'=>['Profile picture',['profile_id'=>$image('Profile picture'),'profile_alt'=>f('Image alternative text','text',250)]],
      ],
      'services'=>['service-display'=>['Service section settings',$section('services')+['services_note'=>$area('Section introduction',1000)]]],
      'skills'=>['skill-display'=>['Skill section settings',$section('skills')+['skills_note'=>$area('Section introduction',1000)]]],
      'resume'=>[
        'resume-file'=>['Résumé file',['resume_id'=>f('Résumé PDF or image','document')]],
        'resume-display'=>['Résumé display settings',$section('resume')+['resume_view'=>f('View button label'),'resume_download'=>f('Download button label'),'resume_visible'=>$check('Show résumé')]],
      ],
      'contact'=>[
        'contact-info'=>['Contact information',['email'=>f('Email address','email',254),'phone'=>f('Phone number','phone',50),'location'=>f('Location')]],
        'contact-copy'=>['Contact section content',$section('contact')+['contact_description'=>$area('Description',1000),'submit_label'=>f('Submit button label','text',100,true)]],
        'contact-form'=>['Contact form settings',['contact_enabled'=>$check('Enable contact form'),'contact_success'=>$area('Submission success message',500)]],
        'contact-visibility'=>['Contact information visibility',['show_email'=>$check('Show email'),'show_phone'=>$check('Show phone'),'show_location'=>$check('Show location')]],
      ],
      'appearance'=>[
        'colors'=>['Theme colors',['color_accent'=>f('Accent','color'),'color_bg'=>f('Background','color'),'color_surface'=>f('Surface','color'),'color_text'=>f('Text','color'),'color_muted'=>f('Secondary text','color')]],
        'typography'=>['Typography',['font'=>$select('Body font',$font),'heading_font'=>$select('Heading font',$font),'font_size'=>f('Base font size in px','int:16:22')]],
        'theme'=>['Theme preference',['theme'=>$select('Theme',['light'=>'Light','dark'=>'Dark','system'=>'System default'])]],
        'layout'=>['Layout preferences',['content_width'=>f('Maximum width in px','int:860:1500'),'section_space'=>f('Section spacing in px','int:48:130'),'card_radius'=>f('Card corner radius in px','int:0:28')]],
      ],
      'footer'=>[
        'footer-copy'=>['Footer content',['copyright'=>f('Copyright text','text',250),'footer_note'=>$area('Footer description',800)]],
        'legal'=>['Legal content',['privacy'=>$area('Privacy policy',40000),'terms'=>$area('Terms and conditions',40000)]],
        'footer-display'=>['Footer display',['footer_social'=>$check('Show social links'),'footer_nav'=>$check('Show quick links'),'footer_top'=>$check('Show back-to-top link')]],
      ],
      'seo'=>[
        'seo-search'=>['Search engine information',['seo_title'=>f('Website title','text',160),'seo_description'=>$area('Meta description',300),'keywords'=>f('Meta keywords','text',500)]],
        'seo-social'=>['Social sharing',['og_title'=>f('Open Graph title','text',160),'og_description'=>$area('Open Graph description',300),'og_id'=>$image('Social sharing image')]],
        'seo-index'=>['Indexing',['seo_index'=>$check('Allow search engine indexing')]],
      ],
    ];
}
function records(): array {
    $name = f('Name','text',150,true);
    $order = f('Display order','int:0:99999');
    $visible = f('Visible','check');
    $published = f('Published','check');
    $description = f('Short description','area',500);
    $details = f('Detailed description','area',30000);
    $alt = f('Image alternative text','text',250);
    $icon = fn($default) => f('Icon','select',0,true,[$default=>iconChoices()[$default]]+iconChoices());
    $image = fn($label,$required = false) => f($label,'image',0,$required);
    $links = f('Profile URL','url',500,true);
    $category = fn($table,$required = true) => f('Category','select',0,$required,choices($table));
    return [
      'services'=>['services','Service',[
        'service'=>['Service details',['name'=>$name,'icon'=>$icon('code'),'description'=>$description,'details'=>$details,'sort_order'=>$order,'visible'=>$visible]],
      ]],
      'skills'=>['skills','Skill',[
        'skill'=>['Skill details',['name'=>$name,'category_id'=>$category('skill_categories'),'image_id'=>$image('Skill icon'),'proficiency'=>f('Optional proficiency'),'sort_order'=>$order,'visible'=>$visible]],
      ]],
      'skill-categories'=>['skill_categories','Skill category',[
        'skill-category'=>['Category details',['name'=>$name,'sort_order'=>$order,'visible'=>$visible]],
      ]],
      'project-categories'=>['project_categories','Project category',[
        'project-category'=>['Category details',['name'=>$name,'sort_order'=>$order]],
      ]],
      'projects'=>['projects','Project',[
        'basic'=>['Basic project information',['name'=>f('Project title','text',150,true),'category_id'=>$category('project_categories'),'description'=>$description,'details'=>$details]],
        'cover'=>['Project cover',['cover_id'=>$image('Cover image'),'cover_alt'=>$alt]],
        'technologies'=>['Project technologies',['technologies'=>f('Technologies used, separated by commas','text',1500)]],
        'development'=>['Development information',['role_name'=>f('Development role'),'status'=>f('Project status','text',40),'completed_on'=>f('Completion date','date')]],
        'links'=>['Project links',['github_url'=>f('GitHub URL','url',500),'demo_url'=>f('Live demo URL','url',500)]],
        'publication'=>['Publication settings',['featured'=>f('Featured','check'),'published'=>$published,'sort_order'=>$order]],
      ]],
      'gallery'=>['project_images','Screenshot',[
        'screenshot'=>['Screenshot details',['image_id'=>$image('Screenshot',true),'alt'=>$alt,'caption'=>f('Caption','text',500),'sort_order'=>$order]],
      ]],
      'social'=>['social_links','Social link',[
        'social'=>['Link details',['name'=>f('Platform name','text',150,true),'url'=>$links,'icon'=>$icon('link'),'sort_order'=>$order,'visible'=>$visible]],
      ]],
      'navigation'=>['navigation_items','Navigation item',[
        'navigation'=>['Navigation details',['name'=>f('Navigation label','text',150,true),'url'=>f('External URL','url',500,true),'sort_order'=>$order,'visible'=>$visible]],
      ]],
    ];
}
const SECTION_GROUPS = ['bio'=>'about','service-display'=>'services','skill-display'=>'skills','resume-display'=>'resume','contact-copy'=>'contact'];
