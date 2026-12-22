# SerpApi PHP Library

[![serpapi-php](https://github.com/serpapi/serpapi-php/actions/workflows/serpapi-php.yml/badge.svg)](https://github.com/serpapi/serpapi-php/actions/workflows/serpapi-php.yml)
[![Packagist Version](https://img.shields.io/packagist/v/serpapi/serpapi-php.svg?label=packagist)](https://packagist.org/packages/serpapi/serpapi-php)
[![PHP](https://img.shields.io/badge/php-%3E%3D7.2-brightgreen.svg)](https://www.php.net)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](https://github.com/serpapi/serpapi-php/blob/master/MIT-LICENSE.txt)

Integrate search results and web page content into your AI workflow, RAG, fine-tuning, or PHP application using this official [SerpApi PHP SDK](https://serpapi.com/integrations/php). Search Google, Google Maps, Google Shopping, Baidu, Yandex, Yahoo, eBay, App Stores, and more with [200+ Search APIs](https://serpapi.com/search-engine-apis), and get the content of any public web page with the [Extract API](https://serpapi.com/extract-api).

## Installation

Install the SDK with [Composer](https://getcomposer.org/):

```bash
composer require serpapi/serpapi-php
```

PHP 7.2 or later is required, with the `curl` and `json` extensions. The SDK is tested on every PHP version from 7.2 to 8.5.

## Quickstart

[Create a SerpApi account](https://serpapi.com/users/sign_up?plan=free) to get your API key, then store it in an environment variable:

```bash
export SERPAPI_API_KEY="your_api_key"
```

Run a search for any of our 200+ search engines, like Google Search below, and access the results as a PHP object. The client searches Google unless you choose another engine:

```php
require 'vendor/autoload.php';

use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search(['q' => 'coffee']);
print_r($results->organic_results);
```

Get the content of any result page, or any other public page, as Markdown with the Extract API, using the same client:

```php
$page = $client->extract(['url' => $results->organic_results[0]->link, 'output' => 'md']);
echo $page;
```

Use the [Playground](https://serpapi.com/playground) to build a request and see the full response before you write code against it.

## Features

Here's the list of the main features for the SerpApi PHP SDK:

- SDK methods for [search APIs](https://serpapi.com/search-engine-apis), the [Extract API](https://serpapi.com/extract-api), [Image API](https://serpapi.com/image-api), [Location API](https://serpapi.com/locations-api), [Search Archive API](https://serpapi.com/search-archive-api), and [Account API](https://serpapi.com/account-api)
- [Asynchronous searches](./demo/demo_async.php) for submitting non-blocking jobs and retrieving completed results from the Search Archive API
- [Persistent connections](#persistent-connections) for reusing one HTTP connection across searches
- Configurable HTTP timeouts
- [JSON, token-efficient Markdown, or raw HTML output formats](#output-formats)
- Results as PHP objects or associative arrays
- The API key masked in `var_dump()`, `print_r()`, and the client's `inspect()`

## Configuration

One client can access all 200+ search engines as well as the Extract API. Set defaults when creating it, then override them in individual calls:

```php
use SerpApi\Client;

$client = new Client([
  'api_key' => getenv('SERPAPI_API_KEY'),
  'engine' => 'google',
  'hl' => 'en',
  'gl' => 'us',
  'timeout' => 60,
]);

$results = $client->search(['q' => 'coffee', 'gl' => 'gb']);
$page = $client->extract(['url' => 'https://example.com/']);
```

| Option | Default | Description |
| --- | --- | --- |
| `api_key` | None | Your SerpApi API key. Use an environment variable rather than committing it to source control. It can also be set later with `$client->setApiKey()`. |
| `engine` | `google` | The search engine used by `search`, such as `google` or `google_maps`. `extract` always uses the Extract API. |
| `timeout` | `120` | Timeout in seconds for HTTP requests. See [Timeouts](#timeouts). |
| `persistent` | `true` | Reuses the HTTP connection between requests. See [Persistent connections](#persistent-connections). It can only be set on the client. |

Every other key becomes a default API parameter, such as `hl` and `gl` for Google, sent with every request. Parameters passed to `search` or `extract` override client defaults, and `null` drops a default for a single call:

```php
// q=coffee, hl=en, gl=us
$results = $client->search(['q' => 'coffee']);

// q=coffee, hl=fr, gl=us
$results = $client->search(['q' => 'coffee', 'hl' => 'fr']);

// q=coffee, hl=en
$results = $client->search(['q' => 'coffee', 'gl' => null]);
```

The client also takes positional arguments: `new Client($apiKey, 'google', 60, ['hl' => 'en'])` sets the API key, the engine, the timeout, and default parameters.

### Output formats

You can request data from any engine in three formats: JSON, Markdown, and HTML.

`search` returns JSON results as a PHP object, and `searchArray` returns the same results as an associative array. Use `md` for token-efficient Markdown optimized for LLMs and AI agents, or `html` for the raw search-engine HTML. Both return a string:

```php
$results = $client->search(['q' => 'coffee']);
echo $results->organic_results[0]->title;

$results = $client->searchArray(['q' => 'coffee']);
echo $results['organic_results'][0]['title'];

$markdown = $client->md(['q' => 'coffee']);
$html = $client->html(['q' => 'coffee']);
```

`extract` also returns a PHP object by default. Pass `'output' => 'md'` to get only the page's Markdown as a string, or `'output' => 'html'` for the page's HTML:

```php
$markdown = $client->extract(['url' => 'https://example.com/', 'output' => 'md']);
```

Archived searches are available in the same formats with `$client->searchArchive($searchId)`, `$client->searchArchive($searchId, 'md')`, or `$client->searchArchive($searchId, 'html')`.

Learn more about [SerpApi Markdown output](https://serpapi.com/markdown-output).

### Timeouts

The client `timeout` is not the same as the `timeout` parameter of `extract`. The client `timeout` is in seconds and covers the whole HTTP request. The `extract` `timeout` is in milliseconds and sets how long the Extract API waits for the page. Raise the client `timeout` for slow pages and crawls:

```php
$client = new Client(['api_key' => getenv('SERPAPI_API_KEY'), 'timeout' => 180]);
$page = $client->extract(['url' => 'https://example.com/', 'timeout' => 60000]);
```

### Persistent connections

The client keeps its connection to SerpApi open and reuses it, so only the first request pays for the DNS lookup and TLS handshake. The connection closes when the client is destroyed, or explicitly with `close()`, and a closed client reconnects on its next request:

```php
$client->search(['q' => 'coffee']);
$client->search(['q' => 'tea']); // reuses the connection
$client->close();
```

Pass `'persistent' => false` to open a new connection for every request instead. [`demo/demo_persistent.php`](./demo/demo_persistent.php) compares the two on your own network.

### Debugging

`inspect()`, `var_dump()`, and `print_r()` mask the API key:

```php
echo $client->inspect();
// #<SerpApi\Client @engine=google @timeout=120 @persistent=true @api_key=abcd****wxyz>
```

`var_export()` bypasses the mask and prints the key in clear text.

## Examples

Here are examples for our search APIs, the Extract API, and the other SerpApi APIs. Each search example is also one of the SDK's tests. You can find the full list of supported engines and parameters in our [documentation](https://serpapi.com/search-engine-apis).

### Google Search
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google',
  'tbm' => 'isch',
  'q' => 'coffee',
]);

print_r($results->images_results);
```

[See documentation](https://serpapi.com/search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleTest.php)

**Google Light**

```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_light',
  'q' => 'coffee',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/google-light-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleLightTest.php)

### Google AI Overview

Google Search results include the AI Overview in `ai_overview` when Google shows one. When Google loads it separately, `ai_overview` contains a `page_token` instead. Pass it to the `google_ai_overview` engine right away, as it expires within a minute.

```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search(['q' => 'how does espresso work']);
$aiOverview = $results->ai_overview ?? null;

if (isset($aiOverview->page_token)) {
  $aiOverview = $client->search([
    'engine' => 'google_ai_overview',
    'page_token' => $aiOverview->page_token,
  ])->ai_overview;
}

print_r($aiOverview);
```

[See documentation](https://serpapi.com/google-ai-overview-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleAiOverviewTest.php)

### Google AI Mode
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_ai_mode',
  'q' => 'best coffee maker',
]);

print_r($results->reconstructed_markdown);
```

[See documentation](https://serpapi.com/google-ai-mode-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleAiModeTest.php)

### Google Maps
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_maps',
  'q' => 'pizza',
  'll' => '@40.7455096,-74.0083012,15.1z',
  'type' => 'search',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/google-maps-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleMapsTest.php)

### Google Local Services
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_local_services',
  'q' => 'electrician',
  'data_cid' => '6745062158417646970',
]);

print_r($results->local_ads);
```

[See documentation](https://serpapi.com/google-local-services-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleLocalServicesTest.php)

### Google Shopping
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_shopping',
  'q' => 'coffee',
]);

print_r($results->shopping_results);
```

[See documentation](https://serpapi.com/google-shopping-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleShoppingTest.php)

### Google Immersive Product

Get the full product details from Google's immersive product pop-up, including stores and prices, ratings, reviews, and more. The `page_token` comes from `immersive_product_page_token` in Google Shopping results.

```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$shopping = $client->search(['engine' => 'google_shopping', 'q' => 'coffee maker']);

$results = $client->search([
  'engine' => 'google_immersive_product',
  'page_token' => $shopping->shopping_results[0]->immersive_product_page_token,
]);

print_r($results->product_results);
```

[See documentation](https://serpapi.com/google-immersive-product-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleImmersiveProductTest.php)

### Google Product

The Product API takes the `immersive_product_page_token` of a Google Shopping result, or a `product_id`:

```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$shopping = $client->search(['engine' => 'google_shopping', 'q' => 'coffee maker']);

$results = $client->search([
  'engine' => 'google_product',
  'page_token' => $shopping->shopping_results[0]->immersive_product_page_token,
]);

print_r($results->product_results);
```

[See documentation](https://serpapi.com/google-product-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleProductTest.php)

### Google Images
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_images',
  'q' => 'coffee',
]);

print_r($results->images_results);
```

[See documentation](https://serpapi.com/google-images-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleImagesTest.php)

**Google Images Light**

```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_images_light',
  'q' => 'Coffee',
]);

print_r($results->images_results);
```

[See documentation](https://serpapi.com/google-images-light-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleImagesLightTest.php)

### Google Lens
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_lens',
  'url' => 'https://i.imgur.com/5bGzZi7.jpg',
  'gl' => 'us',
  'hl' => 'en',
]);

print_r($results->visual_matches);
```

[See documentation](https://serpapi.com/google-lens-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleLensTest.php)

To search with a local image instead of a URL, upload it with the [Image API](#image-api).

### Google Reverse Image
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_reverse_image',
  'image_url' => 'https://i.imgur.com/HBrB8p0.png',
]);

print_r($results->image_results);
```

[See documentation](https://serpapi.com/google-reverse-image) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleReverseImageTest.php)

### Google News
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_news',
  'q' => 'pizza',
  'gl' => 'us',
  'hl' => 'en',
]);

print_r($results->news_results);
```

[See documentation](https://serpapi.com/google-news-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleNewsTest.php)

**Google News Light**

```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_news_light',
  'q' => 'pizza',
]);

print_r($results->news_results);
```

[See documentation](https://serpapi.com/google-news-light-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleNewsLightTest.php)

### Google Scholar
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_scholar',
  'q' => 'coffee',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/google-scholar-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleScholarTest.php)

### Google Autocomplete
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_autocomplete',
  'q' => 'coffee',
]);

print_r($results->suggestions);
```

[See documentation](https://serpapi.com/google-autocomplete-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleAutocompleteTest.php)

### Google Jobs
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_jobs',
  'q' => 'coffee',
]);

print_r($results->jobs_results);
```

[See documentation](https://serpapi.com/google-jobs-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleJobsTest.php)

### Google Events
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_events',
  'q' => 'Events in Austin',
  'location' => 'Austin, Texas, United States',
]);

print_r($results->events_results);
```

[See documentation](https://serpapi.com/google-events-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleEventsTest.php)

### Google Videos
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_videos',
  'q' => 'coffee',
]);

print_r($results->video_results);
```

[See documentation](https://serpapi.com/google-videos-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleVideosTest.php)

### Google Play
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_play',
  'q' => 'kite',
  'store' => 'apps',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/google-play-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGooglePlayTest.php)

### Google Flights
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_flights',
  'departure_id' => 'LAX',
  'arrival_id' => 'AUS',
  'outbound_date' => date('Y-m-d', strtotime('+30 days')),
  'return_date' => date('Y-m-d', strtotime('+37 days')),
]);

print_r($results->best_flights);
```

[See documentation](https://serpapi.com/google-flights-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleFlightsTest.php)

### Google Hotels
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_hotels',
  'q' => 'Bali Resorts',
  'check_in_date' => date('Y-m-d', strtotime('+30 days')),
  'check_out_date' => date('Y-m-d', strtotime('+31 days')),
  'adults' => '2',
  'currency' => 'USD',
  'gl' => 'us',
  'hl' => 'en',
]);

print_r($results->properties);
```

[See documentation](https://serpapi.com/google-hotels-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleHotelsTest.php)

### Google Finance
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_finance',
  'q' => 'GOOG:NASDAQ',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/google-finance-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleFinanceTest.php)

### Google Trends
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_trends',
  'q' => 'coffee,milk,bread,pasta,steak',
  'data_type' => 'TIMESERIES',
]);

print_r($results->interest_over_time);
```

[See documentation](https://serpapi.com/google-trends-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGoogleTrendsTest.php)

### Google Patents
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'google_patents',
  'q' => '(Coffee)',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/google-patents-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchGooglePatentsTest.php)

### Bing
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'bing',
  'q' => 'coffee',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/bing-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchBingTest.php)

### Baidu
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'baidu',
  'q' => 'coffee',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/baidu-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchBaiduTest.php)

### Yahoo
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'yahoo',
  'p' => 'coffee',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/yahoo-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchYahooTest.php)

### Yandex
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'yandex',
  'text' => 'coffee',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/yandex-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchYandexTest.php)

### DuckDuckGo
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'duckduckgo',
  'q' => 'coffee',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/duckduckgo-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchDuckduckgoTest.php)

