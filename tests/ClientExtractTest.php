<?php

namespace SerpApi\Tests;

use SerpApi\Client;
use SerpApi\SerpApiException;

/**
 * extract() calls the Extract API.
 * Runs without an API key and without network access.
 */
class ClientExtractTest extends SerpApiTestCase
{
  private const URL = 'https://example.com/';

  private const PAGE = '{"search_metadata":{"id":"abc123","status":"Success"},'
    . '"page_information":{"title":"Example Domain"},"markdown":"# Example Domain"}';

  protected function requiresApiKey(): bool
  {
    return false;
  }

  public function testExtractForcesTheEngineAndPassesTheUrl()
  {
    $client = (new RecordingClient('secret'))->willReturn(self::PAGE);
    $page = $client->extract(['url' => self::URL]);

    $this->assertEquals('Example Domain', $page->page_information->title);
    $this->assertEquals('/search', $client->lastPath());

    $query = $client->lastQuery();
    $this->assertEquals('extract', $query['engine']);
    $this->assertEquals(self::URL, $query['url']);
    $this->assertEquals('json', $query['output']);
    $this->assertEquals(Client::SOURCE, $query['source']);
  }

  public function testExtractPassesModesAndTheirSettingsThrough()
  {
    $client = new RecordingClient('secret');
    $client->extract([
      'url' => self::URL,
      'mode' => 'crawl',
      'max_pages' => 3,
      'max_depth' => 1,
      'include_subdomains' => 'true',
    ]);

    $query = $client->lastQuery();
    $this->assertEquals('crawl', $query['mode']);
    $this->assertEquals('3', $query['max_pages']);
    $this->assertEquals('1', $query['max_depth']);
    $this->assertEquals('true', $query['include_subdomains']);
  }

  public function testExtractOverridesAConflictingEngine()
  {
    $client = new RecordingClient('secret');
    $client->extract(['url' => self::URL, 'engine' => 'google']);

    $this->assertEquals('extract', $client->lastQuery()['engine']);
  }

  public function testExtractIgnoresTheClientsDefaultEngine()
  {
    $client = new RecordingClient('secret', 'google_news');
    $client->extract(['url' => self::URL]);

    $this->assertEquals('extract', $client->lastQuery()['engine']);
    $this->assertEquals('google_news', $client->getEngine(), 'the client itself must not change');
  }

  public function testExtractSendsItsOwnTimeoutToTheApi()
  {
    $client = new RecordingClient('secret', 'google', 30);
    $client->extract(['url' => self::URL, 'timeout' => 30000]);

    $this->assertEquals('30000', $client->lastQuery()['timeout']);
    $this->assertEquals([30], $client->timeouts);
  }

  public function testExtractReturnsMarkdownForOutputMd()
  {
    $client = (new RecordingClient('secret'))->willReturn('# Example Domain');
    $markdown = $client->extract(['url' => self::URL, 'output' => 'md']);

    $this->assertEquals('# Example Domain', $markdown);
    $this->assertEquals('/search.md', $client->lastPath());

    $query = $client->lastQuery();
    $this->assertEquals('extract', $query['engine']);
    $this->assertEquals('md', $query['output']);
  }

  public function testExtractReturnsHtmlForOutputHtml()
  {
    $client = (new RecordingClient('secret'))->willReturn('<html></html>');
    $html = $client->extract(['url' => self::URL, 'output' => 'html']);

    $this->assertEquals('<html></html>', $html);
    $this->assertEquals('/search', $client->lastPath());
    $this->assertEquals('html', $client->lastQuery()['output']);
  }

  public function testANullOutputReturnsJson()
  {
    $client = (new RecordingClient('secret'))->willReturn(self::PAGE);
    $page = $client->extract(['url' => self::URL, 'output' => null]);

    $this->assertEquals('Example Domain', $page->page_information->title);
    $this->assertEquals('json', $client->lastQuery()['output']);
  }

  public function testExtractRejectsAnUnsupportedOutput()
  {
    $client = new RecordingClient('secret');

    try {
      $client->extract(['url' => self::URL, 'output' => 'xml']);
      $this->fail('extract() must reject an unsupported output');
    } catch (SerpApiException $e) {
      $this->assertEquals('output must be json, html, or md', $e->getMessage());
    }

    $this->assertEmpty($client->urls);
  }

  public function testExtractDoesNotChangeTheCallersEngineReference()
  {
    $engine = 'google';
    $params = ['url' => self::URL, 'engine' => &$engine];

    $client = new RecordingClient('secret');
    $client->extract($params);

    $this->assertEquals('extract', $client->lastQuery()['engine']);
    $this->assertEquals('google', $engine);
  }

