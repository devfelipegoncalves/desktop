<?php
require_once '../config.php';
require_once '../ml_service.php';

$cliente_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$erro = '';
$cliente_atual = null;
$config_sincronizacao = false; // Estado inicial da configuração

if (!$cliente_id) {
    header("Location: clientes.php");
    exit();
}

try {
    // 1. Carregar configuração de sincronização
    $stmt_config = $pdo->query("SELECT cliente_virar_usuario FROM configuracoes WHERE id = 1");
    $config_sincronizacao = $stmt_config->fetchColumn(); // Pega apenas o valor booleano

    // 2. Lógica para buscar os dados atuais do cliente
    $stmt = $pdo->prepare("SELECT nome, documento, valor_contrato, endereco, telefone, email, descricao FROM clientes WHERE id = ?");
    $stmt->execute([$cliente_id]);
    $cliente_atual = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cliente_atual) {
        throw new Exception("Cliente não encontrado.");
    }
} catch (Exception $e) {
    $erro = $e->getMessage();
}


// 3. Lógica para processar a atualização (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && $cliente_atual && !$erro) {
    
    // Coletar e Sanear os dados do formulário
    $novo_nome           = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $novo_documento      = filter_input(INPUT_POST, 'documento', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $novo_valor_contrato = filter_input(INPUT_POST, 'valor_contrato', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $novo_endereco       = filter_input(INPUT_POST, 'endereco', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $novo_telefone       = filter_input(INPUT_POST, 'telefone', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $novo_email          = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $nova_descricao      = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    
    // Novo campo de senha (opcional)
    $nova_senha          = filter_input(INPUT_POST, 'nova_senha', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    // Converte o valor do contrato
    $novo_valor_contrato = $novo_valor_contrato ? floatval(str_replace(',', '.', $novo_valor_contrato)) : 0.00;

    if ($novo_nome && $novo_documento && $novo_email) {
        try {
            $pdo->beginTransaction();
            
            // A. Atualiza o Cliente
            $sql_update_cliente = "UPDATE clientes SET nome=?, documento=?, valor_contrato=?, endereco=?, telefone=?, email=?, descricao=? WHERE id=?";
            $stmt_cliente = $pdo->prepare($sql_update_cliente);
            $stmt_cliente->execute([
                $novo_nome, 
                $novo_documento, 
                $novo_valor_contrato, 
                $novo_endereco, 
                $novo_telefone, 
                $novo_email, 
                $nova_descricao,
                $cliente_id
            ]);

            // B. Sincronização com a tabela 'usuarios' e Senha
            if ($config_sincronizacao) {
                
                // Primeiro, verifica se o usuário (cliente) já existe pelo email
                $stmt_check = $pdo->prepare("SELECT COUNT(id) FROM usuarios WHERE email = ?");
                $stmt_check->execute([$cliente_atual['email']]); // Usa o email ANTIGO para checar
                $existe_usuario = $stmt_check->fetchColumn();

                if ($existe_usuario) {
                    // O usuário existe: Atualiza dados e, se for fornecida, a senha
                    $updates = [];
                    $params = [];
                    
                    $updates[] = "nome = ?";
                    $params[] = $novo_nome;

                    $updates[] = "cpf = ?";
                    $params[] = $novo_documento;

                    $updates[] = "email = ?";
                    $params[] = $novo_email;
                    
                    // Se uma nova senha foi digitada, hash e adiciona à atualização
                    if (!empty($nova_senha)) {
                        $updates[] = "senha = ?";
                        $params[] = password_hash($nova_senha, PASSWORD_DEFAULT);
                    }
                    
                    // Adiciona a cláusula WHERE
                    $params[] = $cliente_atual['email']; // Usa o email antigo como identificador

                    if (!empty($updates)) {
                        $sql_update_user = "UPDATE usuarios SET " . implode(', ', $updates) . " WHERE email = ?";
                        $stmt_user = $pdo->prepare($sql_update_user);
                        $stmt_user->execute($params);
                    }
                } elseif (!empty($nova_senha)) {
                    // O cliente não era usuário, mas a função está ativa E o admin setou uma senha. Cria o usuário.
                    $sql_insert_user = "INSERT INTO usuarios (nome, email, cpf, senha) VALUES (?, ?, ?, ?)";
                    $stmt_insert = $pdo->prepare($sql_insert_user);
                    $stmt_insert->execute([
                        $novo_nome, 
                        $novo_email, 
                        $novo_documento, 
                        password_hash($nova_senha, PASSWORD_DEFAULT)
                    ]);
                }
                
                // Se a função está ativa, mas nenhuma senha foi digitada, o cliente já deve ter sido criado
                // através do módulo de Configurações, então apenas atualizamos os dados.
            }
            
            $pdo->commit();
            header("Location: clientes.php?success=updated");
            exit();
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() == '23000') {
                $erro = "Erro: O CNPJ/CPF ou E-mail já está em uso por outro registro.";
            } else {
                $erro = "Erro ao atualizar: " . $e->getMessage();
            }
        }
    } else {
        $erro = "Nome, CNPJ/CPF e E-mail são obrigatórios.";
    }
}

// Formata o valor do contrato para exibição no campo
$valor_exibicao = number_format($cliente_atual['valor_contrato'] ?? 0.00, 2, '.', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/crud_styles.css">
    <link rel="stylesheet" href="../css/index.css">
    <title>Document</title>
</head>
<body>
        <?php
    include_once("../navbar.php");
    ?>
    <div class="container">
    <h2>Editar Cliente: <?php echo htmlspecialchars($cliente_atual['nome'] ?? 'Erro'); ?></h2>
    
    <?php if ($erro): ?>
        <p class="error"><?php echo $erro; ?></p>
    <?php endif; ?>

    <?php if ($cliente_atual): ?>
        <form action="editar_cliente.php?id=<?php echo $cliente_id; ?>" method="POST" class="crud-form">
            
            <fieldset>
                <legend>Dados do Cliente</legend>
                <label for="nome">Nome / Razão Social:</label>
                <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($cliente_atual['nome']); ?>" required>

                <label for="documento">CNPJ ou CPF:</label>
                <input type="text" id="documento" name="documento" value="<?php echo htmlspecialchars($cliente_atual['documento']); ?>" required>

                <label for="email">E-mail:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($cliente_atual['email']); ?>" required>
            </fieldset>

            <?php if ($config_sincronizacao): ?>
            <fieldset style="margin-top: 25px;">
                <legend style="color: #007bff;">Credenciais de Acesso (Cliente/Usuário)</legend>
                
                <p style="font-size: 0.9em; color: #555; margin-bottom: 15px;">
                    Este cliente está apto a ser um usuário. Para **alterar ou definir a senha**, insira o novo valor abaixo.
                </p>

                <label for="nova_senha">Nova Senha:</label>
                <input type="password" id="nova_senha" name="nova_senha" placeholder="Deixe em branco para não alterar a senha">
            </fieldset>
            <?php endif; ?>
            
            <fieldset style="margin-top: 25px;">
                <legend>Informações Adicionais</legend>
                <label for="valor_contrato">Valor do Contrato (R$):</label>
                <input type="text" id="valor_contrato" name="valor_contrato" value="<?php echo $valor_exibicao; ?>">

                <label for="endereco">Endereço:</label>
                <input type="text" id="endereco" name="endereco" value="<?php echo htmlspecialchars($cliente_atual['endereco']); ?>">

                <label for="telefone">Telefone:</label>
                <input type="text" id="telefone" name="telefone" value="<?php echo htmlspecialchars($cliente_atual['telefone']); ?>">
                
                <label for="descricao">Descrição / Detalhes do Contrato:</label>
                <textarea id="descricao" name="descricao" rows="4"><?php echo htmlspecialchars($cliente_atual['descricao']); ?></textarea>
            </fieldset>

            <button type="submit" class="btn btn-primary" style="margin-top: 30px;">Salvar Alterações</button>
            <a href="clientes.php" class="btn btn-secondary">Cancelar</a>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
