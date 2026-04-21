<?php

namespace App\Http\Controllers;

use App\Http\Requests\Address\StoreAddressRequest;
use App\Http\Requests\Address\UpdateAddressRequest;
use App\Models\Address;
use App\Services\AddressService;
use Illuminate\Http\Request;
use RuntimeException;

class AddressController extends Controller
{
    public function __construct(private readonly AddressService $addressService) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Address::class);

        $addresses = $this->addressService->listByUser($request->user()->id);

        return view('enderecos.index', compact('addresses'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Address::class);

        return view('enderecos.create');
    }

    public function store(StoreAddressRequest $request)
    {
        $this->authorize('create', Address::class);

        $data = $request->validated();
        $phoneDigits = $this->onlyDigits((string) ($data['phone'] ?? ''));
        $isAlternative = (bool) ($data['is_alternative'] ?? false);
        $isPreferred = ! $isAlternative && (bool) ($data['is_preferred'] ?? true);

        try {
            Address::query()->getConnection()->transaction(function () use ($request, $data, $phoneDigits, $isAlternative, $isPreferred) {
                if ($isPreferred && $phoneDigits !== '') {
                    Address::query()
                        ->where('organization_id', $request->user()->organization_id)
                        ->where('unit_id', $request->user()->unit_id)
                        ->where('phone_digits', $phoneDigits)
                        ->update(['is_preferred' => false]);
                }

                $this->addressService->create(array_merge($data, [
                    'organization_id' => $request->user()->organization_id,
                    'unit_id' => $request->user()->unit_id,
                    'phone_digits' => $phoneDigits,
                    'is_alternative' => $isAlternative,
                    'is_preferred' => $isPreferred,
                ]));
            });
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'cep' => $exception->getMessage(),
            ])->withInput();
        }

        return redirect()->route('enderecos.index')
            ->with('success', 'Endereço cadastrado com sucesso!');
    }

    public function edit(Request $request, Address $endereco)
    {
        $this->authorize('view', $endereco);

        return view('enderecos.edit', ['address' => $endereco]);
    }

    public function update(UpdateAddressRequest $request, Address $endereco)
    {
        $this->authorize('update', $endereco);

        $data = $request->validated();
        $phoneDigits = $this->onlyDigits((string) ($data['phone'] ?? ''));
        $isAlternative = (bool) ($data['is_alternative'] ?? false);
        $isPreferred = ! $isAlternative && (bool) ($data['is_preferred'] ?? true);

        try {
            Address::query()->getConnection()->transaction(function () use ($request, $endereco, $data, $phoneDigits, $isAlternative, $isPreferred) {
                if ($isPreferred && $phoneDigits !== '') {
                    Address::query()
                        ->where('organization_id', $request->user()->organization_id)
                        ->where('unit_id', $request->user()->unit_id)
                        ->where('phone_digits', $phoneDigits)
                        ->whereKeyNot($endereco->id)
                        ->update(['is_preferred' => false]);
                }

                $this->addressService->update($endereco, array_merge($data, [
                    'phone_digits' => $phoneDigits,
                    'is_alternative' => $isAlternative,
                    'is_preferred' => $isPreferred,
                ]));
            });
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'cep' => $exception->getMessage(),
            ])->withInput();
        }

        return redirect()->route('enderecos.index')->with('success', 'Endereço atualizado!');
    }

    public function destroy(Request $request, Address $endereco)
    {
        $this->authorize('delete', $endereco);

        $this->addressService->delete($endereco);

        return redirect()->route('enderecos.index')->with('success', 'Endereço excluído.');
    }

    private function onlyDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }
}
