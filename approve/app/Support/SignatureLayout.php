<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

class SignatureLayout
{
    public const COLUMNS = [2, 3];

    /**
     * Build signature rows for dokumen/cetak.blade.php.
     *
     * Each cell is one of:
     *  - ['t' => 'atasan', 'm' => User]
     *  - ['t' => 'pengaju']
     *  - ['t' => 'direktur']
     *  - null (empty slot)
     *
     * @param  Collection<int, User>  $approvedAtasan
     * @param  array{columns?: int|string|null, order?: array<int, string>|null}  $options
     * @return array<int, array<int, array{t: string, m?: User}|null>>
     */
    public static function rows(Collection $approvedAtasan, array $options = []): array
    {
        $columns = in_array((int) ($options['columns'] ?? 0), self::COLUMNS, true)
            ? (int) $options['columns']
            : 3;

        $cells = self::cells($approvedAtasan);

        $order = $options['order'] ?? null;
        if (is_array($order) && self::orderMatches(array_keys($cells), $order)) {
            $signCells = array_map(fn (string $key) => $cells[$key], array_values($order));

            return self::chunk($signCells, $columns);
        }

        return self::defaultRows($approvedAtasan);
    }

    /**
     * All expected signer keys for a pengajuan: atasan:{id} per approved
     * atasan, plus 'pengaju' and 'direktur'.
     *
     * @param  Collection<int, User>  $approvedAtasan
     * @return array<int, string>
     */
    public static function signerKeys(Collection $approvedAtasan): array
    {
        return $approvedAtasan
            ->map(fn ($atasan) => 'atasan:'.$atasan->id)
            ->merge(['pengaju', 'direktur'])
            ->all();
    }

    /**
     * Validate positions payload matches expected signer keys and coords are in range.
     *
     * @param  array<int, string>  $expectedKeys
     * @param  array<string, array{x: int|float, y: int|float}>|null  $positions
     */
    public static function positionsMatch(array $expectedKeys, ?array $positions): bool
    {
        if (! is_array($positions) || $positions === []) {
            return false;
        }

        $actualKeys = array_keys($positions);
        sort($expectedKeys);
        sort($actualKeys);
        if ($expectedKeys !== $actualKeys) {
            return false;
        }

        foreach ($positions as $coord) {
            if (! is_array($coord) || ! isset($coord['x'], $coord['y'])) {
                return false;
            }
            $x = (float) $coord['x'];
            $y = (float) $coord['y'];
            if ($x < 0 || $x > 100 || $y < 0 || $y > 100) {
                return false;
            }
        }

        return true;
    }

    /**
     * Build absolute-positioned cells for free-form tanda tangan layout.
     *
     * @param  Collection<int, User>  $approvedAtasan
     * @param  array<string, array{x: int|float, y: int|float}>  $positions
     * @return array<int, array{key: string, t: string, m?: User, x: float, y: float}>
     */
    public static function absoluteCells(Collection $approvedAtasan, array $positions): array
    {
        $cells = self::cells($approvedAtasan);
        $result = [];
        foreach ($positions as $key => $coord) {
            $cell = $cells[$key] ?? null;
            if (! $cell) {
                continue;
            }
            $result[] = [
                'key' => $key,
                't' => $cell['t'],
                'm' => $cell['m'] ?? null,
                'x' => (float) $coord['x'],
                'y' => (float) $coord['y'],
            ];
        }

        return $result;
    }

    /**
     * @param  Collection<int, User>  $approvedAtasan
     * @return array<string, array{t: string, m?: User}>
     */
    private static function cells(Collection $approvedAtasan): array
    {
        $cells = [];
        foreach ($approvedAtasan as $atasan) {
            $cells['atasan:'.$atasan->id] = ['t' => 'atasan', 'm' => $atasan];
        }
        $cells['pengaju'] = ['t' => 'pengaju'];
        $cells['direktur'] = ['t' => 'direktur'];

        return $cells;
    }

    /**
     * @param  array<int, string>  $expected
     * @param  mixed  $order
     */
    private static function orderMatches(array $expected, $order): bool
    {
        if (! is_array($order)) {
            return false;
        }

        $actual = array_values(array_filter($order, 'is_string'));
        if (count($actual) !== count($order)) {
            return false;
        }

        sort($expected);
        $sorted = $actual;
        sort($sorted);

        return $expected === $sorted;
    }

    /**
     * Legacy default arrangement (identical to the original blade logic):
     * atasan[0], atasan[1], pengaju on row one; remaining atasan follow;
     * direktur takes the last slot of the final row (or a centered new row).
     *
     * @param  Collection<int, User>  $approvedAtasan
     * @return array<int, array<int, array{t: string, m?: User}|null>>
     */
    private static function defaultRows(Collection $approvedAtasan): array
    {
        $signCells = [];
        $signCells[] = $approvedAtasan->get(0) ? ['t' => 'atasan', 'm' => $approvedAtasan[0]] : null;
        $signCells[] = $approvedAtasan->get(1) ? ['t' => 'atasan', 'm' => $approvedAtasan[1]] : null;
        $signCells[] = ['t' => 'pengaju'];

        foreach ($approvedAtasan->slice(2) as $atasan) {
            $signCells[] = ['t' => 'atasan', 'm' => $atasan];
        }

        $signRows = array_chunk($signCells, 3);
        $lastRowIndex = count($signRows) - 1;
        $lastRow = $signRows[$lastRowIndex];

        if (count($lastRow) === 3) {
            $signRows[] = [null, ['t' => 'direktur'], null];
        } else {
            $lastRow[2] = ['t' => 'direktur'];
            $signRows[$lastRowIndex] = array_pad($lastRow, 3, null);
        }

        return $signRows;
    }

    /**
     * @param  array<int, array{t: string, m?: User}|null>  $cells
     * @return array<int, array<int, array{t: string, m?: User}|null>>
     */
    private static function chunk(array $cells, int $columns): array
    {
        return array_map(
            fn (array $row) => array_pad($row, $columns, null),
            array_chunk($cells, $columns)
        );
    }
}
