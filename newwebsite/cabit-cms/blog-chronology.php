<?php
declare(strict_types=1);

function cabit_blog_newest_first(array $articles, string $dateField = 'date'): array
{
    $zone = new DateTimeZone('Europe/Bucharest');
    $timestamps = [];
    foreach ($articles as $article) {
        $published = trim((string) ($article[$dateField] ?? ''));
        try {
            $timestamps[] = $published === '' ? PHP_INT_MIN : (new DateTimeImmutable($published, $zone))->getTimestamp();
        } catch (Exception $error) {
            $timestamps[] = PHP_INT_MIN;
        }
    }

    // Keep the original order for articles published at exactly the same instant.
    $positions = array_keys($timestamps);
    array_multisort($timestamps, SORT_DESC, SORT_NUMERIC, $positions, SORT_ASC, SORT_NUMERIC, $articles);
    return $articles;
}
