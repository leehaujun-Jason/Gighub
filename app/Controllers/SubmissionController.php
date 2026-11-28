<?php
declare(strict_types=1);
namespace GigHub\Controllers;

use Closure;
use GigHub\Core\AuthGuard;
use GigHub\Core\Csrf;
use GigHub\Core\Notification;
use GigHub\Services\SubmissionException;
use GigHub\Services\SubmissionAttachmentStorage;
use Throwable;

class SubmissionController
{
    public function __construct(
        private readonly AuthGuard $guard,
        private readonly mixed $serviceFactory,
        private readonly bool $attachmentsEnabled = false
    ) {}

    public function createForm(array $query): array
    {
        $access = $this->guard->check('freelancer');
        if (!isset($access['user'])) {
            return $access;
        }

        $jobId = self::id($query['job_id'] ?? null);
        $milestoneId = self::id($query['milestone_id'] ?? null);
        if ($jobId === null || $milestoneId === null) {
            return self::text(400, 'Invalid submission parameters.');
        }

        try {
            $context = ($this->serviceFactory)()->getSubmissionContext((int)$access['user']['id'], $jobId, $milestoneId);
        } catch (SubmissionException $e) {
            Notification::error($e->getMessage());
            return self::text($e->status, $e->getMessage());
        } catch (Throwable) {
            return self::unavailable();
        }

        $errors = $_SESSION['submission_errors'] ?? [];
        $old = $_SESSION['submission_old'] ?? [];
        unset($_SESSION['submission_errors'], $_SESSION['submission_old']);

        $user = $access['user'];
        $job = $context['job'];
        $milestone = $context['milestone'];
        $previousSubmissions = $context['previous_submissions'];
        $navigationUser = $user;
        $logoutToken = Csrf::token('logout');
        $token = Csrf::token('work_submission');
        $attachmentsEnabled = $this->attachmentsEnabled;
        $escape = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        ob_start();
        require dirname(__DIR__) . '/Views/freelancer/submissions/create.php';
        $body = (string)ob_get_clean();

        return ['status' => 200, 'type' => 'text/html; charset=UTF-8', 'body' => $body];
    }

    public function submit(array $input, array $files = [], int $contentLength = 0): array
    {
        $access = $this->guard->check('freelancer');
        if (!isset($access['user'])) {
            return $access;
        }

        if ($this->attachmentsEnabled && SubmissionAttachmentStorage::requestTooLarge($contentLength)) {
            return self::text(413, 'This upload is too large. Use Back to return to the form and reduce the attachment size.');
        }
        if (!Csrf::valid($input['csrf_token'] ?? null, 'work_submission')) {
            return self::text(403, 'Your form expired. Reload the page and try again.');
        }
        if (array_diff_key($files, ['attachments' => true])) return self::text(400, 'Unexpected upload fields.');

        $jobId = self::id($input['job_id'] ?? null);
        $milestoneId = self::id($input['milestone_id'] ?? null);
        if ($jobId === null || $milestoneId === null) {
            return self::text(400, 'Invalid submission parameters.');
        }

        try {
            ($this->serviceFactory)()->submitMilestoneWork(
                (int)$access['user']['id'],
                $jobId,
                $milestoneId,
                $input,
                $files['attachments'] ?? []
            );
            Csrf::rotate('work_submission');
            Notification::success('Work deliverable submitted successfully. Awaiting client review.');
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/freelancer/jobs/milestones&job_id=' . $jobId];
        } catch (SubmissionException $e) {
            if ($e->status === 422) {
                $_SESSION['submission_errors'] = $e->errors;
                $_SESSION['submission_old'] = $input;
                Notification::error('Please correct the validation errors in your deliverable submission.');
                return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/freelancer/milestones/submit&job_id=' . $jobId . '&milestone_id=' . $milestoneId];
            }
            Notification::error($e->getMessage());
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/freelancer/jobs/milestones&job_id=' . $jobId];
        } catch (Throwable) {
            return self::unavailable();
        }
    }

    public function approve(array $input): array
    {
        $access = $this->guard->check('client');
        if (!isset($access['user'])) {
            return $access;
        }

        if (!Csrf::valid($input['csrf_token'] ?? null, 'milestone_review')) {
            return self::text(403, 'Your form expired. Reload the page and try again.');
        }

        $jobId = self::id($input['job_id'] ?? null);
        $milestoneId = self::id($input['milestone_id'] ?? null);
        $submissionId = self::id($input['submission_id'] ?? null);
        if ($jobId === null || $milestoneId === null || $submissionId === null) {
            return self::text(400, 'Invalid milestone review request.');
        }

        try {
            ($this->serviceFactory)()->approveMilestone(
                (int)$access['user']['id'],
                $jobId,
                $milestoneId,
                $submissionId,
                $input
            );
            Csrf::rotate('milestone_review');
            Notification::success('Milestone approved successfully. Any scheduled progressive payment has been released.');
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/client/jobs/milestones&job_id=' . $jobId];
        } catch (SubmissionException $e) {
            Notification::error($e->getMessage());
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/client/jobs/milestones&job_id=' . $jobId];
        } catch (Throwable) {
            return self::unavailable();
        }
    }

