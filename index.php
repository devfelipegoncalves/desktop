<?php
// O config.php inicia a sessão e verifica se o login expirou
require_once 'config.php'; 
// Inclui a lógica da logo e define a variável $logo_html
require_once 'header_logo.php'; 

// Obtém o nível de acesso do usuário logado. O padrão 0 é para segurança.
$nivel_acesso = $_SESSION['nivel_acesso'] ?? 0;
// Define se o usuário tem permissão de Gestão Interna (Nível 5)
$is_interno = ($nivel_acesso == 5);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Painel Principal - <?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? 'Sistema'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="tema.php"> 
    <link rel="stylesheet" href="./css/index.css">     
    <link rel="stylesheet" href="./css/crud_styles.css"> 
</head>
<body>

    <div class="container main-content">
        
        <div class="header-index">
            <div class="system-branding">
                <?php echo $logo_html; ?>
            </div>
            <div class="welcome-message">
                <?php if ($is_interno): ?>
                    <h1>Bem-vindo(a), Colaborador(a) <?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? 'Usuário'); ?>!</h1>
                    <p>Selecione um módulo para começar a gerenciar o CRM.</p>
                <?php else: ?>
                    <h1>Bem-vindo(a), Cliente <?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? 'Cliente'); ?>!</h1>
                    <p>Aqui você pode acompanhar seus chamados e solicitar suporte.</p>
                <?php endif; ?>
                
                <?php 
                // Exibe a mensagem de Acesso Negado se redirecionado do config.php
                if (isset($_GET['access_denied'])): 
                ?>
                    <p class="error" style="margin-top: 15px;">Acesso Negado: Você não tem permissão para visualizar aquela página.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="module-group">
            <h3>Gestão de Chamados</h3>
            <div class="module-actions">
                
                <a href="chamados/chamados.php" class="btn btn-primary">
                    <i class="fa-solid fa-headset"></i> 
                    <?php echo $is_interno ? 'Gerenciar Chamados' : 'Meus Chamados'; ?>
                </a>
                
                <a href="chamados/adicionar_chamado.php" class="btn btn-primary">
                    <i class="fa-solid fa-file-circle-plus"></i> Abrir Novo Chamado
                </a>
            </div>
        </div>

        
        <?php if ($is_interno): ?>
        <div class="module-group">
            <h3>Gestão de Dados</h3>
            <div class="module-actions">
                <a href="usuarios/usuarios.php" class="btn btn-secondary">
                    <i class="fa-solid fa-user-gear"></i> Usuários
                </a>
                <a href="equipes/equipes.php" class="btn btn-secondary">
                    <i class="fa-solid fa-users-gear"></i> Equipes
                </a>
                <a href="clientes/clientes.php" class="btn btn-secondary">
                    <i class="fa-solid fa-handshake"></i> Clientes
                </a>
                <a href="produtos/produtos.php" class="btn btn-secondary">
                    <i class="fa-solid fa-box"></i> Produtos
                </a>
            </div>
        </div>

        <div class="module-group">
            <h3>Sistema e Relatórios</h3>
            <div class="module-actions">
                <a href="relatorios/relatorios.php" class="btn btn-secondary">
                    <i class="fa-solid fa-chart-line"></i> Relatórios
                </a>
                <a href="configuracoes/configuracoes.php" class="btn btn-secondary">
                    <i class="fa-solid fa-gear"></i> Configurações
                </a>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="module-group" style="border-top: none;">
            <div class="module-actions">
                <a href="logout.php" class="btn-action delete">
                    <i class="fa-solid fa-right-from-bracket"></i> Sair do Sistema
                </a>
            </div>
        </div>
        
    </div>
</body>
</html>