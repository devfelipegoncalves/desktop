<?php
require_once '../config.php';
require_once '../ml_service.php';

$user_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$erro = '';
$usuario_atual = null;

if (!$user_id) {
    header("Location: usuarios.php");
    exit();
}

try {
    // 1. Lógica para buscar os dados atuais
    $stmt = $pdo->prepare("SELECT nome, email, cpf, data_nascimento FROM usuarios WHERE id = ?");
    $stmt->execute([$user_id]);
    $usuario_atual = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario_atual) {
        throw new Exception("Usuário não encontrado.");
    }
} catch (Exception $e) {
    $erro = $e->getMessage();
}


// 2. Lógica para processar a atualização (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && $usuario_atual) {
    $novo_nome  = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $novo_email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $novo_cpf = filter_input(INPUT_POST, 'cpf', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $nova_data_nascimento = filter_input(INPUT_POST, 'data_nascimento', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $nova_senha = $_POST['senha'] ?? '';

    // Constrói a query de forma dinâmica para incluir a senha APENAS se ela for alterada
    $sql = "UPDATE usuarios SET nome=?, email=?, cpf=?, data_nascimento=?";
    $params = [$novo_nome, $novo_email, $novo_cpf, $nova_data_nascimento];

    if (!empty($nova_senha)) {
        $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        $sql .= ", senha=?";
        $params[] = $senha_hash; // Adiciona a nova senha ao final dos parâmetros
    }

    $sql .= " WHERE id=?";
    $params[] = $user_id; // Adiciona o ID ao final dos parâmetros

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        // Redireciona
        header("Location: usuarios.php?success=updated");
        exit();
    } catch (PDOException $e) {
        $erro = "Erro ao atualizar: " . $e->getMessage();
    }
}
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
        <h2>Editar Usuário: <?php echo htmlspecialchars($usuario_atual['nome'] ?? 'Erro'); ?></h2>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php endif; ?>

        <?php if ($usuario_atual): ?>
            <form action="editar_usuario.php?id=<?php echo $user_id; ?>" method="POST" class="crud-form">

                <label for="nome">Nome Completo:</label>
                <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($usuario_atual['nome']); ?>" required>

                <label for="email">E-mail:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($usuario_atual['email']); ?>" required>

                <label for="cpf">CPF:</label>
                <input type="text" id="cpf" name="cpf" value="<?php echo htmlspecialchars($usuario_atual['cpf']); ?>" required>

                <label for="data_nascimento">Data de Nascimento:</label>
                <input type="date" id="data_nascimento" name="data_nascimento" value="<?php echo htmlspecialchars($usuario_atual['data_nascimento']); ?>" required>

                <label for="senha">Nova Senha (deixe vazio para manter a atual):</label>
                <input type="password" id="senha" name="senha">

                <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                <a href="usuarios.php" class="btn btn-secondary">Cancelar</a>
            </form>
        <?php endif; ?>
    </div>
</body>

</html>