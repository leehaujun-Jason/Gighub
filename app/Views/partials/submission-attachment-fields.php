<?php
use GigHub\Services\SubmissionAttachmentStorage as AttachmentPolicy;

$picker = [
    'id' => 'submission-attachments',
    'name' => 'attachments[]',
    'label' => 'Attachments',
    'count' => AttachmentPolicy::MAX_FILES,
    'perFile' => AttachmentPolicy::MAX_FILE_BYTES,
    'total' => AttachmentPolicy::MAX_TOTAL_BYTES,
    'accept' => AttachmentPolicy::accept(),
    'types' => 'ZIP, documents, spreadsheets and images',
    'error' => $errors['attachments'] ?? null,
];
require __DIR__ . '/attachment-picker.php';
