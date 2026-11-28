<?php
$displayLinks = $linkAttempt['links'] ?? [];
if (is_string($linkAttempt['deliverable_url'] ?? null)) {
    $displayLinks[] = ['label' => 'Deliverable link', 'url' => $linkAttempt['deliverable_url']];
}
$displayedUrls = [];
?>
<?php foreach ($displayLinks as $link): ?>
    <?php
    $url = $link['url'];
    if (isset($displayedUrls[$url]) || !\GigHub\Services\SubmissionValidator::isHttpUrl($url)) continue;
    $displayedUrls[$url] = true;
    ?>
    <div class="gh-sub-card-url-row">
        <a href="<?= $escape($url) ?>" target="_blank" rel="noopener noreferrer" class="gh-sub-url-link">
            <?= $escape($link['label']) ?> <span aria-hidden="true">↗</span>
        </a>
    </div>
<?php endforeach; ?>
<?php if (!empty($linkAttempt['attachments'])): ?>
    <ul aria-label="Submission attachments">
        <?php foreach ($linkAttempt['attachments'] as $attachment): ?>
            <li><a href="?route=/submissions/attachment&amp;job_id=<?= (int)$linkAttempt['job_id'] ?>&amp;submission_id=<?= (int)$linkAttempt['id'] ?>&amp;id=<?= (int)$attachment['id'] ?>">
                <?= $escape($attachment['original_name']) ?>
            </a> (<?= $escape(number_format((int)$attachment['size_bytes'])) ?> bytes)</li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
