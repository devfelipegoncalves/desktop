<?php
require_once '../config.php';
require_once '../ml_service.php';

$erro = '';
$equipes = [];
$clientes = [];
$produtos = [];

try {
    // 1. Buscar todas as dependências para os SELECTs
    $equipes = $pdo->query("SELECT id, nome FROM equipes ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
    $clientes = $pdo->query("SELECT id, nome, documento FROM clientes ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
    $produtos = $pdo->query("SELECT id, nome FROM produtos ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erro = "Erro ao carregar dados de dependência (Equipes/Clientes/Produtos): " . $e->getMessage();
}

// Opções fixas de Prioridade
$prioridades = ['Baixa', 'Média', 'Alta', 'Urgente'];


if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($erro)) {
    
    // Coleta e Saneamento dos dados
    $titulo = filter_input(INPUT_POST, 'titulo', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $descricao = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $produto_id = filter_input(INPUT_POST, 'produto_id', FILTER_VALIDATE_INT);
    
    // [NOVA LÓGICA DE ML]
    // 1. Obtém o cliente_id e verifica se é interno (Gestores podem preencher manualmente)
    $cliente_id = $is_interno 
                  ? filter_input(INPUT_POST, 'cliente_id', FILTER_VALIDATE_INT) 
                  : ($_SESSION['cliente_id'] ?? null);
    
    // 2. Chama a função preditiva (você deve incluí-la no topo do arquivo se não estiver no config.php)
    $previsoes = prever_ml($titulo, $descricao, $cliente_id, $produto_id);
    
    // 3. Define a prioridade e equipe com base na previsão (ou padrão)
    $prioridade = $previsoes['prioridade']; 
    $equipe_id = $previsoes['equipe_id'];
    
    // O status inicial é sempre 'aberto'
    $status = 'aberto'; 

    // Validação
    if (empty($titulo) || empty($descricao) || !$cliente_id) {
        $erro = "Todos os campos marcados com * são obrigatórios.";
    } else {
        try {
            // Inserção no Banco de Dados
            $sql = "INSERT INTO chamados (cliente_id, produto_id, titulo, descricao, prioridade, status, equipe_id, data_abertura) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            
            // Note que 'prioridade' e 'equipe_id' agora vêm do ML
            $stmt->execute([$cliente_id, $produto_id, $titulo, $descricao, $prioridade, $status, $equipe_id]); 
            
            $novo_id = $pdo->lastInsertId();
            $sucesso = "Chamado #{$novo_id} aberto com sucesso! Prioridade definida como **" . strtoupper($prioridade) . "** por IA.";
            // ... redirecionar ou limpar POST ...
            
        } catch (PDOException $e) {
            $erro = "Erro ao abrir chamado: " . $e->getMessage();
        }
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
        <h2>Abrir Novo Chamado</h2>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php endif; ?>

        <form action="" method="POST" class="crud-form">

            <label for="titulo">Título do Chamado:</label>
            <input type="text" id="titulo" name="titulo" required>

            <label for="prioridade">Prioridade:</label>
            <select id="prioridade" name="prioridade" required>
                <?php foreach ($prioridades as $p): ?>
                    <option value="<?php echo $p; ?>"><?php echo $p; ?></option>
                <?php endforeach; ?>
            </select>

            <label for="cliente_id">Cliente:</label>
            <select id="cliente_id" name="cliente_id" required>
                <option value="">-- Selecione o Cliente --</option>
                <?php foreach ($clientes as $cliente): ?>
                    <option value="<?php echo $cliente['id']; ?>">
                        <?php echo htmlspecialchars($cliente['nome']) . " (" . htmlspecialchars($cliente['documento']) . ")"; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="equipe_id">Equipe Responsável (Opcional):</label>
            <select id="equipe_id" name="equipe_id">
                <option value="">-- Nenhuma Equipe --</option>
                <?php foreach ($equipes as $equipe): ?>
                    <option value="<?php echo $equipe['id']; ?>"><?php echo htmlspecialchars($equipe['nome']); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="produtos_ids">Produtos Envolvidos (Múltipla Escolha):</label>
            <select id="produtos_ids" name="produtos_ids[]" multiple size="6">
                <?php foreach ($produtos as $produto): ?>
                    <option value="<?php echo $produto['id']; ?>"><?php echo htmlspecialchars($produto['nome']); ?></option>
                <?php endforeach; ?>
            </select>
            <small style="display: block; margin-top: 5px;">Segure CTRL/Command para selecionar múltiplos produtos.</small>

            <label for="descricao">Descrição do Problema:</label>
            <textarea id="descricao" name="descricao" rows="6" required></textarea>

            <button type="submit" class="btn btn-primary">Abrir Chamado</button>
            <a href="chamados.php" class="btn btn-secondary">Cancelar</a>
        </form>
    </div>
</body>

</html>