<?php
require_once '../config.php';

$erro = '';
// Histórico de 6 meses
$meses_historicos = 6;
// Previsão para os próximos 3 meses
$meses_futuros = 3;

// ==========================================================
// FUNÇÃO DE SIMULAÇÃO ML (Substituir por chamada à API real)
// ==========================================================
/**
 * Simula a previsão temporal que viria de um serviço de Machine Learning (API Python).
 * Gera os rótulos de meses futuros e projeta o valor de chamados.
 */
function simular_previsao_mensal($meses_futuros, $tipo, $labels_historicos, $dados_historicos) {
    // --- Lógica de Simulação ---
    if (empty($labels_historicos) || empty($dados_historicos)) {
        return [
            'labels' => [],
            'historico' => [],
            'previsao' => [],
        ];
    }
    
    $labels_futuros = [];
    $data_futura = [];
    
    // Obtém o último mês do histórico
    $ultimo_label_historico = end($labels_historicos);
    // Tenta obter o timestamp, tratando o formato 'M Y' (Ex: 'Oct 2025')
    $timestamp = strtotime($ultimo_label_historico . '-01'); 
    
    if ($timestamp === false) {
        // Fallback caso a conversão de data falhe
        $timestamp = time(); 
    }

    // Lógica de Simulação: Projeta uma tendência baseada no último valor
    $ultimo_valor = end($dados_historicos);
    
    for ($i = 1; $i <= $meses_futuros; $i++) {
        // Avança um mês
        $timestamp = strtotime("+1 month", $timestamp);
        $labels_futuros[] = date('M Y', $timestamp);
        
        // Simulação de tendência (aumenta ou diminui o último valor em um percentual com ruído)
        // Mantém o valor sempre >= 0
        $tendencia = 1 + (0.05 * $i); // Ex: 5% de crescimento por mês
        $ruido = (mt_rand(90, 110) / 1000); // Ruído aleatório para parecer mais real (0.090 a 0.110)
        
        $proximo_valor = round($ultimo_valor * $tendencia * (1 + $ruido)); 
        
        $data_futura[] = max(0, $proximo_valor);
        $ultimo_valor = $proximo_valor; // A previsão do mês seguinte baseia-se na previsão deste mês
    }

    return [
        'labels' => array_merge(array_values($labels_historicos), $labels_futuros),
        'historico' => array_values($dados_historicos),
        'previsao' => $data_futura,
    ];
}


// ==========================================================
// FUNÇÃO PARA BUSCAR DADOS HISTÓRICOS (SQL) - CORRIGIDA
// ==========================================================
/**
 * Busca dados de chamados agregados por mês. Qualifica IDs para evitar o erro 1052.
 */
