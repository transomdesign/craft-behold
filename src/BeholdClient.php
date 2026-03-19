<?php

declare(strict_types=1);

namespace Behold;

use Craft;
use craft\helpers\Json;



/**
 * Represents a Behold post with detailed attributes.
 */
readonly class BeholdPost
{
  public function __construct(
    public string  $id,
    public string  $timestamp,
    public string  $permalink,
    public string  $mediaType,
    public ?bool   $isReel,
    public string  $mediaUrl,
    public ?string $thumbnailUrl,
    public string  $caption,
    public ?string $altText,
    public string  $prunedCaption,
    public array   $hashtags,
    public array   $mentions,
    public array   $colorPalette,
    public array   $children,
    public array   $sizes,
  ) {}
}

/**
 * Client for fetching and caching Behold feed data from Behold.so API.
 */
class BeholdClient
{
  // Key used for caching the data to avoid frequent API calls.
  const CACHE_KEY = 'craft_behold';
  // How long (in seconds) the cached data is considered fresh before fetching again.
  const CACHE_LIFETIME = 300;

  public static function clearCache(string $endpoint): void
  {
    Craft::$app->getCache()->delete(self::CACHE_KEY . '_feed_' . md5($endpoint));
  }

  /**
   * Fetches Behold feed data, either from cache or by making a request to
   * Behold.so API.
   *
   * @return array An array of BeholdPost objects.
   */
  public static function getFeed(string $endpoint): array
  {
    $cache = Craft::$app->getCache();
    $cacheKey = self::CACHE_KEY . '_feed_' . md5($endpoint);

    $data = $cache->get($cacheKey);
    if ($data === false) {
      $data = self::getDataFromRemote($endpoint);
      $cache->set($cacheKey, $data, self::CACHE_LIFETIME);
    }

    return self::convertDataToBeholdPosts($data);
  }

  /**
   * Makes a GET request to the Behold API endpoint to fetch the latest feed data.
   *
   * @return array Raw data array from the API response.
   */
  private static function getDataFromRemote(string $endpoint): array
  {
    try {
      $guzzle = Craft::createGuzzleClient();
      $response = $guzzle->request('GET', $endpoint);
      $json = $response->getBody();
      $data = Json::decode($json, true);

      if (isset($data['posts']) && is_array($data['posts'])) {
        return $data['posts'];
      }

      return $data;
    } catch (\Exception $e) {
      Craft::error($e->getMessage(), __METHOD__);
      return [];
    }
  }

  /**
   * Transforms raw feed data into an array of BeholdPost objects.
   *
   * @param array $data The raw feed data from Behold.so.
   * @return array An array of BeholdPost objects, fully mapping all properties.
   */
  private static function convertDataToBeholdPosts(array $data): array
  {
    $posts = [];
    foreach ($data as $item) {
      // Use the API's direct thumbnailUrl field (present on VIDEO posts), then
      // fall back to sized URLs for IMAGE/CAROUSEL posts.
      $thumbnailUrl = $item['thumbnailUrl']
        ?? $item['sizes']['medium']['mediaUrl']
        ?? $item['sizes']['small']['mediaUrl']
        ?? null;

      $posts[] = new BeholdPost(
        $item['id'],
        $item['timestamp'],
        $item['permalink'],
        $item['mediaType'],
        $item['isReel'] ?? null,
        $item['mediaUrl'],
        $thumbnailUrl,
        $item['caption'],
        $item['altText'] ?? null,
        $item['prunedCaption'],
        $item['hashtags'] ?? [],
        $item['mentions'] ?? [],
        $item['colorPalette'] ?? ['dominant' => '', 'muted' => '', 'mutedLight' => '', 'mutedDark' => '', 'vibrant' => '', 'vibrantLight' => '', 'vibrantDark' => ''],
        $item['children'] ?? [],
        $item['sizes'] ?? []
      );
    }

    return $posts;
  }
}
