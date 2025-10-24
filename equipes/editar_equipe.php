<?php
require_once '../config.php'; 
require_once '../ml_service.php';

$equipe_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$erro = '';
$equipe_atual = null;
$usuarios = [];
$usuarios_vinculados_ids = []; // Array para guardar os IDs dos membros

if (!$equipe_id) {
    header("Location: equipes.php");
    exit();
}

try {
    // 1. Buscar todos os usuários disponíveis
    $stmt_users = $pdo->query("SELECT id, nome, email FROM usuarios ORDER BY nome ASC");
    $usuarios = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

    // 2. Buscar a equipe atual
    $stmt_equipe = $pdo->prepare("SELECT id, nome FROM equipes WHERE id = ?");
    $stmt_equipe->execute([$equipe_id]);
    $equipe_atual = $stmt_equipe->fetch(PDO::FETCH_ASSOC);

    if (!$equipe_atual) {
        throw new Exception("Equipe não encontrada.");
    }

    // 3. Buscar os IDs dos usuários atualmente vinculados
    $stmt_vinculos = $pdo->prepare("SELECT usuario_id FROM equipes_usuarios WHERE equipe_id = ?");
    $stmt_vinculos->execute([$equipe_id]);
    $usuarios_vinculados_ids = $stmt_vinculos->fetchAll(PDO::FETCH_COLUMN, 0); // Pega apenas a coluna usuario_id
    
} catch (Exception $e) {
    $erro = $e->getMessage();
}


// Lógica para processar a atualização (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && $equipe_atual && !$erro) {
    $novo_nome  = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $novos_usuarios_ids = $_POST['user_ids'] ?? [];
    
    if (empty($novo_nome)) {
        $erro = "O nome da equipe não pode ser vazio.";
    } else {
        try {
            $pdo->beginTransaction();

            // A. Atualiza o nome da equipe
            $sql_update = "UPDATE equipes SET nome=? WHERE id=?";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute([$novo_nome, $equipe_id]);
            
            // B. Remove todos os vínculos antigos
            $sql_delete_vinculos = "DELETE FROM equipes_usuarios WHERE equipe_id = ?";
            $stmt_delete = $pdo->prepare($sql_delete_vinculos);
            $stmt_delete->execute([$equipe_id]);

            // C. Insere os novos vínculos
            if (!empty($novos_usuarios_ids)) {
                $sql_insert_vinculos = "INSERT INTO equipes_usuarios (equipe_id, usuario_id) VALUES (?, ?)";
                $stmt_insert = $pdo->prepare($sql_insert_vinculos);

                foreach ($novos_usuarios_ids as $user_id) {
                    $stmt_insert->execute([$equipe_id, $user_id]);
                }
            }

            $pdo->commit();
            header("Location: equipes.php?success=updated");
            exit();

        } catch (PDOException $e) {
            $pdo->rollBack();
            $erro = "Erro ao atualizar equipe e vínculos: " . $e->getMessage();
        }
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
    <h2>Editar Equipe: <?php echo htmlspecialchars($equipe_atual['nome'] ?? 'Erro'); ?></h2>
    
    <?php if ($erro): ?>
        <p class="error"><?php echo $erro; ?></p>
    <?php endif; ?>

    <?php if ($equipe_atual): ?>
        <form action="editar_equipe.php?id=<?php echo $equipe_id; ?>" method="POST" class="crud-form">
            
            <label for="nome">Nome da Equipe:</label>
            <input type="text" id="nome" name="nome" 
                   value="<?php echo htmlspecialchars($equipe_atual['nome']); ?>" required>

            <label for="user_ids">Membros da Equipe:</label>
            <select id="user_ids" name="user_ids[]" multiple size="10">
                <?php foreach ($usuarios as $usuario): ?>
                    <?php 
                        // Verifica se o ID do usuário está no array de IDs vinculados para pré-selecionar
                        $selected = in_array($usuario['id'], $usuarios_vinculados_ids) ? 'selected' : '';
                    ?>
                    <option value="<?php echo $usuario['id']; ?>" <?php echo $selected; ?>>
                        <?php echo htmlspecialchars($usuario['nome']) . " (" . htmlspecialchars($usuario['email']) . ")"; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small style="display: block; margin-top: 5px;">Segure CTRL/Command para selecionar múltiplos.</small>

            <button type="submit" class="btn btn-primary">Salvar Alterações</button>
            <a href="equipes.php" class="btn btn-secondary">Cancelar</a>
        </form>
    <?php endif; ?>
</div>
</body>
</html>