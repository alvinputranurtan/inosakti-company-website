<?php
declare(strict_types=1);

const INVENTORY_IMAGE_MAX_BYTES = 5242880;

function inventory_agent_validate_image_metadata(string $contentType, int $size): void
{
    $contentType = strtolower(trim(explode(';', $contentType, 2)[0]));
    if (!in_array($contentType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        throw new InvalidArgumentException('Image responses must be JPEG, PNG, or WebP.');
    }
    if ($size <= 0 || $size > INVENTORY_IMAGE_MAX_BYTES) {
        throw new InvalidArgumentException('Image responses must be no larger than 5 MiB.');
    }
}

function inventory_image_download_and_frame(string $url, string $slug): string
{
    $parts = parse_url($url);
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        throw new InvalidArgumentException('Image URLs must be HTTPS URLs without credentials.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The cURL extension is required for image enrichment.');
    }

    $body = '';
    $contentType = '';
    $curl = curl_init($url);
    if ($curl === false) {
        throw new RuntimeException('Unable to initialize image download.');
    }
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HEADERFUNCTION => static function ($handle, string $header) use (&$contentType): int {
            if (str_starts_with(strtolower($header), 'content-type:')) {
                $contentType = trim(substr($header, strlen('content-type:')));
            }
            return strlen($header);
        },
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
            if (strlen($body) + strlen($chunk) > INVENTORY_IMAGE_MAX_BYTES) {
                return 0;
            }
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    $executed = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($executed !== true || $status < 200 || $status >= 300) {
        throw new RuntimeException('Unable to download image' . ($error === '' ? '.' : ': ' . $error));
    }
    inventory_agent_validate_image_metadata($contentType, strlen($body));
    $metadata = getimagesizefromstring($body);
    if ($metadata === false || !in_array($metadata[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        throw new InvalidArgumentException('Downloaded content is not a valid JPEG, PNG, or WebP image.');
    }

    $source = imagecreatefromstring($body);
    $framePath = __DIR__ . '/../assets/img/frame.png';
    $frame = is_file($framePath) ? imagecreatefrompng($framePath) : false;
    if ($source === false || $frame === false) {
        throw new RuntimeException('Unable to process the product image frame.');
    }
    $canvasWidth = imagesx($frame);
    $canvasHeight = imagesy($frame);
    $canvas = imagecreatetruecolor($canvasWidth, $canvasHeight);
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
    imagefill($canvas, 0, 0, $transparent);

    $sourceWidth = imagesx($source);
    $sourceHeight = imagesy($source);
    $scale = max($canvasWidth / $sourceWidth, $canvasHeight / $sourceHeight);
    $drawWidth = (int) ceil($sourceWidth * $scale);
    $drawHeight = (int) ceil($sourceHeight * $scale);
    imagecopyresampled($canvas, $source, (int) floor(($canvasWidth - $drawWidth) / 2), (int) floor(($canvasHeight - $drawHeight) / 2), 0, 0, $drawWidth, $drawHeight, $sourceWidth, $sourceHeight);
    imagealphablending($canvas, true);
    imagecopy($canvas, $frame, 0, 0, 0, 0, $canvasWidth, $canvasHeight);

    $safeSlug = inventory_agent_slug($slug);
    if ($safeSlug === '') {
        imagedestroy($source);
        imagedestroy($frame);
        imagedestroy($canvas);
        throw new InvalidArgumentException('Image slug must be valid.');
    }
    $directory = __DIR__ . '/../assets/uploads/products/agent';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create product image directory.');
    }
    $filename = $safeSlug . '-' . gmdate('YmdHis') . '.webp';
    $outputPath = $directory . '/' . $filename;
    $saved = imagewebp($canvas, $outputPath, 88);
    imagedestroy($source);
    imagedestroy($frame);
    imagedestroy($canvas);
    if (!$saved || !chmod($outputPath, 0640)) {
        throw new RuntimeException('Unable to save framed product image.');
    }

    return '/assets/uploads/products/agent/' . $filename;
}
