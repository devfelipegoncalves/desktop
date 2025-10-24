<?php
require_once '../config.php';
require_once '../ml_service.php';

$produto_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$erro = '';
$produto_atual = null;

if (!$produto_id) {
    header("Location: produtos.php");
    exit();
}

try {
    // 1. Lógica para buscar os dados atuais
    $stmt = $pdo->prepare("SELECT nome, descricao, data_criacao FROM produtos WHERE id = ?");
    $stmt->execute([$produto_id]);
    $produto_atual = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$produto_atual) {
        throw new Exception("Produto não encontrado.");
    }
} catch (Exception $e) {
    $erro = $e->getMessage();
}


// 2. Lógica para processar a atualização (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && $produto_atual && !$erro) {

    $novo_nome           = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $nova_descricao      = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $nova_data_criacao   = filter_input(INPUT_POST, 'data_criacao', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    if ($novo_nome && $nova_data_criacao) {
        try {
            // Atualiza no DB
            $sql = "UPDATE produtos SET nome=?, descricao=?, data_criacao=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $novo_nome,
                $nova_descricao,
                $nova_data_criacao,
                $produto_id
            ]);

            // Redireciona
            header("Location: produtos.php?success=updated");
            exit();
        } catch (PDOException $e) {
            $erro = "Erro ao atualizar: " . $e->getMessage();
        }
    } else {
        $erro = "Nome do produto e Data de Criação são obrigatórios.";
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
        <h2>Editar Produto: <?php echo htmlspecialchars($produto_atual['nome'] ?? '...'); ?></h2>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php endif; ?>

        <?php if ($produto_atual): ?>
            <form action="editar_produto.php?id=<?php echo $produto_id; ?>" method="POST" class="crud-form">

                <label for="nome">Nome do Produto:</label>
                <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($produto_atual['nome']); ?>" required>

                <label for="data_criacao">Data de Criação:</label>
                <input type="date" id="data_criacao" name="data_criacao" value="<?php echo htmlspecialchars($produto_atual['data_criacao']); ?>" required>

                <label for="descricao">Descrição:</label>
                <textarea id="descricao" name="descricao" rows="4"><?php echo htmlspecialchars($produto_atual['descricao']); ?></textarea>

                <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                <a href="produtos.php" class="btn btn-secondary">Cancelar</a>
            </form>
        <?php endif; ?>
    </div>
</body>

</html>