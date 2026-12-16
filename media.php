<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/content.php';
securityHeaders();
$id = requestId();
if (!$id) abortPage(404, 'File not found.');
$s = settings();
$sections = sections();
$branding = [(int)($s['logo_id'] ?? 0),(int)($s['favicon_id'] ?? 0)];
$public = in_array($id, $branding, true);
if (!$public && empty($s['maintenance'])) {
    $public = $id === (int)($s['og_id'] ?? 0);
    foreach (['home'=>'hero_id','about'=>'profile_id','resume'=>'resume_id'] as $key=>$slot) {
        $public = $public || (sectionVisible($sections,$s,$key) && $id === (int)($s[$slot] ?? 0));
    }
    if (!$public && sectionVisible($sections,$s,'projects')) {
        $public = row('SELECT id FROM projects WHERE published=1 AND cover_id=? UNION SELECT p.id FROM project_images i JOIN projects p ON p.id=i.project_id WHERE p.published=1 AND i.image_id=? LIMIT 1', [$id,$id]) !== null;
    }
    if (!$public && sectionVisible($sections,$s,'skills')) $public = row('SELECT s.id FROM skills s JOIN skill_categories c ON c.id=s.category_id WHERE s.visible=1 AND c.visible=1 AND s.image_id=? LIMIT 1', [$id]) !== null;
}
if (!$public && !localCmsAccess()) abortPage(404, 'File not found.');
$file = row('SELECT * FROM media WHERE id=?', [$id]);
if (!$file) abortPage(404, 'File not found.');
$download = input('download', $_GET) === '1';
$extension = pathinfo($file['filename'], PATHINFO_EXTENSION);
$name = $id === (int)($s['resume_id'] ?? 0) ? 'Resume.' . $extension : $file['filename'];
header('Cache-Control: private, no-store');
header('Content-Type: ' . $file['mime']);
header('Content-Length: ' . strlen($file['bytes']));
header('Content-Disposition: ' . ($download?'attachment':'inline') . '; filename="' . $name . '"');
echo $file['bytes'];
