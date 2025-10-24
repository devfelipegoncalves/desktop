<?php
require_once '../config.php';
require_once '../ml_service.php';

try {
    // Busca todos os produtos
    $stmt = $pdo->query("SELECT id, nome, descricao, data_criacao FROM produtos ORDER BY nome ASC");
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $erro = null;
} catch (PDOException $e) {
    $erro = "Erro ao carregar a lista de produtos: " . $e->getMessage();
    $produtos = [];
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
        <h2>Lista de Produtos</h2>
        <a href="cadastrar_produto.php" class="btn btn-success">Novo Produto</a>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php endif; ?>

        <table class="crud-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome do Produto</th>
                    <th>Data de Criação</th>
                    <th>Descrição (Resumo)</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($produtos) > 0): ?>
                    <?php foreach ($produtos as $produto): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($produto['id']); ?></td>
                            <td><?php echo htmlspecialchars($produto['nome']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($produto['data_criacao'])); ?></td>
                            <td><?php echo substr(htmlspecialchars($produto['descricao']), 0, 50) . (strlen($produto['descricao']) > 50 ? '...' : ''); ?></td>
                            <td class="actions">
                                <a href="editar_produto.php?id=<?php echo $produto['id']; ?>" class="btn-action edit">Editar</a>
                                <a href="ver_produto.php?id=<?php echo $produto['id']; ?>" class="btn-action view">Ver Detalhes</a>
                                <a href="excluir_produto.php?id=<?php echo $produto['id']; ?>" class="btn-action delete"
                                    onclick="return confirm('Tem certeza que deseja excluir o produto <?php echo $produto['nome']; ?>?');">Excluir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5">Nenhum produto cadastrado.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>

</html>