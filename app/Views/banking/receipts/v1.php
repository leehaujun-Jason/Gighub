<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>GigHub simulated transaction receipt</title><style><?= $style ?></style></head>
<body><main>
<h1>GigHub</h1><h2>Simulated transaction receipt</h2>
<p class="notice"><strong>SIMULATED — NOT A REAL BANK TRANSACTION</strong><br>No real funds were transferred. This receipt records an academic demonstration.</p>
<dl>
<dt>Transaction reference</dt><dd><?= $escape($transaction['public_reference']) ?></dd>
<dt>Type</dt><dd><?= $transaction['kind'] === 'top_up' ? 'Wallet top-up' : 'Wallet withdrawal' ?></dd>
<dt>Completed</dt><dd><?= $escape($utcTime) ?><br><?= $escape($localTime) ?></dd>
<dt>Amount</dt><dd>MYR <?= $escape($amount) ?></dd>
<dt>Simulated bank</dt><dd><?= $escape($transaction['bank_name_snapshot']) ?></dd>
<dt>Masked synthetic account</dt><dd><?= $escape($transaction['account_mask']) ?></dd>
<dt>Status</dt><dd>SUCCESSFUL</dd>
</dl>
<footer>Use your browser’s Print command to print or Save as PDF. Receipt template version 1.</footer>
</main></body></html>
