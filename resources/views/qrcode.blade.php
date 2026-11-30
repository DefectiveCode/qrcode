@if ($format === 'svg')
{!! $svg($attributes->merge(['role' => 'img', 'aria-label' => 'QR code'])) !!}
@else
<img src="{{ $source() }}" {{ $attributes->merge(['alt' => 'QR code']) }}>
@endif
