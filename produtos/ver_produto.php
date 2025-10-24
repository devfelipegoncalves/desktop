<?php
require_once '../config.php'; 
require_once '../ml_service.php';

$produto_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$produto = null;
$erro = '';

if ($produto_id) {
    try {
        // Busca todos os dados do produto
        $stmt = $pdo->prepare("
            SELECT 
                nome, 
                descricao, 
                data_criacao
            FROM 
                produtos 
            WHERE 
                id = ?
        ");
        $stmt->execute([$produto_id]);
        $produto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produto) {
            $erro = "Produto não encontrado.";
        }
    } catch (PDOException $e) {
        $erro = "Erro ao buscar detalhes: " . $e->getMessage();
    }
} else {
    header("Location: produtos.php");
    exit();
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
    <h2>Detalhes do Produto: <?php echo htmlspecialchars($produto['nome'] ?? 'Erro'); ?></h2>
    
    <?php if ($erro): ?>
        <p class="error"><?php echo $erro; ?></p>
    <?php elseif ($produto): ?>
        <div class="details-card">
            <p><strong>Nome do Produto:</strong> <?php echo htmlspecialchars($produto['nome']); ?></p>
            <p><strong>Data de Criação:</strong> <?php echo date('d/m/Y', strtotime($produto['data_criacao'])); ?></p>
            
            <p style="border-bottom: none; margin-top: 20px;"><strong>Descrição:</strong></p>
            <div style="padding: 10px; border: 1px dashed #ced4da; border-radius: 4px; background-color: #fcfcfc; white-space: pre-wrap;">
                <?php 
                    // nl2br converte quebras de linha em <br>
                    echo nl2br(htmlspecialchars($produto['descricao'])); 
                ?>
            </div>
        </div>

        <div class="actions" style="margin-top: 30px;">
            <a href="editar_produto.php?id=<?php echo $produto_id; ?>" class="btn btn-primary">Editar Produto</a>
            <a href="produtos.php" class="btn btn-secondary">Voltar para a lista</a>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
