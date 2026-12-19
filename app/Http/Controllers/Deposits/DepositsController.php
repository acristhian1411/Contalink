<?php

namespace App\Http\Controllers\Deposits;

use App\Http\Controllers\ApiController;
use App\Models\Deposit;
use App\Models\DepositProduct;
use App\Models\Persons;
use App\Services\StockService;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DepositsController extends ApiController
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $filters = $request->validate([
                'search' => 'nullable|string|max:100',
                'sort_by' => 'nullable|in:id,deposit_desc,deposit_code',
                'order' => 'nullable|in:asc,desc',
                'per_page' => 'nullable|integer|in:5,10,20,50,100',
            ]);

            $sortBy = $filters['sort_by'] ?? 'deposit_desc';
            $order = $filters['order'] ?? 'asc';

            $deposits = Deposit::query()
                ->leftJoin('persons', 'persons.id', '=', 'deposits.person_id')
                ->select(
                    'deposits.*',
                    'persons.person_fname',
                    'persons.person_lastname'
                )
                ->when($filters['search'] ?? null, function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('deposits.deposit_desc', 'ilike', "%{$search}%")
                            ->orWhere('deposits.deposit_code', 'ilike', "%{$search}%")
                            ->orWhere('persons.person_fname', 'ilike', "%{$search}%")
                            ->orWhere('persons.person_lastname', 'ilike', "%{$search}%");
                    });
                })
                ->orderBy("deposits.{$sortBy}", $order)
                ->paginate($filters['per_page'] ?? 10)
                ->withQueryString();

            return Inertia::render('Deposits/index', [
                'items' => $deposits,
                'filters' => $request->only(['search', 'sort_by', 'order', 'per_page']),
                'staticData' => [
                    'persons' => $this->personsForSelection(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo obtener los datos'], 500);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('Deposits/form', [
            'staticData' => [
                'persons' => $this->personsForSelection(),
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'deposit_desc' => 'required|string|max:255|min:2',
                'deposit_code' => 'nullable|string|max:50',
                'person_id' => 'nullable|integer|exists:persons,id',
                'deposit_is_main' => 'nullable|boolean',
                'deposit_is_active' => 'nullable|boolean',
            ]);

            // Solo un deposito puede ser el principal
            if (!empty($validated['deposit_is_main'])) {
                Deposit::where('deposit_is_main', true)->update(['deposit_is_main' => false]);
            }

            $deposit = Deposit::create($validated);

            if (! $request->wantsJson()) {
                return redirect()->route('deposits.index')->with('success', 'Depósito creado con éxito');
            }

            return response()->json(['message' => 'Registro creado con exito', 'data' => $deposit], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if (! $request->wantsJson()) {
                return back()->withErrors($e->errors());
            }

            return response()->json([
                'error' => $e->getMessage(),
                'message' => 'Los datos no son correctos',
                'details' => method_exists($e, 'errors') ? $e->errors() : null,
            ], 422);
        } catch (\Exception $e) {
            if (! $request->wantsJson()) {
                return back()->withErrors(['general' => $e->getMessage()]);
            }

            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo crear el registro'], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $deposit = Deposit::with('person')->findOrFail($id);

            $stock = DepositProduct::with('product.measurementUnit')
                ->where('deposit_id', $deposit->id)
                ->orderBy('id')
                ->get();

            return Inertia::render('Deposits/show', [
                'deposit' => $deposit,
                'stock' => $stock,
                'audits' => $deposit->audits,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo obtener los datos'], 500);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $deposit = Deposit::with('person')->findOrFail($id);

        return Inertia::render('Deposits/form', [
            'item' => $deposit,
            'edit' => true,
            'staticData' => [
                'persons' => $this->personsForSelection(),
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'deposit_desc' => 'required|string|max:255|min:2',
                'deposit_code' => 'nullable|string|max:50',
                'person_id' => 'nullable|integer|exists:persons,id',
                'deposit_is_main' => 'nullable|boolean',
                'deposit_is_active' => 'nullable|boolean',
            ]);

            if (!empty($validated['deposit_is_main'])) {
                Deposit::where('deposit_is_main', true)
                    ->where('id', '!=', $id)
                    ->update(['deposit_is_main' => false]);
            }

            $deposit = Deposit::findOrFail($id);
            $deposit->update($validated);

            if (! $request->wantsJson()) {
                return redirect()->route('deposits.index')->with('success', 'Depósito actualizado con éxito');
            }

            return response()->json(['message' => 'Registro Actualizado con exito', 'data' => $deposit]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if (! $request->wantsJson()) {
                return back()->withErrors($e->errors());
            }

            return response()->json([
                'error' => $e->getMessage(),
                'message' => 'Los datos no son correctos',
                'details' => method_exists($e, 'errors') ? $e->errors() : null,
            ], 422);
        } catch (\Exception $e) {
            if (! $request->wantsJson()) {
                return back()->withErrors(['general' => $e->getMessage()]);
            }

            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo actualizar el registro'], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id)
    {
        try {
            $deposit = Deposit::findOrFail($id);
            $deposit->delete();

            if (! $request->wantsJson()) {
                return back()->with('success', 'Depósito eliminado con éxito');
            }

            return response()->json(['message' => 'Eliminado con exito']);
        } catch (\Exception $e) {
            if (! $request->wantsJson()) {
                return back()->withErrors(['general' => $e->getMessage()]);
            }

            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo eliminar el registro'], 500);
        }
    }

    /**
     * Stock del deposito.
     */
    public function stock($id)
    {
        try {
            $deposit = Deposit::findOrFail($id);

            $stock = DepositProduct::with('product.measurementUnit')
                ->where('deposit_id', $deposit->id)
                ->get();

            return $this->showOne($stock, null, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo obtener los datos'], 500);
        }
    }

    /**
     * PDF con el stock actual del deposito.
     */
    public function stockPdf($id)
    {
        try {
            $deposit = Deposit::with('person')->findOrFail($id);

            $stock = DepositProduct::with('product.measurementUnit')
                ->where('deposit_id', $deposit->id)
                ->orderBy('id')
                ->get();

            $pdf = PDF::loadView('Deposits.StockReport', [
                'deposit' => $deposit,
                'stock' => $stock,
                'date' => date('Y-m-d'),
            ]);

            return response()->stream(function () use ($pdf) {
                echo $pdf->stream();
            }, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="stock_deposito_' . $deposit->id . '.pdf"',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo generar el reporte'], 500);
        }
    }

    /**
     * Ajusta el stock de un producto en el deposito (carga manual).
     */
    public function adjustStock(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'product_id' => 'required|integer|exists:products,id',
                'dp_quantity' => 'required|numeric|min:0',
            ]);

            $deposit = Deposit::findOrFail($id);

            $product = \App\Models\Products::with('measurementUnit')->findOrFail($validated['product_id']);

            // El ajuste manual admite cantidad 0 (producto agotado), a diferencia
            // de las ventas y compras donde la cantidad debe ser mayor que cero.
            if ($product->measurementUnit) {
                try {
                    \App\Validators\QuantityValidator::validateAllowingZero(
                        $validated['dp_quantity'],
                        $product->measurementUnit
                    );
                } catch (\App\Utils\QuantityValidationException $e) {
                    return response()->json([
                        'error' => $e->getMessage(),
                        'message' => "Producto {$product->product_name}: " . $e->getMessage(),
                        'details' => ['dp_quantity' => [$e->getMessage()]],
                    ], 422);
                }
            }

            StockService::setQuantity(
                $deposit->id,
                $product->id,
                (float) $validated['dp_quantity']
            );

            return response()->json(['message' => 'Stock actualizado con exito']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'message' => 'Los datos no son correctos',
                'details' => method_exists($e, 'errors') ? $e->errors() : null,
            ], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo actualizar el stock'], 500);
        }
    }

    /**
     * Funcionarios que pueden ser responsables de un deposito.
     */
    private function personsForSelection(): array
    {
        return Persons::query()
            ->select('id', 'person_fname', 'person_lastname', 'person_idnumber')
            ->orderBy('person_fname')
            ->get()
            ->map(fn ($person) => [
                'id' => $person->id,
                'name' => $person->person_fname . ' ' . $person->person_lastname,
                'document' => $person->person_idnumber,
            ])
            ->toArray();
    }
}
