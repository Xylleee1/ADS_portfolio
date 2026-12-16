<?php
declare(strict_types=1);

function hiddenField(string $key, mixed $value): void {
    echo '<input type="hidden" name="' . h($key) . '" value="' . h($value) . '">';
}
function cmsField(string $key, array $field, mixed $value): void {
    ['type'=>$type,'label'=>$label,'required'=>$required,'max'=>$max,'options'=>$options] = $field;
    $caption = h($label) . ($required ? ' <span class="required" aria-hidden="true">*</span>' : '');
    $name = h($key);
    $req = $required ? ' required' : '';
    $limit = $max ? ' maxlength="' . $max . '"' : '';
    if (in_array($type, ['image','document'], true)) {
        $accept = '.jpg,.jpeg,.png,.webp' . ($type === 'document' ? ',.pdf' : '');
        echo '<div class="upload-field"><label>' . $caption . '<input type="file" name="' . $name . '" accept="' . $accept . '"' . ($value ? '' : $req) . '></label>';
        echo '<span class="help">' . ($type === 'document' ? 'PDF, JPG, PNG or WebP up to 8 MB.' : 'JPG, PNG or WebP up to 4 MB.') . '</span>';
        if ((int)$value) {
            $isPdf = $type === 'document' && row('SELECT mime FROM media WHERE id=?', [(int)$value])['mime'] === 'application/pdf';
            $url = '../' . mediaUrl($value);
            echo '<div class="file-preview"><a href="' . $url . '" target="_blank" rel="noopener">' . ($isPdf ? 'Preview PDF' : assetTag($value, 'Current ' . $label, '../')) . '</a>';
            if (!$required) echo '<label class="switch"><input type="checkbox" name="remove_' . $name . '" value="1"> Remove saved file</label>';
            echo '</div>';
        }
        echo '<img class="local-preview" alt="Selected image preview" hidden></div>';
        return;
    }
    if ($type === 'check') {
        echo '<label class="switch"><input name="' . $name . '" type="checkbox" value="1"' . ($value ? ' checked' : '') . '> ' . $caption . '</label>';
        return;
    }
    if ($type === 'multi') {
        echo '<fieldset class="checks"><legend>' . $caption . '</legend>';
        if (!$options) echo '<p class="help">Add a project category first.</p>';
        foreach ($options as $item => $option) echo '<label class="switch"><input type="checkbox" name="' . $name . '[]" value="' . h($item) . '"' . (in_array($item, (array)$value) ? ' checked' : '') . '> ' . h($option) . '</label>';
        echo '</fieldset>';
        return;
    }
    echo '<label>' . $caption;
    if ($type === 'select') {
        echo '<select name="' . $name . '"' . $req . '><option value="">' . ($required ? 'Select an option' : 'None') . '</option>';
        foreach ($options as $item => $option) echo '<option value="' . h($item) . '"' . ((string)$item === (string)$value ? ' selected' : '') . '>' . h($option) . '</option>';
        echo '</select>';
    } elseif ($type === 'area') {
        echo '<textarea name="' . $name . '"' . $limit . $req . ' rows="' . ($max > 10000 ? 9 : 4) . '">' . h($value) . '</textarea>';
    } elseif (str_starts_with($type, 'int:')) {
        [, $min, $maxInt] = explode(':', $type);
        echo '<input type="number" name="' . $name . '" min="' . $min . '" max="' . $maxInt . '" value="' . h($value) . '"' . ($key === 'minutes' ? '' : ' required') . '>';
    } else {
        $htmlType = match ($type) { 'email','url','date','color','password'=>$type,'phone'=>'tel',default=>'text' };
        echo '<input type="' . $htmlType . '" name="' . $name . '" value="' . h($value) . '"' . $limit . $req
            . ($type === 'password' ? ' autocomplete="' . ($key === 'current' ? 'current-password' : 'new-password') . '"' : '') . '>';
        if ($type === 'destination') echo '<span class="help">Use a section anchor such as #projects or an https:// link.</span>';
    }
    echo '</label>';
}
function cmsForm(string $title, array $fields, array $values, array $meta, string $button = 'Save changes'): void {
    $formId = implode('-', array_map('strval', $meta));
    ?>
    <form id="<?=h($formId)?>" class="panel settings-form" action="../api/manage.php" method="post" enctype="multipart/form-data" data-save>
      <div class="panel-title"><h2><?=h($title)?></h2><span class="dirty" hidden>Unsaved changes</span></div>
      <?php hiddenField('csrf',csrf()); foreach ($meta as $key=>$value) hiddenField($key,$value); ?>
      <div class="field-list">
        <?php foreach ($fields as $key=>$field) cmsField($key,$field,$values[$key] ?? null); ?>
      </div>
      <div class="form-footer"><button class="button primary" type="submit"><?=h($button)?></button><button class="button quiet" type="reset">Reset form</button><span class="form-feedback" role="status"></span></div>
    </form>
    <?php
}
function commandForm(string $label, array $meta, string $confirm = ''): void {
    ?>
    <form class="command" action="../api/manage.php" method="post" data-save<?= $confirm ? ' data-confirm="' . h($confirm) . '"' : ''?>>
      <?php hiddenField('csrf',csrf()); foreach ($meta as $key=>$value) hiddenField($key,$value); ?>
      <button class="button <?=$confirm ? 'danger' : 'quiet'?>" type="submit"><?=h($label)?></button>
      <span class="form-feedback" role="status"></span>
    </form>
    <?php
}
function cmsUrl(string $page, array $params = []): string {
    return 'index.php?' . http_build_query(['page'=>$page]+$params);
}
function renderSectionSettings(): void {
    $fields=[]; $values=[];
    foreach (sections() as $key=>$section) {
        $fields[$key.'_title'] = f(ucfirst($key) . ' title','text',150,true);
        $fields[$key.'_order'] = f(ucfirst($key) . ' order','int:0:99999');
        $fields[$key.'_visible'] = f('Show ' . $section['title'],'check');
        $values += [$key.'_title'=>$section['title'],$key.'_order'=>$section['sort_order'],$key.'_visible'=>$section['visible']];
    }
    cmsForm('Section titles, order, and visibility',$fields,$values,['action'=>'sections']);
    commandForm('Restore default order',['action'=>'sections-reset'],'Restore the original section order?');
}
function renderInbox(): void {
    $search = trim(input('q',$_GET));
    $filter = input('filter',$_GET);
    $conditions=[]; $params=[];
    if ($search !== '') {
        $conditions[] = "CONCAT_WS(' ',name,email,subject,message) LIKE ?";
        $params[] = "%$search%";
    }
    if (in_array($filter,['read','unread'],true)) {
        $conditions[] = 'is_read=?'; $params[] = (int)($filter === 'read');
    }
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $page = max(1, min(100000, requestId('p')));
    $offset = ($page - 1) * 25;
    $messages = rows("SELECT * FROM contact_messages $where ORDER BY created_at DESC,id DESC LIMIT 26 OFFSET $offset",$params);
    ?>
    <form class="toolbar" method="get">
      <input type="hidden" name="page" value="messages"><label>Search messages<input type="search" name="q" value="<?=h($search)?>" maxlength="150"></label>
      <label>Status<select name="filter"><option value="">All messages</option><?php foreach (['unread'=>'Unread','read'=>'Read'] as $key=>$label): ?><option value="<?=$key?>"<?=$filter===$key?' selected':''?>><?=$label?></option><?php endforeach; ?></select></label>
      <button class="button primary">Filter</button>
    </form>
    <?php if (!$messages): ?><div class="panel empty">No messages match this view.</div><?php endif; ?>
    <?php foreach (array_slice($messages,0,25) as $message): ?>
      <details class="panel inbox-item"<?=$message['id']===requestId('message')?' open':''?>>
        <summary><strong><?=h($message['subject'])?></strong><span><?=h($message['name'])?></span><time><?=h($message['created_at'])?> UTC</time><span class="badge"><?= $message['is_read']?'Read':'Unread'?></span></summary>
        <a href="mailto:<?=h($message['email'])?>"><?=h($message['email'])?></a>
        <p class="preline"><?=h($message['message'])?></p>
        <div class="actions">
          <?php commandForm($message['is_read']?'Mark unread':'Mark read',['action'=>'message','id'=>$message['id'],'command'=>$message['is_read']?'unread':'read']);
          commandForm('Delete',['action'=>'message','id'=>$message['id'],'command'=>'delete'],'Delete this message permanently?'); ?>
        </div>
      </details>
    <?php endforeach; ?>
    <div class="actions">
      <?php if ($page>1): ?><a class="button" href="<?=h(cmsUrl('messages',['q'=>$search,'filter'=>$filter,'p'=>$page-1]))?>">Previous page</a><?php endif; ?>
      <?php if (count($messages)>25): ?><a class="button" href="<?=h(cmsUrl('messages',['q'=>$search,'filter'=>$filter,'p'=>$page+1]))?>">Next page</a><?php endif; ?>
    </div>
    <?php
}
function renderRecords(string $kind, int $id, bool $add): void {
    [$table,$name,$forms] = records()[$kind];
    $parent = requestId('project');
    $old = $id ? row("SELECT * FROM $table WHERE id=?",[$id]) : [];
    if ($id && (!$old || ($kind==='gallery' && (int)$old['project_id'] !== $parent))) {
        echo '<div class="panel empty">This record could not be found.</div>';
        return;
    }
    if ($kind==='gallery' && !row('SELECT id FROM projects WHERE id=?',[$parent])) {
        echo '<div class="panel empty">This project could not be found.</div>';
        return;
    }
    if ($id || $add) {
        $back = $kind==='gallery' ? cmsUrl('projects',['edit'=>$parent]).'#gallery' : cmsUrl($kind);
        echo '<div class="actions record-actions"><a class="button quiet" href="' . h($back) . '">Back to list</a>';
        if ($id && $kind==='projects') {
            echo '<a class="button" target="_blank" rel="noopener" href="../project.php?id=' . $id . '&amp;preview=1">Preview ' . h(strtolower($name)) . '</a>';
        }
        echo '</div>';
        foreach ($forms as $group=>[$title,$fields]) {
            if ($kind==='navigation' && !empty($old['section_key'])) unset($fields['url']);
            if ($kind==='projects' && $group==='technologies') $old['technologies'] = implode(', ',technologies($id));
            $values = $old + ['sort_order'=>0,'visible'=>1];
            cmsForm($add ? 'New ' . strtolower($name) : $title,$fields,$values,['action'=>'record','page'=>$kind,'group'=>$group,'id'=>$id,'parent'=>$parent],$add && $kind==='projects' ? 'Create draft' : 'Save changes');
            if ($add) break;
        }
        if ($id && $kind==='projects') {
            $images = rows('SELECT * FROM project_images WHERE project_id=? ORDER BY sort_order,id',[$id]);
            ?>
            <section class="panel" id="gallery"><div class="panel-title"><h2>Screenshot gallery</h2><a class="button" href="<?=h(cmsUrl('gallery',['project'=>$id,'add'=>1]))?>">Add screenshot</a></div>
              <?php if (!$images): ?><p class="help">Upload screenshots to show on the project page.</p><?php endif; ?>
              <div class="gallery-admin">
              <?php foreach ($images as $image): ?>
                <a href="<?=h(cmsUrl('gallery',['project'=>$id,'edit'=>$image['id']]))?>"><?=assetTag($image['image_id'],$image['alt'],'../')?><?=h($image['caption'] ?: 'Edit screenshot')?></a>
              <?php endforeach; ?>
              </div>
            </section>
            <?php
        }
        if ($id && !($kind==='navigation' && $old['section_key'])) commandForm('Delete ' . strtolower($name),['action'=>'delete','page'=>$kind,'id'=>$id,'parent'=>$parent],'Permanently delete this ' . strtolower($name) . '?');
        return;
    }
    $items = $kind==='projects' ? portfolioRows($kind,true) : rows("SELECT * FROM $table ORDER BY sort_order,id");
    $project = $kind==='projects';
    $publishable = $project;
    ?>
    <section class="panel list-panel">
      <div class="panel-title"><h2><?=h($name)?> records</h2><div class="actions">
        <?php if (in_array($kind,['projects','skills'],true)): ?><a class="button quiet" href="<?=h(cmsUrl($kind==='projects'?'project-categories':'skill-categories'))?>">Manage categories</a><?php endif; ?>
        <a class="button primary" href="<?=h(cmsUrl($kind,['add'=>1]))?>">Add <?=h(strtolower($name))?></a>
      </div></div>
      <?php if (!$items): ?><p class="empty">No records yet.</p><?php else: ?>
      <div class="toolbar" data-filters>
        <label>Search<input type="search" data-search placeholder="Search <?=h(strtolower($name))?> records"></label>
        <?php if ($publishable): ?>
          <label>Publication<select data-filter="publication"><option value="">All</option><option value="published">Published</option><option value="draft">Draft</option></select></label>
          <label>Category<select data-filter="category"><option value="">All categories</option><?php foreach (choices('project_categories') as $cat=>$category): ?><option value="<?=h($cat)?>"><?=h($category)?></option><?php endforeach; ?></select></label>
        <?php elseif (isset($items[0]['visible'])): ?>
          <label>Visibility<select data-filter="publication"><option value="">All</option><option value="published">Visible</option><option value="draft">Hidden</option></select></label>
        <?php endif; ?>
      </div>
      <div class="table-wrap"><table>
        <thead><tr><?php if ($project): ?><th>Cover</th><?php endif; ?><th><?=h($name)?></th><?php if ($publishable): ?><th>Category</th><?php endif; ?><?php if ($project): ?><th>Status</th><?php endif; ?>
        <?php if ($publishable || isset($items[0]['visible'])): ?><th><?=$publishable?'Publication':'Visibility'?></th><?php endif; ?>
        <?php if ($project): ?><th>Featured</th><th>Updated (UTC)</th><?php endif; ?><th>Actions</th></tr></thead>
        <tbody><?php foreach ($items as $item):
          $active = $item['published'] ?? $item['visible'] ?? null;
          $status = $active ? 'published' : 'draft';
        ?>
          <tr data-row data-publication="<?=$status?>" data-category="<?=h($item['category_id'] ?? '')?>">
            <?php if ($project): ?><td><?=assetTag($item['cover_id'],$item['cover_alt'],'../','class="thumb"') ?: '—'?></td><?php endif; ?>
            <th scope="row"><?=h($item['name'])?></th><?php if ($publishable): ?><td><?=h($item['category'] ?? '—')?></td><?php endif; ?>
            <?php if ($project): ?><td><?=h($item['status'] ?: '—')?></td><?php endif; ?>
            <?php if ($active !== null): ?><td><span class="badge <?=$active?'active':''?>"><?=$publishable?($active?'Published':'Draft'):($active?'Visible':'Hidden')?></span></td><?php endif; ?>
            <?php if ($project): ?><td><?=$item['featured']?'Yes':'—'?></td><td><?=h($item['updated_at'])?></td><?php endif; ?>
            <td><a href="<?=h(cmsUrl($kind,['edit'=>$item['id']]))?>">Edit<span class="sr-only"> <?=h($item['name'])?></span></a></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div><p class="empty" data-no-results hidden>No records match these filters.</p>
      <?php endif; ?>
    </section>
    <?php
}