function get_time_series_data($pdo, $meses_historicos, $group_by = null, $group_by_name = null) {
    $sql_total = "
        SELECT 
            DATE_FORMAT(c.data_abertura, '%Y-%m') AS mes_key,
            DATE_FORMAT(c.data_abertura, '%b %Y') AS mes_label,
            COUNT(c.id) AS total
    ";
    
    $join = "";
    if ($group_by && $group_by_name) {
        
        if ($group_by == 'prioridade') {
            $sql_total .= ", c.prioridade AS group_name ";
            $join = ""; 
            
        } else {
            // Equipe ou Cliente
            $sql_total .= ", t.id AS group_id, t.{$group_by_name} AS group_name ";
            // Alias 't' para a tabela de agrupamento (equipes, clientes)
            $join = "INNER JOIN {$group_by}s t ON c.{$group_by}_id = t.id"; 
        }
    }
    
    $sql_total .= "
        FROM 
            chamados c
        {$join}
        WHERE c.data_abertura >= DATE_SUB(NOW(), INTERVAL :meses MONTH)
    ";

    $sql_total .= "
        GROUP BY mes_key, mes_label 
    ";
    if ($group_by) {
        $sql_total .= ", group_name ";
    }
    $sql_total .= "
        ORDER BY mes_key ASC
    ";

    $stmt = $pdo->prepare($sql_total);
    $stmt->bindParam(':meses', $meses_historicos, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $datasets = []; 
    $total_data = []; // Usado para garantir que todos os meses tenham rótulos

    // Popula o array total_data com meses e conta todos os chamados
    foreach ($results as $row) {
        $mes_label = $row['mes_label'];
        if (!isset($total_data[$mes_label])) {
            $total_data[$mes_label] = 0;
        }
        $total_data[$mes_label] += $row['total'];
    }
    
    $meses_unicos = array_keys($total_data);

    // Popula os datasets agrupados (Equipe, Prioridade, etc.)
    foreach ($results as $row) {
        if ($group_by) {
            $group_key = $row['group_name'];
            $mes_label = $row['mes_label'];
            $total_mes = $row['total'];

            // Inicializa o dataset (preenchendo com zeros para todos os meses)
            if (!isset($datasets[$group_key])) {
                $datasets[$group_key] = [
                    'labels' => $meses_unicos,
                    'data' => array_fill(0, count($meses_unicos), 0),
                ];
            }
            
            // Coloca o total real do grupo/mês na posição correta
            $posicao_mes = array_search($mes_label, $meses_unicos);
            if ($posicao_mes !== false) {
                 $datasets[$group_key]['data'][$posicao_mes] = $total_mes;
            }
        }
    }

    return [
        'labels_total' => $meses_unicos, 
        'data_total' => array_values($total_data),
        'datasets_agrupados' => $datasets
    ];
}

// ==========================================================
// PREPARAÇÃO DOS DADOS PARA JAVASCRIPT
// ==========================================================

$js_charts = [];

try {
    // 1. DADOS TOTAIS (GRÁFICO 1)
    $total_data_hist = get_time_series_data($pdo, $meses_historicos);
    $total_previsao = simular_previsao_mensal($meses_futuros, 'total', $total_data_hist['labels_total'], $total_data_hist['data_total']);

    $js_charts['total'] = [
        'labels' => json_encode($total_previsao['labels']),
        'historico' => json_encode($total_previsao['historico']),
        'previsao' => json_encode($total_previsao['previsao']),
    ];

    // --- Cores Padrão para os Agrupamentos ---
    $cores_equipe = ['rgba(52, 152, 219, 1)', 'rgba(26, 188, 156, 1)', 'rgba(155, 89, 182, 1)', 'rgba(241, 196, 15, 1)', 'rgba(230, 126, 34, 1)'];
    $cores_prioridade = ['critica' => 'rgba(231, 76, 60, 1)', 'alta' => 'rgba(243, 156, 18, 1)', 'media' => 'rgba(52, 152, 219, 1)', 'baixa' => 'rgba(46, 204, 113, 1)'];
    $cores_cliente = ['rgba(149, 165, 166, 1)', 'rgba(52, 73, 94, 1)', 'rgba(46, 204, 113, 1)', 'rgba(241, 196, 15, 1)', 'rgba(155, 89, 182, 1)'];


    // 2. DADOS POR EQUIPE (GRÁFICO 2)
    $equipe_data_hist = get_time_series_data($pdo, $meses_historicos, 'equipe', 'nome');
    $js_charts['equipe'] = ['datasets' => []];
    $i = 0;
    foreach ($equipe_data_hist['datasets_agrupados'] as $nome_equipe => $data) {
        $previsao = simular_previsao_mensal($meses_futuros, 'equipe', $data['labels'], $data['data']);
        
        $js_charts['equipe']['datasets'][] = [
            'label' => htmlspecialchars($nome_equipe),
            'data_hist' => $previsao['historico'],
            'data_prev' => $previsao['previsao'],
            'color' => $cores_equipe[$i % count($cores_equipe)],
        ];
        $i++;
        $js_charts['equipe']['labels'] = json_encode($previsao['labels']); 
    }
    
    // 3. DADOS POR PRIORIDADE (URGÊNCIA) (GRÁFICO 3)
    $prioridade_data_hist = get_time_series_data($pdo, $meses_historicos, 'prioridade', 'prioridade');
    $js_charts['prioridade'] = ['datasets' => []];
    $i = 0;
    foreach ($prioridade_data_hist['datasets_agrupados'] as $key_prioridade => $data) {
        $previsao = simular_previsao_mensal($meses_futuros, 'prioridade', $data['labels'], $data['data']);
        
        $js_charts['prioridade']['datasets'][] = [
            'label' => ucfirst(htmlspecialchars($key_prioridade)),
            'data_hist' => $previsao['historico'],
            'data_prev' => $previsao['previsao'],
            'color' => $cores_prioridade[strtolower($key_prioridade)] ?? 'rgba(149, 165, 166, 1)',
        ];
        $js_charts['prioridade']['labels'] = json_encode($previsao['labels']);
    }

    // 4. DADOS POR CLIENTE (GRÁFICO 4) - Top 5 clientes com mais chamados no histórico
    $sql_top_clientes_ids = "
        SELECT c.cliente_id
        FROM chamados c 
        GROUP BY c.cliente_id
        ORDER BY COUNT(c.id) DESC 
        LIMIT 5
    ";
    $top_clientes_ids = $pdo->query($sql_top_clientes_ids)->fetchAll(PDO::FETCH_COLUMN);

    $js_charts['cliente'] = ['datasets' => []];
    $i = 0;

    foreach ($top_clientes_ids as $cliente_id) {
        // Obter nome do cliente
        $cliente_nome = $pdo->query("SELECT nome FROM clientes WHERE id = {$cliente_id}")->fetchColumn();

        // Buscar dados históricos para este cliente
        $sql_cliente = "
            SELECT 
                DATE_FORMAT(data_abertura, '%b %Y') AS mes_label,
                COUNT(id) AS total
            FROM 
                chamados 
            WHERE 
                cliente_id = :id AND data_abertura >= DATE_SUB(NOW(), INTERVAL :meses MONTH)
            GROUP BY mes_label 
            ORDER BY DATE_FORMAT(data_abertura, '%Y-%m') ASC
        ";
        $stmt_cliente = $pdo->prepare($sql_cliente);
        $stmt_cliente->bindParam(':id', $cliente_id, PDO::PARAM_INT);
        $stmt_cliente->bindParam(':meses', $meses_historicos, PDO::PARAM_INT);
        $stmt_cliente->execute();
        $cliente_data_raw = $stmt_cliente->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // Garante que o histórico tenha zeros para os meses sem chamados
        $cliente_data_hist = [];
        foreach ($total_data_hist['labels_total'] as $mes) {
            $cliente_data_hist[] = $cliente_data_raw[$mes] ?? 0;
        }

        $previsao = simular_previsao_mensal($meses_futuros, 'cliente', $total_data_hist['labels_total'], $cliente_data_hist);

        $js_charts['cliente']['datasets'][] = [
            'label' => htmlspecialchars($cliente_nome),
            'data_hist' => $previsao['historico'],
            'data_prev' => $previsao['previsao'],
            'color' => $cores_cliente[$i % count($cores_cliente)],
        ];
        $i++;
        $js_charts['cliente']['labels'] = json_encode($previsao['labels']);
    }

} catch (PDOException $e) {
    // Captura o erro para exibição na página
    $erro = "Erro ao buscar dados para os relatórios: " . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Relatórios de Previsão</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../tema.php"> 
    <link rel="stylesheet" href="../css/crud_styles.css"> 
    <link rel="stylesheet" href="../css/index.css"> 
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    
    <style>
        .chart-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
            margin-top: 20px;
        }
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            max-width: 100%;
            height: 500px; /* Altura fixa para todos os gráficos */
        }
        canvas {
            width: 100% !important;
            height: 100% !important;
        }
    </style>
