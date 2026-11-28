<?php use GigHub\Services\SubmissionAttachmentStorage as AttachmentPolicy; ?>
<section class="gh-submission-attachments" data-submission-attachments
    data-max-files="<?= AttachmentPolicy::MAX_FILES ?>"
    data-max-file-bytes="<?= AttachmentPolicy::MAX_FILE_BYTES ?>"
    data-max-total-bytes="<?= AttachmentPolicy::MAX_TOTAL_BYTES ?>" aria-labelledby="submission-attachments-label">
    <label id="submission-attachments-label" for="submission-attachments">Attachments</label>
    <input id="submission-attachments" type="file" name="attachments[]" multiple
        accept="<?= $escape(AttachmentPolicy::accept()) ?>" aria-describedby="submission-attachment-limits">
    <button type="button" class="gh-attachment-drop" data-attachment-browse hidden>
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 18a5 5 0 0 1-1-9.9A6 6 0 0 1 17.5 9a4.5 4.5 0 0 1 .5 9M12 21V11m-4 4 4-4 4 4"/></svg>
        <strong>Drag and drop files here</strong>
        <span>or browse files</span>
        <span>Maximum 5 files · 50 MB each · 100 MB total<br>ZIP, documents, spreadsheets and images</span>
    </button>
    <p id="submission-attachment-limits" class="gh-attachment-limits">Maximum 5 files · 50 MB each · 100 MB total<br>ZIP, documents, spreadsheets and images</p>
    <?php if (isset($errors['attachments'])): ?>
        <p class="field-error" role="alert"><?= $escape($errors['attachments']) ?> Select your files again before submitting.</p>
    <?php endif; ?>
    <p class="field-error" data-attachment-error role="alert" hidden></p>
    <ul class="gh-attachment-list" data-attachment-list aria-label="Selected files" hidden></ul>
    <div data-attachment-usage hidden>
        <div class="gh-attachment-totals" role="status"><span data-attachment-count>0 of 5 files attached</span><span data-attachment-size>0 MB / 100 MB</span></div>
        <progress class="gh-attachment-meter" data-attachment-meter max="<?= AttachmentPolicy::MAX_TOTAL_BYTES ?>" value="0" aria-label="Combined selected attachment size"></progress>
    </div>
</section>
