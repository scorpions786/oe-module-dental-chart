<?php

/**
 * Service layer for interactive SVG/JSON FDI Dental Chart.
 *
 * Validates every tooth code against the permanent FDI dentition (11-48)
 * and every status against an explicit allowlist before persisting JSON.
 *
 * @package   OpenEMR
 * @link      https://www.open-emr.org
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\DentalChart\Services;

use DateTimeImmutable;
use InvalidArgumentException;
use OpenEMR\Common\Database\QueryUtils;

class DentalChartService
{
    /** @var array<int, string> Upper arch FDI tooth codes (right to left) */
    public const UPPER_TEETH = [
        '18', '17', '16', '15', '14', '13', '12', '11',
        '21', '22', '23', '24', '25', '26', '27', '28',
    ];

    /** @var array<int, string> Lower arch FDI tooth codes (right to left) */
    public const LOWER_TEETH = [
        '48', '47', '46', '45', '44', '43', '42', '41',
        '31', '32', '33', '34', '35', '36', '37', '38',
    ];

    /** @var array<string, array{label: string, color: string}> */
    public const STATUSES = [
        'healthy' => ['label' => 'Healthy', 'color' => '#ffffff'],
        'caries' => ['label' => 'Caries', 'color' => '#e55353'],
        'filling' => ['label' => 'Filling / Restoration', 'color' => '#3399ff'],
        'crown' => ['label' => 'Crown', 'color' => '#f9b115'],
        'root_canal' => ['label' => 'Root Canal', 'color' => '#9b59b6'],
        'missing' => ['label' => 'Missing / Extracted', 'color' => '#6c757d'],
        'implant' => ['label' => 'Implant', 'color' => '#2eb85c'],
    ];

    /**
     * Validate and normalize a raw teeth JSON payload.
     *
     * @return array<string, array{status: string, note: string}>
     */
    public static function sanitizeTeethJson(string $rawJson): array
    {
        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            return [];
        }

        $allowedTeeth = array_merge(self::UPPER_TEETH, self::LOWER_TEETH);
        $allowedStatuses = array_keys(self::STATUSES);
        $clean = [];

        foreach ($decoded as $tooth => $entry) {
            $toothKey = (string)$tooth;
            if (!in_array($toothKey, $allowedTeeth, true) || !is_array($entry)) {
                continue;
            }
            $status = (string)($entry['status'] ?? 'healthy');
            if (!in_array($status, $allowedStatuses, true)) {
                $status = 'healthy';
            }
            $note = substr(trim((string)($entry['note'] ?? '')), 0, 500);
            if ($status !== 'healthy' || $note !== '') {
                $clean[$toothKey] = [
                    'status' => $status,
                    'note' => $note,
                ];
            }
        }

        return $clean;
    }

    public static function validateDate(string $date): string
    {
        $trimmed = trim($date);
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $trimmed);
        if ($dt === false || $dt->format('Y-m-d') !== $trimmed) {
            throw new InvalidArgumentException('Invalid date format. Expected YYYY-MM-DD.');
        }

        return $dt->format('Y-m-d');
    }

    public function saveChart(
        int $pid,
        int $encounter,
        int $userId,
        string $chartDate,
        string $rawTeethJson,
        string $generalNotes,
        int $id = 0
    ): int {
        if ($pid <= 0) {
            throw new InvalidArgumentException('A valid patient must be selected.');
        }

        $validDate = self::validateDate($chartDate);
        $cleanTeeth = self::sanitizeTeethJson($rawTeethJson);
        $teethJson = json_encode($cleanTeeth, JSON_THROW_ON_ERROR);
        $notes = trim($generalNotes);

        if ($id === 0) {
            return (int)QueryUtils::sqlInsert(
                'INSERT INTO `form_oe_dental_chart`
                    (`pid`, `encounter`, `user_id`, `activity`, `chart_date`, `teeth_json`, `general_notes`)
                 VALUES (?, ?, ?, 1, ?, ?, ?)',
                [$pid, max(0, $encounter), $userId, $validDate, $teethJson, $notes]
            );
        }

        QueryUtils::sqlStatementThrowException(
            'UPDATE `form_oe_dental_chart`
             SET `chart_date` = ?, `teeth_json` = ?, `general_notes` = ?
             WHERE `id` = ? AND `pid` = ?',
            [$validDate, $teethJson, $notes, $id, $pid]
        );

        return $id;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByPatient(int $pid): array
    {
        if ($pid <= 0) {
            return [];
        }

        $rows = QueryUtils::fetchRecords(
            'SELECT * FROM `form_oe_dental_chart`
             WHERE `pid` = ? AND `activity` = 1
             ORDER BY `chart_date` DESC, `id` DESC',
            [$pid]
        );

        foreach ($rows as &$row) {
            $row['teeth'] = self::sanitizeTeethJson((string)($row['teeth_json'] ?? '{}'));
        }
        unset($row);

        return $rows;
    }
}
