<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Reporte de stock - {{ $deposit->deposit_desc }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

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

        .right {
            text-align: right;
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
        <h1>Reporte de stock</h1>
        <h2>{{ $deposit->deposit_desc }} &mdash; {{ $date }}</h2>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Depósito:</td>
            <td>{{ $deposit->deposit_desc }}</td>
            <td class="label">Código:</td>
            <td>{{ $deposit->deposit_code ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Responsable:</td>
            <td>
                @if($deposit->person)
                    {{ $deposit->person->person_fname }} {{ $deposit->person->person_lastname }}
                @else
                    General
                @endif
            </td>
            <td class="label">Tipo:</td>
            <td>{{ $deposit->deposit_is_main ? 'Depósito principal (local)' : 'Camión / depósito operativo' }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 30px;">#</th>
                <th>Producto</th>
                <th style="width: 80px;">Unidad</th>
                <th class="right" style="width: 100px;">Cantidad</th>
            </tr>
        </thead>
        <tbody>
            @forelse($stock as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row->product->product_name ?? 'N/A' }}</td>
                    <td>{{ $row->product->measurementUnit->unit_abbreviation ?? 'u' }}</td>
                    <td class="right">{{ $row->dp_quantity }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center;">Sin stock registrado en este depósito</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr class="total-row">
            <td>Total de ítems:</td>
            <td class="right">{{ count($stock) }}</td>
        </tr>
    </table>

    <p class="footer-note">
        Documento generado el {{ $date }}.
    </p>
</body>

</html>