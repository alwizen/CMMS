<?php

namespace App\Support\Report;

use App\Models\HousekeepingPlan;
use App\Models\HousekeepingPlanTask;
use Illuminate\Support\Collection;

/**
 * Renderer grid FOTO BEFORE/AFTER resolusi penuh untuk satu fasilitas atau
 * satu item checklist. Berbeda dengan laporan PDF, foto tidak di-crop menjadi
 * thumbnail: setiap foto diperkecil proporsional (tetap utuh) agar jelas saat
 * dibagikan lewat WhatsApp.
 */
class HousekeepingPhotoGridReport
{
    protected int $width = 1600;

    protected int $pad = 50;

    protected int $gap = 24;

    protected int $maxPhotoHeight = 1200;

    protected int $rowGap = 16;

    protected string $fontRegular;

    protected string $fontBold;

    protected int $titleSize = 40;

    protected int $subSize = 22;

    protected int $taskSize = 30;

    protected int $labelSize = 20;

    protected int $cardPad = 26;

    protected int $cardGap = 26;

    /** @var array<string, int> */
    protected array $colors = [];

    protected $canvas;

    public function __construct()
    {
        $this->fontRegular = resource_path('fonts/DejaVuSans.ttf');
        $this->fontBold = resource_path('fonts/DejaVuSans-Bold.ttf');
    }

    /**
     * @param  array{plan: HousekeepingPlan, facility?: mixed, label?: ?string, tasks: Collection}  $data
     */
    public function render(array $data): string
    {
        /** @var HousekeepingPlan $plan */
        $plan = $data['plan'];
        $label = $data['label'] ?? null;
        $tasks = collect($data['tasks'] ?? []);

        $blocks = $this->buildBlocks($tasks);
        $height = $this->measure($plan, $label, $blocks);

        $this->canvas = imagecreatetruecolor($this->width, max($height, 320));

        $this->colors = [
            'white' => imagecolorallocate($this->canvas, 255, 255, 255),
            'card' => imagecolorallocate($this->canvas, 249, 250, 251),
            'border' => imagecolorallocate($this->canvas, 229, 231, 235),
            'green' => imagecolorallocate($this->canvas, 1, 94, 78),
            'dark' => imagecolorallocate($this->canvas, 17, 24, 39),
            'muted' => imagecolorallocate($this->canvas, 107, 114, 128),
            'amber' => imagecolorallocate($this->canvas, 180, 83, 9),
        ];

        imagefilledrectangle($this->canvas, 0, 0, $this->width, $height, $this->colors['white']);

        $this->draw($plan, $label, $blocks);

        ob_start();
        imagejpeg($this->canvas, null, 90);
        $output = ob_get_clean();

        imagedestroy($this->canvas);

        return is_string($output) ? $output : '';
    }

    /**
     * Lebar satu kolom foto (before/after) di dalam kartu.
     */
    protected function columnWidth(): int
    {
        $contentWidth = $this->width - 2 * $this->pad - 2 * $this->cardPad;

        return (int) (($contentWidth - $this->gap) / 2);
    }

    /**
     * @return array<int, array{task: HousekeepingPlanTask, before: array, after: array}>
     */
    protected function buildBlocks(Collection $tasks): array
    {
        $columnWidth = $this->columnWidth();
        $blocks = [];

        foreach ($tasks as $task) {
            /** @var HousekeepingPlanTask $task */
            $before = $this->scaledPhotos($task->photo_before, $columnWidth);
            $after = $this->scaledPhotos($task->photo_after, $columnWidth);

            if ($before === [] && $after === []) {
                continue;
            }

            $blocks[] = ['task' => $task, 'before' => $before, 'after' => $after];
        }

        return $blocks;
    }

