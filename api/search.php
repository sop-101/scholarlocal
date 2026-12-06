<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/tfidf.php';

header('Content-Type: application/json; charset=utf-8');

$user = current_user();
if (!$user && !is_setting_enabled('public_repository_access', true)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Authentication required.', 'results' => []]);
    exit;
}

$query = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($query) < 2) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Enter at least two characters to search.', 'results' => []]);
    exit;
}

$programFilter = trim((string) ($_GET['program'] ?? ''));
$yearFilter = (int) ($_GET['year'] ?? 0);

$pdo = get_db();
$allStudies = $pdo->query("SELECT id, slug, title, authors, year, program, abstract, keywords, extracted_text, file_status, view_count FROM studies WHERE review_status = 'approved'")->fetchAll();

$candidates = array_values(array_filter($allStudies, static function (array $s) use ($programFilter, $yearFilter): bool {
    if ($programFilter !== '' && $s['program'] !== $programFilter) {
        return false;
    }
    if ($yearFilter > 0 && (int) $s['year'] !== $yearFilter) {
        return false;
    }
    return true;
}));

$ranked = tfidf_rank_studies($candidates, $query, $allStudies);

$byId = [];
foreach ($candidates as $s) {
    $byId[(string) $s['id']] = $s;
}

$enriched = [];
foreach ($ranked as $match) {
    $key = (string) $match['id'];
    if (!isset($byId[$key])) {
        continue;
    }
    $s = $byId[$key];
    $enriched[] = [
        'id'          => (int) $s['id'],
        'slug'        => (string) $s['slug'],
        'title'       => (string) $s['title'],
        'authors'     => (string) $s['authors'],
        'year'        => (int) $s['year'],
        'program'     => (string) $s['program'],
        'file_status' => (string) $s['file_status'],
        'view_count'  => (int) $s['view_count'],
        'url'         => url('study.php?id=' . (int) $s['id']),
        'score'       => $match['score'],
    ];
}

echo json_encode([
    'ok'      => true,
    'query'   => $query,
    'count'   => count($enriched),
    'results' => $enriched,
]);