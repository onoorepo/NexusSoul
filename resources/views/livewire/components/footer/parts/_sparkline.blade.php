{{-- resources/views/livewire/components/footer/parts/_sparkline.blade.php --}}
{{-- Reusable SVG sparkline mini-graph component --}}
{{-- Accepts: $data (array of floats), $color (string), $height (int, default 24), $showArea (bool) --}}

@props([
    'data' => [],
    'color' => 'cyan',
    'height' => 24,
    'width'  => 64,
    'showArea' => false,
])

@php
    $safeData                 = is_array($data) ? $data : [];
    $count                    = count($safeData);
    $colorMap = [
        'cyan'   => 'text-accent-cyan',
        'green'  => 'text-accent-green',
        'amber'  => 'text-amber-400',
        'red'    => 'text-accent-red',
        'blue'   => 'text-blue-400',
        'purple' => 'text-accent-purple',
    ];
    $colorClass  = $colorMap[$color] ?? $colorMap['cyan'];

    if ($count === 0) {
        $flat     = 'M0 ' . $height . ' L' . $width . ' ' . $height;
        $areaPath = null;
    } else {
        $min   = min($safeData);
        $max   = max($safeData);
        $range = ($max - $min) ?: 1;
        $stepX = $width / max($count - 1, 1);
        $points = [];
        foreach ($safeData as $i => $value) {
            $x      = $i * $stepX;
            $y      = $height - (($value - $min) / $range) * $height;
            $points[] = number_format($x, 2) . ',' . number_format($y, 2);
        }
        $flat = 'M' . implode(' L', $points);

        if ($showArea) {
            $areaPoints = ['0,' . $height];
            foreach ($safeData as $i => $value) {
                $x = $i * $stepX;
                $y = $height - (($value - $min) / $range) * $height;
                $areaPoints[] = number_format($x, 2) . ',' . number_format($y, 2);
            }
            $areaPoints[] = $width . ',' . $height;
            $areaPath = 'M' . implode(' L', $areaPoints);
        } else {
            $areaPath = null;
        }
    }
@endphp

<svg
    width="{{ $width }}"
    height="{{ $height }}"
    viewBox="0 0 {{ $width }} {{ $height }}"
    preserveAspectRatio="none"
    class="{{ $colorClass }} overflow-visible"
    {{ $attributes }}
>
    @if($areaPath)
        <defs>
            <linearGradient id="sparkGradient{{ md5($flat) }}" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="currentColor" stop-opacity=".25"/>
                <stop offset="100%" stop-color="currentColor" stop-opacity="0"/>
            </linearGradient>
        </defs>
        <path d="{{ $areaPath }}" fill="url(#sparkGradient{{ md5($flat) }})" opacity=".6"/>
    @endif
    <path
        d="{{ $flat }}"
        fill="none"
        stroke="currentColor"
        stroke-width="{{ $showArea ? '1.5' : '1.5' }}"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
</svg>
