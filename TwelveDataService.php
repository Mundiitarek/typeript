<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TwelveDataService
{
    private string $key;
    private string $baseUrl;
    private array $twoPartSymbols = [
        'EUR','GBP','JPY','AUD','CAD','NZD','CHF',
        'CNY','HKD','SGD','INR','MXN','ZAR','TRY',
        'XAU','XAG','XPT','XPD','XCU',
    ];

    private array $symbolMapping = [
        'NIKKEI' => 'N225',
        'HSI'    => 'HSI',
        'FTSE'   => 'FTSE',
        'SPX'    => 'SPX',
        'NDX'    => 'NDX',
        'DJI'    => 'DJI',
        'RUT'    => 'RUT',
        'VIX'    => 'VIX',
    ];

    public function __construct()
    {
        $this->key     = config('services.twelvedata.key');
        $this->baseUrl = rtrim(config('services.twelvedata.base_url'), '/');
    }

    /**
     * Get quote for single symbol
     */
    public function quote(string $symbol): array
    {
        $resp = Http::timeout(10)->get($this->baseUrl . '/quote', [
            'symbol' => $symbol,
            'apikey' => $this->key,
        ]);

        if (!$resp->ok()) {
            throw new \RuntimeException("HTTP Error: " . $resp->status());
        }

        $data = $resp->json();

        if (isset($data['status']) && $data['status'] === 'error') {
            throw new \RuntimeException($data['message'] ?? 'TwelveData error');
        }

        return $data;
    }

    /**
     * Get quotes for multiple symbols (batch request)
     */
    public function quotes(array $symbols): array
    {
        // TwelveData batch quotes: symbols=EUR/USD,GBP/USD,...
        $symbolsStr = implode(',', $symbols);

        $resp = Http::timeout(10)->get($this->baseUrl . '/quote', [
            'symbol' => $symbolsStr,
            'apikey' => $this->key,
        ]);

        if (!$resp->ok()) {
            throw new \RuntimeException("HTTP Error: " . $resp->status());
        }

        $data = $resp->json();

        // TwelveData بيرجعها غالبًا بالشكل:
        // { "EUR/USD": {...}, "GBP/USD": {...} }
        // أو لو في error: { "status": "error", "message": "..." }
        if (isset($data['status']) && $data['status'] === 'error') {
            throw new \RuntimeException($data['message'] ?? 'TwelveData error');
        }

        return $data ?? [];
    }

    /**
     * Get quote for pair with fallbacks.
     */
    public function quoteForPair(string $base, ?string $quote = null): array
    {
        $base = strtoupper($base);
        $quote = $quote ? strtoupper($quote) : null;

        $candidates = [];

        if (isset($this->symbolMapping[$base])) {
            $candidates[] = $this->symbolMapping[$base];
        }

        if ($quote) {
            if (in_array($base, $this->twoPartSymbols, true) || in_array($quote, $this->twoPartSymbols, true)) {
                $candidates[] = $base . '/' . $quote;
            } else {
                $candidates[] = $base . '/' . $quote;
                $candidates[] = $base;
            }
        } else {
            $candidates[] = $base;
        }

        $lastError = null;
        foreach (array_unique($candidates) as $symbol) {
            try {
                return $this->quote($symbol);
            } catch (\Throwable $e) {
                $lastError = $e;
            }
        }

        throw $lastError ?: new \RuntimeException('Unable to fetch quote');
    }

    /**
     * Helper method للـ GET requests (optional - لو عايز تعمل abstraction)
     */
    private function get(string $endpoint, array $params = []): array
    {
        $params['apikey'] = $this->key;

        $resp = Http::timeout(10)->get($this->baseUrl . $endpoint, $params);

        if (!$resp->ok()) {
            throw new \RuntimeException("HTTP Error: " . $resp->status());
        }

        $data = $resp->json();

        if (isset($data['status']) && $data['status'] === 'error') {
            throw new \RuntimeException($data['message'] ?? 'TwelveData error');
        }

        return $data;
    }
}
