<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Transferencia {{ $transfer->t_transfer_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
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
            width: 130px;
            font-weight: bold;
            color: #444;
        }
        table.items {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 16px;
        }
        table.items th {
            background-color: #374151;
            color: #fff;
            text-align: left;
            padding: 7px 8px;
            font-size: 11px;
            text-transform: uppercase;
        }
        table.items td {
            border-bottom: 1px solid #ddd;
            padding: 6px 8px;
        }
        table.items tr:nth-child(even) td {
            background-color: #f7f7f7;
        }
        .right { text-align: right; }
        /* Caja vacia para marcar a mano. Se dibuja con CSS porque el caracter
           unicode U+2610 no existe en la fuente base de DomPDF y salia un "?". */
        .check {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 1px solid #333;
            vertical-align: middle;
        }
        .verified-line {
            margin-bottom: 10px;
            font-size: 11px;
        }
        .totals {
            width: 40%;
            margin-left: auto;
            border-collapse: collapse;
        }
        .totals td {
            padding: 5px 8px;
            border-bottom: 1px solid #ddd;
        }
        .totals .total-row td {
            font-weight: bold;
            border-top: 2px solid #333;
            border-bottom: none;
            font-size: 14px;
        }
        .signatures {
            margin-top: 48px;
            width: 100%;
        }
        .signatures td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .signature-line {
            border-top: 1px solid #333;
            margin: 0 30px 4px 30px;
            padding-top: 4px;
            font-size: 11px;
        }
        .observations {
            margin-top: 26px;
            border: 1px solid #ccc;
            padding: 8px 10px;
            min-height: 48px;
        }
        .footer-note {
            margin-top: 20px;
            font-size: 10px;
            color: #666;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Transferencia de stock</h1>
        <h2>{{ $transfer->t_transfer_number }} &mdash; {{ \Illuminate\Support\Carbon::parse($transfer->t_transfer_date)->format('d/m/Y') }}</h2>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Depósito origen:</td>
            <td>{{ $transfer->origin->deposit_desc ?? 'N/A' }}</td>
            <td class="label">Depósito destino:</td>
            <td>{{ $transfer->destiny->deposit_desc ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">Responsable:</td>
            <td>
                @if($transfer->person)
                    {{ $transfer->person->person_fname }} {{ $transfer->person->person_lastname }}
                @else
                    N/A
                @endif
            </td>
            <td class="label">Fecha de impresión:</td>
            <td>{{ $date }}</td>
        </tr>
        @if($transfer->t_transfer_obs)
            <tr>
                <td class="label">Observación:</td>
                <td colspan="3">{{ $transfer->t_transfer_obs }}</td>
            </tr>
        @endif
    </table>

    <div class="verified-line">
        Transferencia verificada: <span class="check"></span>
        &nbsp;&nbsp;&nbsp;Cantidad verificada: <span class="check"></span>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 30px;">#</th>
                <th>Producto</th>
                <th style="width: 80px;">Unidad</th>
                <th class="right" style="width: 90px;">Cantidad</th>
                <th class="right" style="width: 100px;">Costo unit.</th>
                <th class="right" style="width: 100px;">Subtotal</th>
                <th style="width: 70px;">Verificado</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transfer->details as $detail)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $detail->product->product_name ?? 'N/A' }}</td>
                    <td>{{ $detail->product->measurementUnit->unit_abbreviation ?? 'u' }}</td>
                    <td class="right">{{ number_format($detail->td_qty, 3, ',', '.') }}</td>
                    <td class="right">{{ $detail->td_amount !== null ? number_format($detail->td_amount, 2, ',', '.') : '-' }}</td>
                    <td class="right">
                        {{ $detail->td_amount !== null ? number_format($detail->td_qty * $detail->td_amount, 2, ',', '.') : '-' }}
                    </td>
                    <td style="text-align: center;"><span class="check"></span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center;">Sin productos</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Total de items:</td>
            <td class="right">{{ count($transfer->details) }}</td>
        </tr>
        <tr class="total-row">
            <td>Valor total:</td>
            <td class="right">Gs. {{ number_format($transfer->details->sum(fn ($d) => ($d->td_amount ?? 0) * $d->td_qty), 2, ',', '.') }}</td>
        </tr>
    </table>

    <div class="observations">
        <strong>Observaciones:</strong><br>
    </div>

    <table class="signatures">
        <tr>
            <td>
                <div class="signature-line">Firma de quien carga</div>
                Nombre y sello
            </td>
            <td>
                <div class="signature-line">Firma de quien recibe</div>
                Nombre y sello
            </td>
        </tr>
    </table>

    <p class="footer-note">
        Documento generado el {{ $date }}. Verificar la cantidad y el estado de la mercadería antes de la partida.
        Marcar la casilla "Verificado" de cada producto al cotejarlo con la carga real.
    </p>
</body>
</html>
