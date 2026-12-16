<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/content.php';
try {
    $imported = atomic(function () {
        lockSiteSettings();
        $s = settings();
        $changed = false;
        if (!isset($s['seed_media_initialized'])) {
            $path = __DIR__ . '/../database/seed-media/profile.jpg';
            if (!isset($s['profile_id']) && is_file($path)) {
                $id = addMedia($path,'image/jpeg','jpg');
                setSetting('profile_id',(string)$id);
                if (!isset($s['hero_id'])) setSetting('hero_id',(string)$id);
            }
            setSetting('seed_media_initialized', '1');
            $changed = true;
        }
        $seedProjects = [
            'cashiko' => ['Cashiko','cashiko.png','Cashiko product dashboard screenshot'],
            'scc' => ['SCC - Syllabus Management System','scc-syllabus.png','Southern City Colleges syllabus management portal home screen'],
        ];
        foreach ($seedProjects as $key => [$projectName,$file,$alt]) {
            $setting = 'seed_project_' . $key . '_image_id';
            if (isset($s[$setting])) continue;
            $path = __DIR__ . '/../database/seed-media/' . $file;
            $project = row('SELECT id,cover_id FROM projects WHERE name=?', [$projectName]);
            if (!$project && $key === 'scc') {
                $project = row("SELECT id,cover_id FROM projects WHERE name LIKE 'SCC%Syllabus Management System' LIMIT 1");
            }
            if (!$project || !is_file($path)) continue;
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
            if ($mime !== 'image/png') throw new RuntimeException('The supplied ' . $key . ' screenshot is not a PNG image.');
            $id = addMedia($path,$mime,'png');
            query('UPDATE projects SET cover_id=?,cover_alt=?,featured=1,sort_order=? WHERE id=?', [$id,$alt,$key === 'cashiko' ? 10 : 20,$project['id']]);
            if (!empty($project['cover_id']) && (int)$project['cover_id'] !== $id) pruneMedia((int)$project['cover_id']);
            setSetting($setting,(string)$id);
            $changed = true;
        }
        return $changed;
    });
    echo $imported ? "Available seed media imported.\n" : "Seed media has already been initialized.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}