    /**
     * Skala foto proporsional (tidak di-crop) ke maksimal lebar/tinggi.
     *
     * @param  array<int, string>|null  $paths
     * @return array<int, array{bytes: string, w: int, h: int}>
     */
    protected function scaledPhotos(?array $paths, int $maxWidth): array
    {
        $result = [];

        foreach (collect($paths ?? [])->filter()->take(5) as $path) {
            $raw = ImageData::bytes((string) $path);

            if ($raw === null) {
                continue;
            }

            $scaled = $this->scaleImage($raw, $maxWidth);

            if ($scaled !== null) {
                $result[] = $scaled;
            }
        }

        return $result;
    }

    /**
     * @return array{bytes: string, w: int, h: int}|null
     */
    protected function scaleImage(string $raw, int $maxWidth): ?array
    {
        $source = @imagecreatefromstring($raw);

        if ($source === false || $source === null) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);

        if ($width <= 0 || $height <= 0) {
            imagedestroy($source);

            return null;
        }

        $scale = min($maxWidth / $width, $this->maxPhotoHeight / $height);

        // Jangan memperbesar foto kecil agar tetap tajam.
        if ($scale > 1) {
            $scale = 1.0;
        }

        $destWidth = max(1, (int) round($width * $scale));
        $destHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($destWidth, $destHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $destWidth, $destHeight, $white);

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $destWidth,
            $destHeight,
            $width,
            $height,
        );

        ob_start();
        imagejpeg($canvas, null, 90);
        $bytes = ob_get_clean();

        imagedestroy($canvas);
        imagedestroy($source);

        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        return ['bytes' => $bytes, 'w' => $destWidth, 'h' => $destHeight];
    }

    protected function measure(HousekeepingPlan $plan, ?string $label, array $blocks): int
    {
        $y = $this->pad;

        $y += $this->titleSize + 16;
        $y += $this->subSize + 8;
        $y += $this->subSize + 8;
        $y += 24;

        if ($blocks === []) {
            return $y + $this->taskSize + $this->pad;
        }

        foreach ($blocks as $block) {
            $y += $this->cardHeight($block) + $this->cardGap;
        }

        return $y + $this->pad;
    }

    protected function cardHeight(array $block): int
    {
        $contentWidth = $this->width - 2 * $this->pad - 2 * $this->cardPad;

        $titleLines = $this->wrapLines((string) $block['task']->name, $this->fontBold, $this->taskSize, $contentWidth);
        $titleHeight = count($titleLines) * ($this->taskSize + 6);

        $rows = max(count($block['before']), count($block['after']), 1);
        $photosHeight = 0;

        for ($i = 0; $i < $rows; $i++) {
            $before = $block['before'][$i] ?? null;
            $after = $block['after'][$i] ?? null;
            $rowHeight = max($before['h'] ?? 0, $after['h'] ?? 0);
            $photosHeight += $rowHeight + $this->rowGap;
        }

        $labelHeight = $this->labelSize + 14;

        return $this->cardPad * 2 + $titleHeight + 10 + $labelHeight + $photosHeight;
    }

    protected function draw(HousekeepingPlan $plan, ?string $label, array $blocks): void
    {
        $y = $this->pad;

        $this->drawText($this->pad, $y, 'FOTO BEFORE / AFTER', $this->fontBold, $this->titleSize, $this->colors['green']);
        $y += $this->titleSize + 16;

        $planDate = $plan->plan_date?->format('d M Y') ?? '-';
        $this->drawText(
            $this->pad,
            $y,
            (string) ($plan->plan_number ?: '-').'   •   '.((string) ($plan->area?->name ?: '-')).'   •   '.$planDate,
            $this->fontRegular,
            $this->subSize,
            $this->colors['dark'],
        );
        $y += $this->subSize + 8;

        $facilityLabel = $label ?: ((string) ($plan->area?->name ?: '-'));
        $this->drawText($this->pad, $y, 'Fasilitas: '.$facilityLabel, $this->fontRegular, $this->subSize, $this->colors['muted']);
        $y += $this->subSize + 8;

        $lineY = $y + 6;
        imagefilledrectangle($this->canvas, $this->pad, $lineY, $this->width - $this->pad, $lineY + 3, $this->colors['green']);
        $y += 24;

        if ($blocks === []) {
            $this->drawText($this->pad, $y, 'Belum ada foto before/after untuk fasilitas ini.', $this->fontRegular, $this->taskSize, $this->colors['muted']);

            return;
        }

        foreach ($blocks as $block) {
            $this->drawCard($y, $block);
            $y += $this->cardHeight($block) + $this->cardGap;
        }
    }

    protected function drawCard(int $y, array $block): void
    {
        $x = $this->pad;
        $cardWidth = $this->width - 2 * $this->pad;
        $cardHeight = $this->cardHeight($block);

        imagefilledrectangle($this->canvas, $x, $y, $x + $cardWidth, $y + $cardHeight, $this->colors['card']);
        imagerectangle($this->canvas, $x, $y, $x + $cardWidth, $y + $cardHeight, $this->colors['border']);

        $contentX = $x + $this->cardPad;
        $contentWidth = $cardWidth - 2 * $this->cardPad;
        $cursor = $y + $this->cardPad;

        /** @var HousekeepingPlanTask $task */
        $task = $block['task'];

        foreach ($this->wrapLines((string) $task->name, $this->fontBold, $this->taskSize, $contentWidth) as $line) {
            $this->drawText($contentX, $cursor, $line, $this->fontBold, $this->taskSize, $this->colors['dark']);
            $cursor += $this->taskSize + 6;
        }

        $cursor += 10;

        $columnWidth = $this->columnWidth();

        $this->drawText($contentX, $cursor, 'BEFORE', $this->fontBold, $this->labelSize, $this->colors['amber']);
        $this->drawText($contentX + $columnWidth + $this->gap, $cursor, 'AFTER', $this->fontBold, $this->labelSize, $this->colors['green']);
        $cursor += $this->labelSize + 14;

        $rows = max(count($block['before']), count($block['after']), 1);

        for ($i = 0; $i < $rows; $i++) {
            $before = $block['before'][$i] ?? null;
            $after = $block['after'][$i] ?? null;

            if ($before !== null) {
                $this->drawPhoto($before, $contentX + (int) (($columnWidth - $before['w']) / 2), $cursor);
            }

            if ($after !== null) {
                $this->drawPhoto($after, $contentX + $columnWidth + $this->gap + (int) (($columnWidth - $after['w']) / 2), $cursor);
            }

            $cursor += max($before['h'] ?? 0, $after['h'] ?? 0) + $this->rowGap;
        }
    }

    /**
     * @param  array{bytes: string, w: int, h: int}  $photo
     */
    protected function drawPhoto(array $photo, int $x, int $y): void
    {
        $image = @imagecreatefromstring($photo['bytes']);

        if ($image === false || $image === null) {
            return;
        }

        imagecopy($this->canvas, $image, $x, $y, 0, 0, $photo['w'], $photo['h']);

        imagedestroy($image);
    }

    protected function drawText(int $x, int $y, string $text, string $font, int $size, int $color): void
    {
        if ($text === '') {
            return;
        }

        imagettftext($this->canvas, $size, 0, $x, $y + $size, $color, $font, $text);
    }

    protected function textWidth(string $text, string $font, int $size): int
    {
        if ($text === '') {
            return 0;
        }

        $box = imagettfbbox($size, 0, $font, $text);

        return (int) abs($box[2] - $box[0]);
    }

    /**
     * @return array<int, string>
     */
    protected function wrapLines(string $text, string $font, int $size, int $maxWidth): array
    {
        $text = trim($text);

        if ($text === '') {
            return [''];
        }

        $words = preg_split('/\s+/u', $text) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;

            if ($current === '' || $this->textWidth($candidate, $font, $size) <= $maxWidth) {
                $current = $candidate;
            } else {
                $lines[] = $current;
                $current = $word;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines ?: [''];
    }
}
