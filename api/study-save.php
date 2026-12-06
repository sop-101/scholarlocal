<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/pdf_parser.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$admin = require_admin();
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

/**
 * Validates that an uploaded file is a genuine PDF via magic bytes and MIME type.
 */
function is_valid_pdf_upload(string $tmpPath): bool
{
    $fh = @fopen($tmpPath, 'rb');
    if ($fh === false) {
        return false;
    }
    $header = fread($fh, 5);
    fclose($fh);
    if ($header !== '%PDF-') {
        return false;
    }
    if (function_exists('mime_content_type')) {
        $mime = (string) (@mime_content_type($tmpPath) ?: '');
        if ($mime !== '' && !str_contains($mime, 'pdf') && $mime !== 'application/octet-stream') {
            return false;
        }
    }
    return true;
}

$pdo = get_db();
$studyId = (int) ($_POST['study_id'] ?? 0);
$title = trim((string) ($_POST['title'] ?? ''));
$authors = trim((string) ($_POST['authors'] ?? ''));
$year = (int) ($_POST['year'] ?? date('Y'));
$program = (string) ($_POST['program'] ?? 'DIT');
$abstract = trim((string) ($_POST['abstract'] ?? ''));
$keywords = trim((string) ($_POST['keywords'] ?? ''));
$requestedStatus = (string) ($_POST['review_status'] ?? '');

if ($title === '' || $authors === '' || $abstract === '' || !array_key_exists($program, ITECH_PROGRAMS)) {
    $editSuffix = $studyId > 0 ? '&edit=' . $studyId : '';
    header('Location: ' . url('admin/index.php?section=repository' . $editSuffix . '&notice=invalid'));
    exit;
}

// Enforce submission_review_required setting for non-super-admins on new submissions
$reviewRequired = is_setting_enabled('submission_review_required', true);
if (in_array($requestedStatus, ['approved', 'pending', 'revision'], true)) {
    $reviewStatus = (!is_super_admin($admin) && $reviewRequired && $studyId === 0) ? 'pending' : $requestedStatus;
} else {
    $reviewStatus = (!is_super_admin($admin) && $reviewRequired && $studyId === 0) ? 'pending' : 'approved';
}

$existing = null;
if ($studyId > 0) {
    $exStmt = $pdo->prepare('SELECT * FROM studies WHERE id = ? LIMIT 1');
    $exStmt->execute([$studyId]);
    $existing = $exStmt->fetch() ?: null;
    if (!$existing) {
        header('Location: ' . url('admin/index.php?section=repository&notice=invalid'));
        exit;
    }
}

$slugBase = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title) ?? 'study', '-'));
$slug = $existing
    ? (string) $existing['slug']
    : (substr($slugBase ?: 'study', 0, 120) . '-' . substr(bin2hex(random_bytes(3)), 0, 6));

$pdfFilename = $existing ? $existing['pdf_filename'] : null;
$fileStatus = $existing ? (string) $existing['file_status'] : 'metadata-only';
$extractedText = $existing ? (string) ($existing['extracted_text'] ?? '') : '';

// Validate PDF upload if a file was submitted
if (isset($_FILES['pdf_file']) && (int) ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $uploadErr = (int) ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_OK);
    $editSuffix = $studyId > 0 ? '&edit=' . $studyId : '';

    if ($uploadErr === UPLOAD_ERR_INI_SIZE || $uploadErr === UPLOAD_ERR_FORM_SIZE) {
        header('Location: ' . url('admin/index.php?section=repository' . $editSuffix . '&notice=pdf_too_large'));
        exit;
    }
    if ($uploadErr !== UPLOAD_ERR_OK || empty($_FILES['pdf_file']['tmp_name']) || !is_uploaded_file($_FILES['pdf_file']['tmp_name'])) {
        header('Location: ' . url('admin/index.php?section=repository' . $editSuffix . '&notice=pdf_invalid'));
        exit;
    }

    $fileSize = (int) ($_FILES['pdf_file']['size'] ?? 0);
    if ($fileSize <= 0 || $fileSize > MAX_PDF_SIZE_BYTES) {
        header('Location: ' . url('admin/index.php?section=repository' . $editSuffix . '&notice=pdf_too_large'));
        exit;
    }

    if (!is_valid_pdf_upload($_FILES['pdf_file']['tmp_name'])) {
        header('Location: ' . url('admin/index.php?section=repository' . $editSuffix . '&notice=pdf_invalid'));
        exit;
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    // Remove old PDF if replacing during edit
    if ($existing && !empty($existing['pdf_filename'])) {
        $oldPath = UPLOAD_DIR . '/' . basename((string) $existing['pdf_filename']);
        if (is_file($oldPath) && is_writable($oldPath)) {
            @unlink($oldPath);
        }
    }

    $pdfFilename = $slug . '.pdf';
    $dest = UPLOAD_DIR . '/' . $pdfFilename;
    if (!move_uploaded_file($_FILES['pdf_file']['tmp_name'], $dest)) {
        header('Location: ' . url('admin/index.php?section=repository' . $editSuffix . '&notice=pdf_invalid'));
        exit;
    }

    $fileStatus = 'available';
    $extractedText = extract_pdf_text($dest);
}

$clampedYear = max(1904, min(2100, $year));

if ($existing) {
    $stmt = $pdo->prepare(
        'UPDATE studies
         SET title = ?, authors = ?, year = ?, program = ?, abstract = ?, keywords = ?, extracted_text = ?, pdf_filename = ?, file_status = ?, review_status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?'
    );
    $stmt->execute([
        $title,
        $authors,
        $clampedYear,
        $program,
        $abstract,
        $keywords,
        $extractedText,
        $pdfFilename,
        $fileStatus,
        $reviewStatus,
        $studyId,
    ]);
    log_audit((int) $admin['id'], 'STUDY_UPDATED', 'study', $studyId, "Updated {$title}");
    header('Location: ' . url('admin/index.php?section=repository&notice=study_updated'));
    exit;
}

$stmt = $pdo->prepare(
    'INSERT INTO studies (slug, title, authors, year, department, program, abstract, keywords, extracted_text, pdf_filename, file_status, review_status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $slug,
    $title,
    $authors,
    $clampedYear,
    'PUP Institute of Technology',
    $program,
    $abstract,
    $keywords,
    $extractedText,
    $pdfFilename,
    $fileStatus,
    $reviewStatus,
    (int) $admin['id'],
]);

$newId = (int) $pdo->lastInsertId();
log_audit((int) $admin['id'], 'STUDY_CREATED', 'study', $newId, "Published {$title} ({$reviewStatus})");

header('Location: ' . url('admin/index.php?section=repository&notice=saved'));
exit;