<?php
// Inclui a conexão com o banco de dados
require_once '../config.php'; 
require_once '../ml_service.php';

$cliente_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$cliente = null;
$erro = '';

// Verifica se um ID válido foi passado na URL
if ($cliente_id) {
    try {
        // 1. Busca todos os dados do cliente
        $stmt = $pdo->prepare("
            SELECT 
                nome, 
                documento, 
                valor_contrato, 
                endereco, 
                telefone, 
                email, 
                descricao, 
                data_cadastro 
            FROM 
                clientes 
            WHERE 
                id = ?
        ");
        $stmt->execute([$cliente_id]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cliente) {
            $erro = "Cliente não encontrado no banco de dados.";
        }
    } catch (PDOException $e) {
        $erro = "Erro ao buscar detalhes: " . $e->getMessage();
    }
} else {
    // Redireciona se nenhum ID for fornecido
    header("Location: clientes.php");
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
    <h2>Detalhes do Cliente: <?php echo htmlspecialchars($cliente['nome'] ?? 'Erro'); ?></h2>
    
    <?php if ($erro): ?>
        <p class="error"><?php echo $erro; ?></p>
        <a href="clientes.php" class="btn btn-secondary">Voltar para a lista</a>
    <?php elseif ($cliente): ?>
        
        <div class="details-card">
            <p><strong>Nome / Razão Social:</strong> <?php echo htmlspecialchars($cliente['nome']); ?></p>
            <p><strong>CNPJ / CPF:</strong> <?php echo htmlspecialchars($cliente['documento']); ?></p>
            
            <hr style="margin: 15px 0; border-top: 1px dashed #ced4da;">

            <p><strong>Valor do Contrato:</strong> R$ <?php echo number_format($cliente['valor_contrato'], 2, ',', '.'); ?></p>
            <p><strong>E-mail:</strong> <?php echo htmlspecialchars($cliente['email']); ?></p>
            <p><strong>Telefone:</strong> <?php echo htmlspecialchars($cliente['telefone']); ?></p>
            <p><strong>Endereço:</strong> <?php echo htmlspecialchars($cliente['endereco']); ?></p>
            <p><strong>Cadastrado em:</strong> <?php echo date('d/m/Y H:i', strtotime($cliente['data_cadastro'])); ?></p>
            
            <p style="border-bottom: none; margin-top: 20px;"><strong>Descrição / Detalhes do Contrato:</strong></p>
            <div style="padding: 10px; border: 1px dashed #ced4da; border-radius: 4px; background-color: #fcfcfc; white-space: pre-wrap;">
                <?php 
                    // nl2br converte quebras de linha em <br> para exibição correta
                    echo nl2br(htmlspecialchars($cliente['descricao'])); 
                ?>
            </div>
        </div>

        <div class="actions" style="margin-top: 30px;">
            <a href="editar_cliente.php?id=<?php echo $cliente_id; ?>" class="btn btn-primary">Editar Cliente</a>
            <a href="clientes.php" class="btn btn-secondary">Voltar para a lista</a>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
