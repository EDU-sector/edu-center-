<?php
require_once __DIR__ . '/../app/bootstrap.php';

requirePost('/index.php');
requireCsrf();

$back = '/index.php#suggest';

// Suggestions need a signed-in visitor account.
requireUser($back);

// Honeypot: real visitors never fill this in. Pretend success to bots.
if (trim((string) ($_POST['contact_me_by_fax_only'] ?? '')) !== '') {
    flashSet('success', 'Thank you! Your suggestion has been submitted for review.');
    redirect($back);
}

$institution = trim((string) ($_POST['institution'] ?? ''));
$location = trim((string) ($_POST['location'] ?? ''));
$details = trim((string) ($_POST['details'] ?? ''));

$_SESSION['suggest_old'] = ['institution' => $institution, 'location' => $location, 'details' => $details];

if ($institution === '' || $location === '') {
    flashSet('error', 'Please enter both the institution name and its location.');
    redirect($back);
}
if (strLength($institution) > 255 || strLength($location) > 150 || strLength($details) > 2000) {
    flashSet('error', 'One of the fields is too long. Please shorten it and try again.');
    redirect($back);
}

try {
    insertSuggestion(getDbConnection(), $institution, $location, $details, currentUserId());
} catch (Throwable $e) {
    error_log('EduTricity suggestion insert failed: ' . $e->getMessage());
    flashSet('error', 'Sorry, we could not save your suggestion right now. Please try again later.');
    redirect($back);
}

unset($_SESSION['suggest_old']);
flashSet('success', 'Thank you! Your suggestion has been submitted for review.');
redirect($back);
