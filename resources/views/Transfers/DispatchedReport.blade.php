<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Control de despachos</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #111;
            margin: 0;
            padding: 24px;
        }
        h1 {
            font-size: 18px;
            margin: 0 0 2px 0;
        }
        h2 {
            font-size: 13px;
            margin: 0 0 12px 0;
            color: #555;
        }
        .header {
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .meta {
            width: 100%;
            margin-bottom: 16px;
        }
        .meta td {
            padding: 3px 8px 3px 0;
            vertical-align: top;
        }
        .meta .label {
            width: 120px;
            font-weight: bold;
            color: #444;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 16px;
        }
        table th {
            background-color: #374151;
            color: #fff;
            text-align: left;
            padding: 6px 7px;
            font-size: 10px;
            text-transform: uppercase;
        }
        table td {
            border-bottom: 1px solid #ddd;
            padding: 5px 7px;
        }
        table tr:nth-child(even) td {
            background-color: #f7f7f7;
        }
        .right { text-align: right; }
        .group td {
            background-color: #e5e7eb !important;
            font-weight: bold;
        }
        .difference {
            color: #b91c1c;
            font-weight: bold;
        }
        .ok {
            color: #15803d;
        }
        .footer-note {
            margin-top: 18px;
            font-size: 10px;
            color: #666;
            text-align: center;
        }
        .empty {
            text-align: center;
            color: #666;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Control de productos despachados</h1>
        <h2>
            @if($deposit)
                {{ $deposit->deposit_desc }}
            @else
                Todos los depósitos
            @endif
        </h2>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Desde:</td>
            <td>{{ $start_date ? \Illuminate\Support\Carbon::parse($start_date)->format('d/m/Y') : 'Sin filtro' }}</td>
            <td class="label">Hasta:</td>
            <td>{{ $end_date ? \Illuminate\Support\Carbon::parse($end_date)->format('d/m/Y') : 'Sin filtro' }}</td>
        </tr>
        <tr>
            <td class="label">Fecha de reporte:</td>
            <td>{{ $date }}</td>
            <td class="label">Transferencias:</td>
            <td>{{ $transfers->count() }}</td>
        </tr>
    </table>

    @if($transfers->isEmpty())
        <div class="empty">No hay transferencias en el período seleccionado.</div>
    @else
        <table>
            <thead>
                <tr>
                    <th style="width: 85px;">Transferencia</th>
                    <th style="width: 75px;">Fecha</th>
                    <th style="width: 100px;">Origen</th>
                    <th style="width: 100px;">Destino</th>
                    <th>Producto</th>
                    <th class="right" style="width: 75px;">Despachado</th>
                    <th class="right" style="width: 75px;">Devuelto</th>
                    <th class="right" style="width: 75px;">Diferencia</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transfers as $transfer)
                    @foreach($transfer->details as $detail)
                        @php
                            $isReturn = $transfer->destiny_id === ($deposit->id ?? null);
                            $dispatched = $isReturn ? 0 : $detail->td_qty;
                            $returned = $isReturn ? $detail->td_qty : 0;
                            $difference = $dispatched - $returned;
                        @endphp
                        <tr>
                            <td>{{ $transfer->t_transfer_number }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($transfer->t_transfer_date)->format('d/m/Y') }}</td>
                            <td>{{ $transfer->origin->deposit_desc ?? 'N/A' }}</td>
                            <td>{{ $transfer->destiny->deposit_desc ?? 'N/A' }}</td>
                            <td>{{ $detail->product->product_name ?? 'N/A' }}</td>
                            <td class="right">{{ number_format($dispatched, 3, ',', '.') }}</td>
                            <td class="right">{{ number_format($returned, 3, ',', '.') }}</td>
                            <td class="right {{ $difference != 0 ? 'difference' : 'ok' }}">
                                {{ number_format($difference, 3, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>

        @php
            $totalDispatched = $transfers->sum(fn ($t) => $t->details->sum(fn ($d) => $t->destiny_id === ($deposit->id ?? null) ? 0 : $d->td_qty));
            $totalReturned = $transfers->sum(fn ($t) => $t->details->sum(fn ($d) => $t->destiny_id === ($deposit->id ?? null) ? $d->td_qty : 0));
        @endphp

        <table style="width: 45%; margin-left: auto;">
            <tr>
                <td>Total despachado:</td>
                <td class="right">{{ number_format($totalDispatched, 3, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Total devuelto:</td>
                <td class="right">{{ number_format($totalReturned, 3, ',', '.') }}</td>
            </tr>
            <tr>
                <td><strong>Diferencia (venta en ruta):</strong></td>
                <td class="right difference"><strong>{{ number_format($totalDispatched - $totalReturned, 3, ',', '.') }}</strong></td>
            </tr>
        </table>
    @endif

    <p class="footer-note">
        Documento generado el {{ $date }}. La diferencia entre lo despachado y lo devuelto corresponde a la mercadería vendida en ruta.
    </p>
</body>
</html>
