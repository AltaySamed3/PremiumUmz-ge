<?php
/**
 * backend/api/reviews.php
 *
 * Liefert die Google-Bewertungen der Startseite als JSON.
 *
 * Ablauf:
 *   1. Frischen Cache (backend/data/reviews-cache.json) ausliefern, falls vorhanden.
 *   2. Sonst Google Places API (New) "Place Details" abrufen — nur wenn
 *      google_places_api_key + google_place_id konfiguriert sind.
 *   3. Ohne Key oder bei Fehlern: Fallback-Werte aus der Config.
 *
 * Antwort (immer ok:true, damit das Frontend nie bricht):
 *   { ok, rating, count, source: "cache|live|fallback", updated, reviews[] }
 */

declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Nur GET erlaubt.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$cfg = pu_config();
$ttl = (int) ($cfg['reviews_cache_ttl'] ?? 43200);
$cacheFile = DATA_DIR . '/reviews-cache.json';

/**
 * Fallback-Antwort aus der Konfiguration bauen.
 */
function pu_reviews_fallback(array $cfg): array
{
    $fb = $cfg['reviews_fallback'] ?? [];
    $reviews = [];
    foreach (($fb['reviews'] ?? []) as $r) {
        $reviews[] = [
            'author' => (string) ($r['author'] ?? 'Google-Rezension'),
            'rating' => (int) ($r['rating'] ?? 5),
            'text'   => (string) ($r['text'] ?? ''),
        ];
    }

    return [
        'ok'      => true,
        'rating'  => (float) ($fb['rating'] ?? 0),
        'count'   => (int) ($fb['count'] ?? 0),
        'source'  => 'fallback',
        'updated' => (string) ($fb['updated'] ?? ''),
        'reviews' => $reviews,
    ];
}

/**
 * Cache-Datei lesen und auf Gültigkeit prüfen.
 */
function pu_reviews_cache_read(string $file, int $ttl): ?array
{
    if (!is_file($file)) {
        return null;
    }
    $raw = @file_get_contents($file);
    if ($raw === false) {
        return null;
    }
    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['updated_ts'])) {
        return null;
    }
    if ((time() - (int) $data['updated_ts']) > $ttl) {
        return null;
    }
    return $data;
}

/**
 * Google Places API (New) – Place Details abrufen und normalisieren.
 * Liefert null bei Fehlern.
 */
function pu_reviews_fetch_live(string $apiKey, string $placeId): ?array
{
    $url = 'https://places.googleapis.com/v1/places/' . rawurlencode($placeId);
    $fields = 'rating,userRatingCount,reviews';

    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => [
            'X-Goog-Api-Key: ' . $apiKey,
            'X-Goog-FieldMask: ' . $fields,
        ],
        // Sprache der Rezensionen/Attribution
        CURLOPT_USERAGENT      => 'PremiumUmzuege/1.0',
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false || $code !== 200) {
        error_log('reviews.php: Places-API Status ' . $code);
        return null;
    }

    $json = json_decode((string) $body, true);
    if (!is_array($json)) {
        return null;
    }

    $reviews = [];
    foreach (($json['reviews'] ?? []) as $r) {
        $text = '';
        if (isset($r['originalText']['text'])) {
            $text = (string) $r['originalText']['text'];
        } elseif (isset($r['text']['text'])) {
            $text = (string) $r['text']['text'];
        }
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        if ($text === '') {
            continue;
        }
        $reviews[] = [
            'author' => (string) ($r['authorAttribution']['displayName'] ?? 'Google-Rezension'),
            'rating' => (int) ($r['rating'] ?? 5),
            'text'   => mb_substr($text, 0, 400),
        ];
        if (count($reviews) >= 6) {
            break;
        }
    }

    return [
        'rating'  => (float) ($json['rating'] ?? 0),
        'count'   => (int) ($json['userRatingCount'] ?? 0),
        'reviews' => $reviews,
    ];
}

/* ------------------------------------------------------------------ */

$cached = pu_reviews_cache_read($cacheFile, $ttl);
if ($cached !== null) {
    header('Cache-Control: public, max-age=' . min($ttl, 3600));
    echo json_encode([
        'ok'      => true,
        'rating'  => (float) $cached['rating'],
        'count'   => (int) $cached['count'],
        'source'  => 'cache',
        'updated' => (string) ($cached['updated'] ?? ''),
        'reviews' => $cached['reviews'] ?? [],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$apiKey  = trim((string) ($cfg['google_places_api_key'] ?? ''));
$placeId = trim((string) ($cfg['google_place_id'] ?? ''));

if ($apiKey !== '' && $placeId !== '') {
    $live = pu_reviews_fetch_live($apiKey, $placeId);
    if ($live !== null && $live['count'] > 0) {
        $payload = [
            'rating'     => $live['rating'],
            'count'      => $live['count'],
            'reviews'    => $live['reviews'],
            'updated'    => date('Y-m-d'),
            'updated_ts' => time(),
        ];
        // Cache schreiben (Fehler beim Schreiben ist unkritisch)
        if (is_dir(DATA_DIR) && is_writable(DATA_DIR)) {
            @file_put_contents(
                $cacheFile,
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                LOCK_EX
            );
        }
        header('Cache-Control: public, max-age=3600');
        echo json_encode([
            'ok'      => true,
            'rating'  => $payload['rating'],
            'count'   => $payload['count'],
            'source'  => 'live',
            'updated' => $payload['updated'],
            'reviews' => $payload['reviews'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

/* Fallback */
header('Cache-Control: public, max-age=600');
echo json_encode(pu_reviews_fallback($cfg), JSON_UNESCAPED_UNICODE);