### Naver
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'naver',
  'query' => 'coffee',
]);

print_r($results->ads_results);
```

[See documentation](https://serpapi.com/naver-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchNaverTest.php)

### YouTube
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'youtube',
  'search_query' => 'coffee',
]);

print_r($results->video_results);
```

[See documentation](https://serpapi.com/youtube-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchYoutubeTest.php)

### Amazon
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'amazon',
  'k' => 'coffee',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/amazon-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchAmazonTest.php)

### Walmart
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'walmart',
  'query' => 'coffee',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/walmart-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchWalmartTest.php)

### eBay
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'ebay',
  '_nkw' => 'water',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/ebay-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchEbayTest.php)

### Home Depot
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'home_depot',
  'q' => 'table',
]);

print_r($results->products);
```

[See documentation](https://serpapi.com/home-depot-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchHomeDepotTest.php)

### Yelp
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'yelp',
  'find_desc' => 'Coffee',
  'find_loc' => 'New York, NY, USA',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/yelp-search-api) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchYelpTest.php)

### Apple App Store
```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search([
  'engine' => 'apple_app_store',
  'term' => 'coffee',
]);

print_r($results->organic_results);
```

[See documentation](https://serpapi.com/apple-app-store) · [See test](https://github.com/serpapi/serpapi-php/blob/master/tests/ExampleSearchAppleAppStoreTest.php)

### Extract API

Get the main content of any public web page as Markdown, along with page information, meta tags, structured data, links, images, and more:

```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$page = $client->extract(['url' => 'https://example.com/']);

