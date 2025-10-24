<?php
require_once '../config.php';
require_once '../ml_service.php';

$equipe_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$equipe = null;
$membros = [];
$erro = '';

if (!$equipe_id) {
    header("Location: equipes.php");
    exit();
}

try {
    // 1. Buscar dados da equipe
    $stmt_equipe = $pdo->prepare("SELECT nome, data_criacao FROM equipes WHERE id = ?");
    $stmt_equipe->execute([$equipe_id]);
    $equipe = $stmt_equipe->fetch(PDO::FETCH_ASSOC);

    if (!$equipe) {
        throw new Exception("Equipe não encontrada.");
    }

    // 2. Buscar a lista de membros vinculados
    $sql_membros = "
        SELECT 
            u.nome, 
            u.email, 
            u.cpf 
        FROM 
            usuarios u
        JOIN 
            equipes_usuarios eu ON u.id = eu.usuario_id
        WHERE 
            eu.equipe_id = ?
        ORDER BY
            u.nome ASC
    ";
    $stmt_membros = $pdo->prepare($sql_membros);
    $stmt_membros->execute([$equipe_id]);
    $membros = $stmt_membros->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $erro = "Erro: " . $e->getMessage();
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
        <h2>Detalhes da Equipe: <?php echo htmlspecialchars($equipe['nome'] ?? '...'); ?></h2>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php elseif ($equipe): ?>

            <div class="details-card">
                <p><strong>Nome da Equipe:</strong> <?php echo htmlspecialchars($equipe['nome']); ?></p>
                <p><strong>Data de Criação:</strong> <?php echo date('d/m/Y H:i', strtotime($equipe['data_criacao'])); ?></p>
                <p><strong>Total de Membros:</strong> <?php echo count($membros); ?></p>
            </div>

            <h3>Membros</h3>

            <?php if (count($membros) > 0): ?>
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>E-mail</th>
                            <th>CPF</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($membros as $membro): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($membro['nome']); ?></td>
                                <td><?php echo htmlspecialchars($membro['email']); ?></td>
                                <td><?php echo htmlspecialchars($membro['cpf']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Esta equipe não possui membros vinculados.</p>
            <?php endif; ?>

            <div class="actions" style="margin-top: 20px;">
                <a href="editar_equipe.php?id=<?php echo $equipe_id; ?>" class="btn btn-primary">Editar Equipe</a>
                <a href="equipes.php" class="btn btn-secondary">Voltar para a lista</a>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>