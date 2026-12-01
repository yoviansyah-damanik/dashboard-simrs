<?php

namespace App\Livewire\RegisteredPatient;

use Livewire\Attributes\Reactive;
use Livewire\Component;

class Chart extends Component
{
    #[Reactive]
    public array $data;

    public string $chartId;
    public string $label;
    public string $chartType;
    public string $barType;
    public string $heightClass;

    public array $datasets = [];
    public array $labels = [];

    private const PALETTE = [
        '#10b981', // emerald
        '#6366f1', // indigo
        '#0ea5e9', // sky
        '#f59e0b', // amber
        '#f43f5e', // rose
        '#8b5cf6', // violet
        '#14b8a6', // teal
        '#ec4899', // pink
        '#3b82f6', // blue
        '#84cc16', // lime
        '#f97316', // orange
        '#64748b', // slate
    ];

    public function mount(
        string $chartId,
        string $label,
        string $chartType = 'bar',
        string $barType = 'x',
        string $heightClass = 'h-64'
    ) {
        $this->chartId = $chartId;
        $this->label = $label;
        $this->chartType = $chartType === 'pie' ? 'doughnut' : $chartType;
        $this->barType = $barType;
        $this->heightClass = $heightClass;
    }

    public function setData(array $data): void
    {
        $collection = collect($data)->filter(fn($item) => (int) ($item['value'] ?? 0) > 0)->values();

        // Untuk bar chart dengan banyak kategori, tampilkan Top 12 terbanyak agar label tetap terbaca rapi
        if ($this->chartType === 'bar' && $collection->count() > 12) {
            $collection = $collection->sortByDesc('value')->take(12)->values();
        }

        $colors = $collection->keys()->map(fn($i) => self::PALETTE[$i % count(self::PALETTE)])->toArray();
        $isBar = $this->chartType === 'bar';

        $this->datasets = [
            [
                'label' => $this->label,
                'backgroundColor' => $isBar ? $colors : $colors,
                'borderColor' => $isBar ? $colors : 'transparent',
                'borderWidth' => $isBar ? 0 : 2,
                'borderRadius' => $isBar ? 6 : 0,
                'data' => $collection->pluck('value')->map(fn($v) => (int) $v)->toArray(),
            ],
        ];
        $this->labels = $collection->pluck('title')->map(fn($t) => (string) $t)->toArray();
    }

    public function render()
    {
        $this->setData($this->data);

        $this->dispatch('refreshChartData-' . $this->chartId, [
            'labels' => $this->labels,
            'datasets' => $this->datasets,
        ]);

        return view('pages.registered-patient.chart');
    }
}
