<?php
declare(strict_types=1);

require_once __DIR__ . '/media_uploads.php';

function article_image_storage_directory(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'featured-images';
}

function article_image_file_path(string $articleId, string $fileName): ?string
{
    $path = media_image_file_path(article_image_storage_directory(), $articleId, $fileName);
    return $path !== null && preg_match('/\A[a-f0-9]{32}\z/i', $articleId) ? $path : null;
}

function article_has_featured_image(array $article): bool
{
    $articleId = is_string($article['id'] ?? null) ? $article['id'] : '';
    $fileName = is_string($article['featured_image'] ?? null) ? $article['featured_image'] : '';
    $path = article_image_file_path($articleId, $fileName);
    return $path !== null && is_file($path);
}

function remove_article_featured_image(string $articleId, string $fileName): void
{
    remove_stored_media_image(article_image_storage_directory(), $articleId, $fileName);
}
