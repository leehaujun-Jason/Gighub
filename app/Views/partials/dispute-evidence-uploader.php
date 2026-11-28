<?php
$picker = [
    'id' => $evidenceInputId ?? 'dispute-evidence', 'name' => 'evidence[]',
    'label' => 'Supporting images (optional)',
    'count' => 6, 'perFile' => 5 * 1048576, 'total' => 30 * 1048576,
    'accept' => '.jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp',
    'types' => 'JPEG, PNG and WebP images', 'hint' => 'Up to 12 megapixels per image',
    'previewImages' => true, 'deduplicate' => true,
];
require __DIR__ . '/attachment-picker.php';