print_r($page->page_information);
echo $page->markdown;
```

`include_tags` and `exclude_tags` take CSS selectors, applied before the page is converted, to keep only the content you want:

```php
$markdown = $client->extract([
  'url' => 'https://www.php.net/manual/en/migration86.deprecated.php',
  'output' => 'md',
  'include_tags' => '#layout-content',
  'exclude_tags' => '#usernotes, .change-language, .contribute',
]);
```

Set `mode` to list the URLs of a website or crawl it. Crawl mode consumes one search credit per extracted page, including the starting page. `max_pages` defaults to `10` (maximum `100`), so a crawl without it can consume up to 10 credits. `max_depth` defaults to `2` (maximum `3`).

```php
// List the URLs of a website from page links and sitemaps
$map = $client->extract(['url' => 'https://books.toscrape.com/', 'mode' => 'map']);
print_r(array_column($map->urls, 'url'));

// Crawl a website and extract every visited page
$crawl = $client->extract([
  'url' => 'https://books.toscrape.com/',
  'mode' => 'crawl',
  'max_pages' => 3,
  'max_depth' => 1,
]);
print_r(array_column($crawl->pages, 'url'));
```

In `map` mode, set `include_sitemap` to `'false'` to list only the page's links. In `map` and `crawl` modes, set `include_subdomains` to `'true'` to include other subdomains.

A page that answers with an error page, such as a 404, is extracted like any other, so check `page_information->title` when the URL may not exist. See [Error handling](#error-handling) for pages that can't be extracted at all.

[See documentation](https://serpapi.com/extract-api) · [See demo](./demo/demo_extract.php)

### Location API

```php
use SerpApi\Client;

