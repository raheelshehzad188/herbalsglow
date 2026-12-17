<?php
/**
 * Hostinger front for haircolor.nexarankai.com → VPS Laravel.
 * php://input is empty for multipart/form-data, so file uploads must
 * be rebuilt from $_POST + $_FILES or they never reach the store.
 */
$backend = 'https://109.123.252.43';
$path = $_SERVER['REQUEST_URI'] ?? '/';
$url = $backend . $path;
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
$isMultipart = stripos($contentType, 'multipart/form-data') !== false;

$headers = [
    'Host: haircolor.nexarankai.com',
    'Accept-Encoding: identity',
    'X-Forwarded-Proto: https',
    'X-Forwarded-For: ' . ($_SERVER['REMOTE_ADDR'] ?? ''),
];
$forward = [
    'HTTP_COOKIE' => 'Cookie',
    'HTTP_USER_AGENT' => 'User-Agent',
    'HTTP_ACCEPT' => 'Accept',
    'HTTP_X_REQUESTED_WITH' => 'X-Requested-With',
    'HTTP_X_CSRF_TOKEN' => 'X-CSRF-TOKEN',
    'HTTP_REFERER' => 'Referer',
    'HTTP_ORIGIN' => 'Origin',
];
foreach ($forward as $serverKey => $headerName) {
    if (!empty($_SERVER[$serverKey])) {
        $headers[] = $headerName . ': ' . $_SERVER[$serverKey];
    }
}

$ch = curl_init($url);
$opts = [
    CURLOPT_CUSTOMREQUEST => $method,
    CURLOPT_HTTPHEADER => $headers,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => 0,
    CURLOPT_TIMEOUT => 120,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
];

if (!in_array($method, ['GET', 'HEAD'], true)) {
    if ($isMultipart || !empty($_FILES)) {
        $post = flatten_post($_POST);
        attach_files($post, $_FILES);
        $opts[CURLOPT_POSTFIELDS] = $post;
    } else {
        $raw = file_get_contents('php://input');
        if ($raw === false) {
            $raw = '';
        }
        if ($contentType !== '') {
            $headers[] = 'Content-Type: ' . $contentType;
            $opts[CURLOPT_HTTPHEADER] = $headers;
        }
        $opts[CURLOPT_POSTFIELDS] = $raw;
    }
}

curl_setopt_array($ch, $opts);
$r = curl_exec($ch);
if ($r === false) {
    http_response_code(502);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><title>Hair Colors</title><p>Store loading. Please retry.</p>';
    exit;
}
$hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$st = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
http_response_code($st ?: 200);
foreach (explode("\r\n", substr($r, 0, $hs)) as $line) {
    if ($line === '' || stripos($line, 'HTTP/') === 0) {
        continue;
    }
    $l = strtolower($line);
    if (strpos($l, 'transfer-encoding:') === 0
        || strpos($l, 'content-encoding:') === 0
        || strpos($l, 'connection:') === 0
        || strpos($l, 'content-length:') === 0) {
        continue;
    }
    header($line, false);
}
echo substr($r, $hs);

function flatten_post(array $data, string $prefix = ''): array
{
    $out = [];
    foreach ($data as $key => $value) {
        $name = $prefix === '' ? (string) $key : $prefix . '[' . $key . ']';
        if (is_array($value)) {
            $out += flatten_post($value, $name);
        } else {
            $out[$name] = $value;
        }
    }
    return $out;
}

function attach_files(array &$post, array $files): void
{
    foreach ($files as $field => $info) {
        attach_file_node($post, $field, $info);
    }
}

function attach_file_node(array &$post, string $name, array $info): void
{
    if (isset($info['name']) && is_array($info['name'])) {
        foreach ($info['name'] as $idx => $unused) {
            attach_file_node($post, $name . '[' . $idx . ']', [
                'name' => $info['name'][$idx],
                'type' => $info['type'][$idx] ?? '',
                'tmp_name' => $info['tmp_name'][$idx] ?? '',
                'error' => $info['error'][$idx] ?? UPLOAD_ERR_NO_FILE,
                'size' => $info['size'][$idx] ?? 0,
            ]);
        }
        return;
    }
    $err = (int) ($info['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return;
    }
    $tmp = (string) ($info['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return;
    }
    $mime = (string) ($info['type'] ?? 'application/octet-stream');
    $orig = (string) ($info['name'] ?? 'upload.bin');
    $post[$name] = new CURLFile($tmp, $mime ?: 'application/octet-stream', $orig);
}
