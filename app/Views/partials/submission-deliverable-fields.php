<div>
    <label for="deliverable-url">Deliverable link <span>(optional)</span></label>
    <input type="url" id="deliverable-url" name="deliverable_url" placeholder="https://" maxlength="2048"
        value="<?= $escape(is_string($old['deliverable_url'] ?? null) ? substr($old['deliverable_url'], 0, 2048) : '') ?>"
        <?= isset($errors['deliverable_url']) ? 'aria-invalid="true" aria-describedby="deliverable-url-error"' : '' ?>>
    <?php if (isset($errors['deliverable_url'])): ?>
        <p class="field-error" id="deliverable-url-error" role="alert"><?= $escape($errors['deliverable_url']) ?></p>
    <?php endif; ?>
    <details<?= !empty($old['links']) ? ' open' : '' ?>>
        <summary>Additional labeled links</summary>
        <?php require __DIR__ . '/submission-link-fields.php'; ?>
    </details>
</div>
<?php require __DIR__ . '/submission-attachment-fields.php'; ?>