$client = new Client();
$locations = $client->location(['q' => 'Austin', 'limit' => 3]);
print_r($locations);
```

The Location API doesn't need an API key.

[See documentation](https://serpapi.com/locations-api)

### Search Archive API

Retrieve a previous search by its ID, free of charge:

```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$results = $client->search(['q' => 'coffee', 'location' => 'Austin, Texas']);
$searchId = $results->search_metadata->id;

$archived = $client->searchArchive($searchId);
$markdown = $client->searchArchive($searchId, 'md');
```

[See documentation](https://serpapi.com/search-archive-api)

### Account API

```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
print_r($client->account());
```

[See documentation](https://serpapi.com/account-api)

### Image API

Upload a local image, then search with its `image_id` on engines that accept uploaded images, such as Google Lens:

```php
use SerpApi\Client;

$client = new Client(getenv('SERPAPI_API_KEY'));
$upload = $client->uploadImage('path/to/image.jpg');

$results = $client->search([
  'engine' => 'google_lens',
  'image_id' => $upload->image_id,
]);
print_r($results->visual_matches);
```

`uploadImage` also accepts an open stream, such as `fopen('path/to/image.jpg', 'rb')`. Images must be JPG, PNG, or WebP files up to 500 KB, and an `image_id` expires after 10 minutes.

[See documentation](https://serpapi.com/image-api)

## Error handling

`SerpApi\SerpApiException` is thrown when the HTTP status of the request is not `200` (for example, an invalid API key, a missing parameter, or no searches left), when a successful JSON response can't be parsed, or when SerpApi can't be reached (see [Connection errors](#connection-errors)). For a failed response, the exception includes the details returned by SerpApi:

```php
use SerpApi\SerpApiException;

