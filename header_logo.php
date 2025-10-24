<?php
// Certifica-se de que a conexão PDO está disponível
if (!isset($pdo)) {
    require_once './config.php'; 
}

$logo_html = '';
$logo_path = null;
$logo_alt = "Logo do Sistema";

try {
    // Busca o caminho da logo na tabela de configurações (ID 1)
    $stmt = $pdo->query("SELECT logo_path FROM configuracoes WHERE id = 1");
    $logo_path = $stmt->fetchColumn(); 

    // Verifica se existe um caminho e se o arquivo realmente existe
    if ($logo_path && file_exists($logo_path)) {
        // Gera o HTML da imagem
        $logo_html = '<img src="' . htmlspecialchars($logo_path) . '" alt="' . $logo_alt . '" class="system-logo">';
    } else {
        // Caso não haja logo, exibe apenas o nome do sistema (fallback)
        $logo_html = '<span class="system-title">Meu Sistema CRM</span>';
    }

} catch (PDOException $e) {
    // Em caso de erro no banco, exibe o fallback
    $logo_html = '<span class="system-title">Meu Sistema CRM</span>';
}

// O arquivo apenas define a variável $logo_html.
// Ele não deve gerar output.
?>