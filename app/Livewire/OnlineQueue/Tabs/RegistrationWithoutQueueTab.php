<?php

namespace App\Livewire\OnlineQueue\Tabs;

use App\Repository\OnlineQueueComplianceRepository;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy]
class RegistrationWithoutQueueTab extends Component
{
    public int $year;
    public ?int $month = null;
    public string $reasonFilter = '';
    public int $page = 1;
    public int $perPage = 20;

    public function placeholder()
    {
        return <<<'HTML'
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white/50 dark:bg-slate-900/40 p-5 space-y-4 animate-pulse">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="h-16 bg-slate-100 dark:bg-slate-800/60 rounded-xl"></div>
                <div class="h-16 bg-slate-100 dark:bg-slate-800/60 rounded-xl"></div>
                <div class="h-16 bg-slate-100 dark:bg-slate-800/60 rounded-xl"></div>
                <div class="h-16 bg-slate-100 dark:bg-slate-800/60 rounded-xl"></div>
            </div>
            <div class="h-80 bg-slate-100 dark:bg-slate-800/60 rounded-xl"></div>
        </div>
        HTML;
    }

    public function setReason(string $reason): void
    {
        $this->reasonFilter = $this->reasonFilter === $reason ? '' : $reason;
        $this->page = 1;
    }

    public function nextPage(): void
    {
        $this->page++;
    }

    public function prevPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function render()
    {
        $summary = OnlineQueueComplianceRepository::getSummary(
            year: $this->year,
            month: $this->month
        );

        $offset = ($this->page - 1) * $this->perPage;
        $result = OnlineQueueComplianceRepository::getRegistrationsWithoutQueue(
            year: $this->year,
            month: $this->month,
            reasonFilter: $this->reasonFilter !== '' ? $this->reasonFilter : null,
            limit: $this->perPage,
            offset: $offset
        );

        return view('livewire.online-queue.tabs.registration-without-queue-tab', [
            'coverage' => $summary['registration_coverage'] ?? [
                'total_registrations' => 0,
                'with_queue' => 0,
                'without_queue' => 0,
                'with_queue_percent' => 0.0,
                'without_queue_percent' => 0.0,
            ],
            'rows' => $result['rows'],
            'totalRows' => $result['total'],
            'lastPage' => max(1, (int) $result['last_page']),
            'summaryByPolyclinic' => $result['summary_by_polyclinic'],
            'summaryByReason' => $result['summary_by_reason'],
        ]);
    }
}
