<?php $editing=$bid!==false; $resubmit=$editing&&$bid['status']==='withdrawn'; ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $resubmit?'Resubmit':($editing?'Edit':'Submit') ?> Bid · GigHub</title><?php require dirname(__DIR__).'/partials/page-shell.php'; ?><link rel="stylesheet" href="assets/bids.css?v=1"></head>
<body class="gh-shell"><?php require dirname(__DIR__).'/partials/header.php'; ?><main id="main-content" tabindex="-1" class="gh-bids-layout">
<p class="gh-bids-eyebrow">YOUR PROPOSAL</p><h1><?= $resubmit?'Resubmit':($editing?'Edit':'Submit') ?> bid</h1><h2><?= $escape($job['title']) ?></h2>
<p>Propose your total price in Malaysian Ringgit and estimated delivery duration in calendar days. No payment is taken here.</p>
<?php if ($errors!==[]): ?><div class="gh-bids-error" role="alert"><h2>Please check your bid</h2><ul><?php foreach ($errors as $field=>$message): ?><li><a href="#<?= $escape($field) ?>"><?= $escape($message) ?></a></li><?php endforeach; ?></ul></div><?php endif; ?>
<form enctype="multipart/form-data" class="gh-bid-card gh-bid-form" method="post" action="?route=/freelancer/bids/<?= $editing?'update':'create' ?>">
<input type="hidden" name="csrf_token" value="<?= $escape($token) ?>">
<input type="hidden" name="<?= $editing?'id':'job_id' ?>" value="<?= (int)($editing?$bid['id']:$job['id']) ?>">
<div><label for="amount">Proposed amount (RM)</label><input class="gh-control" id="amount" name="amount" type="text" inputmode="decimal" maxlength="32" required value="<?= $escape($values['amount']) ?>" aria-describedby="amount-hint<?= isset($errors['amount'])?' amount-error':'' ?>"<?= isset($errors['amount'])?' aria-invalid="true"':'' ?>><p id="amount-hint">Total fixed price, RM0.01–RM99,999,999.99. Use up to two decimal places.</p><?php if (isset($errors['amount'])): ?><p id="amount-error" class="gh-bids-field-error"><?= $escape($errors['amount']) ?></p><?php endif; ?></div>
<div><label for="delivery_days">Estimated delivery (days)</label><input class="gh-control" id="delivery_days" name="delivery_days" type="number" min="1" max="65535" step="1" required value="<?= $escape((string)$values['delivery_days']) ?>" aria-describedby="delivery-hint<?= isset($errors['delivery_days'])?' delivery-error':'' ?>"<?= isset($errors['delivery_days'])?' aria-invalid="true"':'' ?>><p id="delivery-hint">Estimated duration after an eventual project start; this does not change the job's delivery deadline.</p><?php if (isset($errors['delivery_days'])): ?><p id="delivery-error" class="gh-bids-field-error"><?= $escape($errors['delivery_days']) ?></p><?php endif; ?></div>
<div><label for="cover_letter">Proposal message</label><textarea class="gh-control" id="cover_letter" name="cover_letter" rows="9" maxlength="10000" required<?= isset($errors['cover_letter'])?' aria-invalid="true" aria-describedby="proposal-error"':'' ?>><?= $escape($values['cover_letter']) ?></textarea><p>Explain how you can help. Maximum 10,000 characters. This proposal is visible to the job's Client; avoid private payment or contact details.</p><?php if (isset($errors['cover_letter'])): ?><p id="proposal-error" class="gh-bids-field-error"><?= $escape($errors['cover_letter']) ?></p><?php endif; ?></div>
<?php $row=$bid?:[]; require dirname(__DIR__).'/partials/proposal-document.php'; ?>
<fieldset class="gh-proposal-upload">
    <legend>Proposal document (optional)</legend>
    <?php if (!empty($row['proposal_document_name'])): ?>
        <p>The saved document stays attached unless you select a replacement and save your bid.</p>
    <?php endif; ?>
    <?php
    $picker = [
        'id' => 'bid-document', 'name' => 'proposal',
        'label' => !empty($row['proposal_document_name']) ? 'Select a replacement document' : 'Add a proposal document',
        'count' => 1, 'perFile' => 10 * 1048576, 'total' => 10 * 1048576,
        'accept' => '.pdf,.docx,.xlsx,.txt,.csv', 'types' => 'PDF, DOCX, XLSX, TXT and CSV',
    ];
    require dirname(__DIR__) . '/partials/attachment-picker.php';
    ?>
</fieldset>
<div class="gh-bid-actions"><button type="submit" class="gh-button gh-button-primary"><?= $resubmit?'Resubmit bid':($editing?'Save bid':'Submit bid') ?></button><a class="gh-button gh-button-secondary" href="?route=/freelancer/bids">Cancel</a></div></form>
<?php if ($editing&&!$resubmit): ?><form class="gh-bid-withdraw" method="post" action="?route=/freelancer/bids/withdraw"><input type="hidden" name="csrf_token" value="<?= $escape($token) ?>"><input type="hidden" name="id" value="<?= (int)$bid['id'] ?>"><p>Withdraw this proposal from consideration. While the job remains open, you can edit and resubmit it from My Bids.</p><button type="submit" class="gh-button gh-button-secondary">Withdraw bid</button></form><?php endif; ?>
</main><?php require dirname(__DIR__).'/partials/footer.php'; ?></body></html>