  public function testExtractUsesTheClientsDefaultUrl()
  {
    $client = (new RecordingClient(['api_key' => 'secret', 'url' => self::URL]))->willReturn(self::PAGE);
    $client->extract(['mode' => 'map']);

    $this->assertEquals(self::URL, $client->lastQuery()['url']);
    $this->assertEquals('extract', $client->lastQuery()['engine']);

    $client->willReturn('# Example Domain')->extract(['output' => 'md']);

    $this->assertEquals(self::URL, $client->lastQuery()['url']);
    $this->assertEquals('md', $client->lastQuery()['output']);
  }

  public function testExtractCanBeCalledWithoutArguments()
  {
    $client = new RecordingClient('secret');

    try {
      $client->extract();
      $this->fail('extract() without a url must throw');
    } catch (SerpApiException $e) {
      $this->assertEquals('url must be present', $e->getMessage());
    }

    $this->assertEmpty($client->urls, 'nothing must be sent');

    $client = (new RecordingClient(['api_key' => 'secret', 'url' => self::URL]))->willReturn(self::PAGE);
    $client->extract();

    $this->assertEquals(self::URL, $client->lastQuery()['url']);
  }

  public function testANullUrlClearsTheClientsDefaultUrl()
  {
    $client = new RecordingClient(['api_key' => 'secret', 'url' => self::URL]);

    try {
      $client->extract(['url' => null]);
      $this->fail('extract() must reject a cleared url');
    } catch (SerpApiException $e) {
      $this->assertEquals('url must be present', $e->getMessage());
    }

    $this->assertEmpty($client->urls, 'nothing must be sent');
  }

  public function testExtractUsesTheClientsDefaultOutput()
  {
    $client = (new RecordingClient(['api_key' => 'secret', 'url' => self::URL, 'output' => 'md']))
      ->willReturn('# Example Domain');

    $this->assertEquals('# Example Domain', $client->extract());
    $this->assertEquals('/search.md', $client->lastPath());
    $this->assertEquals('md', $client->lastQuery()['output']);

    $page = $client->willReturn(self::PAGE)->extract(['output' => 'json']);

    $this->assertEquals('Example Domain', $page->page_information->title);
    $this->assertEquals('/search', $client->lastPath());
    $this->assertEquals('json', $client->lastQuery()['output']);
  }

  public function testANullOutputClearsTheClientsDefaultOutput()
  {
    $client = (new RecordingClient(['api_key' => 'secret', 'url' => self::URL, 'output' => 'md']))
      ->willReturn(self::PAGE);
    $page = $client->extract(['output' => null]);

    $this->assertEquals('Example Domain', $page->page_information->title);
    $this->assertEquals('/search', $client->lastPath());
    $this->assertEquals('json', $client->lastQuery()['output']);
  }

  public function testExtractRequiresAUrl()
  {
    foreach (self::missingUrls() as $case => $params) {
      foreach (['json', 'md'] as $output) {
        $client = new RecordingClient('secret');

        try {
          $client->extract($params + ['output' => $output]);
          $this->fail("extract() must reject a missing url ({$case}, {$output})");
        } catch (SerpApiException $e) {
          $this->assertEquals('url must be present', $e->getMessage(), "{$case}, {$output}");
        }

        $this->assertEmpty($client->urls, "nothing must be sent ({$case}, {$output})");
      }
    }
  }

  /**
   * @return array<string, array<string, mixed>>
   */
  private static function missingUrls(): array
  {
    return [
      'no url' => ['mode' => 'map'],
      'empty url' => ['url' => ''],
      'null url' => ['url' => null],
      'not a string' => ['url' => ['https://example.com/']],
    ];
  }

  public function testAPageThatCannotBeExtractedThrowsWithStatus200()
  {
    $client = (new RecordingClient('secret'))->willReturn(
      '{"search_metadata":{"id":"abc123","status":"Success"},"error":"The URL did not return an HTML document."}'
    );

    try {
      $client->extract(['url' => 'https://example.com/file.pdf']);
      $this->fail('a 200 with an error must throw');
    } catch (SerpApiException $e) {
      $this->assertEquals(200, $e->getResponseStatus());
      $this->assertEquals('abc123', $e->getSearchId());
      $this->assertEquals('The URL did not return an HTML document.', $e->getSerpApiError());
    }
  }
}
