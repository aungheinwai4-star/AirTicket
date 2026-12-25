@php
    $airports = $booking['airportLabels'] ?? [];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>E-Ticket {{ $confirmation['booking_reference'] }}</title>
    <style>
        body {
            color: #172b4d;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            margin: 0;
        }
        .ticket {
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            overflow: hidden;
        }
        .header {
            background: #0b347b;
            color: #fff;
            padding: 24px 28px;
        }
        .brand {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .subtitle {
            color: #dbeafe;
            font-size: 11px;
            margin-top: 3px;
        }
        .content {
            padding: 24px 28px;
        }
        .reference {
            color: #0b347b;
            font-size: 18px;
            font-weight: bold;
            margin: 0;
        }
        .muted {
            color: #64748b;
        }
        .section-title {
            border-bottom: 1px solid #dbe3ee;
            color: #0b347b;
            font-size: 13px;
            font-weight: bold;
            margin: 22px 0 10px;
            padding-bottom: 7px;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        .route td {
            padding: 12px 0;
            width: 45%;
        }
        .route td.arrow {
            color: #1265d8;
            font-size: 18px;
            text-align: center;
            width: 10%;
        }
        .code {
            color: #0b315f;
            font-size: 22px;
            font-weight: bold;
        }
        .details td {
            border-bottom: 1px solid #edf1f6;
            padding: 8px 0;
        }
        .details td:last-child {
            font-weight: bold;
            text-align: right;
        }
        .total td {
            border-top: 1px solid #cbd5e1;
            color: #0b347b;
            font-size: 14px;
            font-weight: bold;
            padding-top: 12px;
        }
        .footer {
            border-top: 1px solid #dbe3ee;
            color: #64748b;
            font-size: 10px;
            margin-top: 24px;
            padding-top: 12px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="ticket">
        <div class="header">
            <div class="brand">AIRNOVA AIRLINES</div>
            <div class="subtitle">Official E-Ticket</div>
        </div>
        <div class="content">
            <p class="reference">Booking reference: {{ $confirmation['booking_reference'] }}</p>
            <p class="muted">Payment reference: {{ $confirmation['payment_id'] }}</p>

            @foreach ($tickets as $ticket)
                <h2 class="section-title">E-Ticket {{ $ticket['reference'] }}</h2>
                <table class="route">
                    <tr>
                        <td>
                            <div class="code">{{ $ticket['departure_airport'] }}</div>
                            <div>{{ $ticket['departure_date'] ? \Illuminate\Support\Carbon::parse($ticket['departure_date'])->format('D, d M Y') : '—' }}</div>
                            <strong>{{ $ticket['departure'] }}</strong>
                        </td>
                        <td class="arrow">&rarr;</td>
                        <td style="text-align:right">
                            <div class="code">{{ $ticket['arrival_airport'] }}</div>
                            <div>{{ $ticket['arrival_date'] ? \Illuminate\Support\Carbon::parse($ticket['arrival_date'])->format('D, d M Y') : '—' }}</div>
                            <strong>{{ $ticket['arrival'] }}</strong>
                        </td>
                    </tr>
                </table>

                <table class="details">
                    <tr><td>Passenger</td><td>{{ $ticket['passenger'] }}</td></tr>
                    <tr><td>Passport No.</td><td>{{ $ticket['passport_number'] }}</td></tr>
                    <tr><td>Gender</td><td>{{ $ticket['gender'] }}</td></tr>
                    <tr><td>Phone</td><td>{{ $ticket['phone'] }}</td></tr>
                    <tr><td>Airline / flight</td><td>{{ $ticket['airline'] }} · {{ $ticket['flight'] }}</td></tr>
                    <tr><td>Seat</td><td>{{ $ticket['seat'] }}</td></tr>
                    <tr><td>Base fare</td><td>{{ $ticket['currency'] }} {{ number_format($ticket['base_fare'], 2) }}</td></tr>
                    <tr><td>Tax amount</td><td>{{ $ticket['currency'] }} {{ number_format($ticket['tax_amount'], 2) }}</td></tr>
                    <tr><td>Service fee</td><td>{{ $ticket['currency'] }} {{ number_format($ticket['service_fee'], 2) }}</td></tr>
                    <tr><td>Included Cabin Baggage</td><td>{{ rtrim(rtrim(number_format((float) $ticket['cabin_baggage_kg'], 2), '0'), '.') }} kg (free)</td></tr>
                    <tr><td>Included Checked Baggage</td><td>{{ rtrim(rtrim(number_format((float) $ticket['checked_baggage_kg'], 2), '0'), '.') }} kg (free)</td></tr>
                    @if (! empty($ticket['selected_addons']))
                        <tr>
                            <td>Selected Add-ons & Meals</td>
                            <td>
                                @foreach ($ticket['selected_addons'] as $addon)
                                    {{ $addon['name'] }}{{ $addon['is_meal'] ? ' (Meal)' : '' }} × {{ $addon['quantity'] }}
                                    — {{ $addon['currency'] }} {{ number_format($addon['total_price'], 2) }}<br>
                                @endforeach
                            </td>
                        </tr>
                    @endif
                    <tr><td>Total amount</td><td><strong>{{ $ticket['currency'] }} {{ number_format($ticket['total_amount'], 2) }}</strong></td></tr>
                    <tr><td>Ticket status</td><td>{{ $ticket['status'] }}</td></tr>
                    <tr><td>Issue date</td><td>{{ $ticket['issue_date'] ?: '—' }}</td></tr>
                </table>
            @endforeach

            <div class="footer">This document is generated from the issued E-Ticket records.</div>
        </div>
    </div>
</body>
</html>
