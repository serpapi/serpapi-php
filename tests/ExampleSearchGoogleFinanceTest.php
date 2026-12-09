<?php

namespace SerpApi\Tests;

class ExampleSearchGoogleFinanceTest extends SerpApiTestCase
{
  /** @var array<string, string> */
  private $searchParams;

  protected function setUp(): void
  {
    parent::setUp();
    $this->searchParams = [
      'engine' => 'google_finance',
      'q' => 'GOOG:NASDAQ',
    ];
  }

  public function testResultExists()
  {
    $client = $this->serpApiClient();
    $response = $this->liveSearch($client, $this->searchParams);
    $this->assertSearchSucceeded($response, $this->searchParams);
  }
}
