<?php
// Callers supply the policy for the existing server endpoint.
$pickerId = $picker['id'];
$usesSubmissionUnits = $picker['name'] === 'attachments[]';
$mib = static fn(int $bytes): string => (string)($bytes / 1048576) . ($usesSubmissionUnits ? ' MB' : ' MiB');
$limitText = 'Maximum ' . $picker['count'] . ($picker['count'] === 1 ? ' file' : ' files')
    . ' · ' . $mib($picker['perFile']) . ' each'
    . ' · ' . $mib($picker['total']) . ' total';
$hint = $picker['types'] . (isset($picker['hint']) ? ' · ' . $picker['hint'] : '');
?>
<?php if (!($attachmentAssetsIncluded ?? false)): $attachmentAssetsIncluded = true; ?>
    <link rel="stylesheet" href="assets/submission-attachments.css?v=3">
    <script src="assets/submission-attachments.js?v=3" defer></script>
<?php endif; ?>
<section class="gh-attachment-picker" data-attachment-picker
    data-max-files="<?= (int)$picker['count'] ?>"
    data-max-file-bytes="<?= (int)$picker['perFile'] ?>"
    data-max-total-bytes="<?= (int)$picker['total'] ?>"
    <?= $usesSubmissionUnits ? 'data-submission-units' : '' ?>
    <?= !empty($picker['previewImages']) ? 'data-preview-images' : '' ?>
    <?= !empty($picker['deduplicate']) ? 'data-deduplicate' : '' ?>
    aria-labelledby="<?= $escape($pickerId) ?>-label">
    <label id="<?= $escape($pickerId) ?>-label" for="<?= $escape($pickerId) ?>"><?= $escape($picker['label']) ?></label>
    <input id="<?= $escape($pickerId) ?>" type="file" name="<?= $escape($picker['name']) ?>"
        <?= $picker['count'] > 1 ? 'multiple' : '' ?> <?= !empty($picker['required']) ? 'required' : '' ?>
        accept="<?= $escape($picker['accept']) ?>" aria-describedby="<?= $escape($pickerId) ?>-limits">
    <button type="button" class="gh-attachment-drop" data-attachment-browse hidden>
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 18a5 5 0 0 1-1-9.9A6 6 0 0 1 17.5 9a4.5 4.5 0 0 1 .5 9M12 21V11m-4 4 4-4 4 4"/></svg>
        <strong><?= $picker['count'] === 1 ? 'Drag and drop a file here' : 'Drag and drop files here' ?></strong>
        <span>or browse files</span>
        <span><?= $escape($limitText) ?><br><?= $escape($hint) ?></span>
    </button>
    <p id="<?= $escape($pickerId) ?>-limits" class="gh-attachment-limits"><?= $escape($limitText) ?><br><?= $escape($hint) ?></p>
    <?php if (!empty($picker['error'])): ?>
        <p class="field-error" role="alert"><?= $escape($picker['error']) ?> Select your files again before submitting.</p>
    <?php endif; ?>
    <p class="field-error" data-attachment-error role="alert" hidden></p>
    <?php if (!empty($picker['saved'])): ?>
        <ul class="gh-attachment-list" aria-label="Saved attachments">
            <?php foreach ($picker['saved'] as $document):
                $name = $document['display_name'];
                $toggleId = $pickerId . '-remove-' . (int)$document['id'];
                $savedBytes = (int)($document['size_bytes'] ?? 0);
                $savedSize = match (true) {
                    $savedBytes >= 1048576 => round($savedBytes / 1048576, 2) . ' MiB',
                    $savedBytes >= 1024 => round($savedBytes / 1024, 2) . ' KiB',
                    default => $savedBytes . ' B',
                };
                $fileIcon = match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
                    'pdf' => 'PDF', 'xlsx' => 'XLS', 'csv' => 'CSV', default => 'DOC',
                };
            ?>
                <li class="gh-attachment-saved">
                    <span class="gh-attachment-icon" aria-hidden="true"><?= $fileIcon ?></span>
                    <span>
                        <strong><?= $escape($name) ?></strong>
                        <small><?= $escape($savedSize) ?> · <span class="gh-attachment-keep">Saved</span><span class="gh-attachment-undo">Removed on save</span></small>
                    </span>
                    <input class="gh-attachment-saved-toggle" type="checkbox" id="<?= $escape($toggleId) ?>"
                        name="remove_documents[]" value="<?= (int)$document['id'] ?>"
                        aria-label="<?= $escape('Remove ' . $name . ' when saved') ?>"
                        data-attachment-remove-saved data-size-bytes="<?= $savedBytes ?>"
                        <?= in_array((string)$document['id'], $picker['marked'] ?? [], true) ? 'checked' : '' ?>>
                    <label class="gh-attachment-saved-action" for="<?= $escape($toggleId) ?>" aria-hidden="true">
                        <span class="gh-attachment-keep">×</span><span class="gh-attachment-undo">Undo</span>
                    </label>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <ul class="gh-attachment-list" data-attachment-list aria-label="Selected files" hidden></ul>
    <div data-attachment-usage hidden>
        <div class="gh-attachment-totals" role="status"><span data-attachment-count></span><span data-attachment-size></span></div>
        <progress class="gh-attachment-meter" data-attachment-meter max="<?= (int)$picker['total'] ?>" value="0" aria-label="Combined attachment size"></progress>
    </div>
</section>
