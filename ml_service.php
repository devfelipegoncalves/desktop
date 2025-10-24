<?php
// Exemplo de função para prever Prioridade e Equipe usando uma API externa
function prever_ml($titulo, $descricao, $cliente_id, $produto_id) {
    // URL da sua API de Machine Learning (MUDAR PARA SUA URL REAL)
    $api_url = "http://localhost:5000/predict"; 
    
    $dados = [
        'titulo' => $titulo,
        'descricao' => $descricao,
        'cliente_id' => $cliente_id,
        'produto_id' => $produto_id
    ];
    
    // Configuração do cURL
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($dados));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen(json_encode($dados))
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 200 && $response) {
        $resultado = json_decode($response, true);
        
        // Exemplo do formato de retorno da API: 
        // {'prioridade': 'alta', 'equipe_sugerida_id': 3, 'confianca': 0.85}
        return [
            'prioridade' => $resultado['prioridade'] ?? 'media', // Padrão se a API falhar
            'equipe_id' => $resultado['equipe_sugerida_id'] ?? null
        ];
    } else {
        // Logar o erro da API, mas retornar um valor seguro para continuar o cadastro
        error_log("Erro ao acessar API ML. HTTP Code: " . $http_code);
        return [
            'prioridade' => 'media',
            'equipe_id' => null
        ];
    }
}