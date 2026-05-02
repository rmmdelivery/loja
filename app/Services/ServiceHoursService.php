<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;

class ServiceHoursService
{
    private const DAY_MAP = [
        0 => 'domingo',
        1 => 'segunda',
        2 => 'terca',
        3 => 'quarta',
        4 => 'quinta',
        5 => 'sexta',
        6 => 'sabado',
    ];

    private const DAY_LABELS = [
        'segunda' => 'Seg',
        'terca'   => 'Ter',
        'quarta'  => 'Qua',
        'quinta'  => 'Qui',
        'sexta'   => 'Sex',
        'sabado'  => 'Sáb',
        'domingo' => 'Dom',
    ];

    private const DAY_LABELS_FULL = [
        'segunda' => 'Segunda',
        'terca'   => 'Terça',
        'quarta'  => 'Quarta',
        'quinta'  => 'Quinta',
        'sexta'   => 'Sexta',
        'sabado'  => 'Sábado',
        'domingo' => 'Domingo',
    ];

    public function isOpen(TenantContext $context): bool
    {
        $hours = $this->getHours($context);

        if (empty($hours)) {
            return false;
        }

        $now    = Carbon::now();
        $dayKey = self::DAY_MAP[$now->dayOfWeek];
        $today  = $hours[$dayKey] ?? null;

        if (!$today || empty($today['enabled'])) {
            return false;
        }

        $startTime = $this->normalizeTime($today['start'] ?? null);
        $endTime = $this->normalizeTime($today['end'] ?? null);

        if ($startTime === null || $endTime === null) {
            return false;
        }

        $start = Carbon::createFromFormat('H:i', $startTime)->setDateFrom($now);
        $end   = Carbon::createFromFormat('H:i', $endTime)->setDateFrom($now);

        // Horário que cruza meia-noite (ex.: 22:00 – 02:00)
        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return $now->between($start, $end);
    }

    public function getScheduleSummary(TenantContext $context): string
    {
        $hours = $this->getHours($context);

        if (empty($hours)) {
            return 'Horário de atendimento não configurado.';
        }

        $active = [];
        foreach ($hours as $dayKey => $day) {
            if (!empty($day['enabled'])) {
                $label   = self::DAY_LABELS[$dayKey] ?? $dayKey;
                $active[] = $label . ' ' . substr($day['start'], 0, 5) . '–' . substr($day['end'], 0, 5);
            }
        }

        if (empty($active)) {
            return 'Nenhum horário de atendimento habilitado.';
        }

        return implode('  ·  ', $active);
    }

    public function getNextOpeningLabel(TenantContext $context): string
    {
        $hours = $this->getHours($context);

        if (empty($hours)) {
            return 'Reabriremos hoje às 18:00';
        }

        $now = Carbon::now();
        $todayKey = self::DAY_MAP[$now->dayOfWeek];
        $today = $hours[$todayKey] ?? null;

        $todayStartTime = is_array($today) ? $this->normalizeTime($today['start'] ?? null) : null;
        if (is_array($today) && !empty($today['enabled']) && $todayStartTime !== null) {
            $todayStart = Carbon::createFromFormat('H:i', $todayStartTime)->setDateFrom($now);

            if ($now->lessThan($todayStart)) {
                return 'Reabriremos hoje às ' . $todayStart->format('H:i');
            }
        }

        for ($offset = 1; $offset <= 7; $offset++) {
            $candidateDate = $now->copy()->addDays($offset);
            $candidateKey = self::DAY_MAP[$candidateDate->dayOfWeek];
            $candidate = $hours[$candidateKey] ?? null;

            if (
                is_array($candidate)
                && !empty($candidate['enabled'])
                && $this->normalizeTime($candidate['start'] ?? null) !== null
            ) {
                $time = (string) $this->normalizeTime($candidate['start'] ?? null);

                if ($offset === 1) {
                    return 'Reabriremos amanhã às ' . $time;
                }

                $dayLabel = self::DAY_LABELS_FULL[$candidateKey] ?? $candidateKey;
                $dateLabel = $candidateDate->format('d/m');

                return 'Reabriremos em ' . $dayLabel . ' (' . $dateLabel . ') às ' . $time;
            }
        }

        return 'Reabriremos hoje às 18:00';
    }

    private function isValidTime(mixed $time): bool
    {
        return $this->normalizeTime($time) !== null;
    }

    private function normalizeTime(mixed $time): ?string
    {
        if (!is_string($time)) {
            return null;
        }

        $value = trim($time);

        if (preg_match('/^\d{2}:\d{2}$/', $value) === 1) {
            return $value;
        }

        if (preg_match('/^(\d{2}:\d{2}):\d{2}$/', $value, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private function getHours(TenantContext $context): array
    {
        $key   = sprintf('tenant.%d.unit.%d.delivery.service_hours', $context->organizationId(), $context->unitId());
        $value = PlatformSetting::getValue($key);

        if (!$value) {
            return [];
        }

        return json_decode($value, true) ?: [];
    }
}
