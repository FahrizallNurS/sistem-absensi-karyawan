<?php

namespace App\Support\Dashboard;

/**
 * Mengubah deret data kehadiran menjadi data siap-render untuk grafik garis SVG
 * (koordinat, kurva halus, grid, kolom hover, dan ringkasan).
 *
 * Kelas ini murni (tanpa query/Livewire) sehingga mudah diuji.
 */
final class AttendanceChartBuilder
{
    private const WIDTH = 720;

    private const HEIGHT = 236;

    private const PLOT_LEFT = 44;

    private const PLOT_RIGHT = 696;

    private const PLOT_TOP = 16;

    private const PLOT_BOTTOM = 192;

    private const GRID_INTERVALS = 4;

    private const MAX_VISIBLE_LABELS = 8;

    /** Di atas rasio lebar ini tooltip pindah ke sisi kiri garis bidik. */
    private const TOOLTIP_FLIP_RATIO = 0.62;

    /**
     * @param  array{labels: list<string>, hadir: list<int>, tidak: list<int>, description?: string}  $series
     * @return array<string, mixed>|null null bila deret kosong atau panjangnya tidak konsisten
     */
    public function build(array $series, bool $cumulative): ?array
    {
        $labels = array_values($series['labels'] ?? []);
        $present = $this->normalize($series['hadir'] ?? []);
        $absent = $this->normalize($series['tidak'] ?? []);
        $count = count($labels);

        if ($count === 0 || $count !== count($present) || $count !== count($absent)) {
            return null;
        }

        $tickStep = max(1, (int) ceil(max(1, ...$present, ...$absent) / self::GRID_INTERVALS));
        $yMax = $tickStep * self::GRID_INTERVALS;

        $xs = $this->xPositions($count);
        $presentPoints = $this->points($xs, $present, $yMax);
        $absentPoints = $this->points($xs, $absent, $yMax);
        $presentPath = $this->smoothPath($presentPoints);

        return [
            'description' => (string) ($series['description'] ?? ''),
            'width' => self::WIDTH,
            'height' => self::HEIGHT,
            'plot' => [
                'left' => self::PLOT_LEFT,
                'right' => self::PLOT_RIGHT,
                'top' => self::PLOT_TOP,
                'bottom' => self::PLOT_BOTTOM,
                'height' => self::PLOT_BOTTOM - self::PLOT_TOP,
            ],
            'grid' => $this->grid($tickStep, $yMax),
            'columns' => $this->columns($labels, $xs, $present, $absent, $presentPoints, $absentPoints),
            'present_path' => $presentPath,
            'absent_path' => $this->smoothPath($absentPoints),
            'area_path' => $count > 1 ? $this->areaPath($presentPath, $presentPoints) : '',
            'summary' => $this->summary($present, $absent, $cumulative),
        ];
    }

    /**
     * @param  array<int, mixed>  $values
     * @return list<int>
     */
    private function normalize(array $values): array
    {
        return array_map(static fn ($value): int => max(0, (int) $value), array_values($values));
    }

    /** @return list<float> */
    private function xPositions(int $count): array
    {
        if ($count === 1) {
            return [(self::PLOT_LEFT + self::PLOT_RIGHT) / 2];
        }

        $step = (self::PLOT_RIGHT - self::PLOT_LEFT) / ($count - 1);

        return array_map(static fn (int $index): float => self::PLOT_LEFT + $index * $step, range(0, $count - 1));
    }

    /**
     * @param  list<float>  $xs
     * @param  list<int>  $values
     * @return list<array{x: float, y: float}>
     */
    private function points(array $xs, array $values, int $yMax): array
    {
        $plotHeight = self::PLOT_BOTTOM - self::PLOT_TOP;

        return array_map(
            static fn (float $x, int $value): array => [
                'x' => $x,
                'y' => self::PLOT_BOTTOM - ($value / $yMax) * $plotHeight,
            ],
            $xs,
            $values,
        );
    }

    /** @return list<array{value: int, y: float}> */
    private function grid(int $tickStep, int $yMax): array
    {
        $plotHeight = self::PLOT_BOTTOM - self::PLOT_TOP;
        $grid = [];

        for ($tick = 0; $tick <= self::GRID_INTERVALS; $tick++) {
            $grid[] = [
                'value' => $yMax - $tick * $tickStep,
                'y' => round(self::PLOT_TOP + ($plotHeight / self::GRID_INTERVALS) * $tick, 2),
            ];
        }

        return $grid;
    }

