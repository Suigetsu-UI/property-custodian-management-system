<?php

require_once "../../auth/check_auth.php";

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$condition = trim($_GET['condition'] ?? '');
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');

$query = http_build_query(
    array_filter(
        [
            'search' => $search,
            'category' => $category,
            'condition' => $condition,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ],
        static function ($value) {
            return $value !== '';
        }
    )
);

header(
    "Location: index.php" .
    ($query !== '' ? '?' . $query : '')
);

exit;
