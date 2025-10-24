<?php
require_once '../config.php';
require_once '../ml_service.php';

$user_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$usuario = null;
$erro = '';

if ($user_id) {
    try {
        // Busca os dados do usuário, exceto a senha
        $stmt = $pdo->prepare("SELECT nome, email, cpf, data_nascimento FROM usuarios WHERE id = ?");
        $stmt->execute([$user_id]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            $erro = "Usuário não encontrado.";
        }
    } catch (PDOException $e) {
        $erro = "Erro ao buscar detalhes: " . $e->getMessage();
    }
} else {
    header("Location: usuarios.php");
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
    <h2>Detalhes do Usuário</h2>
    
    <?php if ($erro): ?>
        <p class="error"><?php echo $erro; ?></p>
    <?php elseif ($usuario): ?>
        <div class="details-card">
            <p><strong>Nome:</strong> <?php echo htmlspecialchars($usuario['nome']); ?></p>
            <p><strong>E-mail:</strong> <?php echo htmlspecialchars($usuario['email']); ?></p>
            <p><strong>CPF:</strong> <?php echo htmlspecialchars($usuario['cpf']); ?></p>
            <p><strong>Data de Nascimento:</strong> <?php echo date('d/m/Y', strtotime($usuario['data_nascimento'])); ?></p>
        </div>

        <div class="actions">
            <a href="editar_usuario.php?id=<?php echo $user_id; ?>" class="btn btn-primary">Editar</a>
            <a href="usuarios.php" class="btn btn-secondary">Voltar para a lista</a>
        </div>
    <?php endif; ?>
</div>

<style>
/* Estilo adicional para a tela de detalhes */
.details-card {
    border: 1px solid #ddd;
    padding: 20px;
    border-radius: 5px;
    margin-bottom: 20px;
    background-color: #f9f9f9;
}
.details-card p {
    margin: 10px 0;
    font-size: 1.1em;
}
.details-card strong {
    display: inline-block;
    width: 150px; /* Alinha os dois pontos */
}
</style>
</body>
</html>
