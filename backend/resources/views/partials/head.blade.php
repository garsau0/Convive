<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="{{ asset('convive-logo.svg') }}" type="image/svg+xml">

@if ($loadFonts ?? true)
    @fonts
@endif

@if ($loadAppearance ?? true)
    @fluxAppearance
@endif
@vite(['resources/css/app.css', 'resources/js/app.js'])
