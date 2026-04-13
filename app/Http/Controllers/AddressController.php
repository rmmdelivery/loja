<?php

namespace App\Http\Controllers;

use App\Http\Requests\Address\StoreAddressRequest;
use App\Http\Requests\Address\UpdateAddressRequest;
use App\Models\Address;
use App\Services\AddressService;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function __construct(private readonly AddressService $addressService)
    {
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Address::class);

        $addresses = $this->addressService->listByUser($request->user()->id);

        return view('enderecos.index', compact('addresses'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Address::class);

        $existing = $this->addressService->firstByUser($request->user()->id);
        if ($existing) {
            return redirect()->route('enderecos.edit', $existing)
                ->with('status', 'Você já possui um endereço. Edite-o abaixo.');
        }

        return view('enderecos.create');
    }

    public function store(StoreAddressRequest $request)
    {
        $this->authorize('create', Address::class);

        $userId = $request->user()->id;
        $data = $request->validated();

        // impede duplicidade (em caso de corrida)
        if (Address::where('user_id', $userId)->exists()) {
            return redirect()->route('enderecos.index')
                ->with('error', 'Você já possui um endereço cadastrado.');
        }

        $this->addressService->create($data);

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

        $this->addressService->update($endereco, $request->validated());

        return redirect()->route('enderecos.index')->with('success', 'Endereço atualizado!');
    }

    public function destroy(Request $request, Address $endereco)
    {
        $this->authorize('delete', $endereco);

        $this->addressService->delete($endereco);

        return redirect()->route('enderecos.index')->with('success', 'Endereço excluído.');
    }
}
