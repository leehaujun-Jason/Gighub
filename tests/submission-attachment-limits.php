<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(2);
require dirname(__DIR__) . '/app/Services/SubmissionException.php';
require dirname(__DIR__) . '/app/Services/SubmissionAttachmentStorage.php';
use GigHub\Services\SubmissionAttachmentStorage as Storage;
use GigHub\Services\SubmissionException;

$sizeCheck = new ReflectionMethod(Storage::class, 'checkSize');
$maxFile = 52428800;
$maxTotal = 104857600;
if ($sizeCheck->invoke(null, 'file.zip', $maxFile, 0) !== $maxFile
    || $sizeCheck->invoke(null, 'file.zip', $maxFile, $maxFile) !== $maxTotal) {
    throw new RuntimeException('Exact byte boundary rejected.');
}
foreach ([[$maxFile + 1,0,'individual'], [1,$maxTotal,'combined'], [0,0,'empty'], [false,0,'unreadable']] as [$size,$total,$message]) {
    try {
        $sizeCheck->invoke(null, 'file.zip', $size, $total);
        throw new RuntimeException('Invalid byte count accepted.');
    } catch (SubmissionException $error) {
        if (!str_contains($error->errors['attachments'], $message)) throw $error;
    }
}
if (!Storage::requestTooLarge(102 * 1024 * 1024 + 1)) throw new RuntimeException('Request limit not enforced.');
echo "PASS: 7 attachment byte and request boundary checks.\n";
