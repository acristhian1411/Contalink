<?php

namespace App\Http\Controllers\Transfers;

use App\Http\Controllers\ApiController;
use App\Models\Deposit;
use App\Models\Products;
use App\Models\Transfer;
use App\Models\TransferDetail;
use App\Services\StockService;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TransfersController extends ApiController
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $filters = $request->validate([
                'search' => 'nullable|string|max:100',
                'origin_id' => 'nullable|integer|exists:deposits,id',
                'destiny_id' => 'nullable|integer|exists:deposits,id',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date',
                'sort_by' => 'nullable|in:id,t_transfer_number,t_transfer_date',
                'order' => 'nullable|in:asc,desc',
                'per_page' => 'nullable|integer|in:5,10,20,50,100',
            ]);

            $sortBy = $filters['sort_by'] ?? 't_transfer_date';
            $order = $filters['order'] ?? 'desc';

            $transfers = Transfer::query()
                ->leftJoin('deposits as origin', 'origin.id', '=', 'transfers.origin_id')
                ->leftJoin('deposits as destiny', 'destiny.id', '=', 'transfers.destiny_id')
                ->leftJoin('persons', 'persons.id', '=', 'transfers.person_id')
                ->select(
                    'transfers.*',
                    'origin.deposit_desc as origin_desc',
                    'destiny.deposit_desc as destiny_desc',
                    'persons.person_fname',
                    'persons.person_lastname'
                )
                ->when($filters['search'] ?? null, function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('transfers.t_transfer_number', 'ilike', "%{$search}%")
                            ->orWhere('transfers.t_transfer_obs', 'ilike', "%{$search}%")
                            ->orWhere('origin.deposit_desc', 'ilike', "%{$search}%")
                            ->orWhere('destiny.deposit_desc', 'ilike', "%{$search}%");
                    });
                })
                ->when($filters['origin_id'] ?? null, fn ($query, $id) => $query->where('transfers.origin_id', $id))
                ->when($filters['destiny_id'] ?? null, fn ($query, $id) => $query->where('transfers.destiny_id', $id))
                ->when($filters['start_date'] ?? null, fn ($query, $date) => $query->where('transfers.t_transfer_date', '>=', $date))
                ->when($filters['end_date'] ?? null, fn ($query, $date) => $query->where('transfers.t_transfer_date', '<=', $date))
                ->orderBy("transfers.{$sortBy}", $order)
                ->orderByDesc('transfers.id')
                ->paginate($filters['per_page'] ?? 10)
                ->withQueryString();

            return Inertia::render('StockTransfers/index', [
                'items' => $transfers,
                'filters' => $request->only(['search', 'origin_id', 'destiny_id', 'start_date', 'end_date', 'sort_by', 'order', 'per_page']),
                'staticData' => [
                    'deposits' => Deposit::where('deposit_is_active', true)->orderBy('deposit_desc')->get(),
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
        return Inertia::render('StockTransfers/form', [
            'staticData' => [
                'deposits' => Deposit::where('deposit_is_active', true)->orderBy('deposit_desc')->get(),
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
                'origin_id' => 'required|integer|exists:deposits,id',
                'destiny_id' => 'required|integer|exists:deposits,id',
                't_transfer_date' => 'required|date|before_or_equal:today',
                't_transfer_obs' => 'nullable|string|max:255',
                'transfer_details' => 'required|array|min:1',
                'transfer_details.*.product_id' => 'required|integer|exists:products,id',
                'transfer_details.*.td_qty' => 'required|numeric|min:0.001|max:999999.999',
            ]);

            if ((int) $validated['origin_id'] === (int) $validated['destiny_id']) {
                $message = 'El deposito destino debe ser distinto al origen';
                if (! $request->wantsJson()) {
                    return back()->withErrors([
                        'destiny_id' => 'El deposito destino debe ser distinto al origen.',
                    ]);
                }

                return response()->json([
                    'error' => $message,
                    'message' => 'Los datos no son correctos',
                    'errors' => ['destiny_id' => ['El deposito destino debe ser distinto al origen.']],
                    'details' => ['destiny_id' => ['El deposito destino debe ser distinto al origen.']],
                ], 422);
            }

            $transfer = $this->storeTransfer($validated, $request->user()?->person_id);

            if (! $request->wantsJson()) {
                return redirect()->route('transfers.index')->with('success', 'Transferencia creada con éxito');
            }

            return response()->json(['message' => 'Transferencia creada con exito', 'data' => $transfer], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if (! $request->wantsJson()) {
                return back()->withErrors($e->errors());
            }

            return response()->json([
                'error' => $e->getMessage(),
                'message' => 'Los datos no son correctos',
                'details' => method_exists($e, 'errors') ? $e->errors() : null,
            ], 422);
        } catch (\App\Utils\QuantityValidationException $e) {
            if (! $request->wantsJson()) {
                return back()->withErrors($e->getErrors());
            }

            return response()->json([
                'error' => $e->getMessage(),
                'message' => 'Problemas con la transferencia',
                'details' => $e->getErrors(),
            ], 422);
        } catch (\Exception $e) {
            if (! $request->wantsJson()) {
                return back()->withErrors(['general' => $e->getMessage()]);
            }

            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo crear la transferencia'], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $transfer = Transfer::with([
                'origin',
                'destiny',
                'person',
                'details.product.measurementUnit',
            ])->findOrFail($id);

            return Inertia::render('StockTransfers/show', [
                'transfer' => $transfer,
                'audits' => $transfer->audits,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo obtener los datos'], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                't_transfer_obs' => 'nullable|string|max:255',
            ]);

            $transfer = Transfer::findOrFail($id);
            $transfer->update($validated);

            if (! $request->wantsJson()) {
                return redirect()->route('transfers.index')->with('success', 'Transferencia actualizada con éxito');
            }

            return response()->json(['message' => 'Registro Actualizado con exito', 'data' => $transfer]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if (! $request->wantsJson()) {
                return back()->withErrors($e->errors());
            }

            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo actualizar el registro'], 500);
        } catch (\Exception $e) {
            if (! $request->wantsJson()) {
                return back()->withErrors(['general' => $e->getMessage()]);
            }

            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo actualizar el registro'], 500);
        }
    }

    /**
     * Reverse a transfer: devuelve el stock al deposito de origen.
     */
    public function destroy(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transfer = Transfer::with('details')->findOrFail($id);

            if ($transfer->trashed()) {
                throw new \Exception('La transferencia ya fue anulada');
            }

            foreach ($transfer->details as $detail) {
                StockService::add((int) $transfer->origin_id, (int) $detail->product_id, (float) $detail->td_qty);
                StockService::subtract((int) $transfer->destiny_id, (int) $detail->product_id, (float) $detail->td_qty);
            }

            $transfer->delete();

            DB::commit();

            if (! $request->wantsJson()) {
                return back()->with('success', 'Transferencia anulada con éxito');
            }

            return response()->json(['message' => 'Transferencia anulada con exito']);
        } catch (\Exception $e) {
            DB::rollBack();

            if (! $request->wantsJson()) {
                return back()->withErrors(['general' => $e->getMessage()]);
            }

            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo anular la transferencia'], 500);
        }
    }

    /**
     * Guarda la transferencia y mueve el stock, todo dentro de una transaccion.
     *
     * Dos pedidos simultaneos pueden leer el mismo ultimo numero y generar el
     * mismo TR-XXXXX, que viola el indice unico. Postgres aborta la transaccion
     * ante esa colision, asi que el reintento tiene que empezar de cero (y
     * volver a bloquear el stock).
     */
    private function storeTransfer(array $validated, $personId): Transfer
    {
        for ($intento = 0; $intento < 5; $intento++) {
            DB::beginTransaction();

            try {
                $details = collect($validated['transfer_details'])->map(fn ($detail) => [
                    'product_id' => (int) $detail['product_id'],
                    'quantity' => (float) $detail['td_qty'],
                ])->values()->all();

                // Bloquear el stock del origen para evitar despachos concurrentes
                $productIds = array_column($details, 'product_id');
                StockService::lockStock((int) $validated['origin_id'], $productIds);

                // Validar stock suficiente y unidades de medida
                StockService::assertEnoughStock((int) $validated['origin_id'], $details);

                $transfer = Transfer::create([
                    't_transfer_number' => $this->nextTransferNumber(),
                    'origin_id' => $validated['origin_id'],
                    'destiny_id' => $validated['destiny_id'],
                    't_transfer_date' => $validated['t_transfer_date'],
                    'person_id' => $personId,
                    't_transfer_obs' => $validated['t_transfer_obs'] ?? null,
                ]);

                $detailsData = [];

                foreach ($details as $detail) {
                    $product = Products::findOrFail($detail['product_id']);

                    // Mover el stock: resta del origen, suma al destino
                    StockService::subtract((int) $validated['origin_id'], $detail['product_id'], $detail['quantity']);
                    StockService::add((int) $validated['destiny_id'], $detail['product_id'], $detail['quantity']);

                    $detailsData[] = [
                        't_transfer_id' => $transfer->id,
                        'product_id' => $detail['product_id'],
                        'td_qty' => $detail['quantity'],
                        'td_amount' => $product->product_cost_price,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                TransferDetail::insert($detailsData);

                DB::commit();

                return $transfer;
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                // Otro pedido se llevo este numero: se prueba con el siguiente.
                DB::rollBack();
                continue;
            } catch (\Exception $e) {
                DB::rollBack();

                throw $e;
            }
        }

        throw new \Exception('No se pudo asignar un numero de transferencia');
    }

    /**
     * Numero correlativo de transferencia.
     *
     * Devuelve el siguiente numero libre: si el ultimo ya esta usado (por una
     * carga simultanea que todavia no commiteo) sigue hacia adelante hasta
     * encontrar uno libre.
     */
    private function nextTransferNumber(): string
    {
        $last = Transfer::withTrashed()
            ->where('t_transfer_number', 'like', 'TR-%')
            ->orderByDesc('t_transfer_number')
            ->value('t_transfer_number');

        $sequence = $last ? ((int) substr($last, 3)) + 1 : 1;

        do {
            $number = 'TR-' . str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Transfer::withTrashed()->where('t_transfer_number', $number)->exists());

        return $number;
    }

    /**
     * PDF de una transferencia individual, para imprimir antes de la partida.
     */
    public function transferPdf(Request $request, $id)
    {
        try {
            $transfer = Transfer::with([
                'origin',
                'destiny',
                'person',
                'details.product.measurementUnit',
            ])->findOrFail($id);

            $pdf = PDF::loadView('Transfers.TransferReport', [
                'transfer' => $transfer,
                'date' => date('Y-m-d'),
            ]);

            return response()->stream(function () use ($pdf) {
                echo $pdf->stream();
            }, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $transfer->t_transfer_number . '.pdf"',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo generar el reporte'], 500);
        }
    }

    /**
     * Reporte de control de productos despachados por camion.
     * Compara lo que salio del deposito contra lo que volvio.
     */
    public function dispatchedReport(Request $request)
    {
        try {
            $filters = $request->validate([
                'deposit_id' => 'nullable|integer|exists:deposits,id',
                'origin_id' => 'nullable|integer|exists:deposits,id',
                'destiny_id' => 'nullable|integer|exists:deposits,id',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date',
            ]);

            $transfers = $this->dispatchedTransfersQuery($filters)->get();

            if (($request->from_view ?? 'true') !== 'false') {
                return response()->json(['data' => $transfers]);
            }

            // El deposito de referencia decide que filas son "devuelto" y cuales
            // "despachado" en la columna Diferencia. Si no viene, se usa el origen.
            $depositId = $filters['deposit_id'] ?? $filters['origin_id'] ?? null;

            $pdf = PDF::loadView('Transfers.DispatchedReport', [
                'transfers' => $transfers,
                'deposit' => $depositId ? Deposit::find($depositId) : null,
                'start_date' => $filters['start_date'] ?? null,
                'end_date' => $filters['end_date'] ?? null,
                'date' => date('Y-m-d'),
            ]);

            return response()->stream(function () use ($pdf) {
                echo $pdf->stream();
            }, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="control_despachos.pdf"',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage(), 'message' => 'No se pudo generar el reporte'], 500);
        }
    }

    /**
     * PDF del reporte de control de despachos.
     */
    public function dispatchedReportPdf(Request $request)
    {
        $request->merge(['from_view' => 'false']);

        return $this->dispatchedReport($request);
    }

    /**
     * Transferencias con el detalle de lo que salio y lo que volvio.
     */
    private function dispatchedTransfersQuery(array $filters)
    {
        $query = Transfer::query()
            ->with(['origin', 'destiny', 'person', 'details.product.measurementUnit'])
            ->when($filters['deposit_id'] ?? null, function ($query, $id) {
                $query->where(function ($query) use ($id) {
                    $query->where('origin_id', $id)->orWhere('destiny_id', $id);
                });
            })
            ->when($filters['origin_id'] ?? null, fn ($query, $id) => $query->where('origin_id', $id))
            ->when($filters['destiny_id'] ?? null, fn ($query, $id) => $query->where('destiny_id', $id))
            ->when($filters['start_date'] ?? null, fn ($query, $date) => $query->where('t_transfer_date', '>=', $date))
            ->when($filters['end_date'] ?? null, fn ($query, $date) => $query->where('t_transfer_date', '<=', $date))
            ->orderBy('t_transfer_date');

        return $query;
    }
}
