<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\Unit;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReleaseInactiveTenantSlugsCommand extends Command
{
    protected $signature = 'tenants:release-inactive-slugs {--days=30 : Dias de inatividade antes de liberar o slug}';

    protected $description = 'Libera slugs de organizacoes/unidades inativas apos periodo de carencia';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = Carbon::now()->subDays($days);

        $organizations = Organization::query()
            ->where('active', false)
            ->whereNotNull('deactivated_at')
            ->whereNull('slug_released_at')
            ->where('deactivated_at', '<=', $cutoff)
            ->get();

        if ($organizations->isEmpty()) {
            $this->info('Nenhuma organizacao elegivel para liberar slug.');
            return self::SUCCESS;
        }

        $releasedOrganizations = 0;
        $releasedUnits = 0;

        foreach ($organizations as $organization) {
            DB::transaction(function () use ($organization, &$releasedOrganizations, &$releasedUnits): void {
                $organization->slug = $this->buildArchivedSlug('org', (int) $organization->id);
                $organization->slug_released_at = now();
                $organization->save();
                $releasedOrganizations++;

                $units = Unit::query()
                    ->where('organization_id', (int) $organization->id)
                    ->whereNull('slug_released_at')
                    ->get();

                foreach ($units as $unit) {
                    $unit->slug = $this->buildArchivedSlug('unit', (int) $unit->id);
                    $unit->slug_released_at = now();
                    $unit->save();
                    $releasedUnits++;
                }
            });
        }

        $this->info("Slugs liberados: {$releasedOrganizations} organizacao(oes), {$releasedUnits} unidade(s).");

        return self::SUCCESS;
    }

    private function buildArchivedSlug(string $prefix, int $id): string
    {
        return sprintf('inativo-%s-%d-%s', $prefix, $id, now()->format('YmdHis'));
    }
}
