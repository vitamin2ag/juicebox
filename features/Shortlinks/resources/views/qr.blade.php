@if ($shortlink)
    <img src="{{ route('statamic.cp.shortlinks.qr', $shortlink->slug()) }}" alt="{{ __('QR code of :url', ['url' => $shortlink->url()]) }}">
    <p><a href="{{ route('statamic.cp.shortlinks.qr', $shortlink->slug()) }}" class="underline">{{ __('Download QR code') }}</a></p>
@else
    <p>{{ __('The QR code appears after saving.') }}</p>
@endif
