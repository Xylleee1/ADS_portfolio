<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/definitions.php';
require __DIR__ . '/../app/content.php';
securityHeaders();
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['message'=>'Method not allowed.'], 405);
if (!contactCsrfValid()) jsonResponse(['message'=>'Refresh the page and try again.'], 403);
try {
    $s = settings();
    if (empty($s['contact_enabled']) || !empty($s['maintenance']) || !sectionVisible(sections(), $s, 'contact')) jsonResponse(['message'=>'Contact submissions are unavailable.'], 403);
    if (limited('contact', 5, 900)) jsonResponse(['message'=>'Too many attempts. Try again in a few minutes.'], 429);
    if (input('website', $_POST) !== '') jsonResponse(['message'=>'Your message could not be submitted.'], 422);
    $v = validateFields([
        'name'=>f('Full name','text',150,true),'email'=>f('Email address','email',254,true),
        'subject'=>f('Subject','text',150,true),'message'=>f('Message','area',5000,true),
    ]);
    query('INSERT INTO contact_messages (name,email,subject,message) VALUES (?,?,?,?)', array_values($v));
    jsonResponse(['message'=>($s['contact_success'] ?? '') ?: 'Message sent.'], 201);
} catch (DomainException $error) {
    jsonResponse(['message'=>$error->getMessage()], 422);
} catch (Throwable $error) {
    error_log($error->getMessage());
    jsonResponse(['message'=>'Your message could not be saved. Try again.'], 500);
}
