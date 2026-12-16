<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/definitions.php';
require __DIR__ . '/../app/content.php';
securityHeaders();
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['message'=>'Method not allowed.'], 405);
if (!localCmsAccess()) jsonResponse(['message'=>'CMS access is not enabled for this deployment.'], 403);
if (!csrfValid()) jsonResponse(['message'=>'Refresh this page and try again.'], 403);

$action = input('action', $_POST);
$page = input('page', $_POST);
$group = input('group', $_POST);
$id = max(0, (int)input('id', $_POST));
$parent = max(0, (int)input('parent', $_POST));
try {
    $result = atomic(function () use ($action, $page, $group, $id, $parent) {
        // Serialize owner writes across tabs, including changes that span settings and media.
        lockSiteSettings();
        switch ($action) {
            case 'settings':
                saveGroup($page, $group);
                break;
            case 'appearance-reset':
                foreach (APPEARANCE_DEFAULTS as $key=>$value) setSetting($key, $value);
                return ['reload'=>true];
            case 'sections':
            case 'sections-reset':
                saveSections($action === 'sections-reset');
                return $action === 'sections-reset' ? ['reload'=>true] : [];
            case 'record':
            case 'delete':
                $saved = editRecord($page, $group, $id, $parent, $action === 'delete');
                if ($page === 'gallery') return ['redirect'=>'index.php?page=projects&edit='.$parent.'#gallery'];
                if ($action === 'delete') return ['redirect'=>'index.php?page='.$page];
                if (!$id) return ['redirect'=>'index.php?page='.$page.'&edit='.$saved];
                break;
            case 'message':
                $command = input('command', $_POST);
                if ($command === 'delete') query('DELETE FROM contact_messages WHERE id=?', [$id]);
                elseif ($command === 'read' || $command === 'unread') query('UPDATE contact_messages SET is_read=? WHERE id=?', [(int)($command === 'read'), $id]);
                else throw new DomainException('Unknown message action.');
                return ['reload'=>true];
            default:
                throw new DomainException('Unknown action.');
        }
        return [];
    });
    if (isset($result['redirect']) || isset($result['reload'])) $_SESSION['cms_flash'] = 'Changes saved.';
    jsonResponse(['message'=>'Changes saved.'] + $result);
} catch (DomainException $error) {
    jsonResponse(['message'=>$error->getMessage()], 422);
} catch (PDOException $error) {
    if ($error->getCode() === '23000') jsonResponse(['message'=>'That name already exists or the record is still in use.'], 409);
    error_log($error->getMessage());
    jsonResponse(['message'=>'Could not save changes. Try again.'], 500);
} catch (Throwable $error) {
    error_log($error->getMessage());
    jsonResponse(['message'=>'Could not save changes. Try again.'], 500);
}
