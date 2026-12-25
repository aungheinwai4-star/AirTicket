<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>E-Ticket {{ $ticket['reference'] }}</title>
    <style>
        body { color: #172554; font-family: DejaVu Sans, sans-serif; font-size: 13px; margin: 40px; }
        .ticket { border: 2px solid #bfdbfe; border-radius: 12px; overflow: hidden; }
        .header { background: #1475f7; color: #fff; padding: 22px 26px; }
        .header h1 { font-size: 20px; margin: 0 0 8px; }
        .header p { color: #dbeafe; margin: 0; }
        .content { padding: 26px; }
        .reference { border-bottom: 1px dashed #cbd5e1; margin-bottom: 22px; padding-bottom: 18px; }
        .reference span { color: #64748b; font-size: 10px; letter-spacing: 1px; text-transform: uppercase; }
        .reference strong { display: block; font-size: 24px; letter-spacing: 2px; margin-top: 7px; }
        table { border-collapse: collapse; width: 100%; }
        td { border-bottom: 1px solid #e2e8f0; padding: 12px 8px; vertical-align: top; }
        td:first-child { color: #64748b; width: 34%; }
        .status { background: #dcfce7; border-radius: 20px; color: #166534; display: inline-block; font-weight: bold; padding: 5px 12px; }
        .footer { color: #64748b; font-size: 10px; padding: 0 26px 22px; text-align: center; }
    </style>
</head>
<body>
    <article class="ticket">
        <header class="header">
            <h1>AIRNOVA · E-Ticket</h1>
            <p>Passenger travel document</p>
        </header>
        <div class="content">
            <div class="reference">
                <span>PNR / Booking Reference</span>
                <strong>{{ $ticket['reference'] }}</strong>
                <p><span class="status">{{ $ticket['status'] }}</span></p>
            </div>
            <table>
                <tr><td>Passenger</td><td><strong>{{ $ticket['passenger'] }}</strong><br>{{ $ticket['email'] }}<br>{{ $ticket['phone'] }}</td></tr>
                <tr><td>Passport No.</td><td>{{ $ticket['passport_number'] }}</td></tr>
                <tr><td>Gender</td><td>{{ $ticket['gender'] }}</td></tr>
                <tr><td>Airline</td><td>{{ $ticket['airline'] }}</td></tr>
                <tr><td>Flight Number</td><td>{{ $ticket['flight'] }}</td></tr>
                <tr><td>Route</td><td>{{ $ticket['route'] }}</td></tr>
                <tr><td>Departure</td><td>{{ \Illuminate\Support\Carbon::parse($ticket['issue_date'])->format('M d, Y') }} · {{ $ticket['departure'] }}</td></tr>
                <tr><td>Seat</td><td>{{ $ticket['seat'] }}</td></tr>
                <tr><td>Base Fare</td><td><strong>{{ $ticket['currency'] }} {{ number_format($ticket['base_fare'], 2) }}</strong></td></tr>
                <tr><td>Tax Amount</td><td>{{ $ticket['currency'] }} {{ number_format($ticket['tax_amount'], 2) }}</td></tr>
                <tr><td>Service Fee</td><td>{{ $ticket['currency'] }} {{ number_format($ticket['service_fee'], 2) }}</td></tr>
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
                <tr><td>Total Amount</td><td><strong>{{ $ticket['currency'] }} {{ number_format($ticket['total_amount'], 2) }}</strong></td></tr>
            </table>
        </div>
        <footer class="footer">Demo e-ticket · Contact the airline to confirm live itinerary information.</footer>
    </article>
</body>
</html>
