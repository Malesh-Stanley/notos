<?php
declare(strict_types=1);

function contact_form_respond(int $status, string $message): void
{
  http_response_code($status);
  header('Content-Type: text/plain; charset=UTF-8');
  echo $message;
  exit;
}

function contact_form_field(string $name): string
{
  $value = $_POST[$name] ?? '';
  return is_string($value) ? trim($value) : '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  contact_form_respond(405, 'Method not allowed.');
}

if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'xmlhttprequest') {
  contact_form_respond(400, 'Invalid form submission.');
}

$mailbox = getenv('CONTACT_EMAIL');
if (!is_string($mailbox) || filter_var($mailbox, FILTER_VALIDATE_EMAIL) === false) {
  error_log('Contact form is not configured with a valid CONTACT_EMAIL.');
  contact_form_respond(500, 'Contact form is temporarily unavailable.');
}

if (contact_form_field('website_url') !== '') {
  contact_form_respond(200, 'OK');
}

$name = preg_replace('/[\r\n\t]+/', ' ', contact_form_field('name'));
$email = contact_form_field('email');
$formSubject = preg_replace('/[\r\n\t]+/', ' ', contact_form_field('subject'));
$message = str_replace(["\r\n", "\r"], "\n", contact_form_field('message'));

if (
  $name === '' || strlen($name) > 100 ||
  $email === '' || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false ||
  $formSubject === '' || strlen($formSubject) > 150 ||
  $message === '' || strlen($message) > 5000 ||
  preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $message) === 1
) {
  contact_form_respond(422, 'Please check the form fields and try again.');
}

$mailSubject = 'Website contact form message';
$mailBody = "Name: {$name}\nEmail: {$email}\nSubject: {$formSubject}\n\nMessage:\n{$message}\n";
$headers = [
  'From: Notos Website <' . $mailbox . '>',
  'Reply-To: ' . $email,
  'MIME-Version: 1.0',
  'Content-Type: text/plain; charset=UTF-8',
];


if (!@mail($mailbox, $mailSubject, $mailBody, implode("\r\n", $headers), '-f' . $mailbox)) {
  error_log('Contact form email could not be sent.');
  contact_form_respond(500, 'Your message could not be sent. Please try again later.');
}

contact_form_respond(200, 'OK');
