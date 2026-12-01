<div wire:ignore
    x-data="registeredPatientChart(@js($chartId), @js($chartType), @js($barType), @js($labels), @js($datasets))"
    class="relative w-full {{ $heightClass }}">
    <canvas x-ref="canvas" id="{{ $chartId }}" class="w-full h-full"></canvas>
</div>
