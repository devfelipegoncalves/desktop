<?php
require_once '../config.php';
require_once '../ml_service.php';

try {
    // Busca as equipes e o total de membros usando JOIN e GROUP BY
    $sql = "
        SELECT 
            e.id, 
            e.nome, 
            COUNT(eu.usuario_id) AS total_membros
        FROM 
            equipes e
        LEFT JOIN 
            equipes_usuarios eu ON e.id = eu.equipe_id
        GROUP BY 
            e.id, e.nome
        ORDER BY 
            e.nome ASC
    ";
    $stmt = $pdo->query($sql);
    $equipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $erro = null;
} catch (PDOException $e) {
    $erro = "Erro ao carregar a lista de equipes: " . $e->getMessage();
    $equipes = [];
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
        <h2>Lista de Equipes</h2>
        <a href="cadastrar_equipe.php" class="btn btn-success">Nova Equipe</a>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php endif; ?>

        <table class="crud-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome da Equipe</th>
                    <th>Total de Membros</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($equipes) > 0): ?>
                    <?php foreach ($equipes as $equipe): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($equipe['id']); ?></td>
                            <td><?php echo htmlspecialchars($equipe['nome']); ?></td>
                            <td><?php echo htmlspecialchars($equipe['total_membros']); ?></td>
                            <td class="actions">
                                <a href="editar_equipe.php?id=<?php echo $equipe['id']; ?>" class="btn-action edit">Editar</a>
                                <a href="ver_equipe.php?id=<?php echo $equipe['id']; ?>" class="btn-action view">Ver Membros</a>
                                <a href="excluir_equipe.php?id=<?php echo $equipe['id']; ?>" class="btn-action delete"
                                    onclick="return confirm('Tem certeza que deseja excluir a equipe <?php echo $equipe['nome']; ?>? Isso removerá todos os vínculos.');">Excluir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">Nenhuma equipe cadastrada.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>

</html>