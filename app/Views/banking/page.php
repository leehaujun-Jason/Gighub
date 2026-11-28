<?php
use GigHub\Services\BankingValidator;
$title = match ($pageKind) {
    'new' => ($input['kind'] ?? 'top_up') === 'withdrawal' ? 'Withdraw demo funds' : 'Top up demo wallet',
    'review' => 'Review simulated banking transaction',
    'history' => 'Banking attempts',
    default => 'Banking transaction',
};
$transaction = $transaction ?? [];
$input = $input ?? [];
$tokens = $tokens ?? [];
$reference = (string)($transaction['public_reference'] ?? '');
$bankUrl = static fn(string $action, string $ref): string => '?route=/wallet/banking/' . $action . '&reference=' . rawurlencode($ref);
$labels = ['pending'=>'Pending confirmation','succeeded'=>'Successful','failed'=>'Failed','cancelled'=>'Cancelled','expired'=>'Expired'];
$kindName = static fn(string $kind): string => $kind === 'top_up' ? 'Top-up' : 'Withdrawal';
$expiredPending = ($transaction['status'] ?? '') === 'pending' && strtotime((string)($transaction['expires_at'] ?? '') . ' UTC') <= time();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= $escape($title) ?> · GigHub</title>
    <?php require dirname(__DIR__) . '/partials/page-shell.php'; ?>
    <link rel="stylesheet" href="assets/banking.css?v=<?= $assetVersion('banking.css') ?>">
    <script src="assets/banking.js?v=<?= $assetVersion('banking.js') ?>" defer></script>
