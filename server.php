<?php

$publicPath = realpath(__DIR__.'/public');
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
$requestedPath = realpath($publicPath.$uri);

if (
    $uri !== '/'
    && $requestedPath !== false
    && str_starts_with(
        $requestedPath,
        $publicPath.DIRECTORY_SEPARATOR
    )
    && is_file($requestedPath)
) {
    $extension = strtolower(pathinfo($requestedPath, PATHINFO_EXTENSION));
    $immutableExtensions = ['avif', 'gif', 'jpeg', 'jpg', 'png', 'svg', 'webp', 'woff', 'woff2'];
    $versionedExtensions = ['css', 'js'];

    if (
        ! in_array($extension, $immutableExtensions, true)
        && ! in_array($extension, $versionedExtensions, true)
    ) {
        return false;
    }

    if (isset($_SERVER['HTTP_RANGE'])) {
        return false;
    }

    if (in_array($extension, $immutableExtensions, true)) {
        header('Cache-Control: public, max-age=31536000, immutable');
    } else {
        header('Cache-Control: public, max-age=604800');
    }

    $contentTypes = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'svg' => 'image/svg+xml',
    ];

    if (
        in_array($extension, ['css', 'js', 'svg'], true)
        && str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip')
    ) {
        $contents = file_get_contents($requestedPath);
        $compressed = $contents === false ? false : gzencode($contents, 6);

        if ($compressed !== false) {
            header('Content-Type: '.($contentTypes[$extension] ?? 'application/octet-stream'));
            header('Content-Encoding: gzip');
            header('Vary: Accept-Encoding');
            header('Content-Length: '.strlen($compressed));

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
                echo $compressed;
            }

            return true;
        }
    }

    header('Content-Type: '.($contentTypes[$extension] ?? mime_content_type($requestedPath)));
    header('Content-Length: '.filesize($requestedPath));

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        readfile($requestedPath);
    }

    return true;
}

require $publicPath.'/index.php';
