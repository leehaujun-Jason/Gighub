<?php
declare(strict_types=1);
use GigHub\Controllers\SubmissionController;
use GigHub\Core\AuthGuard;
use GigHub\Core\AuthSession;
use GigHub\Core\Csrf;
use GigHub\Repositories\UserRepository;
use GigHub\Services\AuthenticationService;
use GigHub\Services\SubmissionService;
// Router for an explicitly started loopback PHP test server. No application bootstrap or database connection.
$testSapi = PHP_SAPI === 'cli-server' || (PHP_SAPI === 'cgi-fcgi' && getenv('GIGHUB_SUBMISSION_TEST_CGI') === '1');
if (!$testSapi || ($_SERVER['REMOTE_ADDR'] ?? null) !== '127.0.0.1'
    || getenv('GIGHUB_SUBMISSION_ATTACHMENT_TEST') !== '1') {
    http_response_code(404);
    return;
}
if (preg_match('~\A/assets/[a-zA-Z0-9._/-]+\z~D', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))
    && PHP_SAPI === 'cli-server' && !str_contains($_SERVER['REQUEST_URI'], '..')) return false;
define('GIGHUB_SUBMISSION_MOCKS_ONLY', true);
require __DIR__ . '/submissions.php';
require dirname(__DIR__) . '/app/Services/SubmissionAttachmentStorage.php';

session_start();
$directory = getenv('GIGHUB_SUBMISSION_TEST_STORAGE');
if (!$directory || !is_dir($directory)) throw new RuntimeException('Isolated storage is required.');
$pdo = new MockSubmissionPDO();
$repo = new class($pdo) extends MockSubmissionRepository {
    public array $files = [];
    private array $savedFiles = [];
    public bool $failSecond = false;

    public function snapshot(): void
    {
        parent::snapshot();
        $this->savedFiles = $this->files;
    }

    public function revert(): void
    {
        parent::revert();
        $this->files = $this->savedFiles;
    }

    public function addAttachment(int $submissionId, int $owner, array $file): void
    {
        if ($this->failSecond && count($this->files) === 1) throw new RuntimeException('Synthetic metadata failure.');
        unset($file['source']);
        $id = count($this->files) + 1;
        $this->files[$id] = ['id' => $id, 'work_submission_id' => $submissionId,
            'storage_key' => $file['key'], 'original_name' => $file['name'], 'size_bytes' => $file['size']];
    }

    public function attachment(int $jobId, int $submissionId, int $id): array|false
    {
        $file = $this->files[$id] ?? null;
        return ($file['work_submission_id'] ?? null) === $submissionId
            && (int)($this->submissionById($submissionId)['job_id'] ?? 0) === $jobId ? $file : false;
    }

    public function withLinks(array $attempts, int $jobId): array
    {
        foreach ($attempts as &$attempt) {
            $attempt['attachments'] = array_filter($this->files, static fn($file) => $file['work_submission_id'] === $attempt['id']);
        }
        unset($attempt);
        return $attempts;
    }
};
$pdo->repo = $repo;
$repo->jobs = [1 => ['id' => 1, 'client_id' => 12, 'status' => 'in_progress', 'title' => 'Synthetic Milestone', 'budget' => '100.00'],
    2 => ['id' => 2, 'client_id' => 12, 'status' => 'in_progress', 'title' => 'Synthetic Final Deliverable',
        'budget' => '100.00', 'deadline' => '2030-01-01']];
$repo->milestones = [1 => ['id' => 1, 'job_id' => 1, 'title' => 'Prototype', 'description' => 'Synthetic scope',
    'due_date' => '2030-01-01', 'status' => 'pending', 'position' => 1],
    2 => ['id' => 2, 'job_id' => 2, 'title' => 'Approved prototype', 'description' => 'Synthetic scope',
    'due_date' => '2030-01-01', 'status' => 'approved', 'position' => 1]];
$repo->escrows = [1 => ['status' => 'locked', 'amount' => '100.00'], 2 => ['status' => 'locked', 'amount' => '100.00']];
$repo->eligibleFreelancers = [11, 13];
$repo->eligibleClients = [12, 14];
$repo->awardedBids = [1 => 11, 2 => 11];
foreach (['jobs', 'milestones', 'submissions', 'files', 'nextSubmissionId'] as $field) {
    if (isset($_SESSION['fixture'][$field])) $repo->$field = $_SESSION['fixture'][$field];
}

$session = new AuthSession(null, static fn() => true);
$users = new class extends UserRepository {
    public function __construct() {}
    public function findAuthIdentity(int $id): array|false
    {
        return ['id' => $id, 'role' => in_array($id, [11, 13], true) ? 'freelancer' : 'client',
            'status' => 'active', 'email_verified_at' => '2026-11-01 00:00:00',
            'display_name' => 'Synthetic Attachment Tester', 'email' => 'synthetic@example.invalid'];
    }
};
$viewer = $_GET['viewer'] ?? '11';
if (in_array($viewer, ['11', '12', '13', '14'], true)) {
    $_SESSION['auth'] = ['user_id' => (int)$viewer, 'issued_at' => time(), 'last_activity' => time()];
} else {
    $session->forget();
}
$auth = new AuthenticationService($users);
$guard = new AuthGuard(static fn() => $auth, $session);
$storage = new GigHub\Services\SubmissionAttachmentStorage($directory . (isset($_GET['bad_storage']) ? '/absent' : ''));
$service = new SubmissionService($pdo, $repo, null, $storage);
$controller = new SubmissionController($guard, static fn() => $service, true);
$repo->failSecond = isset($_GET['fail_second']);
$route = $_GET['route'] ?? '/';
$length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$response = match ($route) {
    '/freelancer/milestones/submit' => $post ? $controller->submit($_POST, $_FILES, $length) : $controller->createForm($_GET),
    '/freelancer/jobs/final-submit' => $post ? $controller->submitFinal($_POST, $_FILES, $length) : $controller->finalSubmitForm($_GET),
    '/submissions/attachment' => $controller->downloadAttachment($_GET),
    '/client/milestones/request-revision' => $post ? $controller->requestRevision($_POST) : ['status' => 405, 'body' => ''],
    '/test-state' => ['status' => 200, 'type' => 'application/json', 'body' => json_encode([
        'milestone' => $repo->milestones[1]['status'], 'final_job' => $repo->jobs[2]['status'],
        'submissions' => array_values($repo->submissions), 'attachments' => count($repo->files),
        'disk_files' => count(glob($directory . '/*')), 'error' => $_SESSION['submission_errors'] ?? [],
        'revision_token' => Csrf::token('milestone_review'),
    ], JSON_THROW_ON_ERROR)],
    default => ['status' => 404, 'body' => 'Not found.'],
};
foreach (['jobs', 'milestones', 'submissions', 'files', 'nextSubmissionId'] as $field) {
    $_SESSION['fixture'][$field] = $repo->$field;
}
http_response_code($response['status']);
header('Content-Type: ' . ($response['type'] ?? 'text/plain; charset=UTF-8'));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
foreach (['location' => 'Location', 'content_disposition' => 'Content-Disposition'] as $field => $header) {
    if (isset($response[$field])) header($header . ': ' . $response[$field]);
}
if (is_resource($response['download_stream'] ?? null)) {
    fpassthru($response['download_stream']);
    fclose($response['download_stream']);
} else {
    echo $response['body'];
}