</head>
<body>

<?php include_once '../navbar.php'; ?>

<div class="container main-content">
    <h2><i class="fa-solid fa-chart-line"></i> Relatórios de Previsão Temporal (ML)</h2>
    
    <?php if ($erro): ?><p class="error"><?php echo $erro; ?></p><?php endif; ?>

    <p class="info"><i class="fa-solid fa-info-circle"></i> Histórico dos últimos **<?php echo $meses_historicos; ?>** meses (linha sólida) e **previsão** para os próximos **<?php echo $meses_futuros; ?>** meses (linha tracejada).</p>

    <div class="chart-grid">
        
        <div class="chart-container">
            <h3>1. Volume Total de Chamados</h3>
            <canvas id="totalChamadosChart"></canvas>
        </div>
        
        <div class="chart-container">
            <h3>2. Volume de Chamados por Equipe</h3>
            <canvas id="equipeChart"></canvas>
        </div>
        
        <div class="chart-container">
            <h3>3. Volume de Chamados por Urgência</h3>
            <canvas id="prioridadeChart"></canvas>
        </div>
        
        <div class="chart-container">
            <h3>4. Volume de Chamados por Cliente (Top 5)</h3>
            <canvas id="clienteChart"></canvas>
        </div>

    </div>
</div>

<script>
    // Função utilitária para criar o gráfico de série temporal
    function createTimeSeriesChart(ctx, labels, datasets) {
        let chartDatasets = [];
        
        datasets.forEach(function(ds) {
            
            // 1. Dataset Histórico (Linha sólida)
            chartDatasets.push({
                label: ds.label + ' (Hist.)',
                data: ds.data_hist,
                borderColor: ds.color,
                backgroundColor: ds.color.replace('1)', '0.5)'),
                borderWidth: 2,
                tension: 0.3,
                fill: false,
                pointRadius: 3
            });
            
            // 2. Dataset Previsão (Linha tracejada que começa no último ponto do histórico)
            let prevData = Array(ds.data_hist.length - 1).fill(null).concat(ds.data_hist[ds.data_hist.length - 1], ds.data_prev);

            chartDatasets.push({
                label: ds.label + ' (Prev.)',
                data: prevData,
                borderColor: ds.color,
                backgroundColor: ds.color.replace('1)', '0.1)'),
                borderWidth: 2,
                borderDash: [5, 5],
                tension: 0.3,
                fill: false,
                pointRadius: 0
            });
        });

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: chartDatasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Volume de Chamados'
                        },
                        // Garante que o eixo Y seja sempre inteiro
                        ticks: {
                            callback: function(value) {
                                if (value % 1 === 0) return value;
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 20
                        }
                    }
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        
        const chartsData = <?php echo json_encode($js_charts); ?>;
        
        // --- 1. GRÁFICO TOTAL ---
        if (chartsData.total && document.getElementById('totalChamadosChart')) {
            const totalData = [{
                label: 'Total',
                data_hist: chartsData.total.historico,
                data_prev: chartsData.total.previsao,
                color: 'rgba(52, 152, 219, 1)' // Cor Primária
            }];
            createTimeSeriesChart(
                document.getElementById('totalChamadosChart'),
                JSON.parse(chartsData.total.labels),
                totalData
            );
        }
        
        // --- 2. GRÁFICO POR EQUIPE ---
        if (chartsData.equipe && chartsData.equipe.labels && document.getElementById('equipeChart')) {
             createTimeSeriesChart(
                document.getElementById('equipeChart'),
                JSON.parse(chartsData.equipe.labels),
                chartsData.equipe.datasets
            );
        }
        
        // --- 3. GRÁFICO POR PRIORIDADE ---
        if (chartsData.prioridade && chartsData.prioridade.labels && document.getElementById('prioridadeChart')) {
             createTimeSeriesChart(
                document.getElementById('prioridadeChart'),
                JSON.parse(chartsData.prioridade.labels),
                chartsData.prioridade.datasets
            );
        }
        
        // --- 4. GRÁFICO POR CLIENTE (TOP 5) ---
        if (chartsData.cliente && chartsData.cliente.labels && document.getElementById('clienteChart')) {
             createTimeSeriesChart(
                document.getElementById('clienteChart'),
                JSON.parse(chartsData.cliente.labels),
                chartsData.cliente.datasets
            );
        }
    });
</script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="scripts.js"></script> 
</body>
</html>