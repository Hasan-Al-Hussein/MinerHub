{{-- Renders host:port of a stratum URL, with the port in amber. --}}
@props(['url'])
@php($host = parse_url($url, PHP_URL_HOST))
@php($port = parse_url($url, PHP_URL_PORT))
<span {{ $attributes->merge(['class' => 'mono break-all']) }} title="{{ $url }}"><span class="text-ink">{{ $host }}</span><span class="text-ink-3">:</span><span class="text-amber-700">{{ $port }}</span></span>