    public function requestRevision(array $input): array
    {
        $access = $this->guard->check('client');
        if (!isset($access['user'])) {
            return $access;
        }

        if (!Csrf::valid($input['csrf_token'] ?? null, 'milestone_review')) {
            return self::text(403, 'Your form expired. Reload the page and try again.');
        }

        $jobId = self::id($input['job_id'] ?? null);
        $milestoneId = self::id($input['milestone_id'] ?? null);
        $submissionId = self::id($input['submission_id'] ?? null);
        if ($jobId === null || $milestoneId === null || $submissionId === null) {
            return self::text(400, 'Invalid revision request parameters.');
        }

        try {
            ($this->serviceFactory)()->requestMilestoneRevision(
                (int)$access['user']['id'],
                $jobId,
                $milestoneId,
                $submissionId,
                $input
            );
            Csrf::rotate('milestone_review');
            Notification::success('Revision requested successfully. The freelancer can view your feedback.');
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/client/jobs/milestones&job_id=' . $jobId];
        } catch (SubmissionException $e) {
            if ($e->status === 422) {
                $_SESSION['review_errors'] = $e->errors;
                $_SESSION['review_old'] = $input;
                Notification::error($e->errors['feedback'] ?? 'Please provide feedback explaining the requested revisions.');
                return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/client/jobs/milestones&job_id=' . $jobId];
            }
            Notification::error($e->getMessage());
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/client/jobs/milestones&job_id=' . $jobId];
        } catch (Throwable) {
            return self::unavailable();
        }
    }

    public function finalSubmitForm(array $query): array
    {
        $access = $this->guard->check('freelancer');
        if (!isset($access['user'])) {
            return $access;
        }

        $jobId = self::id($query['job_id'] ?? null);
        if ($jobId === null) {
            return self::text(400, 'Invalid submission parameters.');
        }

        try {
            $context = ($this->serviceFactory)()->getFinalSubmissionContext((int)$access['user']['id'], $jobId);
        } catch (SubmissionException $e) {
            Notification::error($e->getMessage());
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/freelancer/jobs/milestones&job_id=' . $jobId];
        } catch (Throwable) {
            return self::unavailable();
        }

        $errors = $_SESSION['submission_errors'] ?? [];
        $old = $_SESSION['submission_old'] ?? [];
        unset($_SESSION['submission_errors'], $_SESSION['submission_old']);

        $user = $access['user'];
        $job = $context['job'];
        $escrow = $context['escrow'] ?? null;
        $milestones = $context['milestones'];
        $previousSubmissions = $context['previous_submissions'];
        $latestSubmission = $context['latest_submission'];
        $navigationUser = $user;
        $logoutToken = Csrf::token('logout');
        $token = Csrf::token('final_submission');
        $attachmentsEnabled = $this->attachmentsEnabled;
        $escape = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        ob_start();
        require dirname(__DIR__) . '/Views/freelancer/submissions/final.php';
        $body = (string)ob_get_clean();

        return ['status' => 200, 'type' => 'text/html; charset=UTF-8', 'body' => $body];
    }

    public function submitFinal(array $input, array $files = [], int $contentLength = 0): array
    {
        $access = $this->guard->check('freelancer');
        if (!isset($access['user'])) {
            return $access;
        }

        if ($this->attachmentsEnabled && SubmissionAttachmentStorage::requestTooLarge($contentLength)) {
            return self::text(413, 'This upload is too large. Use Back to return to the form and reduce the attachment size.');
        }
        if (!Csrf::valid($input['csrf_token'] ?? null, 'final_submission')) {
            return self::text(403, 'Your form expired. Reload the page and try again.');
        }
        if (array_diff_key($files, ['attachments' => true])) return self::text(400, 'Unexpected upload fields.');

        $jobId = self::id($input['job_id'] ?? null);
        if ($jobId === null) {
            return self::text(400, 'Invalid submission parameters.');
        }

        try {
            ($this->serviceFactory)()->submitFinalWork(
                (int)$access['user']['id'],
                $jobId,
                $input,
                $files['attachments'] ?? []
            );
            Csrf::rotate('final_submission');
            Notification::success('Final work deliverable submitted successfully. Awaiting client review.');
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/freelancer/jobs/milestones&job_id=' . $jobId];
        } catch (SubmissionException $e) {
            if ($e->status === 422) {
                $_SESSION['submission_errors'] = $e->errors;
                $_SESSION['submission_old'] = $input;
                Notification::error('Please correct the validation errors in your final deliverable submission.');
                return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/freelancer/jobs/final-submit&job_id=' . $jobId];
            }
            Notification::error($e->getMessage());
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/freelancer/jobs/milestones&job_id=' . $jobId];
        } catch (Throwable) {
            return self::unavailable();
        }
    }

