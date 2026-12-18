<?php
// includes/api.php - client for the mooverstudio.com API (../mooverstudio/portal-api.php).
// The portal keeps no copy of the data: leads and blog articles live on the main site, read and
// written here server-to-server with the token from .env (MOOVER_API_URL, MOOVER_API_TOKEN).

// Returns ['ok' => bool, 'data' => ..., 'error' => string, 'errors' => [field => message]]
function api(string $route, array $query = [], ?array $post = null, array $files = []): array {
    static $cache = [];
    $base = env('MOOVER_API_URL');
    $token = env('MOOVER_API_TOKEN');
    if ($base === '' || $token === '') {
        return ['ok' => false, 'error' => 'API situs utama belum diatur: isi MOOVER_API_URL dan MOOVER_API_TOKEN di .env.', 'errors' => []];
    }
    $url = $base . '?' . http_build_query(['r' => $route] + $query);
    if ($post === null && isset($cache[$url])) return $cache[$url];

    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['X-Portal-Token: ' . $token, 'Accept: application/json'],
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 60,     // saving an article renders its banner images
        CURLOPT_USERAGENT => 'MooverPortal/1.0',
    ];
    if ($post !== null) {
        foreach ($files as $name => $f) {
            if (!empty($f['tmp_name']) && is_uploaded_file($f['tmp_name'])) {
                $post[$name] = new CURLFile($f['tmp_name'], $f['type'] ?: 'application/octet-stream', $f['name']);
            }
        }
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = $post;
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    $json = is_string($body) ? json_decode($body, true) : null;
    if (!is_array($json)) {
        $res = ['ok' => false, 'error' => $err !== '' ? "Situs utama tidak bisa dihubungi ($err)." : "Jawaban situs utama tidak dikenali (HTTP $code).", 'errors' => []];
    } elseif ($code === 401) {
        $res = ['ok' => false, 'error' => 'Token API ditolak situs utama. Samakan MOOVER_API_TOKEN dengan hash di mooverstudio/includes/portal-api-config.php.', 'errors' => []];
    } else {
        $res = ['ok' => !empty($json['ok']), 'data' => $json['data'] ?? null, 'error' => $json['error'] ?? '', 'errors' => $json['errors'] ?? []];
    }
    if ($post === null && $res['ok']) $cache[$url] = $res;
    return $res;
}

// Data or an empty fallback; the first error is kept for the page to show
function api_data(string $route, array $query = [], $fallback = []) {
    global $apiError;
    $res = api($route, $query);
    if (!$res['ok']) {
        $apiError = $apiError ?? $res['error'];
        return $fallback;
    }
    return $res['data'];
}
