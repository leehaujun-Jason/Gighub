<?php
declare(strict_types=1);

// Isolated view fixture. Never bootstrap the normal application or connect to a database.
if (PHP_SAPI !== 'cli-server' || getenv('GIGHUB_UPLOAD_PICKER_FIXTURE') !== '1'
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') {
    http_response_code(404);
    exit;
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('~\A/assets/[a-zA-Z0-9._/-]+\z~D', $path) && !str_contains($path, '..')) return false;
$root = dirname(__DIR__);
if ($path === '/upload-picker-checks.js') {
    header('Content-Type: text/javascript; charset=UTF-8');
    readfile(__DIR__ . '/upload-picker-checks.js');
    return;
}
if (isset($_GET['checks'])) {
    ob_start(static fn(string $html): string => str_replace('</body>', '<script src="/upload-picker-checks.js" defer></script></body>', $html));
}
$view = $_GET['case'] ?? 'edit-job';
$escape = static fn(string $str): string => htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$navigationUser = null;
$token = $logoutToken = 'synthetic-form-token';
$errors = [];
$old = ['status'=>'draft','title'=>'Synthetic upload project','description'=>str_repeat('Synthetic description. ', 3),
    'budget'=>'100.00','deadline'=>'2030-12-31','skills'=>[1]];
$documentNames = ['Saved proposal-scope.pdf','Requirements.csv','Schedule.xlsx','Notes.txt','Long saved attachment filename for responsive layout.docx'];
$documents = array_map(fn($index,$name)=>['id'=>$index+1,'display_name'=>$name,'size_bytes'=>2 * 1048576],array_keys($documentNames),$documentNames);
$skills = [['id'=>1,'name'=>'PHP']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $storage = getenv('GIGHUB_UPLOAD_PICKER_FILES');
    if (!$storage || !is_dir($storage)) { http_response_code(503); exit; }
    require $root . '/app/Services/ChatAttachmentStorage.php';
    $imageUpload = isset($_FILES['evidence']);
    $uploads = $_FILES['proposal'] ?? $_FILES['documents'] ?? $_FILES['evidence'] ?? [];
    $names = (array)($uploads['name'] ?? []);
    $temporaryPaths = (array)($uploads['tmp_name'] ?? []);
    $saved = [];
    $store = new GigHub\Services\ChatAttachmentStorage($storage,!$imageUpload);
    try {
        foreach ((array)($uploads['error'] ?? []) as $index=>$error) {
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            $saved[] = $store->store(['error'=>$error, 'name'=>$names[$index] ?? '',
                'tmp_name'=>$temporaryPaths[$index] ?? '']);
        }
        echo json_encode(['intent'=>$_POST['intent']??null,'removed'=>$_POST['remove_documents']??[],
            'uploaded'=>array_column($saved,'name')], JSON_THROW_ON_ERROR);
    } catch (InvalidArgumentException $error) {
        http_response_code(422);
        echo 'Fixture storage rejected the file.';
    } finally {
        foreach ($saved as $file) $store->remove($file['key']);
    }
    return;
}
if (in_array($view,['create-job','edit-job'],true)) {
    $id = $view === 'edit-job' ? 1 : null;
    if ($id === null) $documents = [];
    require $root . '/app/Views/client/jobs/form.php';
    return;
}
if (in_array($view,['create-bid','edit-bid','resubmit-bid'],true)) {
    $bid = $view === 'create-bid' ? false : ['id'=>3,'status'=>$view === 'resubmit-bid'?'withdrawn':'submitted','proposal_document_name'=>'Saved bid.pdf'];
    $job = ['id'=>1,'title'=>'Synthetic upload project'];
    $values = ['amount'=>'100.00','delivery_days'=>7,'cover_letter'=>'Synthetic cover letter'];
    require $root . '/app/Views/bids/form.php';
    return;
}
require $root . '/app/Services/SubmissionAttachmentStorage.php';
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:");
if (in_array($view, ['milestone', 'final', 'revision', 'final-revision'], true)) {
    $attachmentsEnabled = true;
    $job = ['id'=>1, 'title'=>'Synthetic Milestone', 'budget'=>100, 'deadline'=>'2030-12-31'];
    $milestone = ['id'=>1, 'position'=>1, 'title'=>'Prototype', 'due_date'=>'2030-01-01',
        'description'=>'Synthetic scope', 'status'=>$view === 'revision' ? 'revisions_requested' : 'in_progress'];
    $previousSubmissions = [];
    if (str_ends_with($view, 'revision')) {
        require $root . '/app/Services/SubmissionValidator.php';
        $previousSubmissions[] = ['id'=>1, 'status'=>'revisions_requested', 'feedback'=>'Please update the documentation.',
            'notes'=>'Initial synthetic submission.', 'submitted_at'=>'2026-11-28 00:00:00', 'deliverable_url'=>''];
    }
    require $root . '/app/Views/freelancer/submissions/' . (str_starts_with($view, 'final') ? 'final.php' : 'create.php');
    return;
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Isolated attachment picker checks</title><?php require $root . '/app/Views/partials/page-shell.php'; ?>
<link rel="stylesheet" href="assets/submissions.css">
<link rel="stylesheet" href="assets/milestones.css"></head>
<body class="gh-shell">
<main class="gh-submission-layout">
    <h1>Isolated attachment picker checks</h1>
    <?php if (in_array($view, ['client-dispute', 'freelancer-dispute', 'dispute-response'], true)):
        $job = ['id'=>1];
        $cancellationActionToken = $disputeActionToken = $token;
        $disputeContext = ['is_client'=>$view === 'client-dispute', 'can_dispute'=>$view !== 'dispute-response',
            'can_respond_dispute'=>$view === 'dispute-response'];
        if ($view === 'dispute-response') {
            require $root . '/app/Services/PaymentMoney.php';
            $disputeContext['dispute'] = ['id'=>1, 'status'=>'open', 'raiser_name'=>'Synthetic participant',
                'created_at'=>'2026-11-28 00:00:00', 'reason'=>'Synthetic dispute statement.'];
        }
        require $root . '/app/Views/partials/dispute-banner.php';
    else: foreach (['Client dispute'=>'client-evidence','Freelancer dispute'=>'freelancer-evidence','Dispute response'=>'counterpart-evidence'] as $heading=>$evidenceInputId): ?>
        <form method="post" enctype="multipart/form-data">
            <h2><?= $escape($heading) ?></h2>
            <?php require $root . '/app/Views/partials/dispute-evidence-uploader.php'; ?>
            <button type="submit" class="gh-button gh-button-primary">Submit evidence</button>
        </form>
    <?php endforeach; endif; ?>
</main></body></html>