    /**
     * @param  list<string>  $labels
     * @param  list<float>  $xs
     * @param  list<int>  $present
     * @param  list<int>  $absent
     * @param  list<array{x: float, y: float}>  $presentPoints
     * @param  list<array{x: float, y: float}>  $absentPoints
     * @return list<array<string, mixed>>
     */
    private function columns(array $labels, array $xs, array $present, array $absent, array $presentPoints, array $absentPoints): array
    {
        $count = count($labels);
        $labelEvery = max(1, (int) ceil($count / self::MAX_VISIBLE_LABELS));
        $halfStep = $count > 1 ? (self::PLOT_RIGHT - self::PLOT_LEFT) / ($count - 1) / 2 : (self::PLOT_RIGHT - self::PLOT_LEFT) / 2;
        $columns = [];

        foreach ($labels as $index => $label) {
            $hitLeft = max(self::PLOT_LEFT, $xs[$index] - $halfStep);
            $hitRight = min(self::PLOT_RIGHT, $xs[$index] + $halfStep);

            $columns[] = [
                'index' => $index,
                'label' => $label,
                'present' => $present[$index],
                'absent' => $absent[$index],
                'x' => round($xs[$index], 2),
                'x_pct' => round($xs[$index] / self::WIDTH * 100, 3),
                // Tooltip ditaruh di samping garis bidik agar tidak menutupi titik yang di-hover.
                'tooltip_side' => $xs[$index] / self::WIDTH > self::TOOLTIP_FLIP_RATIO ? 'left' : 'right',
                'y_present' => round($presentPoints[$index]['y'], 2),
                'y_absent' => round($absentPoints[$index]['y'], 2),
                // Label diberi jarak seragam dihitung dari titik terakhir, supaya titik terakhir selalu berlabel.
                'show_label' => (($count - 1 - $index) % $labelEvery) === 0,
                'hit_x' => round($hitLeft, 2),
                'hit_width' => round($hitRight - $hitLeft, 2),
            ];
        }

        return $columns;
    }

    /** @param list<array{x: float, y: float}> $points */
    private function smoothPath(array $points): string
    {
        $count = count($points);

        if ($count === 0) {
            return '';
        }

        $path = 'M'.$this->num($points[0]['x']).','.$this->num($points[0]['y']);

        if ($count === 1) {
            return $path;
        }

        $slopes = $this->monotoneSlopes($points);

        for ($i = 0; $i < $count - 1; $i++) {
            $third = ($points[$i + 1]['x'] - $points[$i]['x']) / 3;

            $path .= sprintf(
                ' C%s,%s %s,%s %s,%s',
                $this->num($points[$i]['x'] + $third),
                $this->num($points[$i]['y'] + $slopes[$i] * $third),
                $this->num($points[$i + 1]['x'] - $third),
                $this->num($points[$i + 1]['y'] - $slopes[$i + 1] * $third),
                $this->num($points[$i + 1]['x']),
                $this->num($points[$i + 1]['y']),
            );
        }

        return $path;
    }

    /**
     * Kemiringan kurva monoton (Fritsch–Carlson) agar kurva halus tanpa
     * "overshoot" yang menembus bawah nol atau melewati nilai maksimum.
     *
     * @param  list<array{x: float, y: float}>  $points
     * @return list<float>
     */
    private function monotoneSlopes(array $points): array
    {
        $count = count($points);
        $secants = [];

        for ($k = 0; $k < $count - 1; $k++) {
            $secants[$k] = ($points[$k + 1]['y'] - $points[$k]['y']) / ($points[$k + 1]['x'] - $points[$k]['x']);
        }

        $slopes = [$secants[0]];

        for ($k = 1; $k < $count - 1; $k++) {
            $slopes[$k] = $secants[$k - 1] * $secants[$k] <= 0 ? 0.0 : ($secants[$k - 1] + $secants[$k]) / 2;
        }

        $slopes[$count - 1] = $secants[$count - 2];

        for ($k = 0; $k < $count - 1; $k++) {
            if ($secants[$k] == 0.0) {
                $slopes[$k] = $slopes[$k + 1] = 0.0;

                continue;
            }

            $alpha = $slopes[$k] / $secants[$k];
            $beta = $slopes[$k + 1] / $secants[$k];
            $magnitude = $alpha ** 2 + $beta ** 2;

            if ($magnitude > 9) {
                $tau = 3 / sqrt($magnitude);
                $slopes[$k] = $tau * $alpha * $secants[$k];
                $slopes[$k + 1] = $tau * $beta * $secants[$k];
            }
        }

        return $slopes;
    }

    /** @param list<array{x: float, y: float}> $points */
    private function areaPath(string $linePath, array $points): string
    {
        $first = $points[0];
        $last = $points[count($points) - 1];

        return sprintf(
            '%s L%s,%s L%s,%s Z',
            $linePath,
            $this->num($last['x']),
            self::PLOT_BOTTOM,
            $this->num($first['x']),
            self::PLOT_BOTTOM,
        );
    }

    /**
     * @param  list<int>  $present
     * @param  list<int>  $absent
     * @return list<array{key: string, label: string, value: string}>
     */
    private function summary(array $present, array $absent, bool $cumulative): array
    {
        if ($cumulative) {
            $hadir = (float) $present[array_key_last($present)];
            $tidak = (float) $absent[array_key_last($absent)];
            $total = $hadir + $tidak;
            $labels = ['Sudah hadir', 'Belum hadir', 'Tingkat kehadiran'];
        } else {
            $days = count($present);
            $hadir = array_sum($present) / $days;
            $tidak = array_sum($absent) / $days;
            $total = $hadir + $tidak;
            $labels = ['Rata-rata hadir', 'Rata-rata tidak hadir', 'Tingkat kehadiran'];
        }

        $rate = $total > 0 ? (int) round($hadir / $total * 100) : 0;

        return [
            ['key' => 'hadir', 'label' => $labels[0], 'value' => $this->decimal($hadir)],
            ['key' => 'tidak', 'label' => $labels[1], 'value' => $this->decimal($tidak)],
            ['key' => 'rate', 'label' => $labels[2], 'value' => $rate.'%'],
        ];
    }

    private function num(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return $formatted === '-0' ? '0' : $formatted;
    }

    /** Angka gaya Indonesia dengan maksimal satu desimal: 12,5 atau 12. */
    private function decimal(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}