@php
    $meta   = (object) $meta;
    $pair   = $meta->pair;
    $widget = gs("trading_view_widget");

    $baseSymbol = strtoupper(data_get($pair, 'coin.symbol', ''));
    $quoteSymbol = strtoupper(data_get($pair, 'market.currency.symbol', ''));
    $pairSymbol = strtoupper(str_replace('_', '/', $pair->symbol ?? ''));
    if (!$baseSymbol && $pairSymbol) {
        [$baseSymbol, $quoteSymbol] = array_pad(explode('/', $pairSymbol, 2), 2, '');
    }

    $forexSymbols = [
        'EUR','GBP','JPY','AUD','CAD','NZD','CHF',
        'CNY','HKD','SGD','INR','MXN','ZAR','TRY',
    ];

    $indicesMap = [
        'SPX' => 'SP:SPX',
        'NDX' => 'NASDAQ:NDX',
        'DAX' => 'XETR:DAX',
        'VIX' => 'CBOE:VIX',
        'DJI' => 'TVC:DJI',
        'RUT' => 'RUSSELL:RUT',
        'NIKKEI' => 'TVC:NI225',
        'N225' => 'TVC:NI225',
        'FTSE' => 'LSE:UKX',
    ];

    $commoditiesMap = [
        'XAU' => 'TVC:GOLD',
        'XAG' => 'TVC:SILVER',
        'WTI' => 'TVC:USOIL',
        'BRENT' => 'TVC:UKOIL',
    ];

    $tvSymbol = null;
    $pairCompact = $baseSymbol . $quoteSymbol;

    if (isset($indicesMap[$baseSymbol])) {
        $tvSymbol = $indicesMap[$baseSymbol];
    } elseif (isset($commoditiesMap[$baseSymbol])) {
        $tvSymbol = $commoditiesMap[$baseSymbol];
    } elseif ($baseSymbol && $quoteSymbol && in_array($baseSymbol, $forexSymbols) && in_array($quoteSymbol, $forexSymbols)) {
        $tvSymbol = 'FX_IDC:' . $pairCompact;
    } elseif ($baseSymbol && $quoteSymbol && data_get($pair, 'coin.type') == 1 && in_array($quoteSymbol, ['USD', 'EUR', 'GBP'], true)) {
        $tvSymbol = 'COINBASE:' . $pairCompact;
    }

    $widget = str_replace('{{pairlistingmarket}}', $pair->listed_market_name, $widget);

    if ($tvSymbol) {
        $widget = str_replace('{{tv_symbol}}', $tvSymbol, $widget);
        $widget = str_replace('{{pair}}', $pairCompact, $widget);
        $widget = str_replace('TWELVEDATA:', '', $widget);
        $widget = preg_replace('/symbol\s*:\s*"[^"]+"/i', 'symbol: "' . $tvSymbol . '"', $widget);
    } else {
        $widget = str_replace('{{pair}}', $pairCompact, $widget);
    }
@endphp
<div class="trading-chart p-0 two">
    @if ($tvSymbol)
        @php echo $widget; @endphp
    @else
        <div class="alert alert-warning mb-0">
            @lang('TradingView chart is unavailable for this symbol. Prices are still synced from TwelveData.')
        </div>
    @endif
</div>