try {
  $results = $client->search(['q' => 'coffee']);
} catch (SerpApiException $exception) {
  $exception->getSerpApiError();   // "Invalid API key. Your API key should be here: https://serpapi.com/manage-api-key"
  $exception->getResponseStatus(); // 401
  $exception->getSearchId();       // ID of the failed search, when SerpApi created one
  $exception->getSearchParams();   // the parameters sent, without the API key
}
```

### Empty results

A search with no results from the search engine is successful, with a `200` status and the message in its `error` field. With JSON output, the client throws a `SerpApiException` for it too, with a response status of `200`, so check the status to tell an empty search apart from a failed one:

```php
try {
  $results = $client->search(['q' => 'a query without results']);
} catch (SerpApiException $exception) {
  if ($exception->getResponseStatus() !== 200) {
    throw $exception;
  }

  $exception->getSerpApiError(); // "Google hasn't returned any results for this query."
}
```

The same applies to `searchArchive`, and to `extract`, which throws with the reason in `getSerpApiError()` for a page that can't be extracted. With `md` or `html` output, nothing is thrown for a `200` response, and the text comes back as it is.

See [Status and Error Codes](https://serpapi.com/api-status-and-error-codes) for the full list of statuses.

### Connection errors

When the request fails before a response is received (for example, DNS resolution, a refused connection, or a TLS error), or takes longer than the client `timeout`, the client throws a `SerpApiException` whose message starts with `cURL error:`. It has no response status, so `getResponseStatus()` returns `null`:

```php
try {
  $results = $client->search(['q' => 'coffee']);
} catch (SerpApiException $exception) {
  if ($exception->getResponseStatus() === null) {
    // SerpApi couldn't be reached: retry later, or increase the client timeout
  }
}
```

## Documentation

Browse the [Search API documentation](https://serpapi.com/search-engine-apis) for all supported engines and their parameters, and the [Extract API documentation](https://serpapi.com/extract-api) for its modes and options. Use the [Playground](https://serpapi.com/playground) to build a request and generate PHP code.

Additional SDK resources:

- [PHP SDK integration page](https://serpapi.com/integrations/php)
- [Packagist package](https://packagist.org/packages/serpapi/serpapi-php)
- [SerpApi status](https://serpapi.com/status)

Need help? Contact us at contact@serpapi.com.

## Upgrading

### From 1.0 to 1.1

1.1 adds the configuration array, `searchArray()`, `extract()`, `uploadImage()`, and `close()`. Two things behave differently:

- Connections are persistent by default. The client reuses one connection until it is destroyed or `close()` is called. Pass `'persistent' => false` for one connection per request, as in 1.0.
- Requests identify themselves to SerpApi as `serpapi-php:1.1.0` rather than `php`. This changes nothing in the results.

### From google-search-results-php

This SDK replaces our previous PHP library, [google-search-results-php](https://github.com/serpapi/google-search-results-php). Install `serpapi/serpapi-php` in its place, and use `SerpApi\Client` for every engine instead of one class per engine. Two behaviours differ:

- A search with no results throws a `SerpApiException` (see [Empty results](#empty-results)), where the previous library returned it.
- TLS certificates are always verified.

## Contributing

Contributions are welcome. The tests in `tests/` double as the examples in this README. Set your API key, then install the dependencies and run the test suite, the linter, and static analysis:

```bash
export SERPAPI_API_KEY="your_api_key"
make install
make test
make lint
make analyse
```

Tests that call the API are skipped when `SERPAPI_API_KEY` isn't set. The `demo/` directory holds runnable scripts, including a batch of async searches and a persistent connection benchmark, run with `make demo`.

This README is generated from `README.md.erb`. Edit the template, then run `make readme`.

[MIT License](MIT-LICENSE.txt) · © 2026 [SerpApi, LLC](https://serpapi.com)
