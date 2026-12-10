@php
    $airports = $booking['airportLabels'] ?? [];
    $departureDate = \Illuminate\Support\Carbon::parse($booking['flightSearch']['depart_date']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Demo E-Ticket {{ $confirmation['reference'] }}</title>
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
        .demo-label {
            background: #fff2cc;
            border: 1px solid #e8bd54;
            color: #795800;
            font-size: 10px;
            font-weight: bold;
            margin-top: 18px;
            padding: 8px 10px;
            text-align: center;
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
            <div class="subtitle">Demo E-Ticket Preview</div>
            <div class="demo-label">DEMO ONLY - NOT VALID FOR TRAVEL - NO PAYMENT PROCESSED</div>
        </div>
        <div class="content">
            <p class="reference">Booking reference: {{ $confirmation['reference'] }}</p>
            <p class="muted">Keep this preview for reference. It is not an issued airline ticket.</p>

            <h2 class="section-title">Flight itinerary</h2>
            <table class="route">
                <tr>
                    <td>
                        <div class="code">{{ $booking['flightSearch']['from'] }}</div>
                        <div>{{ $airports[$booking['flightSearch']['from']] ?? $booking['flightSearch']['from'] }}</div>
                        <strong>{{ $booking['flight']['departure'] }}</strong>
                    </td>
                    <td class="arrow">&rarr;</td>
                    <td style="text-align:right">
                        <div class="code">{{ $booking['flightSearch']['to'] }}</div>
                        <div>{{ $airports[$booking['flightSearch']['to']] ?? $booking['flightSearch']['to'] }}</div>
                        <strong>{{ $booking['flight']['arrival'] }}</strong>
                    </td>
                </tr>
            </table>

            <table class="details">
                <tr>
                    <td>Airline / flight</td>
                    <td>{{ $booking['flight']['airline'] }} · {{ $booking['flight']['flight_number'] }}</td>
                </tr>
                <tr>
                    <td>Departure</td>
                    <td>{{ $departureDate->format('D, d M Y') }}</td>
                </tr>
                <tr>
                    <td>Cabin</td>
                    <td>{{ $booking['flightSearch']['cabin'] }}</td>
                </tr>
                <tr>
                    <td>Trip type</td>
                    <td>{{ $booking['flightSearch']['trip_type'] === 'round_trip' ? 'Round trip' : 'One way' }}</td>
                </tr>
            </table>

            <h2 class="section-title">Passengers and add-ons</h2>
            <table class="details">
                @foreach ($booking['passengers'] as $passenger)
                    <tr>
                        <td>Passenger {{ $passenger['number'] }} · {{ $passenger['type'] }}</td>
                        <td>{{ collect($passenger['addons'])->pluck('name')->join(', ') ?: 'No add-ons' }}</td>
                    </tr>
                @endforeach
            </table>

            <h2 class="section-title">Demo fare summary</h2>
            <table class="details">
                <tr>
                    <td>Flight fare</td>
                    <td>{{ $booking['currency'] }} {{ number_format($booking['baseFare'], 2) }}</td>
                </tr>
                <tr>
                    <td>Add-ons</td>
                    <td>{{ $booking['currency'] }} {{ number_format($booking['addOnTotal'], 2) }}</td>
                </tr>
                @if ($booking['seatTotal'] > 0)
                    <tr><td>Seats</td><td>{{ $booking['currency'] }} {{ number_format($booking['seatTotal'], 2) }}</td></tr>
                @endif
                <tr class="total">
                    <td>Booking total</td>
                    <td>{{ $booking['currency'] }} {{ number_format($booking['total'], 2) }}</td>
                </tr>
            </table>

            <div class="footer">This demo document is not a boarding pass, paid booking, or valid travel document.</div>
        </div>
    </div>
</body>
</html>
