{{--
    Barras horizontales en HTML: cada fila es etiqueta + barra + cifra en texto, así que se lee
    igual con lector de pantalla, con zoom o sin color. La barra es solo apoyo visual (aria-hidden).
    rows: list<array{label: string, value: int|float, text: string, max?: int|float}>; max: el valor
    que llena la barra. Una fila con su propio max se pinta como proporción de su total.
--}}
@props(['title', 'description' => null, 'rows', 'max' => null, 'empty' => 'Sin datos en este periodo.'])

@php
    $id = 'chart-'.\Illuminate\Support\Str::slug($title);
    $scale = $max ?? max([0, ...array_column($rows, 'value')]);
    $isEmpty = $rows === [];
@endphp

<figure {{ $attributes->merge(['class' => 'chart-card']) }} aria-labelledby="{{ $id }}-title">
    <figcaption>
        <h3 id="{{ $id }}-title" class="chart-title">{{ $title }}</h3>
        @if ($description)
            <p class="chart-description">{{ $description }}</p>
        @endif
    </figcaption>

    @if ($isEmpty)
        <p class="chart-empty">{{ $empty }}</p>
    @else
        <ul class="chart-bars" role="list">
            @foreach ($rows as $row)
                <li class="chart-bar-row">
                    <span class="chart-bar-label">{{ $row['label'] }}</span>
                    <span class="chart-bar-track" aria-hidden="true">
                        <span class="chart-bar-fill" style="width: {{ round(min(1, $row['value'] / max(1, $row['max'] ?? $scale)) * 100, 1) }}%"></span>
                    </span>
                    <span class="chart-bar-value">{{ $row['text'] }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</figure>
