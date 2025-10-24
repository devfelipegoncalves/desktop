<?php
// Inclui a conexão (ajuste o caminho se necessário)
require_once '../config.php'; 
require_once '../ml_service.php';

try {
    // Busca todos os usuários, omitindo a senha
    $stmt = $pdo->query("SELECT id, nome, email, cpf, data_nascimento FROM usuarios ORDER BY nome ASC");
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $erro = null;
} catch (PDOException $e) {
    $erro = "Erro ao carregar a lista: " . $e->getMessage();
    $usuarios = [];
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
    <title>Desktop - Usuários</title>
</head>
<body>
    <?php
    include_once("../navbar.php");
    ?>
    <div class="container">
    <h2>Lista de Usuários</h2>
    <a href="cadastrar_usuario.php" class="btn btn-success">Novo Usuário</a>
    
    <?php if ($erro): ?>
        <p class="error"><?php echo $erro; ?></p>
    <?php endif; ?>

    <table class="crud-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nome</th>
                <th>E-mail</th>
                <th>CPF</th>
                <th>Data Nasc.</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($usuarios) > 0): ?>
                <?php foreach ($usuarios as $usuario): ?>
                <tr>
                    <td><?php echo htmlspecialchars($usuario['id']); ?></td>
                    <td><?php echo htmlspecialchars($usuario['nome']); ?></td>
                    <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                    <td><?php echo htmlspecialchars($usuario['cpf']); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($usuario['data_nascimento'])); ?></td>
                    <td class="actions">
                        <a href="editar_usuario.php?id=<?php echo $usuario['id']; ?>" class="btn-action edit">Editar</a>
                        <a href="ver_usuario.php?id=<?php echo $usuario['id']; ?>" class="btn-action view">Ver Detalhes</a>
                        <a href="excluir_usuario.php?id=<?php echo $usuario['id']; ?>" class="btn-action delete" 
                           onclick="return confirm('Tem certeza que deseja excluir <?php echo $usuario['nome']; ?>?');">Excluir</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6">Nenhum usuário cadastrado.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>