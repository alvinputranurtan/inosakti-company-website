<?php
declare(strict_types=1);

const INVENTORY_IMAGE_MAX_BYTES = 5242880;
// These caps are checked before GD decodes untrusted image data.
const INVENTORY_IMAGE_MAX_DIMENSION = 10000;
const INVENTORY_IMAGE_MAX_PIXELS = 20000000;
const INVENTORY_MARKETPLACE_HOSTS = [
    'tokopedia.com',
    'shopee.co.id',
    'bukalapak.com',
    'blibli.com',
    'lazada.co.id',
];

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

function inventory_image_marketplace_host(string $host): string
{
    $host = strtolower(rtrim(trim($host), '.'));
    if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) !== false) {
        throw new InvalidArgumentException('Image hosts must be approved Indonesian marketplace domains.');
    }
    foreach (INVENTORY_MARKETPLACE_HOSTS as $allowedHost) {
        if ($host === $allowedHost || str_ends_with($host, '.' . $allowedHost)) {
            return $host;
        }
    }
    throw new InvalidArgumentException('Image hosts must be approved Indonesian marketplace domains.');
}

function inventory_image_is_public_ip(string $ip): bool
{
    $packed = inet_pton($ip);
    if ($packed === false) {
        return false;
    }
    if (strlen($packed) === 4) {
        $octets = unpack('C4', $packed);
        $a = $octets[1];
        $b = $octets[2];
        $c = $octets[3];
        return !($a === 0 || $a === 10 || $a === 127 || $a >= 224
            || ($a === 100 && $b >= 64 && $b <= 127)
            || ($a === 169 && $b === 254)
            || ($a === 172 && $b >= 16 && $b <= 31)
            || ($a === 192 && ($b === 0 || $b === 168))
            || ($a === 192 && $b === 88 && $c === 99)
            || ($a === 198 && ($b === 18 || $b === 19 || $b === 51))
            || ($a === 203 && $b === 0));
    }
    if (substr($packed, 0, 12) === str_repeat("\x00", 10) . "\xff\xff") {
        return inventory_image_is_public_ip(inet_ntop(substr($packed, 12)));
    }
    $first = ord($packed[0]);
    $second = ord($packed[1]);
    return $packed !== str_repeat("\x00", 16) && $packed !== str_repeat("\x00", 15) . "\x01"
        && ($first & 0xfe) !== 0xfc && ($first & 0xff) !== 0xff
        && !($first === 0x20 && $second === 0x01 && ord($packed[2]) === 0x0d && ord($packed[3]) === 0xb8)
        && !($first === 0xfe && ($second & 0xc0) === 0xc0)
        && ($first !== 0xfe || ($second & 0xc0) !== 0x80);
}

function inventory_image_resolve_host(string $host): array
{
    $addresses = gethostbynamel($host) ?: [];
    if (function_exists('dns_get_record')) {
        $records = dns_get_record($host, DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                    $addresses[] = $record['ipv6'];
                }
            }
        }
    }
    return array_values(array_unique($addresses));
}

function inventory_image_public_addresses(string $host, ?callable $resolver = null): array
{
    $host = inventory_image_marketplace_host($host);
    $addresses = ($resolver ?? 'inventory_image_resolve_host')($host);
    if (!is_array($addresses) || $addresses === []) {
        throw new InvalidArgumentException('Marketplace image host could not be resolved safely.');
    }
    foreach ($addresses as $address) {
        if (!is_string($address) || !inventory_image_is_public_ip($address)) {
            throw new InvalidArgumentException('Marketplace image hosts must not resolve to private or reserved addresses.');
        }
    }
    return $addresses;
}

function inventory_image_assert_public_host(string $host, ?callable $resolver = null): string
{
    inventory_image_public_addresses($host, $resolver);
    return $host;
}

function inventory_image_validate_dimensions(int $width, int $height): void
{
    if ($width <= 0 || $height <= 0 || $width > INVENTORY_IMAGE_MAX_DIMENSION || $height > INVENTORY_IMAGE_MAX_DIMENSION
        || $width * $height > INVENTORY_IMAGE_MAX_PIXELS) {
        throw new InvalidArgumentException('Image dimensions exceed the safe processing limit.');
    }
}

function inventory_image_output_filename(string $slug): string
{
    $safeSlug = inventory_agent_slug($slug);
    if ($safeSlug === '') {
        throw new InvalidArgumentException('Image slug must be valid.');
    }
    return $safeSlug . '-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(16)) . '.webp';
}

function inventory_image_download_and_frame(string $url, string $slug): string
{
    $parts = parse_url($url);
    if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
        || (isset($parts['port']) && (int) $parts['port'] !== 443)) {
        throw new InvalidArgumentException('Image URLs must be HTTPS URLs without credentials.');
    }
    $host = inventory_image_marketplace_host((string) $parts['host']);
    $addresses = inventory_image_public_addresses($host);
    $port = (int) ($parts['port'] ?? 443);
    $resolve = array_map(
        static fn (string $address): string => $host . ':' . $port . ':' . (str_contains($address, ':') ? '[' . $address . ']' : $address),
        $addresses
    );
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
        CURLOPT_RESOLVE => $resolve,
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
    inventory_image_validate_dimensions((int) $metadata[0], (int) $metadata[1]);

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

    $directory = __DIR__ . '/../assets/uploads/products/agent';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create product image directory.');
    }
    $filename = inventory_image_output_filename($slug);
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
