<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Product;
use App\Services\AdminProductService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    public function __construct(private readonly AdminProductService $adminProductService)
    {
    }

    public function index(Request $request, TenantContext $tenantContext)
    {
        $q = $request->string('q')->toString();
        $active = $request->input('active');
        $stock = $request->input('stock');

        $products = $this->adminProductService->list([
            'q' => $q,
            'active' => $active,
            'stock' => $stock,
        ], $tenantContext->organizationId(), $tenantContext->unitId());

        return view('adm.produtos.index', compact('products', 'q', 'active', 'stock'));
    }

    public function create()
    {
        return view('adm.produtos.create');
    }

    public function store(StoreProductRequest $request, TenantContext $tenantContext)
    {
        $data = $request->validated();

        try {
            $product = $this->adminProductService->create(
                $data,
                $request->file('image'),
                $tenantContext->organizationId(),
                $tenantContext->unitId()
            );

            return redirect()
                ->route('adm.produtos.edit', $product)
                ->with('success', "Produto {$product->name} criado com sucesso!");
        } catch (\Throwable $e) {
            Log::error('Erro ao criar produto', ['error' => $e->getMessage()]);
            return back()
                ->with('error', 'Não foi possível criar o produto. Tente novamente.')
                ->withInput();
        }
    }

    public function edit(Product $produto)
    {
        return view('adm.produtos.edit', ['product' => $produto]);
    }

    public function update(UpdateProductRequest $request, Product $produto, TenantContext $tenantContext)
    {
        $data = $request->validated();

        try {
            $this->adminProductService->update(
                $produto,
                $data,
                $request->file('image'),
                $tenantContext->organizationId(),
                $tenantContext->unitId()
            );

            return redirect()
                ->route('adm.produtos.edit', $produto)
                ->with('success', 'Produto atualizado com sucesso!');
        } catch (\Throwable $e) {
            Log::error('Erro ao atualizar produto', ['product_id' => $produto->id, 'error' => $e->getMessage()]);
            return back()
                ->with('error', 'Não foi possível atualizar o produto. Tente novamente.')
                ->withInput();
        }
    }

    public function destroy(Product $produto, TenantContext $tenantContext)
    {
        try {
            $this->adminProductService->delete(
                $produto,
                $tenantContext->organizationId(),
                $tenantContext->unitId()
            );

            return redirect()
                ->route('adm.produtos.index')
                ->with('success', 'Produto removido com sucesso.');
        } catch (\Throwable $e) {
            Log::error('Erro ao remover produto', ['product_id' => $produto->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Não foi possível remover o produto.');
        }
    }
}
