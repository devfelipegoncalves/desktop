<?php
// Define o cabeçalho para garantir que o navegador trate este arquivo como CSS
header('Content-Type: text/css');

// O require_once deve apontar para o seu arquivo de conexão
// Se o tema.php estiver na raiz e o config.php estiver na raiz:
require_once 'config.php'; 

// 1. Inicializa as variáveis com valores padrão (fallback)
$primary_color = '#007bff';
$secondary_color = '#6c757d';
$font_name = 'Segoe UI';

// 2. Busca as configurações salvas no banco de dados
try {
    // A consulta é simplificada, pois sabemos que a linha de configuração tem ID 1
    $stmt = $pdo->query("SELECT cor_primaria, cor_secundaria, nome_fonte FROM configuracoes WHERE id = 1");
    $config = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($config) {
        $primary_color = $config['cor_primaria'] ?? $primary_color;
        $secondary_color = $config['cor_secundaria'] ?? $secondary_color;
        $font_name = $config['nome_fonte'] ?? $font_name;
    }

} catch (PDOException $e) {
    // Em caso de falha na conexão ou na busca, os valores padrão serão usados
    // Você pode registrar o erro aqui, mas não deve interromper a exibição do CSS.
    // error_log("Erro ao carregar tema: " . $e->getMessage());
}
?>

/*
    ================================================
    TEMA DINÂMICO GERADO POR PHP
    Configurações carregadas:
    - Cor Primária: <?php echo $primary_color; ?>
    - Fonte: <?php echo $font_name; ?>
    ================================================
*/

:root {
    /* Cores atualizadas (Estas variáveis serão usadas no crud_styles.css) */
    --primary-color: <?php echo $primary_color; ?>;
    --secondary-color: <?php echo $secondary_color; ?>;
    
    /* Outras cores fixas para status (Garantem que os status sempre sejam claros) */
    --success-color: #28a745; 
    --edit-color: #ffc107;      
    --delete-color: #dc3545;    
    --view-color: #17a2b8;
}

/* Aplica a fonte definida pelo usuário */
body {
    font-family: '<?php echo $font_name; ?>', sans-serif;
}

/* Garante que o cabeçalho das tabelas use a cor primária */
.crud-table th {
    background-color: var(--primary-color) !important;
}

/* Garante que a borda de foco do formulário use a cor primária */
.crud-form input:focus, 
.crud-form select:focus, 
.crud-form textarea:focus {
    border-color: var(--primary-color) !important;
    box-shadow: 0 0 0 0.2rem color-mix(in srgb, var(--primary-color) 40%, transparent);
    outline: none;
}

/* Estilo para a tela de login (se estiver usando o estilo do login.php que eu gerei) */
.btn-primary { 
    background-color: var(--primary-color); 
    color: white; 
}
.btn-primary:hover {
    background-color: color-mix(in srgb, var(--primary-color) 80%, black); /* Escurece 20% no hover */
}

/* Estilo para a cor dos ícones de título (se você estiver usando bordas coloridas nos títulos) */
h1, h2 {
    border-bottom-color: var(--primary-color);
}