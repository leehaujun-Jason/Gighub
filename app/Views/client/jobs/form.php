<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $errors!==[]?'Error: ':'' ?><?= $id===null?'Post a job':'Edit draft' ?> · GigHub</title><link rel="stylesheet" href="assets/registration.css?v=4"><?php require dirname(__DIR__, 2) . '/partials/page-shell.php'; ?><link rel="stylesheet" href="assets/jobs.css?v=<?= $assetVersion('jobs.css') ?>"><script src="assets/jobs.js" defer></script></head>
<body class="gh-shell gh-integrated"><?php require dirname(__DIR__, 2) . '/partials/header.php'; ?>
<main id="main-content" tabindex="-1" class="jobs-layout"><div class="jobs-page-header<?= $id===null ? ' jobs-post-heading' : '' ?>"><div class="jobs-page-header-title"><h1><?= $id===null?'Post a Job':(($old['status']??null)==='open'?'Edit Job':'Edit Your Draft') ?></h1><p><?= $id===null?'Describe your project and find the right freelancer.':'Update your job details.' ?></p></div></div>
<section class="card jobs-card" aria-label="Job details">
<?php if($errors!==[]): ?><div class="error-summary" id="job-errors" role="alert" tabindex="-1"><h2>Check your job details</h2><ul><?php foreach($errors as $field=>$message): ?><li><?php if($field!=='form'): ?><a href="#<?= $escape($field) ?>"><?= $escape($message) ?></a><?php else: ?><?= $escape($message) ?><?php endif; ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form enctype="multipart/form-data" method="post" action="?route=<?= $id===null?'/client/jobs/create':'/client/jobs/update' ?>">
<input type="hidden" name="csrf_token" value="<?= $escape($token) ?>"><?php if($id!==null): ?><input type="hidden" name="id" value="<?= (int)$id ?>"><?php endif; ?>
<fieldset><legend>1. Describe the work</legend>
<label for="title">Job title <span>(required)</span></label><input type="text" id="title" name="title" required value="<?= $escape($old['title']??'') ?>" placeholder="Build a responsive website for a café" aria-describedby="title-hint<?= isset($errors['title'])?' title-error':'' ?>"<?= isset($errors['title'])?' aria-invalid="true"':'' ?>>
<p class="hint" id="title-hint">Use 5–150 characters. Describe the main deliverable.</p><?php if(isset($errors['title'])): ?><p class="field-error" id="title-error"><?= $escape($errors['title']) ?></p><?php endif; ?>
<label for="description">Detailed description <span>(required)</span></label><textarea id="description" name="description" rows="9" required placeholder="Describe the work, expected deliverables and how you will review the result." aria-describedby="description-hint<?= isset($errors['description'])?' description-error':'' ?>"<?= isset($errors['description'])?' aria-invalid="true"':'' ?>><?= $escape($old['description']??'') ?></textarea><p class="hint" id="description-hint">Use 50–10,000 characters. Plain text only; include scope and acceptance criteria.</p><?php if(isset($errors['description'])): ?><p class="field-error" id="description-error"><?= $escape($errors['description']) ?></p><?php endif; ?>
</fieldset>
<fieldset id="skills" tabindex="-1" aria-describedby="skills-hint<?= isset($errors['skills'])?' skills-error':'' ?>"<?= isset($errors['skills'])?' aria-invalid="true"':'' ?>><legend>2. Required skills</legend><p class="hint" id="skills-hint">Choose up to 10 existing skills. At least one is required to publish; drafts may have none.</p>
<?php if($skills===[]): ?><p class="catalogue-notice" role="status">The skills catalogue is not available yet. You can save a draft. Publishing requires at least one catalogue skill.</p><?php else: ?><div class="skill-grid"><?php foreach($skills as $skill): ?><label class="skill-option"><input type="checkbox" name="skills[]" value="<?= (int)$skill['id'] ?>"<?= in_array((int)$skill['id'],array_map('intval',$old['skills']??[]),true)?' checked':'' ?>><span><?= $escape($skill['name']) ?></span></label><?php endforeach; ?></div><?php endif; ?>
<?php if(isset($errors['skills'])): ?><p class="field-error" id="skills-error"><?= $escape($errors['skills']) ?></p><?php endif; ?></fieldset>
<fieldset><legend>3. Budget and timing</legend><div class="job-two-columns"><div><label for="budget">Advertised budget (RM) <span>(required)</span></label><input type="text" inputmode="decimal" id="budget" name="budget" required value="<?= $escape($old['budget']??'') ?>" placeholder="1500.00" aria-describedby="budget-hint<?= isset($errors['budget'])?' budget-error':'' ?>"<?= isset($errors['budget'])?' aria-invalid="true"':'' ?>><p class="hint" id="budget-hint">Fixed budget. Use up to two decimal places. Freelancers may bid above or below this amount.</p><?php if(isset($errors['budget'])): ?><p class="field-error" id="budget-error"><?= $escape($errors['budget']) ?></p><?php endif; ?></div>
<div><label for="deadline">Delivery deadline <span>(required)</span></label><input type="date" id="deadline" name="deadline" required value="<?= $escape($old['deadline']??'') ?>" aria-describedby="deadline-hint<?= isset($errors['deadline'])?' deadline-error':'' ?>"<?= isset($errors['deadline'])?' aria-invalid="true"':'' ?>><p class="hint" id="deadline-hint">Date when the work is due, using Malaysia time. Publishing requires a date after today.</p><?php if(isset($errors['deadline'])): ?><p class="field-error" id="deadline-error"><?= $escape($errors['deadline']) ?></p><?php endif; ?></div></div></fieldset>
<p class="job-safety-note">Posting does not charge or lock funds. Published jobs are read-only in this phase.</p>
<fieldset><legend>Requirement documents (optional)</legend>
<?php
$picker = [
    'id' => 'job-documents', 'name' => 'documents[]', 'label' => 'Add requirement documents',
    'count' => 5, 'perFile' => 10 * 1048576, 'total' => 50 * 1048576,
    'accept' => '.pdf,.docx,.xlsx,.txt,.csv', 'types' => 'PDF, DOCX, XLSX, TXT and CSV',
    'deduplicate' => true, 'saved' => $documents ?? [],
    'marked' => is_array($old['remove_documents'] ?? null) ? $old['remove_documents'] : [],
];
require dirname(__DIR__, 2) . '/partials/attachment-picker.php';
?>
</fieldset>
<div class="job-actions"><?php if (($old['status']??null)==='open'): ?><button type="submit" name="intent" value="publish">Save Changes</button><?php else: ?><button type="submit" name="intent" value="save_draft" class="job-secondary">Save Draft</button><button type="submit" name="intent" value="publish"<?= $skills===[]?' disabled':'' ?>>Publish Job</button><?php endif; ?><a href="?route=/client/jobs">Cancel</a></div>
</form></section></main><?php require dirname(__DIR__, 2) . '/partials/footer.php'; ?></body></html>
