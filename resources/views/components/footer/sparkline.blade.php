{{-- resources/views/components/footer/sparkline.blade.php --}}
@props([
    'data' => [],
    'color' => 'cyan',
    'height' => 20,
    'width' => 40,
])

@php
    $height = (int) $height;
    $width = (int) $width;
    $padding = 2;
    $availableHeight = $height - 2 * $padding;
    $max = max($data) ?: 1;
    $min = min($data);
    $range = $max - $min ?: 1;
    $points = [];
    $count = count($data);
    if ($count > 1) {
        for ($i = 0; $i < $count; $i++) {
            $x = ($i / ($count - 1)) * $width;
            $y = $height - $padding - (($data[$i] - $min) / $range) * $availableHeight;
            $points[] = round($x, 2) . ',' . round($y, 2);
        }
    } else {
        $x = $width / 2;
        $y = $height - $padding - (($data[0] - $min) / $range) * $availableHeight;
        $points[] = $x . ',' . $y;
    }
    $pointsString = implode(' ', $points);
    $colors = [
        'cyan' => '#06b6d4',
        'green' => '#22c55e',
        'amber' => '#f59e0b',
        'red' => '#ef4444',
    ];
    $stroke = $colors[$color] ?? '#06b6d4';
@endphp

<svg width="{{ $width }}" height="{{ $height }}" viewBox="0 0 {{ $width }} {{ $height }}" class="overflow-visible">
    <polyline
        points="{{ $pointsString }}"
        fill="none"
        stroke="{{ $stroke }}"
        stroke-width="1.5"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
</svg>
