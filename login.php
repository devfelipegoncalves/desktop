<?php
// Inicia a sessão se ainda não foi iniciada (necessário para a verificação de sessão)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Se o usuário já estiver logado, redireciona para o painel principal
if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

// **INCLUSÃO FUNDAMENTAL:** Busca o caminho da logo e define a variável $logo_html
// Ajuste o caminho se o seu arquivo header_logo.php estiver em outro diretório
require_once 'header_logo.php'; 

$mensagem = '';
if (isset($_GET['error'])) {
    $mensagem = '<p class="error">Credenciais inválidas. Tente novamente.</p>';
} elseif (isset($_GET['expired'])) {
    $mensagem = '<p class="error">Sua sessão expirou por inatividade (2 horas). Faça login novamente.</p>';
} elseif (isset($_GET['logout'])) {
    $mensagem = '<p class="success" style="background-color: #d4edda; color: #155724; padding: 10px; border-radius: 5px;">Sessão encerrada com sucesso.</p>';
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login no Sistema</title>
    <link rel="stylesheet" href="tema.php">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"> 
    
    <style>
        /* Estilos básicos para centralizar o formulário */
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-color: #f8f9fa; /* Fundo claro */
            margin: 0;
            font-family: Arial, sans-serif;
        }
        .login-box {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        
        /* Estilos para a Logo e Título */
        .login-logo {
            text-align: center;
            margin-bottom: 25px;
        }
        .system-logo {
            max-width: 150px; 
            height: auto;
            border: 1px solid #eee; /* Borda sutil para destacar */
            padding: 5px;
            border-radius: 4px;
        }
        .system-title { 
            font-size: 1.8em;
            font-weight: bold;
            color: var(--primary-color, #007bff);
        }
        
        /* Estilos de formulário e mensagens (mantidos para o login) */
        .login-box input[type="text"], 
        .login-box input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .error {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            text-align: center;
        }
        .btn-primary { 
            /* Estilos virão do tema.php e crud_styles.css */
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
            background-color: var(--primary-color, #007bff); 
            color: white; 
        }
    </style>
</head>
<body>
    <div class="login-box">
        
        <div class="login-logo">
            <?php echo $logo_html; ?>
        </div>
        
        <h2>Acesso ao Sistema</h2>
        
        <?php echo $mensagem; ?>

        <form action="auth.php" method="POST">
            <label for="email">E-mail:</label>
            <input type="text" id="email" name="email" required>

            <label for="senha">Senha:</label>
            <input type="password" id="senha" name="senha" required>

            <button type="submit" class="btn-primary">Entrar</button>
        </form>
    </div>
</body>
</html>