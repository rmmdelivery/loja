<?php

namespace App\Services;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManagerUnitService
{
    public function __construct(private readonly GeocodingService $geocodingService) {}

    public function listBranches(User $actor): Collection
    {
        return Unit::query()
            ->where('organization_id', $actor->organization_id)
            ->orderByDesc('is_headquarters')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param array{unit_name:string,unit_slug:string} $data
     */
    public function createBranch(User $actor, array $data): Unit
    {
        // Verificar trial pela unit HQ da organização
        $hqUnit = Unit::query()
            ->where('organization_id', (int) $actor->organization_id)
            ->where('is_headquarters', true)
            ->firstOrFail();

        if (! $hqUnit->slug_customized) {
            throw ValidationException::withMessages([
                'unit_name' => 'Defina o slug da Matriz antes de criar filiais. Acesse "Editar" na Matriz e salve um slug personalizado.',
            ]);
        }

        if ($hqUnit->isTrialExpired()) {
            throw ValidationException::withMessages([
                'unit_name' => 'Nao e possivel criar filial: o periodo de teste foi encerrado para esta organizacao.',
            ]);
        }

        $firstInternalUser = User::query()
            ->where('organization_id', (int) $actor->organization_id)
            ->whereIn('role', [User::ROLE_GERENTE, User::ROLE_ADM, User::ROLE_DESENVOLVEDOR])
            ->orderBy('id')
            ->first();

        if (! $firstInternalUser || ! $firstInternalUser->active || $firstInternalUser->deactivated_at !== null) {
            throw ValidationException::withMessages([
                'unit_name' => 'Nao foi possivel validar o primeiro usuario gestor da unidade para liberar nova filial.',
            ]);
        }

        $suffix = Str::slug((string) ($data['unit_slug'] ?? ''), '');
        if (Str::startsWith($suffix, $hqUnit->slug)) {
            $suffix = Str::after($suffix, $hqUnit->slug);
        }
        $fullSlug = $hqUnit->slug . $suffix;

        if (Unit::query()->where('slug', $fullSlug)->exists()) {
            throw ValidationException::withMessages([
                'unit_slug' => 'Este slug já está em uso por outra filial.',
            ]);
        }

        return Unit::query()->create([
            'organization_id' => $actor->organization_id,
            'name'            => trim($data['unit_name']),
            'slug'            => $fullSlug,
            'is_headquarters' => false,
            'active'          => true,
        ]);
    }

    /**
     * @param array{unit_name:string} $data
     */
    public function updateBranch(User $actor, Unit $unit, array $data): Unit
    {
        abort_unless((int) $unit->organization_id === (int) $actor->organization_id, 403);

        if ($unit->is_headquarters) {
            $newSlug = Str::slug((string) ($data['unit_slug'] ?? ''), '');

            if ($newSlug === '') {
                throw ValidationException::withMessages([
                    'unit_slug' => 'O slug da Matriz não pode ficar vazio.',
                ]);
            }

            $hasBranches = Unit::query()
                ->where('organization_id', (int) $actor->organization_id)
                ->where('is_headquarters', false)
                ->exists();

            if ($hasBranches && $newSlug !== $unit->slug) {
                throw ValidationException::withMessages([
                    'unit_slug' => 'Não é possível alterar o slug da Matriz pois já existem filiais cadastradas.',
                ]);
            }

            if (Unit::query()->where('slug', $newSlug)->whereKeyNot($unit->id)->exists()) {
                throw ValidationException::withMessages([
                    'unit_slug' => 'Este slug já está em uso por outra unidade.',
                ]);
            }

            $unit->update([
                'slug'            => $newSlug,
                'slug_customized' => true,
            ]);

            return $unit->fresh();
        }

        $hqUnit = Unit::query()
            ->where('organization_id', (int) $actor->organization_id)
            ->where('is_headquarters', true)
            ->firstOrFail();

        $suffix = Str::slug((string) ($data['unit_slug'] ?? ''), '');
        if (Str::startsWith($suffix, $hqUnit->slug)) {
            $suffix = Str::after($suffix, $hqUnit->slug);
        }
        $fullSlug = $hqUnit->slug . $suffix;

        if (Unit::query()->where('slug', $fullSlug)->whereKeyNot($unit->id)->exists()) {
            throw ValidationException::withMessages([
                'unit_slug' => 'Este slug já está em uso por outra filial.',
            ]);
        }

        $unit->update([
            'name' => trim((string) ($data['unit_name'] ?? '')),
            'slug' => $fullSlug,
        ]);

        return $unit->fresh();
    }

    public function deleteBranch(User $actor, Unit $unit): void
    {
        abort_unless((int) $unit->organization_id === (int) $actor->organization_id, 403);

        if ($unit->is_headquarters) {
            throw ValidationException::withMessages([
                'unit_slug' => 'A Matriz nao pode ser excluida.',
            ]);
        }

        $unit->delete();
    }
}
