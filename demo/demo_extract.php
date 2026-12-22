<?php

/**
 * Extract a web page, then list a website's URLs.
 *
 * extract() returns an object by default and a string with `output` set to
 * `md` or `html`. PHPStan analyses this file, so it also checks that the
 * README's Extract API example type-checks for anyone using the library.
 *
 * Usage:
 *   export SERPAPI_API_KEY="your secret key"
 *   php demo/demo_extract.php
 */

require __DIR__ . '/../vendor/autoload.php';

use SerpApi\Client;

$apiKey = getenv('SERPAPI_API_KEY');
if (empty($apiKey)) {
  fwrite(STDERR, "SERPAPI_API_KEY environment variable must be set\n");
  exit(1);
}

$client = new Client(['api_key' => $apiKey, 'timeout' => 180]);

$page = $client->extract(['url' => 'https://example.com/']);
echo "title: {$page->page_information->title}\n";

$markdown = $client->extract(['url' => 'https://example.com/', 'output' => 'md']);
echo strlen($markdown) . " bytes of Markdown\n";

$map = $client->extract(['url' => 'https://books.toscrape.com/', 'mode' => 'map']);
echo count($map->urls) . " URLs found\n";
