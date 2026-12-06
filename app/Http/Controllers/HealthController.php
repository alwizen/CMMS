<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Health check untuk monitoring: database, queue, dan storage. Mengembalikan
 * HTTP 503 bila salah satu komponen kritis gagal sehingga uptime monitor bisa
 * memberi alert.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [];
        $healthy = true;

        try {
            DB::select('select 1');
            $checks['database'] = true;
        } catch (Throwable $exception) {
            $checks['database'] = false;
            $checks['database_error'] = $exception->getMessage();
            $healthy = false;
        }

        try {
            $checks['queue_connection'] = config('queue.default');
            $checks['failed_jobs'] = DB::table('failed_jobs')->count();
            $checks['queue'] = true;
        } catch (Throwable $exception) {
            $checks['queue'] = false;
            $checks['queue_error'] = $exception->getMessage();
            $healthy = false;
        }

        $checks['storage'] = $this->diskWritable(config('filesystems.default'));
        $checks['backup_storage'] = $this->diskWritable(config('backup.destination.disks.0', 'local'));
        $healthy = $healthy && $checks['storage'] && $checks['backup_storage'];

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'checks' => $checks,
            'time' => now()->toIso8601String(),
        ], $healthy ? 200 : 503);
    }

    protected function diskWritable(?string $disk): bool
    {
        if (blank($disk)) {
            return false;
        }

        $path = '.health-'.Str::random(12);

        try {
            $storage = Storage::disk($disk);
            $storage->put($path, 'ok');

            if ($storage->get($path) !== 'ok') {
                return false;
            }

            $storage->delete($path);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
