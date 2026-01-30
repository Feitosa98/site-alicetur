<?php
require_once 'config/db_alice.php';

// Aumentar tempo de execução e memória
set_time_limit(300);
ini_set('memory_limit', '512M');

echo "INICIANDO SEED DE DADOS (18 MESES)...\n";

try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS=0");

    // Limpar tabelas
    $tables = ['financeiro', 'manutencoes', 'abastecimentos', 'ordens_servico', 'veiculos', 'motoristas', 'clientes', 'categorias'];
    foreach ($tables as $t) {
        $pdo->exec("TRUNCATE TABLE $t");
    }

    // 1. Categorias Financeiras
    $pdo->exec("INSERT INTO categorias (id, nome, tipo, cor) VALUES 
        (1, 'Receita de Serviços', 'entrada', 'success'),
        (2, 'Combustível', 'saida', 'warning'),
        (3, 'Manutenção', 'saida', 'danger'),
        (4, 'Salários', 'saida', 'info'),
        (5, 'Administrativo', 'saida', 'secondary')
    ");

    // 2. Clientes
    $clientes = [
        ['Distrito Industrial', 'Contrato Fixo'],
        ['Prefeitura Municipal', 'Transporte Escolar'],
        ['Agência Turismo Sol', 'Turismo'],
        ['Eventos Show', 'Eventos'],
        ['Particular', 'Diversos']
    ];

    foreach ($clientes as $c) {
        $stmt = $pdo->prepare("INSERT INTO clientes (nome, email, telefone) VALUES (?, ?, '99999-9999')");
        $stmt->execute([$c[0], strtolower(str_replace(' ', '', $c[0])) . '@email.com']);
    }

    echo "Clientes e Categorias criados.\n";

    // 3. Motoristas (20 total)
    $nomes = ['Carlos Silva', 'João Santos', 'Pedro Oliveira', 'Marcos Souza', 'Antonio Lima', 'Lucas Pereira', 'Mateus Costa', 'Gabriel Almeida', 'Paulo Rocha', 'Luiz Silva', 'Rafael Alves', 'Bruno Torres', 'Daniel Dias', 'Thiago Ramos', 'Felipe Castro', 'Rodrigo Martins', 'Andre Gomes', 'Marcelo Ribeiro', 'Jorge Nunes', 'Ricardo Mendes'];
    $motorista_ids = [];

    foreach ($nomes as $i => $nome) {
        $status = ($i < 15) ? 'ativo' : 'inativo'; // Alguns inativos
        $tipo = ($i < 10) ? 'fixo' : 'freelancer'; // Simulação lógica
        $stmt = $pdo->prepare("INSERT INTO motoristas (nome, telefone, cnh, status) VALUES (?, '99 98888-7777', '12345678900', ?)");
        $stmt->execute([$nome, $status]);
        $motorista_ids[] = $pdo->lastInsertId();
    }

    echo "Motoristas criados: " . count($motorista_ids) . "\n";

    // 4. Veículos
    // 8 Micros, 5 Ônibus, 9 Vans, 4 Carros = 26 total
    $fleet_specs = [
        'micro' => ['count' => 8, 'cap' => 24, 'consumo' => 5], // 5 km/L
        'onibus' => ['count' => 5, 'cap' => 45, 'consumo' => 3], // 3 km/L
        'van' => ['count' => 9, 'cap' => 15, 'consumo' => 9], // 9 km/L
        'carro' => ['count' => 4, 'cap' => 5, 'consumo' => 12] // 12 km/L
    ];

    $veiculo_ids = [];
    $veiculo_data = []; // Guardar info para uso no loop

    $counter = 1;
    foreach ($fleet_specs as $type => $spec) {
        for ($i = 0; $i < $spec['count']; $i++) {
            $modelo = ucfirst($type) . " Modelo " . (2018 + $i);
            $placa = "ABC-" . (1000 + $counter);
            $km_inicial = rand(20000, 100000); // KM 18 meses atrás

            $stmt = $pdo->prepare("INSERT INTO veiculos (modelo, placa, capacidade, status, km_atual) VALUES (?, ?, ?, 'ativo', ?)");
            $stmt->execute([$modelo, $placa, $spec['cap'], $km_inicial]);
            $vid = $pdo->lastInsertId();

            $veiculo_ids[] = $vid;
            $veiculo_data[$vid] = [
                'type' => $type,
                'km' => $km_inicial,
                'consumo' => $spec['consumo'],
                'tanque_atual' => 50 // % fictício
            ];
            $counter++;
        }
    }

    echo "Veículos criados: " . count($veiculo_ids) . "\n";

    // 5. Loop Temporal (18 meses = ~540 dias)
    // Start date: 18 months ago
    $start_date = new DateTime();
    $start_date->modify('-18 months');
    $end_date = new DateTime();
    $interval = new DateInterval('P1D');
    $period = new DatePeriod($start_date, $interval, $end_date);

    $transaction_count = 0;

    foreach ($period as $date) {
        $dt = $date->format('Y-m-d');
        $is_weekend = (date('N', strtotime($dt)) >= 6);
        $day_of_month = $date->format('d');

        // --- A. SALÁRIOS (Dia 5 de cada mês) ---
        if ($day_of_month == '05') {
            $total_salarios = 0;
            foreach ($motorista_ids as $bk => $mid) {
                if ($bk < 10)
                    $sal = 2500; // Fixo
                else
                    $sal = 0; // Freelancer recebe por OS (simulado depois)

                if ($sal > 0) {
                    $total_salarios += $sal;
                }
            }
            if ($total_salarios > 0) {
                $pdo->prepare("INSERT INTO financeiro (tipo, descricao, valor, categoria_id, data_registro) VALUES (?, ?, ?, ?, ?)")
                    ->execute(['saida', 'Pagamento Salários Mensais', $total_salarios, 4, $dt . ' 08:00:00']);
            }
        }

        // --- B. MANUTENÇÃO PERIÓDICA (Aleatória mas frequente) ---
        // 5% chance per day for any vehicle to have interaction
        if (rand(1, 100) <= 20) {
            $vid = $veiculo_ids[array_rand($veiculo_ids)];
            $vinfo = $veiculo_data[$vid];

            // Manutenção
            $tipo_man = (rand(1, 10) > 8) ? 'corretiva' : 'preventiva';
            $custo = ($tipo_man == 'preventiva') ? rand(300, 800) : rand(1000, 5000);

            $pdo->prepare("INSERT INTO manutencoes (veiculo_id, tipo, descricao, valor, km_realizado, data_manutencao) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$vid, $tipo_man, 'Manutenção ' . ucfirst($tipo_man), $custo, $vinfo['km'], $dt]);

            // Expense
            $pdo->prepare("INSERT INTO financeiro (tipo, descricao, valor, categoria_id, data_registro) VALUES (?, ?, ?, ?, ?)")
                ->execute(['saida', "Manutenção Veículo #$vid", $custo, 3, $dt . ' 10:00:00']);
        }

        // --- C. OPERAÇÕES DIÁRIAS (OS) ---
        // Contrato Distrito (Seg-Sex): 8 Micros rodando
        if (!$is_weekend) {
            foreach ($veiculo_ids as $vid) {
                if ($veiculo_data[$vid]['type'] == 'micro') {
                    // Viagem Distrito
                    $distancia = 80; // km ida e volta
                    $valor = 450.00;

                    // Create OS
                    $mid = $motorista_ids[array_rand($motorista_ids)];
                    $sqlOS = "INSERT INTO ordens_servico (cliente_id, veiculo_id, motorista_id, origem, destino, data_saida, valor, status, observacoes) VALUES (1, ?, ?, 'Centro', 'Distrito Industrial', ?, ?, 'concluida', 'Rota Diária')";
                    $pdo->prepare($sqlOS)->execute([$vid, $mid, $dt . ' ' . rand(5, 7) . ':00:00', $valor]);
                    $os_id = $pdo->lastInsertId();

                    // Financeiro Entrada
                    $pdo->prepare("INSERT INTO financeiro (tipo, descricao, valor, categoria_id, data_registro, ordem_servico_id) VALUES (?, ?, ?, ?, ?, ?)")
                        ->execute(['entrada', "Rota Distrito - OS #$os_id", $valor, 1, $dt . ' 18:00:00', $os_id]);

                    // Update KM
                    $veiculo_data[$vid]['km'] += $distancia;

                    // Abastecimento Logic: Tank logic simplified. Refuel every 300km (approx)
                    if (rand(1, 100) > 70) { // 30% chance to refuel daily
                        $litros = rand(40, 80);
                        $preco = ($veiculo_data[$vid]['type'] == 'carro') ? 5.50 : 6.20; // Gas/Diesel
                        $total = $litros * $preco;

                        $pdo->prepare("INSERT INTO abastecimentos (veiculo_id, motorista_id, data_abastecimento, litros, valor_litro, valor_total, tipo_combustivel, km_momento, posto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                            ->execute([$vid, $mid, $dt . ' 19:00:00', $litros, $preco, $total, 'diesel', $veiculo_data[$vid]['km'], 'Posto Shell']);

                        // Financeiro Saída
                        $pdo->prepare("INSERT INTO financeiro (tipo, descricao, valor, categoria_id, data_registro) VALUES (?, ?, ?, ?, ?)")
                            ->execute(['saida', "Abastecimento #$vid", $total, 2, $dt . ' 19:05:00']);
                    }
                }
            }
        }

        // Shows & Turismo (Fim de semana ou aleatório)
        $chance = $is_weekend ? 80 : 30; // Mais chances no finde
        if (rand(0, 100) < $chance) {
            // Pick 2-5 vehicles for special trips
            $trips = rand(2, 5);
            for ($x = 0; $x < $trips; $x++) {
                $vid = $veiculo_ids[array_rand($veiculo_ids)];
                $mid = $motorista_ids[array_rand($motorista_ids)];

                $destinos = ['Praia', 'Show Capital', 'Aeroporto', 'Hotel Fazenda'];
                $destino = $destinos[array_rand($destinos)];

                $distancia = rand(100, 400);
                $valor = $distancia * 5.5; // R$ 5,50 por km

                // OS
                $pdo->prepare("INSERT INTO ordens_servico (cliente_id, veiculo_id, motorista_id, origem, destino, data_saida, valor, status) VALUES (?, ?, ?, 'Sede', ?, ?, ?, 'concluida')")
                    ->execute([rand(3, 5), $vid, $mid, $destino, $dt . ' 08:00:00', $valor]);
                $os_id = $pdo->lastInsertId();

                // Financeiro Entrada
                $pdo->prepare("INSERT INTO financeiro (tipo, descricao, valor, categoria_id, data_registro, ordem_servico_id) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute(['entrada', "Viagem $destino - OS #$os_id", $valor, 1, $dt . ' 20:00:00', $os_id]);

                // Update KM
                $veiculo_data[$vid]['km'] += $distancia;

                // Sempre abastece na volta de viagem longa
                $litros = ($distancia / $veiculo_data[$vid]['consumo']);
                $preco = 6.20;
                $total = $litros * $preco;

                $pdo->prepare("INSERT INTO abastecimentos (veiculo_id, motorista_id, data_abastecimento, litros, valor_litro, valor_total, tipo_combustivel, km_momento, posto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$vid, $mid, $dt . ' 21:00:00', $litros, $preco, $total, 'diesel', $veiculo_data[$vid]['km'], 'Posto Estrada']);

                $pdo->prepare("INSERT INTO financeiro (tipo, descricao, valor, categoria_id, data_registro) VALUES (?, ?, ?, ?, ?)")
                    ->execute(['saida', "Abastecimento Viagem #$vid", $total, 2, $dt . ' 21:10:00']);
            }
        }
    }

    // Final Update of KM for all vehicles
    foreach ($veiculo_data as $vid => $data) {
        $pdo->prepare("UPDATE veiculos SET km_atual = ? WHERE id = ?")->execute([$data['km'], $vid]);
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
    echo "SEED CONCLUÍDO COM SUCESSO!\n";

} catch (PDOException $e) {
    die("Erro no Seed: " . $e->getMessage());
}
?>