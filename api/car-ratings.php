<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$carId = filter_input(INPUT_GET, 'car_id', FILTER_VALIDATE_INT);

if ($carId) {
    $summary = $pdo->prepare("SELECT ROUND(AVG(rating), 1) AS average, COUNT(*) AS total
        FROM reviews WHERE car_id = ? AND status = 'published'");
    $summary->execute([$carId]);
    $rating = $summary->fetch() ?: ['average' => null, 'total' => 0];

    $reviews = $pdo->prepare("SELECT r.rating, r.comment, r.created_at, u.first_name, u.last_name
        FROM reviews r
        JOIN customer_profiles cp ON cp.id = r.customer_id
        JOIN users u ON u.id = cp.user_id
        WHERE r.car_id = ? AND r.status = 'published'
        ORDER BY r.created_at DESC, r.id DESC
        LIMIT 6");
    $reviews->execute([$carId]);

    echo json_encode([
        'car_id' => $carId,
        'average' => $rating['average'] !== null ? (float) $rating['average'] : 0.0,
        'total' => (int) $rating['total'],
        'reviews' => array_map(static function (array $review): array {
            return [
                'rating' => (int) $review['rating'],
                'comment' => (string) ($review['comment'] ?? ''),
                'customer' => trim((string) $review['first_name'] . ' ' . mb_substr((string) $review['last_name'], 0, 1)) . '.',
                'date' => date('Y-m-d', strtotime((string) $review['created_at'])),
            ];
        }, $reviews->fetchAll()),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$rows = $pdo->query("SELECT car_id, ROUND(AVG(rating), 1) AS average, COUNT(*) AS total
    FROM reviews WHERE status = 'published' GROUP BY car_id")->fetchAll();
$ratings = [];
foreach ($rows as $row) {
    $ratings[(string) $row['car_id']] = [
        'average' => (float) $row['average'],
        'total' => (int) $row['total'],
    ];
}

echo json_encode(['ratings' => $ratings], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
