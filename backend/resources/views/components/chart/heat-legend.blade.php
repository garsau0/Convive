@props(['legend', 'label'])

<div class="heat-legend" role="group" aria-label="{{ $label }}">
    <strong>Intensidad relativa:</strong>
    @php($legendRanges = array_column($legend, 'label', 'level'))
    @foreach (['Sin actividad', 'Intensidad baja', 'Intensidad media', 'Intensidad alta', 'Intensidad muy alta'] as $level => $levelLabel)
        <span class="heat-legend-item"><span class="heat-swatch heatmap-{{ $level }}" aria-hidden="true">N{{ $level }}</span><span>{{ $levelLabel }} (N{{ $level }}): {{ $legendRanges[$level] ?? 'sin valores posibles' }}</span></span>
    @endforeach
</div>
