<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>My Wallet · GigHub</title>
    <?php require dirname(__DIR__, 2) . '/partials/page-shell.php'; ?>
    <link rel="stylesheet" href="assets/wallet.css?v=2">
</head>
<body class="gh-shell">
<?php require dirname(__DIR__, 2) . '/partials/header.php'; ?>
<?php
    $isFreelancer = ($user['role'] ?? '') === 'freelancer';
    $walletRoute = $isFreelancer ? '/freelancer/wallet' : '/client/wallet';
    $returnJobId = $returnJobId ?? null;
?>
<main id="main-content" tabindex="-1" class="gh-wallet-layout">
    <nav class="gh-back-nav" aria-label="Wallet navigation">
        <?php if ($returnJobId !== null): ?>
            <?php if ($isFreelancer): ?>
                <a href="?route=/freelancer/jobs/milestones&amp;job_id=<?= (int)$returnJobId ?>">← Back to Job Milestones</a>
                <span class="gh-back-nav-sep" aria-hidden="true">·</span>
                <a href="?route=/freelancer">Freelancer Workspace</a>
            <?php else: ?>
                <a href="?route=/client/jobs/milestones&amp;job_id=<?= (int)$returnJobId ?>">← Back to Job Milestones</a>
                <span class="gh-back-nav-sep" aria-hidden="true">·</span>
                <a href="?route=/client">Client Workspace</a>
            <?php endif; ?>
        <?php else: ?>
            <?php if ($isFreelancer): ?>
                <a href="?route=/freelancer">← Back to Freelancer Workspace</a>
            <?php else: ?>
                <a href="?route=/client">← Back to Client Workspace</a>
            <?php endif; ?>
        <?php endif; ?>
    </nav>
    <p class="gh-wallet-eyebrow"><?= $isFreelancer ? 'FREELANCER WORKSPACE' : 'CLIENT WORKSPACE' ?></p>
    <h1><?= $isFreelancer ? 'Simulated Freelancer Wallet' : 'Simulated Client Wallet' ?></h1>
    <div class="gh-wallet-disclaimer" role="note">
        <strong>Simulation Notice:</strong> This wallet operates with simulated demo funds for marketplace FYP demonstration only. No real money, banking cards, payment gateways, or financial deposits are supported.
    </div>

    <?php if ($notice !== null): ?>
        <p class="gh-wallet-notice" role="status"><?= $escape($notice) ?></p>
    <?php endif; ?>

    <section class="gh-wallet-card" aria-label="Wallet balance">
        <h2>Available Balance</h2>
        <div class="gh-wallet-balance-wrap">
            <span class="gh-wallet-balance-label">Current Balance:</span>
            <span class="gh-wallet-balance">RM<?= $escape(\GigHub\Services\BankingValidator::format((string)$wallet['balance'])) ?></span>
        </div>

        <?php if ($bankingEnabled ?? false): ?>
            <div class="gh-wallet-actions">
                <?php if (!($bankingSuspended ?? false)): ?>
                    <?php if (!$isFreelancer): ?><a class="gh-button gh-button-primary" href="?route=/wallet/banking/new&amp;kind=top_up">Top Up</a><?php endif; ?>
                    <a class="gh-button gh-button-secondary" href="?route=/wallet/banking/new&amp;kind=withdrawal">Withdraw</a>
                <?php else: ?><p role="status">Simulated banking is temporarily suspended. Existing transactions can still be viewed or cancelled.</p><?php endif; ?>
                <a class="gh-button gh-button-secondary" href="?route=/wallet/banking/history">Banking attempts</a>
            </div>
        <?php endif; ?>
        <?php if (!$isFreelancer): ?>
            <?php if (!$hasDemoCredit): ?>
                <div class="gh-wallet-notice">
                    <p>Eligible Clients can claim a one-time simulated demo credit of <strong>RM10,000.00</strong> to fund project escrows.</p>
                    <form method="post" action="?route=/client/wallet/claim-demo-credit" class="gh-wallet-actions">
                        <input type="hidden" name="csrf_token" value="<?= $escape($token) ?>">
                        <button class="gh-button gh-button-primary" type="submit">Claim RM10,000 Demo Credit</button>
                    </form>
                </div>
            <?php else: ?>
                <p><span class="gh-wallet-badge">Demo Credit Claimed</span> One-time demo credit of RM10,000.00 has already been issued.</p>
            <?php endif; ?>
        <?php else: ?>
            <p class="gh-wallet-payment-note">
                Approved milestone payments, final payments and applicable refunds are deposited into your available wallet. Unreleased escrow is not available for withdrawal.
            </p>
        <?php endif; ?>
    </section>

    <?php foreach (['banking','escrow'] as $historyCategory):
        $entries = $historyCategory === 'banking' ? $bankEntries : $escrowEntries;
        $historyPage = $historyCategory === 'banking' ? $bankPage : $escrowPage;
        $hasNext = $historyCategory === 'banking' ? $bankHasNext : $escrowHasNext;
        $credits = array_filter($entries, static fn($entry)=>$entry['entry_type']==='demo_credit');
    ?>
    <section class="gh-wallet-card" aria-label="<?= $historyCategory === 'banking' ? 'Banking transactions' : 'Escrow transactions and wallet credits' ?>">
        <h2><?= $historyCategory === 'banking' ? 'Banking Transactions' : 'Escrow Transactions' ?></h2>
        <p>Immutable append-only ledger entries for this account.</p>

        <?php if (count($entries) === count($credits)): ?>
            <p><?= $historyCategory === 'banking' ? 'No completed banking movements on this page.' : 'No escrow movements on this page.' ?></p>
        <?php else: ?>
            <div class="gh-wallet-table-wrap">
                <table class="gh-wallet-table">
                    <thead>
                        <tr>
                            <th scope="col">Date (UTC)</th>
                            <th scope="col">Type</th>
                            <th scope="col">Source</th>
                            <th scope="col">Amount</th>
                            <th scope="col">Related Job</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($entries as $entry): if ($entry['entry_type'] === 'demo_credit') continue; ?>
                        <?php
                            $delta = (string)$entry['amount_delta'];
                            $negative = str_starts_with($delta, '-');
                            $formattedDelta = \GigHub\Services\BankingValidator::format(ltrim($delta, '-'));
                            $reference = $bankingLinks[(int)$entry['id']] ?? null;
                            $jobTitle = $entry['job_title'] ?? null;
                            $entryJobId = $entry['job_id'] ?? null;
                            $isAuthorizedJob = false;
                            $jobUrl = '';

                            if ($entryJobId !== null && !empty($jobTitle)) {
                                if ($isFreelancer && (int)($entry['job_freelancer_id'] ?? 0) === (int)$user['id']) {
                                    $isAuthorizedJob = true;
                                    $jobUrl = '?route=/freelancer/jobs/milestones&amp;job_id=' . (int)$entryJobId;
                                } elseif (!$isFreelancer && (int)($entry['job_client_id'] ?? 0) === (int)$user['id']) {
                                    $isAuthorizedJob = true;
                                    $jobUrl = '?route=/client/jobs/show&amp;id=' . (int)$entryJobId;
                                }
                            }
                        ?>
                        <tr>
                            <td><?= $escape($entry['created_at']) ?></td>
                            <td><?= $escape(['demo_credit'=>'Historical demo credit','bank_top_up'=>'Bank top-up','bank_withdrawal'=>'Bank withdrawal','escrow_fund'=>'Escrow funding','milestone_release'=>'Milestone payment','escrow_release'=>'Final or dispute payment','escrow_refund'=>'Escrow refund'][$entry['entry_type']] ?? ucwords(str_replace('_', ' ', $entry['entry_type']))) ?></td>
                            <td><?= $escape(ucwords(str_replace('_', ' ', $entry['source']))) ?></td>
                            <td class="<?= !$negative ? 'gh-delta-positive' : 'gh-delta-negative' ?>">
                                <?= ($negative ? '-RM' : '+RM') . $escape($formattedDelta) ?>
                            </td>
                            <td class="gh-wallet-job-col">
                                <?php if ($reference !== null): ?>
                                    <a href="?route=/wallet/banking/show&amp;reference=<?= $escape($reference) ?>">View transaction</a>
                                    <a href="?route=/wallet/banking/receipt&amp;reference=<?= $escape($reference) ?>">Download receipt</a>
                                <?php endif; ?>
                                <?php if ($isAuthorizedJob): ?>
                                    <a href="<?= $jobUrl ?>" class="gh-wallet-job-link"><?= $escape($jobTitle) ?></a>
                                <?php elseif (!empty($jobTitle)): ?>
                                    <span class="gh-wallet-job-text"><?= $escape($jobTitle) ?></span>
                                <?php else: ?>
                                    <span class="gh-wallet-fallback">General Wallet Activity</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($historyCategory === 'escrow' && $credits !== []): ?>
            <h3>Historical wallet credits</h3>
            <p>Original demo credits, not simulated bank deposits.</p>
            <?php foreach ($credits as $credit): ?><p><?= $escape($credit['created_at']) ?> · demo_credit · +RM<?= $escape(\GigHub\Services\BankingValidator::format((string)$credit['amount_delta'])) ?></p><?php endforeach; ?>
        <?php endif; ?>
        <?php if ($historyPage > 1 || $hasNext): ?>
            <?php $walletPageUrl = '?route=' . $walletRoute . ($returnJobId !== null ? '&amp;job_id=' . (int)$returnJobId : '') . ($historyCategory === 'banking' ? '&amp;escrow_page='.$escrowPage.'&amp;bank_page=' : '&amp;bank_page='.$bankPage.'&amp;escrow_page='); ?>
            <nav class="gh-wallet-actions" aria-label="Wallet transaction pages">
                <?php if ($historyPage > 1): ?>
                    <a class="gh-button gh-button-secondary" href="<?= $walletPageUrl . ($historyPage - 1) ?>">Previous</a>
                <?php endif; ?>
                <span>Page <?= $historyPage ?></span>
                <?php if ($hasNext): ?>
                    <a class="gh-button gh-button-secondary" href="<?= $walletPageUrl . ($historyPage + 1) ?>">Next</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
</main>
<?php require dirname(__DIR__, 2) . '/partials/footer.php'; ?>
</body>
</html>
