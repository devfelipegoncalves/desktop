<?php
require_once '../config.php';
require_once '../ml_service.php';

$chamado_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$chamado = null;
$produtos_envolvidos = [];
$erro = '';

if (!$chamado_id) {
    header("Location: chamados.php");
    exit();
}

try {
    // 1. Busca os detalhes do chamado com JOINs para Cliente e Equipe
    $sql_chamado = "
        SELECT 
            c.*,
            cl.nome AS nome_cliente,
            cl.documento AS doc_cliente,
            e.nome AS nome_equipe
            -- u.nome AS nome_abertura -- Descomentar se você tiver tabela 'usuarios' e 'usuario_abertura_id'
        FROM 
            chamados c
        JOIN 
            clientes cl ON c.cliente_id = cl.id
        LEFT JOIN 
            equipes e ON c.equipe_id = e.id
        WHERE 
            c.id = ?
    ";
    $stmt_chamado = $pdo->prepare($sql_chamado);
    $stmt_chamado->execute([$chamado_id]);
    $chamado = $stmt_chamado->fetch(PDO::FETCH_ASSOC);

    if (!$chamado) {
        throw new Exception("Chamado não encontrado.");
    }

    // 2. Busca os produtos vinculados a este chamado (Relação N:N)
    $sql_produtos = "
        SELECT 
            p.nome
        FROM 
            produtos p
        JOIN 
            chamados_produtos cp ON p.id = cp.produto_id
        WHERE 
            cp.chamado_id = ?
        ORDER BY 
            p.nome ASC
    ";
    $stmt_produtos = $pdo->prepare($sql_produtos);
    $stmt_produtos->execute([$chamado_id]);
    $produtos_envolvidos = $stmt_produtos->fetchAll(PDO::FETCH_COLUMN, 0);
} catch (Exception $e) {
    $erro = "Erro: " . $e->getMessage();
}

// Função auxiliar para formatar cores de prioridade
function getPriorityColor($priority)
{
    switch ($priority) {
        case 'Urgente':
            return '#dc3545'; // Vermelho
        case 'Alta':
            return '#ffc107';    // Amarelo
        case 'Média':
            return '#17a2b8';   // Ciano
        case 'Baixa':
            return '#28a745';   // Verde
        default:
            return '#6c757d';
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
        <h2>Detalhes do Chamado #<?php echo htmlspecialchars($chamado['id'] ?? ''); ?></h2>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
            <a href="chamados.php" class="btn btn-secondary">Voltar para a lista</a>
        <?php elseif ($chamado): ?>

            <div class="details-card">
                <p><strong>Título:</strong> <?php echo htmlspecialchars($chamado['titulo']); ?></p>

                <p>
                    <strong>Prioridade:</strong>
                    <span style="display: inline-block; padding: 4px 10px; border-radius: 4px; color: white; background-color: <?php echo getPriorityColor($chamado['prioridade']); ?>;">
                        <?php echo htmlspecialchars($chamado['prioridade']); ?>
                    </span>
                </p>

                <p><strong>Status:</strong> <span class="btn-action <?php echo strtolower(str_replace(' ', '', $chamado['status'])); ?>"><?php echo htmlspecialchars($chamado['status']); ?></span></p>
                <p><strong>Cliente:</strong> <?php echo htmlspecialchars($chamado['nome_cliente']) . ' (Doc: ' . htmlspecialchars($chamado['doc_cliente']) . ')'; ?></p>
                <p><strong>Equipe Responsável:</strong> <?php echo htmlspecialchars($chamado['nome_equipe'] ?? 'Nenhuma'); ?></p>
                <p><strong>Aberto em:</strong> <?php echo date('d/m/Y H:i', strtotime($chamado['data_abertura'])); ?></p>
                <p style="border-bottom: none; margin-top: 20px;"><strong>Descrição:</strong></p>
                <div style="padding: 10px; border: 1px dashed #ced4da; border-radius: 4px; background-color: #fcfcfc; white-space: pre-wrap;">
                    <?php echo nl2br(htmlspecialchars($chamado['descricao'])); ?>
                </div>

                <p style="border-bottom: none; margin-top: 20px;"><strong>Produtos Envolvidos:</strong></p>
                <?php if (!empty($produtos_envolvidos)): ?>
                    <ul>
                        <?php foreach ($produtos_envolvidos as $produto_nome): ?>
                            <li><?php echo htmlspecialchars($produto_nome); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>Nenhum produto vinculado a este chamado.</p>
                <?php endif; ?>
            </div>

            <div class="actions" style="margin-top: 30px;">
                <a href="editar_chamado.php?id=<?php echo $chamado_id; ?>" class="btn btn-primary">Editar Chamado</a>
                <a href="chamados.php" class="btn btn-secondary">Voltar para a lista</a>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>