</head>
<body class="gh-shell">
<?php require dirname(__DIR__) . '/partials/header.php'; ?>
<main id="main-content" tabindex="-1" class="gh-banking-layout">
    <nav class="gh-banking-nav" aria-label="Wallet navigation">
        <a href="<?= $escape($walletUrl) ?>">← Back to wallet</a>
        <a href="?route=/wallet/banking/history">Banking attempts</a>
    </nav>
    <h1><?= $escape($title) ?></h1>
    <p class="gh-banking-notice" role="note"><strong>SIMULATED / NO REAL FUNDS.</strong> GigHub's FYP banking simulator does not connect to a bank or transfer real money. Never enter actual bank account details, bank passwords, PINs or OTPs. Top-ups and withdrawals ask only for your existing GigHub login password at final confirmation.</p>
    <?php if (!empty($error)): ?>
        <div class="gh-banking-error" role="alert" tabindex="-1" data-bank-error><?= $escape(is_string($error) ? $error : 'The request could not be completed. Please check your details.') ?></div>
    <?php endif; ?>
    <?php if ($suspended ?? false): ?>
        <p class="gh-banking-notice" role="status">Banking is temporarily suspended. Pending transactions cannot be confirmed. You can still view history, download successful receipts or cancel pending transactions.</p>
    <?php elseif (!($enabled ?? false)): ?>
        <p class="gh-banking-notice" role="status">New banking transactions are disabled. Existing pending transactions can still be confirmed or cancelled.</p>
    <?php endif; ?>

    <?php if ($pageKind === 'new'): ?>
    <?php $withdrawal = ($input['kind'] ?? '') === 'withdrawal'; ?>
    <section class="gh-banking-card" aria-labelledby="bank-form-title">
        <h2 id="bank-form-title"><?= $withdrawal ? 'Choose a demo destination' : 'Choose a demo bank' ?></h2>
        <div class="gh-banking-balance" role="note"><span>Available wallet balance</span><strong>RM<?= $escape(BankingValidator::format((string)$balance)) ?></strong><p class="gh-banking-help">Escrow funds are already excluded. The server rechecks your balance at confirmation.</p></div>
        <form method="post" action="?route=/wallet/banking/start" class="gh-banking-form" data-bank-submit data-bank-amount-form data-bank-kind="<?= $withdrawal ? 'withdrawal' : 'top_up' ?>" data-bank-available="<?= $escape((string)$balance) ?>">
            <input type="hidden" name="csrf_token" value="<?= $escape($tokens['start'] ?? '') ?>">
            <input type="hidden" name="request_key" value="<?= $escape($requestKey) ?>">
            <input type="hidden" name="kind" value="<?= $withdrawal ? 'withdrawal' : 'top_up' ?>">
            <div class="gh-banking-field">
                <label for="bank-code">Demo bank</label>
                <select class="gh-control" id="bank-code" name="bank_code" required>
                    <option value="">Select a simulated bank</option>
                    <?php foreach ($banks as $code => $name): ?>
                    <option value="<?= $escape((string)$code) ?>" <?= ($input['bank_code'] ?? '') === $code ? 'selected' : '' ?>><?= $escape((string)$name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="gh-banking-field">
                <label for="bank-alias">Synthetic <?= $withdrawal ? 'destination' : 'account' ?> reference</label>
                <input class="gh-control" id="bank-alias" name="account_reference" value="<?= $escape((string)($input['account_reference'] ?? '')) ?>" maxlength="17" pattern="[Dd][Ee][Mm][Oo]-[A-Za-z0-9]{8,12}" placeholder="DEMO-EXAMPLE123" autocomplete="off" aria-describedby="bank-alias-help" required>
                <p id="bank-alias-help" class="gh-banking-help">Use DEMO- followed by 8–12 letters or digits, for example DEMO-EXAMPLE123. This does not prove ownership of a real bank account.</p>
            </div>
            <div class="gh-banking-field">
                <label for="bank-amount">Amount (MYR)</label>
                <input class="gh-control" id="bank-amount" name="amount" type="text" inputmode="decimal" value="<?= $escape((string)($input['amount'] ?? '')) ?>" maxlength="11" pattern="(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?" placeholder="<?= $withdrawal ? '0.01' : '100.00' ?>" aria-describedby="bank-amount-help bank-amount-error" required>
                <p id="bank-amount-error" class="gh-banking-field-error" role="alert" hidden></p>
                <p id="bank-amount-help" class="gh-banking-help"><?= $withdrawal ? 'Minimum RM0.01, up to your available wallet balance. No withdrawal fees. Available funds are rechecked when you confirm.' : 'Minimum RM10.00, maximum RM10,000.00 per simulated top-up.' ?></p>
                <?php if ($withdrawal): ?><button class="gh-button gh-button-secondary" type="button" data-bank-full-balance="<?= $escape((string)$balance) ?>" hidden>Withdraw full available balance</button><?php endif; ?>
            </div>
            <div class="gh-banking-actions">
                <a class="gh-button gh-button-secondary" href="<?= $escape($walletUrl) ?>">Cancel</a>
                <button class="gh-button gh-button-primary" type="submit" <?= !($enabled ?? false) || ($suspended ?? false) ? 'disabled' : '' ?>>Review transaction</button>
            </div>
            <p class="gh-banking-help">Reviewing creates a pending request. It does not change your wallet balance.</p>
        </form>
    </section>
    <?php elseif ($pageKind === 'review' || $pageKind === 'show'): ?>
    <section class="gh-banking-card" aria-labelledby="bank-summary-title">
        <h2 id="bank-summary-title"><?= $pageKind === 'review' ? 'GigHub simulated banking confirmation' : $escape($labels[$transaction['status']] ?? 'Transaction status') ?></h2>
        <?php if ($pageKind === 'review'): ?><p>You are using the GigHub simulator, not your bank's website. Check this saved transaction before confirming.</p><?php endif; ?>
        <dl class="gh-banking-summary">
            <div><dt>Transaction reference</dt><dd><?= $escape($reference) ?></dd></div>
            <div><dt>Type</dt><dd><?= $escape($kindName((string)$transaction['kind'])) ?></dd></div>
            <div><dt>Amount</dt><dd class="gh-banking-amount">RM<?= $escape(BankingValidator::format((string)$transaction['amount'])) ?></dd></div>
            <div><dt>Demo bank</dt><dd><?= $escape((string)$transaction['bank_name_snapshot']) ?></dd></div>
            <div><dt>Masked synthetic reference</dt><dd><?= $escape((string)$transaction['account_mask']) ?></dd></div>
            <div><dt>Status</dt><dd><?= $expiredPending ? 'Confirmation window expired' : $escape($labels[$transaction['status']] ?? 'Unknown') ?></dd></div>
            <div><dt>Created (UTC)</dt><dd><?= $escape((string)$transaction['created_at']) ?></dd></div>
            <?php if (!empty($transaction['completed_at'])): ?><div><dt>Completed (UTC)</dt><dd><?= $escape((string)$transaction['completed_at']) ?></dd></div><?php endif; ?>
        </dl>
        <?php if ($transaction['status'] === 'succeeded'): ?>
            <p class="gh-banking-notice" role="status">This simulated <?= $transaction['kind'] === 'top_up' ? 'top-up' : 'withdrawal' ?> was committed successfully. Reopening this page does not repeat the transaction.</p>
            <div class="gh-banking-actions">
                <a class="gh-button gh-button-primary" href="<?= $escape($bankUrl('receipt', $reference)) ?>">Download PDF receipt</a>
                <a class="gh-button gh-button-secondary" href="<?= $escape($bankUrl('print', $reference)) ?>" data-bank-view-receipt>View receipt</a>
            </div>
        <?php elseif ($transaction['status'] === 'pending'): ?>
            <?php if ($expiredPending): ?><p role="status">The confirmation window has expired. No wallet movement occurred. Cancel this request to record its expired status, then start a new request if needed.</p>
            <?php else: ?>
            <p class="gh-banking-help">No money is reserved. <?= $transaction['kind'] === 'withdrawal' ? 'Your available balance will be checked again on confirmation.' : 'Your wallet is credited only after successful confirmation.' ?></p>
            <div class="gh-banking-actions">
                <form id="bank-confirm-form" method="post" action="?route=/wallet/banking/confirm" data-bank-submit data-bank-confirm data-bank-topup="<?= $transaction['kind'] === 'top_up' ? 'true' : 'false' ?>">
                    <input type="hidden" name="csrf_token" value="<?= $escape($tokens[$transaction['kind'] === 'top_up' ? 'topup_confirm' : 'confirm'] ?? '') ?>">
                    <input type="hidden" name="reference" value="<?= $escape($reference) ?>">
                    <input type="hidden" name="action" value="confirm">
                    <div class="gh-banking-field gh-banking-password" data-bank-password-fields>
                        <label for="bank-login-password"><?= $transaction['kind'] === 'withdrawal' ? 'Confirm Account Password' : 'Your GigHub login password' ?></label>
                        <input class="gh-control" id="bank-login-password" type="password" name="password" form="bank-confirm-form" autocomplete="current-password" maxlength="4096" aria-describedby="bank-password-help" required>
                        <p id="bank-password-help" class="gh-banking-help">Confirm with your existing GigHub login password. Never enter a real bank password, PIN or OTP.</p>
                    </div>
                    <button class="gh-button gh-button-primary" type="submit" <?= ($suspended ?? false) ? 'disabled' : '' ?>>Confirm payment</button>
                </form>
            <?php endif; ?>
            <?php if ($expiredPending): ?><div class="gh-banking-actions"><?php endif; ?>
            <form method="post" action="?route=/wallet/banking/cancel" class="gh-banking-cancel" data-bank-submit>
                <input type="hidden" name="csrf_token" value="<?= $escape($tokens['cancel'] ?? '') ?>">
                <input type="hidden" name="reference" value="<?= $escape($reference) ?>">
                <button class="gh-button gh-button-secondary" type="submit">Cancel transaction</button>
            </form>
            </div>
        <?php else: ?>
            <p role="status">No wallet movement occurred for this <?= $escape($labels[$transaction['status']] ?? 'unsuccessful') ?> transaction.</p>
            <?php if (($transaction['failure_code'] ?? '') === 'INSUFFICIENT_BALANCE'): ?><p>Your available balance was insufficient at confirmation.</p><?php elseif (($transaction['failure_code'] ?? '') === 'BALANCE_LIMIT'): ?><p>The top-up would exceed the wallet's supported balance limit.</p><?php endif; ?>
        <?php endif; ?>
    </section>
    <?php elseif ($pageKind === 'history'): ?>
    <section class="gh-banking-card" aria-labelledby="bank-history-title">
        <h2 id="bank-history-title">Attempts with no wallet movement</h2>
        <p>Pending, failed, cancelled and expired requests are shown here. Successful payments appear once in your wallet ledger, with a receipt link.</p>
        <?php if (empty($attempts)): ?><p>No unsuccessful or pending banking attempts recorded.</p><?php else: ?>
        <ul class="gh-banking-attempts">
        <?php foreach ($attempts as $attempt): ?>
            <li>
                <div><strong><?= $escape($kindName((string)$attempt['kind'])) ?> · RM<?= $escape(BankingValidator::format((string)$attempt['amount'])) ?></strong><p><?= $escape((string)$attempt['bank_name_snapshot']) ?> · <?= $escape($labels[$attempt['status']] ?? 'Unknown') ?></p><p class="gh-banking-help"><?= $escape((string)$attempt['created_at']) ?> UTC · No wallet movement</p></div>
                <a class="gh-button gh-button-secondary" href="<?= $escape($bankUrl('show', (string)$attempt['public_reference'])) ?>">View transaction<span class="gh-visually-hidden"> <?= $escape((string)$attempt['public_reference']) ?></span></a>
            </li>
        <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <nav class="gh-banking-actions" aria-label="Banking attempt pages">
            <?php if (($page ?? 1) > 1): ?><a class="gh-button gh-button-secondary" href="?route=/wallet/banking/history&amp;page=<?= (int)$page - 1 ?>">Previous</a><?php endif; ?>
            <?php if ($hasNext ?? false): ?><a class="gh-button gh-button-secondary" href="?route=/wallet/banking/history&amp;page=<?= (int)($page ?? 1) + 1 ?>">Next</a><?php endif; ?>
        </nav>
    </section>
    <?php endif; ?>
    <?php if (($transaction['status'] ?? '') === 'succeeded'): ?>
    <dialog class="gh-banking-dialog gh-receipt-dialog" aria-labelledby="receipt-dialog-title" data-receipt-dialog>
        <div class="gh-receipt-header"><h2 id="receipt-dialog-title">View receipt</h2><div class="gh-receipt-actions"><a class="gh-button gh-button-primary" href="<?= $escape($bankUrl('receipt', $reference)) ?>">Download PDF</a><button type="button" class="gh-button gh-button-secondary" data-receipt-close>Close</button></div></div>
        <div data-receipt-content aria-live="polite"></div>
    </dialog>
    <?php endif; ?>
    <p class="gh-banking-submit-status" role="status" aria-live="polite" data-bank-submit-status></p>
    <?php if (($transaction['status'] ?? '') === 'pending' && !$expiredPending): ?>
    <dialog class="gh-banking-dialog" aria-labelledby="bank-dialog-title" aria-describedby="bank-dialog-description" data-bank-review-confirm>
        <h2 id="bank-dialog-title">Confirm with your GigHub password</h2>
        <p id="bank-dialog-description">Confirm RM<?= $escape(BankingValidator::format((string)$transaction['amount'])) ?> with <?= $escape((string)$transaction['bank_name_snapshot']) ?>. This changes only your simulated GigHub wallet.</p>
        <div data-bank-password-slot></div>
        <div class="gh-banking-actions"><button class="gh-button gh-button-secondary" type="button" data-bank-dialog-cancel autofocus>Go back</button><button class="gh-button gh-button-primary" type="button" data-bank-dialog-confirm>Confirm payment</button></div>
    </dialog>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>
</html>
