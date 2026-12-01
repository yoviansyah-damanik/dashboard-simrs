<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\View;

class ReportSignatureTest extends TestCase
{
    /**
     * Memastikan partial signature merender gelar 'Koordinator Unit SIMRS'.
     */
    public function test_signature_partial_renders_koordinator_unit_simrs(): void
    {
        $rendered = View::make('reports.partials.signature', [
            'signerName' => 'Budi Santoso, S.Kom',
            'city' => 'Padangsidimpuan',
        ])->render();

        $this->assertStringContainsString('Koordinator Unit SIMRS', $rendered);
        $this->assertStringContainsString('Budi Santoso, S.Kom', $rendered);
        $this->assertStringContainsString('Padangsidimpuan', $rendered);
    }

    /**
     * Memastikan seluruh 27 template laporan PDF di folder reports mengikutsertakan signature partial.
     */
    public function test_all_report_templates_include_signature_partial(): void
    {
        $reportFiles = glob(resource_path('views/reports/*.blade.php'));
        $this->assertNotEmpty($reportFiles);
        $this->assertGreaterThanOrEqual(28, count($reportFiles));

        foreach ($reportFiles as $file) {
            $content = file_get_contents($file);
            $fileName = basename($file);
            $this->assertStringContainsString(
                'reports.partials.signature',
                $content,
                "Template {$fileName} belum mengikutsertakan reports.partials.signature"
            );
        }
    }
}
