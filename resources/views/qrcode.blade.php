@if ($format === 'svg')
{!! $svg($attributes) !!}
@else
<img src="{{ $source() }}" {{ $attributes }}>
@endif
