<?php
// O config.php inicia a sessão e inclui a conexão PDO
require_once 'config.php'; 

// Verifica se a requisição é um POST e se os campos foram enviados
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    // Verifica se os campos estão vazios
    if (empty($email) || empty($senha)) {
        header("Location: login.php?error=empty");
        exit();
    }

    try {
        // 1. Prepara a consulta para buscar o usuário pelo email
        // A consulta deve trazer todos os dados, incluindo a senha (hashed) e o nível de acesso.
        $stmt = $pdo->prepare("SELECT id, nome, email, senha, nivel_acesso FROM usuarios WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. Verifica se o usuário foi encontrado e se a senha está correta
        if ($usuario) {
            // Verifica a senha usando password_verify para senhas hashed (armazenadas com password_hash)
            if (password_verify($senha, $usuario['senha'])) {
                
                // Login bem-sucedido: Salva dados essenciais na sessão
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
                
                // 3. Lógica Específica para CLIENTES (Nível 1)
                // Se o usuário logado for um cliente, precisamos obter o ID do cliente
                // para filtrar os chamados.
                if ($usuario['nivel_acesso'] == 1) {
                    $stmt_cliente = $pdo->prepare("SELECT id FROM clientes WHERE email = ?");
                    $stmt_cliente->execute([$usuario['email']]);
                    $cliente = $stmt_cliente->fetch();
                    
                    if ($cliente) {
                        $_SESSION['cliente_id'] = $cliente['id']; 
                    } else {
                        // Caso extremo: Usuário Nível 1, mas sem registro na tabela 'clientes'.
                        // Idealmente, isso não deve acontecer se a sua lógica de cadastro estiver correta.
                        error_log("Cliente Nível 1 autenticado, mas sem ID na tabela 'clientes'. Email: " . $email);
                        // Permitimos o acesso, mas sem o 'cliente_id' ele não verá chamados.
                    }
                }
                
                // 4. Redireciona para o painel principal
                // Também regeneramos o ID da sessão para prevenir Session Fixation Attack
                session_regenerate_id(true); 
                header("Location: index.php");
                exit();
                
            } else {
                // Senha inválida
                header("Location: login.php?error=invalid");
                exit();
            }
        } else {
            // Usuário não encontrado
            header("Location: login.php?error=invalid");
            exit();
        }

    } catch (PDOException $e) {
        // Erro no banco de dados
        error_log("Erro de autenticação no DB: " . $e->getMessage());
        header("Location: login.php?error=db");
        exit();
    }
} else {
    // Tentativa de acesso direto a auth.php
    header("Location: login.php");
    exit();
}
?>