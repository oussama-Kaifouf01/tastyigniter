<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu - Commande #{{ $order->order_id }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 12pt;
            line-height: 1.6;
            color: #000;
            background: #fff;
            padding: 20px;
        }
        
        .receipt-container {
            max-width: 80mm;
            margin: 0 auto;
            padding: 10px;
        }
        
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        
        .header h1 {
            font-size: 18pt;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .order-info {
            margin-bottom: 15px;
        }
        
        .order-info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            padding: 3px 0;
            border-bottom: 1px dotted #ccc;
        }
        
        .order-info-label {
            font-weight: bold;
        }
        
        .customer-info {
            margin-bottom: 15px;
            padding: 10px;
            background: #f5f5f5;
            border: 1px solid #ddd;
        }
        
        .customer-info h3 {
            font-size: 14pt;
            margin-bottom: 8px;
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
        }
        
        .customer-info p {
            margin-bottom: 5px;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        .items-table th {
            background: #000;
            color: #fff;
            padding: 8px;
            text-align: left;
            font-size: 11pt;
        }
        
        .items-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #ddd;
        }
        
        .items-table tr:last-child td {
            border-bottom: none;
        }
        
        .text-right {
            text-align: right;
        }
        
        .totals {
            margin-top: 15px;
            border-top: 2px solid #000;
            padding-top: 10px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 12pt;
        }
        
        .total-row.grand-total {
            font-size: 14pt;
            font-weight: bold;
            border-top: 2px solid #000;
            padding-top: 10px;
            margin-top: 10px;
        }
        
        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 10pt;
            color: #666;
        }
        
        .phone-number {
            font-size: 14pt;
            font-weight: bold;
            margin-top: 10px;
            padding: 8px;
            background: #f0f0f0;
            border: 1px solid #ccc;
            text-align: center;
        }
        
        @media print {
            body {
                padding: 0;
            }
            
            .receipt-container {
                max-width: 100%;
                padding: 5px;
            }
            
            .no-print {
                display: none;
            }
            
            @page {
                margin: 0.5cm;
                size: A4;
            }
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 24px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14pt;
            z-index: 1000;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .print-button:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <button onclick="window.print()" class="print-button no-print">🖨️ Imprimer</button>
    
    <div class="receipt-container">
        <div class="header">
            <h1>Malinbu Delivery System</h1>
        </div>
        
        <div class="order-info">
            <div class="order-info-row">
                <span class="order-info-label">Commande #:</span>
                <span>{{ $order->order_id }}</span>
            </div>
            <div class="order-info-row">
                <span class="order-info-label">Date:</span>
                <span>{{ $order->created_at->format('d/m/Y H:i') }}</span>
            </div>
            @if($order->order_type)
            <div class="order-info-row">
                <span class="order-info-label">Type:</span>
                <span>{{ ucfirst($order->order_type) }}</span>
            </div>
            @endif
            @if($order->status)
            <div class="order-info-row">
                <span class="order-info-label">Statut:</span>
                <span>{{ $order->status->status_name }}</span>
            </div>
            @endif
        </div>
        
        @if($order->customer)
        <div class="customer-info">
            <h3>Client</h3>
            <p><strong>Nom:</strong> {{ $order->customer->first_name ?? '' }} {{ $order->customer->last_name ?? '' }}</p>
            @if($order->customer->telephone)
            <div class="phone-number">
                <strong>Téléphone:</strong> {{ $order->customer->telephone }}
            </div>
            @endif
            @if($order->address)
            <p><strong>Adresse:</strong> {{ $order->address->address_1 ?? '' }}</p>
            @if($order->address->address_2)
            <p>{{ $order->address->address_2 }}</p>
            @endif
            <p>{{ $order->address->city ?? '' }}, {{ $order->address->postcode ?? '' }}</p>
            @endif
        </div>
        @endif
        
        @if($order->order_menus && $order->order_menus->count() > 0)
        <table class="items-table">
            <thead>
                <tr>
                    <th>Article</th>
                    <th class="text-right">Qté</th>
                    <th class="text-right">Prix</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->order_menus as $orderMenu)
                <tr>
                    <td>
                        {{ $orderMenu->menu->menu_name ?? 'N/A' }}
                        @if($orderMenu->comment)
                        <br><small style="font-style: italic;">Note: {{ $orderMenu->comment }}</small>
                        @endif
                    </td>
                    <td class="text-right">{{ $orderMenu->quantity }}</td>
                    <td class="text-right">{{ number_format($orderMenu->menu_price ?? 0, 2) }} MAD</td>
                    <td class="text-right">{{ number_format(($orderMenu->menu_price ?? 0) * $orderMenu->quantity, 2) }} MAD</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
        
        <div class="totals">
            @if($order->order_subtotal)
            <div class="total-row">
                <span>Sous-total:</span>
                <span>{{ number_format($order->order_subtotal, 2) }} MAD</span>
            </div>
            @endif
            @if($order->delivery_charge && $order->delivery_charge > 0)
            <div class="total-row">
                <span>Livraison:</span>
                <span>{{ number_format($order->delivery_charge, 2) }} MAD</span>
            </div>
            @endif
            @if($order->order_tax && $order->order_tax > 0)
            <div class="total-row">
                <span>TVA:</span>
                <span>{{ number_format($order->order_tax, 2) }} MAD</span>
            </div>
            @endif
            @if($order->order_total)
            <div class="total-row grand-total">
                <span>TOTAL:</span>
                <span>{{ number_format($order->order_total, 2) }} MAD</span>
            </div>
            @endif
        </div>
        
        @if($order->comment)
        <div class="customer-info" style="margin-top: 15px;">
            <h3>Commentaire</h3>
            <p>{{ $order->comment }}</p>
        </div>
        @endif
        
        <div class="footer">
            <p>Merci pour votre commande!</p>
            <p>Malinbu Delivery System</p>
        </div>
    </div>
    
    <script>
        // Auto-trigger print dialog when page loads
        window.addEventListener('load', function() {
            // Small delay to ensure content is fully rendered
            setTimeout(function() {
                window.print();
            }, 500);
        });
    </script>
</body>
</html>

