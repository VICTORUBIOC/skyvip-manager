<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">

    <style>
        @page {
            size: A4 portrait;
            margin: 35px 32px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "DejaVu Sans Condensed", "DejaVu Sans", sans-serif;
            color: #000000;
            font-size: 10px;
            line-height: 1.35;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
        }

        h1,
        h2,
        p {
            margin: 0;
            padding: 0;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .font-bold {
            font-weight: bold;
        }

        /*
        |--------------------------------------------------------------------------
        | Encabezado
        |--------------------------------------------------------------------------
        */

        .header-table {
            width: 100%;
            table-layout: fixed;
        }

        .header-table td {
            border: 0;
            vertical-align: top;
        }

        .logo-column {
            width: 29%;
            padding-top: 4px;
        }

        .title-column {
            width: 71%;
            padding-top: 1px;
            text-align: center;
        }

        .logo {
            width: 180px;
            height: auto;
        }

        .logo-fallback {
            color: #1595cf;
            font-size: 30px;
            font-weight: bold;
            letter-spacing: -2px;
        }

        .title-label {
            font-size: 21px;
            font-weight: bold;
            line-height: 1.1;
            text-transform: uppercase;
        }

        .title-service {
            margin-top: 6px;
            font-size: 20px;
            font-weight: bold;
            line-height: 1.15;
            text-transform: uppercase;
        }

        /*
        |--------------------------------------------------------------------------
        | Resumen del servicio
        |--------------------------------------------------------------------------
        */

        .service-summary {
            width: 72%;
            margin-top: 62px;
            table-layout: fixed;
        }

        .service-summary td {
            padding: 2px 0;
            border: 0;
            vertical-align: top;
        }

        .service-summary .label {
            width: 145px;
            font-size: 11px;
            font-weight: bold;
        }

        .service-summary .value {
            font-size: 10px;
        }

        .passengers-table {
            width: 72%;
            margin-top: 18px;
            border: 1px solid #000000;
            border-collapse: collapse;
        }

        .passengers-table th,
        .passengers-table td {
            padding: 4px 6px;
            border: 1px solid #000000;
            font-size: 9px;
            text-align: left;
        }

        .passengers-table th {
            font-weight: bold;
        }

        /*
        |--------------------------------------------------------------------------
        | Información del cliente y empresa
        |--------------------------------------------------------------------------
        */

        .information-box {
            margin-top: 58px;
            border: 1.2px solid #000000;
            table-layout: fixed;
        }

        .information-box > tbody > tr > td {
            width: 50%;
            padding: 0;
            vertical-align: top;
        }

        .information-box > tbody > tr > td:first-child {
            border-right: 1.2px solid #000000;
        }

        .details-table {
            width: 100%;
            table-layout: fixed;
        }

        .details-table td {
            height: 24px;
            padding: 4px 6px;
            border: 0;
            vertical-align: middle;
        }

        .details-table .detail-label {
            width: 42%;
            font-size: 10px;
            font-weight: bold;
            white-space: nowrap;
        }

        .details-table .detail-value {
            width: 58%;
            font-size: 10px;
        }

        /*
        |--------------------------------------------------------------------------
        | Tabla de conceptos
        |--------------------------------------------------------------------------
        */

        .items-table {
            margin-top: 45px;
            border: 1.2px solid #000000;
            table-layout: fixed;
        }

        .items-table th,
        .items-table td {
            border-right: 1.2px solid #000000;
        }

        .items-table th:last-child,
        .items-table td:last-child {
            border-right: 0;
        }

        .items-table thead th {
            height: 48px;
            padding: 7px 5px;
            border-bottom: 1.2px solid #000000;
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        .quantity-column {
            width: 21%;
        }

        .description-column {
            width: 29%;
        }

        .unit-column {
            width: 21%;
        }

        .total-column {
            width: 29%;
        }

        .item-row td {
            height: 62px;
            padding: 10px 8px;
            border-bottom: 0;
            font-size: 10px;
            vertical-align: middle;
        }

        .item-row .quantity {
            text-align: center;
        }

        .item-row .description {
            text-align: center;
            line-height: 1.45;
        }

        .item-row .money {
            padding-right: 4px;
            text-align: right;
            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | Totales
        |--------------------------------------------------------------------------
        */

        .totals-wrapper {
            width: 50%;
            margin-left: 50%;
        }

        .totals-table {
            width: 100%;
            border-right: 1.2px solid #000000;
            border-bottom: 1.2px solid #000000;
            border-left: 1.2px solid #000000;
            table-layout: fixed;
        }

        .totals-table td {
            height: 38px;
            padding: 7px 6px;
            border-top: 1.2px solid #000000;
            vertical-align: middle;
        }

        .totals-table tr:first-child td {
            border-top: 0;
        }

        .totals-table .total-label {
            width: 42%;
            border-right: 1.2px solid #000000;
            font-size: 10px;
            font-weight: bold;
            text-align: center;
        }

        .totals-table .total-value {
            width: 58%;
            padding-right: 4px;
            font-size: 10px;
            text-align: right;
            white-space: nowrap;
        }

        .totals-table .grand-total td {
            font-size: 11px;
            font-weight: bold;
        }

        /*
        |--------------------------------------------------------------------------
        | Información complementaria
        |--------------------------------------------------------------------------
        */

        .notes {
            margin-top: 20px;
            font-size: 9px;
        }

        .notes p {
            margin-bottom: 4px;
        }

        .internal-section {
            margin-top: 20px;
            page-break-inside: avoid;
        }

        .internal-title {
            margin-bottom: 7px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .internal-table {
            width: 50%;
            margin-left: 50%;
            border: 1.2px solid #000000;
        }

        .internal-table td {
            padding: 7px;
            border-bottom: 1px solid #000000;
        }

        .internal-table tr:last-child td {
            border-bottom: 0;
            font-weight: bold;
        }

        .internal-table .internal-label {
            width: 60%;
            border-right: 1px solid #000000;
        }

        .internal-table .internal-value {
            width: 40%;
            text-align: right;
        }

        .footer {
            margin-top: 28px;
            color: #666666;
            font-size: 8px;
            text-align: center;
        }
    </style>
</head>

<body>
    @php
        $companyName = data_get(
            $snapshot,
            'company.name',
            'SKYVIP S.A.S'
        );

        $companyRuc = data_get(
            $snapshot,
            'company.ruc',
            data_get(
                $snapshot,
                'company.identification_number',
                '0195140375001'
            )
        );

        $companyPhone = data_get(
            $snapshot,
            'company.phone',
            '593 96 841 5217'
        );

        $companyAddress = data_get(
            $snapshot,
            'company.address',
            'Castellana 5-124 y Sevilla'
        );

        $currency = data_get(
            $snapshot,
            'quote.currency',
            'USD'
        );

        $currencySymbol = $currency === 'USD'
            ? '$'
            : $currency . ' ';

        $internal = $documentType->value === 'internal';

        $formatMoney = function ($value) use ($currencySymbol) {
            return $currencySymbol . number_format(
                (float) $value,
                2,
                ',',
                '.'
            );
        };

        $quoteNumber = data_get(
            $snapshot,
            'quote.number',
            data_get($snapshot, 'quote.id', '—')
        );

        $rawFlightType = data_get(
            $snapshot,
            'service.flight_type',
            'Transporte aéreo ejecutivo'
        );

        $flightType = mb_strtoupper(
            str_replace(
                ['_', '-'],
                ' ',
                $rawFlightType
            ),
            'UTF-8'
        );

        $aircraft = data_get(
            $snapshot,
            'service.aircraft_model',
            data_get(
                $snapshot,
                'service.aircraft',
                'CIRRUS SR22T'
            )
        );

        $customerName = data_get(
            $snapshot,
            'customer.name',
            '—'
        );

        $customerPhone = data_get(
            $snapshot,
            'customer.phone',
            '—'
        );

        $customerIdentification = data_get(
            $snapshot,
            'customer.identification_number',
            data_get(
                $snapshot,
                'billing.identification_number',
                '—'
            )
        );

        $rawDate = data_get(
            $snapshot,
            'quote.date',
            data_get(
                $snapshot,
                'generated_at',
                null
            )
        );

        try {
            $quoteDate = $rawDate
                ? \Carbon\Carbon::parse($rawDate)->format('j/n/Y')
                : '—';
        } catch (\Throwable $exception) {
            $quoteDate = $rawDate ?: '—';
        }

        $origin = data_get(
            $snapshot,
            'service.origin'
        );

        $destination = data_get(
            $snapshot,
            'service.destination'
        );

        $route = data_get(
            $snapshot,
            'service.route'
        );

        if (! $route && ($origin || $destination)) {
            $route = trim(
                ($origin ?: '—') .
                ' - ' .
                ($destination ?: '—')
            );
        }

        $passengerCount = (int) data_get(
            $snapshot,
            'service.passenger_count',
            0
        );

        $commercialDeparture = data_get(
            $snapshot,
            'service.commercial_departure_at'
        );

        $commercialReturn = data_get(
            $snapshot,
            'service.commercial_return_at'
        );

        $additionalCosts = collect(
            data_get($snapshot, 'costs', [])
        )->filter(function ($cost) use ($internal) {
            return $internal
                || (bool) data_get(
                    $cost,
                    'is_billable',
                    false
                );
        })->values();

        $costs = collect([[
            'quantity' => 1,
            'name' => 'Vuelo ' . mb_strtoupper($route ?: 'Servicio aéreo', 'UTF-8'),
            'description' => $passengerCount > 0 ? '(' . $passengerCount . ' PX)' : null,
            'unit_amount' => data_get($snapshot, 'pricing.base_amount', 0),
            'total_amount' => data_get($snapshot, 'pricing.base_amount', 0),
        ]])->merge($additionalCosts);

        $logoPath = public_path(
            'images/skyvip-logo.png'
        );
    @endphp

    {{-- Encabezado --}}
    <table class="header-table">
        <tr>
            <td class="logo-column">
                @if(file_exists($logoPath))
                    <img
                        src="{{ $logoPath }}"
                        alt="SKYVIP"
                        class="logo"
                    >
                @else
                    <div class="logo-fallback">
                        SKYVIP
                    </div>
                @endif
            </td>

            <td class="title-column">
                <div class="title-label">
                    Servicio
                </div>

                <div class="title-service">
                    {{ $flightType }}
                </div>
            </td>
        </tr>
    </table>

    {{-- Datos generales del servicio --}}
    <table class="service-summary">
        <tr>
            <td class="label">
                Motivo del vuelo:
            </td>

            <td class="value">
                {{ ucfirst(
                    mb_strtolower(
                        $rawFlightType,
                        'UTF-8'
                    )
                ) }}
            </td>
        </tr>

        <tr>
            <td class="label">
                Aeronave:
            </td>

            <td class="value">
                {{ mb_strtoupper(
                    $aircraft,
                    'UTF-8'
                ) }}
            </td>
        </tr>

        <tr>
            <td class="label">
                Tramo:
            </td>

            <td class="value">
                {{ $origin ?: 'Origen pendiente' }} → {{ $destination ?: 'Destino pendiente' }}
                @if (data_get($snapshot, 'quote.is_round_trip', false))
                    · Ida y regreso
                @endif
            </td>
        </tr>

        @if($commercialDeparture)
            <tr>
                <td class="label">
                    {{ data_get($snapshot, 'quote.is_round_trip', false) ? 'Ida:' : 'Salida:' }}
                </td>

                <td class="value">
                    {{ $commercialDeparture }}
                </td>
            </tr>
        @endif

        @if(data_get($snapshot, 'quote.is_round_trip', false) && $commercialReturn)
            <tr>
                <td class="label">
                    Regreso:
                </td>

                <td class="value">
                    {{ $commercialReturn }}
                </td>
            </tr>
        @endif
    </table>

    @if (data_get($snapshot, 'service.passengers', []) !== [])
        <table class="passengers-table">
            <thead>
                <tr>
                    <th>Documento</th>
                    <th>Número</th>
                    <th>Nombres</th>
                </tr>
            </thead>
            <tbody>
                @foreach (data_get($snapshot, 'service.passengers', []) as $passenger)
                    <tr>
                        <td>{{ data_get($passenger, 'document_type') }}</td>
                        <td>{{ data_get($passenger, 'document_number') }}</td>
                        <td>{{ data_get($passenger, 'names') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Datos del cliente y de la empresa --}}
    <table class="information-box">
        <tr>
            <td>
                <table class="details-table">
                    <tr>
                        <td class="detail-label">
                            Cliente:
                        </td>

                        <td class="detail-value">
                            {{ $customerName }}
                        </td>
                    </tr>

                    <tr>
                        <td class="detail-label">
                            Cédula / RUC:
                        </td>

                        <td class="detail-value">
                            {{ $customerIdentification }}
                        </td>
                    </tr>

                    <tr>
                        <td class="detail-label">
                            Fecha:
                        </td>

                        <td class="detail-value">
                            {{ $quoteDate }}
                        </td>
                    </tr>

                    <tr>
                        <td class="detail-label">
                            Teléfono:
                        </td>

                        <td class="detail-value">
                            {{ $customerPhone }}
                        </td>
                    </tr>

                    <tr>
                        <td class="detail-label">
                            &nbsp;
                        </td>

                        <td class="detail-value">
                            &nbsp;
                        </td>
                    </tr>
                </table>
            </td>

            <td>
                <table class="details-table">
                    <tr>
                        <td class="detail-label">
                            Cotización No:
                        </td>

                        <td class="detail-value">
                            {{ $quoteNumber }}
                        </td>
                    </tr>

                    <tr>
                        <td class="detail-label">
                            RUC:
                        </td>

                        <td class="detail-value">
                            {{ $companyRuc }}
                        </td>
                    </tr>

                    <tr>
                        <td class="detail-label">
                            Razón Social:
                        </td>

                        <td class="detail-value">
                            {{ $companyName }}
                        </td>
                    </tr>

                    <tr>
                        <td class="detail-label">
                            Teléfono:
                        </td>

                        <td class="detail-value">
                            {{ $companyPhone }}
                        </td>
                    </tr>

                    <tr>
                        <td class="detail-label">
                            Dirección:
                        </td>

                        <td class="detail-value">
                            {{ $companyAddress }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Conceptos --}}
    <table class="items-table">
        <colgroup>
            <col class="quantity-column">
            <col class="description-column">
            <col class="unit-column">
            <col class="total-column">
        </colgroup>

        <thead>
            <tr>
                <th>
                    Cantidad
                </th>

                <th>
                    Descripción
                </th>

                <th>
                    P. Unitario
                </th>

                <th>
                    P. Total
                </th>
            </tr>
        </thead>

        <tbody>
            @foreach($costs as $cost)
                <tr class="item-row">
                    <td class="quantity">
                        {{ data_get(
                            $cost,
                            'quantity',
                            1
                        ) }}
                    </td>

                    <td class="description">
                        {{ data_get(
                            $cost,
                            'name',
                            'Concepto'
                        ) }}

                        @if(data_get($cost, 'description'))
                            <br>

                            {{ data_get(
                                $cost,
                                'description'
                            ) }}
                        @endif
                    </td>

                    <td class="money">
                        {{ $formatMoney(
                            data_get(
                                $cost,
                                'unit_amount',
                                0
                            )
                        ) }}
                    </td>

                    <td class="money">
                        {{ $formatMoney(
                            data_get(
                                $cost,
                                'total_amount',
                                0
                            )
                        ) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Totales --}}
    <div class="totals-wrapper">
        <table class="totals-table">
            <tr>
                <td class="total-label">
                    Subtotal
                </td>

                <td class="total-value">
                    {{ $formatMoney(
                        data_get(
                            $snapshot,
                            'pricing.subtotal_amount',
                            0
                        )
                    ) }}
                </td>
            </tr>

            <tr>
                <td class="total-label">
                    IVA
                    {{ data_get(
                        $snapshot,
                        'pricing.tax_percentage',
                        0
                    ) }}%
                </td>

                <td class="total-value">
                    {{ $formatMoney(
                        data_get(
                            $snapshot,
                            'pricing.tax_amount',
                            0
                        )
                    ) }}
                </td>
            </tr>

            <tr class="grand-total">
                <td class="total-label">
                    Total
                </td>

                <td class="total-value">
                    {{ $formatMoney(
                        data_get(
                            $snapshot,
                            'pricing.total_amount',
                            0
                        )
                    ) }}
                </td>
            </tr>
        </table>
    </div>

    {{-- Observaciones y forma de pago --}}
    @if(
        data_get($snapshot, 'quote.notes')
        || data_get($snapshot, 'pricing.payment_method')
    )
        <div class="notes">
            @if(data_get($snapshot, 'quote.notes'))
                <p>
                    <strong>Observaciones:</strong>

                    {{ data_get(
                        $snapshot,
                        'quote.notes'
                    ) }}
                </p>
            @endif

            @if(data_get($snapshot, 'pricing.payment_method'))
                <p>
                    <strong>Forma de pago:</strong>

                    {{ data_get(
                        $snapshot,
                        'pricing.payment_method'
                    ) }}
                </p>
            @endif
        </div>
    @endif

    {{-- Datos internos --}}
    @if($internal)
        <div class="internal-section">
            <div class="internal-title">
                Control interno
            </div>

            <table class="internal-table">
                <tr>
                    <td class="internal-label">
                        Costos internos estimados
                    </td>

                    <td class="internal-value">
                        {{ $formatMoney(
                            data_get(
                                $snapshot,
                                'pricing.internal_cost_amount',
                                0
                            )
                        ) }}
                    </td>
                </tr>

                <tr>
                    <td class="internal-label">
                        Costo total estimado
                    </td>

                    <td class="internal-value">
                        {{ $formatMoney(
                            data_get(
                                $snapshot,
                                'pricing.estimated_cost_amount',
                                0
                            )
                        ) }}
                    </td>
                </tr>

                <tr>
                    <td class="internal-label">
                        Margen estimado
                    </td>

                    <td class="internal-value">
                        {{ $formatMoney(
                            data_get(
                                $snapshot,
                                'pricing.estimated_margin_amount',
                                0
                            )
                        ) }}
                    </td>
                </tr>
            </table>
        </div>
    @endif

    <div class="footer">
        Documento generado por SKY VIP. Conserva el snapshot comercial y
        operativo vigente al momento de su emisión.
    </div>
</body>
</html>
