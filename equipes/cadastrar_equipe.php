<?php
require_once '../config.php'; 
require_once '../ml_service.php';

$erro = '';
$usuarios = [];

try {
    // Buscar todos os usuários para o campo de seleção
    $stmt = $pdo->query("SELECT id, nome, email FROM usuarios ORDER BY nome ASC");
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erro = "Erro ao carregar usuários: " . $e->getMessage();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($erro)) {
    $nome_equipe = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $usuarios_selecionados = $_POST['user_ids'] ?? []; 

    if ($nome_equipe) {
        try {
            // Início da transação para operações de múltiplas tabelas
            $pdo->beginTransaction();

            // 1. Inserir a nova equipe
            $sql_equipe = "INSERT INTO equipes (nome) VALUES (?)";
            $stmt_equipe = $pdo->prepare($sql_equipe);
            $stmt_equipe->execute([$nome_equipe]);
            
            // Pega o ID da equipe recém-inserida
            $nova_equipe_id = $pdo->lastInsertId();

            // 2. Vincular usuários (Inserção N:N)
            if (!empty($usuarios_selecionados)) {
                $sql_vinculo = "INSERT INTO equipes_usuarios (equipe_id, usuario_id) VALUES (?, ?)";
                $stmt_vinculo = $pdo->prepare($sql_vinculo);

                foreach ($usuarios_selecionados as $user_id) {
                    $stmt_vinculo->execute([$nova_equipe_id, $user_id]);
                }
            }

            $pdo->commit(); // Confirma
            header("Location: equipes.php?success=created");
            exit();

        } catch (PDOException $e) {
            $pdo->rollBack(); // Desfaz em caso de erro
            $erro = "Erro ao cadastrar equipe e usuários: " . $e->getMessage();
        }
    } else {
        $erro = "O nome da equipe é obrigatório.";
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
    <h2>Cadastrar Nova Equipe</h2>
    
    <?php if ($erro): ?>
        <p class="error"><?php echo $erro; ?></p>
    <?php endif; ?>

    <form action="" method="POST" class="crud-form">
        <label for="nome">Nome da Equipe:</label>
        <input type="text" id="nome" name="nome" required>

        <label for="user_ids">Vincular Usuários:</label>
        <select id="user_ids" name="user_ids[]" multiple size="10">
            <?php foreach ($usuarios as $usuario): ?>
                <option value="<?php echo $usuario['id']; ?>">
                    <?php echo htmlspecialchars($usuario['nome']) . " (" . htmlspecialchars($usuario['email']) . ")"; ?>
                </option>
            <?php endforeach; ?>
        </select>
        <small style="display: block; margin-top: 5px;">Dica: Segure CTRL (Windows) ou Command (Mac) para selecionar múltiplos usuários.</small>

        <button type="submit" class="btn btn-primary">Cadastrar Equipe</button>
        <a href="equipes.php" class="btn btn-secondary">Cancelar</a>
    </form>
</div>
</body>
</html>