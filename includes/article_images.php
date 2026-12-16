<?php
declare(strict_types=1);

require_once __DIR__ . '/media_uploads.php';

function article_image_storage_directory(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'featured-images';
}

function article_image_file_path(string $articleId, string $fileName, string $authorId = ''): ?string
{
    if (media_storage_uses_r2()) {
        $authorId = strtolower($authorId);
        if (!preg_match('/\A[a-f0-9]{16}\z/', $authorId)
            || !preg_match(
                '/\Afeatured-images\/' . preg_quote($authorId, '/') . '\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/',
                $fileName
            )) {
            return null;
        }
        return $fileName;
    }

    $path = media_image_file_path(article_image_storage_directory(), $articleId, $fileName);
    return $path !== null && preg_match('/\A[a-f0-9]{32}\z/i', $articleId) ? $path : null;
}

function article_has_featured_image(array $article): bool
{
    $articleId = is_string($article['id'] ?? null) ? $article['id'] : '';
    $authorId = is_string($article['author_id'] ?? null) ? $article['author_id'] : '';
    $fileName = is_string($article['featured_image'] ?? null) ? $article['featured_image'] : '';
    $path = article_image_file_path($articleId, $fileName, $authorId);
    if (media_storage_uses_r2()) {
        return $path !== null;
    }
    return $path !== null && is_file($path);
}

function remove_article_featured_image(string $articleId, string $fileName, string $authorId = ''): void
{
    $filePrefix = media_storage_uses_r2() ? $authorId : $articleId;
    remove_stored_media_image(article_image_storage_directory(), $filePrefix, $fileName);
}
