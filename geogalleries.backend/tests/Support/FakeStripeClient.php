<?php

namespace Tests\Support;

use Stripe\HttpClient\ClientInterface;
use Stripe\Util\CaseInsensitiveArray;

/** Answers stripe-php's HTTP calls from canned JSON (installed with \Stripe\ApiRequestor::setHttpClient). */
class FakeStripeClient implements ClientInterface
{
    /** @var list<array{method: string, url: string, params: array}> */
    public array $requests = [];

    /** @param  array<string, array>  $responses  "METHOD /v1/path" => JSON body */
    public function __construct(private array $responses) {}

    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
    {
        $path = (string) parse_url($absUrl, PHP_URL_PATH);
        $this->requests[] = ['method' => strtoupper($method), 'url' => $path, 'params' => $params];
        $key = strtoupper($method).' '.$path;
        if (! isset($this->responses[$key])) {
            return [json_encode(['error' => ['message' => "No fake for {$key}"]]), 404, new CaseInsensitiveArray([])];
        }

        return [json_encode($this->responses[$key]), 200, new CaseInsensitiveArray(['Request-Id' => 'req_fake'])];
    }
}
