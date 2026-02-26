<?php
// ============================================
// Demo Seeder - Dados de demonstração
// ============================================

class DemoSeeder {
    private PDO $db;
    private int $tenantId;

    public function __construct(int $tenantId) {
        $this->db       = Database::getInstance();
        $this->tenantId = $tenantId;
    }

    public function seed(): void {
        $this->seedProducts();
        $this->seedOrders();
    }

    private function seedProducts(): void {
        $products = [
            ['sku' => 'FONE-BT-001', 'name' => 'Fone Bluetooth Premium', 'category' => 'Eletrônicos', 'cost_price' => 45.00, 'sale_price' => 149.90, 'stock_quantity' => 87],
            ['sku' => 'CABO-USB-C',  'name' => 'Cabo USB-C 2m Nylon',    'category' => 'Acessórios',  'cost_price' => 6.50,  'sale_price' => 34.90,  'stock_quantity' => 320],
            ['sku' => 'CAPA-IPH-14', 'name' => 'Capa iPhone 14 Silicone','category' => 'Capas',       'cost_price' => 8.00,  'sale_price' => 49.90,  'stock_quantity' => 45],
            ['sku' => 'CARREGADOR-R', 'name' => 'Carregador Rápido 65W', 'category' => 'Carregadores', 'cost_price' => 28.00, 'sale_price' => 89.90,  'stock_quantity' => 63],
            ['sku' => 'SUPORTE-CEL', 'name' => 'Suporte Veicular Mag',   'category' => 'Acessórios',  'cost_price' => 12.00, 'sale_price' => 59.90,  'stock_quantity' => 5],
            ['sku' => 'RELOGIO-SM1', 'name' => 'Smartwatch Fit Pro',     'category' => 'Wearables',   'cost_price' => 85.00, 'sale_price' => 299.90, 'stock_quantity' => 22],
            ['sku' => 'FONE-IN-EAR', 'name' => 'Fone In-Ear True TWS',  'category' => 'Eletrônicos', 'cost_price' => 35.00, 'sale_price' => 129.90, 'stock_quantity' => 54],
            ['sku' => 'TECLADO-BT',  'name' => 'Teclado Bluetooth Ultra','category' => 'Informática', 'cost_price' => 42.00, 'sale_price' => 159.90, 'stock_quantity' => 3],
            ['sku' => 'MOUSE-SEM-FIO','name' => 'Mouse Sem Fio Ergonômico','category' => 'Informática','cost_price' => 25.00,'sale_price' => 79.90,  'stock_quantity' => 18],
            ['sku' => 'POWERBANK-20', 'name' => 'Powerbank 20000mAh',    'category' => 'Energia',     'cost_price' => 55.00, 'sale_price' => 189.90, 'stock_quantity' => 0],
            ['sku' => 'LANTERNA-LED', 'name' => 'Lanterna LED Tática',   'category' => 'Casa',        'cost_price' => 15.00, 'sale_price' => 44.90,  'stock_quantity' => 210],
            ['sku' => 'CAIXA-SOM-BT', 'name' => 'Caixa de Som Bluetooth 20W','category' => 'Eletrônicos','cost_price' => 62.00,'sale_price' => 199.90,'stock_quantity' => 31],
            ['sku' => 'PELICULA-IPH', 'name' => 'Película Vidro iPhone 14','category' => 'Capas',     'cost_price' => 4.00,  'sale_price' => 24.90,  'stock_quantity' => 450],
            ['sku' => 'ADAPTADOR-OTG','name' => 'Adaptador OTG USB-C',  'category' => 'Acessórios',  'cost_price' => 5.50,  'sale_price' => 19.90,  'stock_quantity' => 180],
            ['sku' => 'CAMERA-360',  'name' => 'Câmera 360 Wi-Fi 4K',   'category' => 'Câmeras',     'cost_price' => 120.00,'sale_price' => 349.90, 'stock_quantity' => 8],
        ];

        $stmt = $this->db->prepare("
            INSERT OR IGNORE INTO products (tenant_id, sku, name, category, cost_price, sale_price, stock_quantity, status)
            VALUES (:tenant_id, :sku, :name, :category, :cost_price, :sale_price, :stock_quantity, 'active')
        ");

        foreach ($products as $p) {
            $stmt->execute(array_merge([':tenant_id' => $this->tenantId], 
                array_combine([':sku', ':name', ':category', ':cost_price', ':sale_price', ':stock_quantity'], array_values($p))
            ));
        }
    }

    private function seedOrders(): void {
        // Buscar IDs dos produtos
        $stmt = $this->db->prepare("SELECT id, cost_price, sale_price FROM products WHERE tenant_id = :tenant_id");
        $stmt->execute([':tenant_id' => $this->tenantId]);
        $products = $stmt->fetchAll();

        if (empty($products)) return;

        $marketplaces = ['mercadolivre', 'shopee', 'amazon', 'magalu', 'mercadolivre', 'shopee'];
        $feeRates     = ['mercadolivre' => 0.15, 'shopee' => 0.13, 'amazon' => 0.17, 'magalu' => 0.14, 'americanas' => 0.16, 'manual' => 0.02];

        // Gerar 90 dias de vendas com volume realista
        $baseOrders = 8; // media diária
        for ($daysAgo = 90; $daysAgo >= 0; $daysAgo--) {
            $date = date('Y-m-d', strtotime("-{$daysAgo} days"));

            // Volume varia: fins de semana maior, tendência crescente
            $dayOfWeek  = (int)date('N', strtotime($date));
            $multiplier = ($dayOfWeek >= 6) ? 1.4 : 1.0;
            // Tendência crescente nos últimos 30 dias
            $trend      = $daysAgo < 30 ? 1.25 : ($daysAgo < 60 ? 1.10 : 1.0);
            $numOrders  = max(1, (int)round($baseOrders * $multiplier * $trend + rand(-2, 3)));

            for ($i = 0; $i < $numOrders; $i++) {
                $marketplace = $marketplaces[array_rand($marketplaces)];
                $feeRate     = $feeRates[$marketplace] ?? 0.15;

                // Selecionar 1-3 produtos aleatórios
                $numItems  = rand(1, 3);
                $orderTotal = 0.0;
                $itemsData  = [];

                for ($j = 0; $j < $numItems; $j++) {
                    $product = $products[array_rand($products)];
                    $qty     = rand(1, 3);
                    $price   = $product['sale_price'] * (rand(90, 100) / 100); // pequena variação
                    $itemsData[] = [
                        'product_id' => $product['id'],
                        'quantity'   => $qty,
                        'unit_price' => $price,
                        'cost_price' => $product['cost_price'],
                    ];
                    $orderTotal += $qty * $price;
                }

                $fee      = $orderTotal * $feeRate;
                $shipping = rand(0, 1) ? 0 : round(rand(8, 25) + rand(0, 99) / 100, 2);
                $orderNum = 'ORD-' . strtoupper($marketplace[0]) . '-' . date('Ymd', strtotime($date)) . '-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT);
                $status   = rand(0, 20) === 0 ? 'cancelled' : 'completed'; // 5% cancelados

                $stmt = $this->db->prepare("
                    INSERT INTO orders (tenant_id, order_number, marketplace, total_amount, fee_amount, shipping_amount, status, order_date)
                    VALUES (:tenant_id, :order_number, :marketplace, :total, :fee, :shipping, :status, :date)
                ");
                $stmt->execute([
                    ':tenant_id'    => $this->tenantId,
                    ':order_number' => $orderNum,
                    ':marketplace'  => $marketplace,
                    ':total'        => round($orderTotal, 2),
                    ':fee'          => round($fee, 2),
                    ':shipping'     => $shipping,
                    ':status'       => $status,
                    ':date'         => $date . ' ' . sprintf('%02d:%02d:%02d', rand(8, 22), rand(0, 59), rand(0, 59)),
                ]);
                $orderId = (int)$this->db->lastInsertId();

                foreach ($itemsData as $item) {
                    $stmt2 = $this->db->prepare("
                        INSERT INTO order_items (tenant_id, order_id, product_id, quantity, unit_price, cost_price)
                        VALUES (:tenant_id, :order_id, :product_id, :qty, :price, :cost)
                    ");
                    $stmt2->execute([
                        ':tenant_id' => $this->tenantId,
                        ':order_id'  => $orderId,
                        ':product_id'=> $item['product_id'],
                        ':qty'       => $item['quantity'],
                        ':price'     => $item['unit_price'],
                        ':cost'      => $item['cost_price'],
                    ]);
                }
            }
        }
    }
}
