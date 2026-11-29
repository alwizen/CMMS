<?php

namespace App\Console\Commands;

use App\Support\HsseMonthlyInspectionGenerator;
use App\Support\HsseSettings;
use Illuminate\Console\Command;

class GenerateHsseMonthlyInspection extends Command
{
    protected $signature = 'hsse:generate-monthly
        {--period= : Periode (YYYY-MM). Default: bulan berjalan}
        {--force : Generate ulang walau inspection periode sudah ada}';

    protected $description = 'Buat inspection bulanan HSSE untuk periode berjalan (bila diaktifkan di Site Setting).';

    public function handle(HsseMonthlyInspectionGenerator $generator): int
    {
        // Saat dipanggil scheduler tanpa opsi, hormati toggle & tanggal di Site Setting.
        $manual = $this->option('period') !== null || $this->option('force');

        if (! $manual) {
            if (! HsseSettings::autoGenerate()) {
                $this->info('Generate inspection HSSE otomatis nonaktif. Dilewati.');

                return self::SUCCESS;
            }

            if ((int) now()->day !== HsseSettings::generateDay()) {
                $this->info('Belum tanggal generate ('.$this->generateDayLabel().'). Dilewati.');

                return self::SUCCESS;
            }
        }

        $period = $this->option('period') ?: $generator->currentPeriod();

        $result = $generator->generate(
            period: (string) $period,
            generatedBy: null,
            force: (bool) $this->option('force'),
        );

        if (! $result['created']) {
            $this->warn($result['skipped'] ?? 'Tidak ada inspection yang dibuat.');

            return self::SUCCESS;
        }

        $this->info('Inspection '.$result['inspection']->inspection_number.' dibuat dengan '.$result['items'].' item.');

        return self::SUCCESS;
    }

    protected function generateDayLabel(): string
    {
        return 'tanggal '.HsseSettings::generateDay().' tiap bulan';
    }
}
