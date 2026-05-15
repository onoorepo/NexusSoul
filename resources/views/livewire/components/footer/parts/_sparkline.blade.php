{{-- resources/views/livewire/components/footer/parts/_sparkline.blade.php --}}
{{-- Reusable SVG sparkline mini-graph component --}}
{{-- Accepts: $data (array of floats), $color (string), $height (int, default 24) --}}

@props([
    'data' => [],
    'color' => 'cyan',
    'height' => 24,
    'width' => 64,
])

@php
    $safeData = is_array($data) ? $data : [];
    $count = count($safeData);
    if ($count === 0) {
        $path = 'M0 '.$height.' L'.$width.' '.$height;
    } else {
        $min = min($safeData);
        $max = max($safeData);
        $range = $max - $min ?: 1;
        $stepX = $width / max($count - 1, 1);

        $points = [];
        foreach ($safeData as $i => $value) {
            $x = $i * $stepX;
            $y = $height - (($value - $min) / $range) * $height;
            $points[] = number_format($x, 2) . ',' . number_format($y, 2);
        }

        $path = 'M' . implode(' L', $points);
    }

    $colorMap = [
        'cyan' => 'text-cyan-400',
        'green' => 'text-green-400',
        'amber' => 'text-amber-400',
        'red' => 'text-red-400',
        'blue' => 'text-blue-400',
        'purple' => 'text-purple-400',
    ];
    $colorClass = $colorMap[$color] ?? $colorMap['cyan'];
@endphp

<svg
    width="{{ $width }}"
    height="{{ $height }}"
    viewBox="0 0 {{ $width }} {{ $height }}"
    preserveAspectRatio="none"
    class="{{ $colorClass }} overflow-visible"
    {{ $attributes }}
>
    <path
        d="{{ $path }}"
        fill="none"
        stroke="currentColor"
        stroke-width="1.5"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
</svg>
