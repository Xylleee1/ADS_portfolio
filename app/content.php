<?php
declare(strict_types=1);

function sections(): array {
    return array_column(rows("SELECT * FROM portfolio_sections WHERE section_key <> 'articles' ORDER BY sort_order, section_key"), null, 'section_key');
}
function sectionVisible(array $sections, array $settings, string $key): bool {
    return !empty($sections[$key]['visible']) && ($key !== 'resume' || !empty($settings['resume_visible']));
}
function technologies(int $id): array {
    return array_column(rows('SELECT t.name FROM project_technologies pt JOIN technologies t ON t.id=pt.technology_id WHERE pt.project_id=? ORDER BY pt.sort_order', [$id]), 'name');
}
function portfolioRows(string $type, bool $includeDraft = false, int $id = 0): array {
    $table = 'projects';
    $categories = 'project_categories';
    $where = $includeDraft ? '1=1' : 'p.published=1';
    if ($id) $where .= ' AND p.id=?';
    return rows("SELECT p.*, c.name AS category FROM $table p LEFT JOIN $categories c ON c.id=p.category_id WHERE $where ORDER BY p.featured DESC, p.sort_order, p.id", $id ? [$id] : []);
}
function pruneMedia(int $id): void {
    if (!$id) return;
    query("DELETE FROM media WHERE id=? AND NOT EXISTS
      (SELECT 1 FROM site_settings WHERE setting_key IN ('logo_id','favicon_id','hero_id','profile_id','resume_id','og_id') AND BINARY setting_value=CAST(? AS BINARY))
      AND NOT EXISTS (SELECT 1 FROM projects WHERE cover_id=?)
      AND NOT EXISTS (SELECT 1 FROM project_images WHERE image_id=?)
      AND NOT EXISTS (SELECT 1 FROM skills WHERE image_id=?)", array_fill(0, 5, $id));
}
function addMedia(string $path, string $mime, string $extension): int {
    $data = file_get_contents($path);
    if ($data === false) throw new RuntimeException('The file could not be read.');
    query('INSERT INTO media (filename,mime,bytes) VALUES (?,?,?)', [bin2hex(random_bytes(20)) . '.' . $extension, $mime, $data]);
    return (int) db()->lastInsertId();
}
function saveMedia(string $key, array $field, mixed $previous): ?int {
    $file = $_FILES[$key] ?? null;
    $remove = input('remove_' . $key, $_POST) === '1';
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        if ((!$previous || $remove) && $field['required']) throw new DomainException($field['label'] . ' is required.');
        return $remove || !$previous ? null : (int)$previous;
    }
    $limit = $field['type'] === 'document' ? 8 * 1024 * 1024 : 4 * 1024 * 1024;
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || !$file['size'] || $file['size'] > $limit) {
        throw new DomainException($field['label'] . ' could not be uploaded. The limit is ' . ($limit / 1048576) . ' MB.');
    }
    $types = ['image/jpeg'=>['jpg','jpeg'],'image/png'=>['png'],'image/webp'=>['webp']];
    if ($field['type'] === 'document') $types['application/pdf'] = ['pdf'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($types[$mime]) || !in_array($extension, $types[$mime], true)) throw new DomainException('Choose an allowed file type for ' . $field['label'] . '.');
    if ($mime !== 'application/pdf') {
        $image = getimagesize($file['tmp_name']);
        if (!$image || $image['mime'] !== $mime || $image[0] * $image[1] > 30000000) {
            throw new DomainException('Choose a valid image with at most 30 megapixels.');
        }
    }
    return addMedia($file['tmp_name'], $mime, $types[$mime][0]);
}
function validateFields(array $fields, array $previous = []): array {
    $values = [];
    foreach ($fields as $key => $field) {
        ['type'=>$type,'label'=>$label,'required'=>$required,'max'=>$limit,'options'=>$options] = $field;
        if (in_array($type, ['image','document'], true)) {
            $values[$key] = saveMedia($key, $field, $previous[$key] ?? null);
            continue;
        }
        if ($type === 'multi') {
            $selection = $_POST[$key] ?? [];
            if (!is_array($selection) || count($selection) > count($options)) throw new DomainException("Check $label.");
            foreach ($selection as $item) {
                if (!is_string($item) || !array_key_exists($item, $options)) throw new DomainException("Check $label.");
            }
            $values[$key] = array_unique($selection);
            continue;
        }
        if (isset($_POST[$key]) && !is_string($_POST[$key])) throw new DomainException("Check $label.");
        $value = trim(input($key, $_POST));
        if ($type === 'check') { $values[$key] = (int)($value === '1'); continue; }
        if (str_starts_with($type, 'int:')) {
            [, $min, $max] = explode(':', $type);
            if ($value === '' && $key === 'minutes') { $values[$key] = null; continue; }
            if (filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>(int)$min,'max_range'=>(int)$max]]) === false) {
                throw new DomainException("$label must be between $min and $max.");
            }
            $values[$key] = (int)$value;
            continue;
        }
        if (!mb_check_encoding($value, 'UTF-8') || ($limit && mb_strlen($value) > $limit)) throw new DomainException("Check the length of $label.");
        if ($value === '' && $required) throw new DomainException("$label is required.");
        if ($value !== '') {
            $valid = match ($type) {
                'select' => array_key_exists($value, $options),
                'url' => httpUrl($value),
                'destination' => destination($value),
                'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
                'phone' => (bool) preg_match('/^[+0-9 ().-]{3,50}$/D', $value),
                'color' => (bool) preg_match('/^#[\da-fA-F]{6}$/D', $value),
                'date' => (bool) (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts) && (int)$parts[1] >= 1000 && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])),
                default => true,
            };
            if (!$valid) throw new DomainException("Enter a valid value for $label.");
        }
        if ($type === 'color' && $value === '') throw new DomainException("$label is required.");
        $values[$key] = $value === '' && ($type === 'date' || $key === 'category_id') ? null : $value;
    }
    return $values;
}
function removeOldMedia(array $fields, array $old, array $new = []): void {
    foreach ($fields as $key => $definition) {
        if (in_array($definition['type'], ['image','document'], true) && (int)($old[$key] ?? 0) !== (int)($new[$key] ?? 0)) pruneMedia((int)($old[$key] ?? 0));
    }
}
function saveGroup(string $page, string $group): void {
    $fields = groups()[$page][$group][1] ?? null;
    if (!$fields) throw new DomainException('Unknown settings form.');
    $old = array_column(rows('SELECT setting_key,setting_value FROM site_settings WHERE setting_key IN (' . implode(',', array_fill(0, count($fields), '?')) . ') FOR UPDATE', array_keys($fields)), 'setting_value', 'setting_key');
    $values = validateFields($fields, $old);
    foreach ($values as $key => $value) {
        if ($key === 'section_title') {
            query('UPDATE portfolio_sections SET title=? WHERE section_key=?', [$value, SECTION_GROUPS[$group]]);
        } elseif ($key === 'stat_categories') {
            query('DELETE FROM hero_stat_categories');
            foreach ($value as $id) query('INSERT INTO hero_stat_categories VALUES (?)', [$id]);
        } else {
            setSetting($key, (string)$value);
        }
    }
    removeOldMedia($fields, $old, $values);
}
function saveSections(bool $reset): void {
    $list = $reset ? ['home','projects','about','services','skills','resume','contact'] : array_keys(sections());
    $updates = [];
    foreach ($list as $i => $key) {
        if ($reset) { query('UPDATE portfolio_sections SET sort_order=? WHERE section_key=?', [$i * 10, $key]); continue; }
        $updates[$key] = validateFields([
            $key.'_title'=>f('Section title','text',150,true),
            $key.'_order'=>f('Section display order','int:0:99999'),
            $key.'_visible'=>f('Visible','check'),
        ]);
    }
    foreach ($updates as $key => $values) {
        query('UPDATE portfolio_sections SET title=?,sort_order=?,visible=? WHERE section_key=?', [...array_values($values), $key]);
    }
}
function editRecord(string $kind, string $group, int $id, int $parent, bool $delete): int {
    $definition = records()[$kind] ?? null;
    if (!$definition) throw new DomainException('Unknown content type.');
    [$table, , $forms] = $definition;
    $fields = $forms[$group][1] ?? [];
    if ($kind === 'gallery' && !row('SELECT id FROM projects WHERE id=? FOR UPDATE', [$parent])) throw new DomainException('Project not found.');
    $old = $id ? row("SELECT * FROM $table WHERE id=? FOR UPDATE", [$id]) : null;
    if ($id && (!$old || ($kind === 'gallery' && (int)$old['project_id'] !== $parent))) throw new DomainException('This record no longer exists.');
    if ($delete) {
        if (!$old || ($kind === 'navigation' && $old['section_key'])) throw new DomainException('This item cannot be deleted.');
        $images = $kind === 'projects' ? array_column(rows('SELECT image_id FROM project_images WHERE project_id=?', [$id]), 'image_id') : [];
        query("DELETE FROM $table WHERE id=?", [$id]);
        foreach ($forms as [, $formFields]) removeOldMedia($formFields, $old);
        foreach ($images as $image) pruneMedia((int)$image);
        return $id;
    }
    if (!$fields || (!$id && $group !== array_key_first($forms))) throw new DomainException('Save the basic information first.');
    if ($kind === 'navigation' && !empty($old['section_key'])) unset($fields['url']);
    $values = validateFields($fields, $old ?? []);
    if ($kind === 'projects' && $group === 'technologies') {
        $names = array_values(array_unique(array_filter(array_map('trim', explode(',', $values['technologies'])), fn($name)=>$name !== '')));
        if (count($names) > 40 || array_filter($names, fn($name)=>mb_strlen($name) > 150)) throw new DomainException('Use up to 40 technologies with short names.');
        query('DELETE FROM project_technologies WHERE project_id=?', [$id]);
        foreach ($names as $order => $name) {
            query('INSERT INTO technologies (name) VALUES (?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)', [$name]);
            query('INSERT IGNORE INTO project_technologies (project_id,technology_id,sort_order) VALUES (?,?,?)', [$id, db()->lastInsertId(), $order]);
        }
        query('UPDATE projects SET updated_at=CURRENT_TIMESTAMP WHERE id=?', [$id]);
        return $id;
    }
    if ($id) {
        $set = implode(', ', array_map(fn($key)=>"$key=?", array_keys($values)));
        query("UPDATE $table SET $set WHERE id=?", [...array_values($values), $id]);
        removeOldMedia($fields, $old, $values);
    } else {
        if ($kind === 'gallery') $values['project_id'] = $parent;
        $columns = implode(',', array_keys($values));
        $params = implode(',', array_fill(0, count($values), '?'));
        query("INSERT INTO $table ($columns) VALUES ($params)", array_values($values));
        $id = (int)db()->lastInsertId();
    }
    if ($kind === 'gallery') query('UPDATE projects SET updated_at=CURRENT_TIMESTAMP WHERE id=?', [$parent]);
    return $id;
}