    public function approveFinal(array $input): array
    {
        $access = $this->guard->check('client');
        if (!isset($access['user'])) {
            return $access;
        }

        if (!Csrf::valid($input['csrf_token'] ?? null, 'final_review')) {
            return self::text(403, 'Your form expired. Reload the page and try again.');
        }

        $jobId = self::id($input['job_id'] ?? null);
        $submissionId = self::id($input['submission_id'] ?? null);
        if ($jobId === null || $submissionId === null) {
            return self::text(400, 'Invalid final review request.');
        }

        try {
            ($this->serviceFactory)()->approveFinalWork(
                (int)$access['user']['id'],
                $jobId,
                $submissionId,
                $input
            );
            Csrf::rotate('final_review');
            Notification::success('Final deliverable approved. Progressive contracts are paid and completed; legacy contracts require the separate settlement confirmation.');
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/client/jobs/milestones&job_id=' . $jobId];
        } catch (SubmissionException $e) {
            if ($e->status === 422) {
                $_SESSION['final_review_errors'] = $e->errors;
                $_SESSION['final_review_old'] = $input;
                Notification::error($e->errors['feedback'] ?? 'Please correct the error in your approval form.');
            } else {
                Notification::error($e->getMessage());
            }
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/client/jobs/milestones&job_id=' . $jobId];
        } catch (Throwable) {
            return self::unavailable();
        }
    }

    public function requestFinalRevision(array $input): array
    {
        $access = $this->guard->check('client');
        if (!isset($access['user'])) {
            return $access;
        }

        if (!Csrf::valid($input['csrf_token'] ?? null, 'final_review')) {
            return self::text(403, 'Your form expired. Reload the page and try again.');
        }

        $jobId = self::id($input['job_id'] ?? null);
        $submissionId = self::id($input['submission_id'] ?? null);
        if ($jobId === null || $submissionId === null) {
            return self::text(400, 'Invalid revision request parameters.');
        }

        try {
            ($this->serviceFactory)()->requestFinalRevision(
                (int)$access['user']['id'],
                $jobId,
                $submissionId,
                $input
            );
            Csrf::rotate('final_review');
            Notification::success('Revision requested on final deliverable. The freelancer can view your feedback.');
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/client/jobs/milestones&job_id=' . $jobId];
        } catch (SubmissionException $e) {
            if ($e->status === 422) {
                $_SESSION['final_review_errors'] = $e->errors;
                $_SESSION['final_review_old'] = $input;
                Notification::error($e->errors['feedback'] ?? 'Please provide feedback explaining the requested revisions.');
            } else {
                Notification::error($e->getMessage());
            }
            return ['status' => 303, 'type' => 'text/plain; charset=UTF-8', 'body' => '', 'location' => '?route=/client/jobs/milestones&job_id=' . $jobId];
        } catch (Throwable) {
            return self::unavailable();
        }
    }

    public function downloadAttachment(array $query): array
    {
        $access = $this->guard->check();
        if (!isset($access['user'])) return $access;
        $missing = self::text(404, 'Attachment not found.');
        $job = self::id($query['job_id'] ?? null);
        $attempt = self::id($query['submission_id'] ?? null);
        $id = self::id($query['id'] ?? null);
        if (!$this->attachmentsEnabled || $job === null || $attempt === null || $id === null) return $missing;
        try {
            $user = $access['user'];
            return ($this->serviceFactory)()->downloadAttachment((int)$user['id'], $user['role'], $job, $attempt, $id) ?: $missing;
        } catch (Throwable) {
            return self::unavailable();
        }
    }

    private static function id(mixed $value): ?int
    {
        if (is_int($value) && $value > 0) return $value;
        return is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/D', $value) && (int)$value <= 4294967295 ? (int)$value : null;
    }

    private static function text(int $status, string $body): array
    {
        return ['status' => $status, 'type' => 'text/plain; charset=UTF-8', 'body' => $body];
    }

    private static function unavailable(): array
    {
        return self::text(503, 'Work submission service is temporarily unavailable. Please try again later.');
    }
}
