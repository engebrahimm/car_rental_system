<?php
declare(strict_types=1);

function private_upload_directory(string $category): string
{
    $allowed = ['customer_documents', 'receipts', 'inspection_damages'];
    if (!in_array($category, $allowed, true)) throw new InvalidArgumentException('Invalid private upload category.');
    $directory = dirname(__DIR__, 2).'/storage/private/'.$category;
    if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create private upload directory.');
    }
    return $directory;
}

function private_relative_path(string $category, string $filename): string
{
    return 'storage/private/'.$category.'/'.$filename;
}

function stream_private_file(string $storedPath, bool $download = false): never
{
    $privateRoot = realpath(dirname(__DIR__, 2).'/storage/private');
    $legacyRoot = realpath(dirname(__DIR__, 2).'/uploads');
    $candidate = realpath(dirname(__DIR__, 2).'/'.ltrim(str_replace('\\', '/', $storedPath), '/'));
    $allowed = $candidate && (($privateRoot && str_starts_with($candidate, $privateRoot.DIRECTORY_SEPARATOR)) || ($legacyRoot && str_starts_with($candidate, $legacyRoot.DIRECTORY_SEPARATOR)));
    if (!$allowed || !is_file($candidate) || !is_readable($candidate)) { http_response_code(404); exit('File not found.'); }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($candidate) ?: 'application/octet-stream';
    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($candidate)) ?: 'file';
    header('Content-Type: '.$mime);
    header('Content-Length: '.filesize($candidate));
    header('Content-Disposition: '.($download ? 'attachment' : 'inline').'; filename="'.$safeName.'"');
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow');
    readfile($candidate);
    exit;
}
