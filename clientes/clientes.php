<?php
require_once '../config.php';
require_once '../ml_service.php';

try {
    // Busca os dados básicos dos clientes
    $stmt = $pdo->query("SELECT id, nome, documento, valor_contrato, email, telefone FROM clientes ORDER BY nome ASC");
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $erro = null;
} catch (PDOException $e) {
    $erro = "Erro ao carregar a lista de clientes: " . $e->getMessage();
    $clientes = [];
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
        <h2>Lista de Clientes</h2>
        <a href="cadastrar_cliente.php" class="btn btn-success">Novo Cliente</a>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php endif; ?>

        <table class="crud-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome / Razão Social</th>
                    <th>CNPJ/CPF</th>
                    <th>Contrato</th>
                    <th>E-mail</th>
                    <th>Telefone</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($clientes) > 0): ?>
                    <?php foreach ($clientes as $cliente): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($cliente['id']); ?></td>
                            <td><?php echo htmlspecialchars($cliente['nome']); ?></td>
                            <td><?php echo htmlspecialchars($cliente['documento']); ?></td>
                            <td>R$ <?php echo number_format($cliente['valor_contrato'], 2, ',', '.'); ?></td>
                            <td><?php echo htmlspecialchars($cliente['email']); ?></td>
                            <td><?php echo htmlspecialchars($cliente['telefone']); ?></td>
                            <td class="actions">
                                <a href="editar_cliente.php?id=<?php echo $cliente['id']; ?>" class="btn-action edit">Editar</a>
                                <a href="ver_cliente.php?id=<?php echo $cliente['id']; ?>" class="btn-action view">Ver Detalhes</a>
                                <a href="excluir_cliente.php?id=<?php echo $cliente['id']; ?>" class="btn-action delete"
                                    onclick="return confirm('Tem certeza que deseja excluir o cliente <?php echo $cliente['nome']; ?>?');">Excluir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">Nenhum cliente cadastrado.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>

</html>