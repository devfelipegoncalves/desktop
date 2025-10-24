<?php
// Ajuste o caminho conforme sua estrutura
require_once '../config.php'; 
require_once '../ml_service.php';

$nivel_acesso = $_SESSION['nivel_acesso'] ?? 0;
$cliente_id = $_SESSION['cliente_id'] ?? null;
$is_cliente = ($nivel_acesso == 5);
$chamados = [];
$erro = '';
$sucesso = '';
$config_atual = [];

// 1. Carregar configurações atuais
try {
    $stmt = $pdo->query("SELECT * FROM configuracoes WHERE id = 1");
    $config_atual = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$config_atual) {
        // Garante que a linha existe (cria se não existir)
        $pdo->exec("INSERT INTO configuracoes (id) VALUES (1) ON DUPLICATE KEY UPDATE id=1");
        $stmt = $pdo->query("SELECT * FROM configuracoes WHERE id = 1");
        $config_atual = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $erro = "Erro ao carregar configurações: " . $e->getMessage();
}


// 2. Lógica para processar a atualização (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($erro)) {
    
    // Coleta e Saneamento dos dados
    $cor_primaria = filter_input(INPUT_POST, 'cor_primaria', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $cor_secundaria = filter_input(INPUT_POST, 'cor_secundaria', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $nome_fonte = filter_input(INPUT_POST, 'nome_fonte', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $cliente_virar_usuario = isset($_POST['cliente_virar_usuario']) ? TRUE : FALSE;
    $logo_path = $config_atual['logo_path']; 
    
    // NOVOS DADOS DA LOGO
    $logo_max_width = filter_input(INPUT_POST, 'logo_max_width', FILTER_VALIDATE_INT);
    $logo_max_height = filter_input(INPUT_POST, 'logo_max_height', FILTER_VALIDATE_INT);
    $remover_logo = isset($_POST['remover_logo']) ? TRUE : FALSE; // Verifica se a remoção foi solicitada

    // Garante valores mínimos e fallback
    $logo_max_width = $logo_max_width > 50 ? $logo_max_width : 200;
    $logo_max_height = $logo_max_height > 20 ? $logo_max_height : 100;

    try {
        $pdo->beginTransaction();

        // A. Processamento da Logo (Upload ou Remoção)
        
        // 1. Prioriza a REMOÇÃO
        if ($remover_logo) {
            if ($logo_path && file_exists($logo_path)) {
                unlink($logo_path); // Apaga o arquivo físico
            }
            $logo_path = null; // Limpa o caminho no DB
            $sucesso .= " | Logo removida com sucesso.";
        }

        // 2. Processa o UPLOAD (só se não houver remoção solicitada E houver um arquivo)
        if (!$remover_logo && isset($_FILES['logo']) && $_FILES['logo']['error'] == UPLOAD_ERR_OK) {
            $target_dir = "../uploads/"; // Certifique-se de que a pasta /uploads/ existe na raiz do projeto
            if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
            
            $file_extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $new_file_name = "logo_" . time() . "." . $file_extension;
            $target_file = $target_dir . $new_file_name;
            
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_file)) {
                $logo_path = $target_file; 
                $sucesso .= " | Nova logo carregada com sucesso.";
            } else {
                throw new Exception("Falha ao mover o arquivo de logo. Verifique as permissões da pasta 'uploads'.");
            }
        }

        // B. Lógica de Transformação Cliente -> Usuário (Mantida)
        if ($cliente_virar_usuario && !$config_atual['cliente_virar_usuario']) {
            $sql_clientes = "SELECT nome, email, documento AS cpf, data_cadastro FROM clientes WHERE email NOT IN (SELECT email FROM usuarios)";
            $stmt_clientes = $pdo->query($sql_clientes);
            $novos_usuarios = $stmt_clientes->fetchAll(PDO::FETCH_ASSOC);

            $sql_insert_user = "INSERT INTO usuarios (nome, email, cpf, senha, data_nascimento) VALUES (?, ?, ?, ?, ?)";
            $stmt_insert = $pdo->prepare($sql_insert_user);
            $senha_padrao = password_hash('123456', PASSWORD_DEFAULT); 

            foreach ($novos_usuarios as $c) {
                $data_nascimento_placeholder = $c['data_cadastro'] ? date('Y-m-d', strtotime($c['data_cadastro'])) : '2000-01-01'; 
                
                $stmt_insert->execute([
                    $c['nome'], $c['email'], $c['cpf'], $senha_padrao, $data_nascimento_placeholder
                ]);
            }
            $sucesso .= " | **" . count($novos_usuarios) . " Clientes** foram transformados em usuários (senha padrão: 123456).";
        }
        
        // C. Atualiza as configurações
        $sql_update = "UPDATE configuracoes SET cor_primaria=?, cor_secundaria=?, nome_fonte=?, logo_path=?, cliente_virar_usuario=?, logo_max_width=?, logo_max_height=? WHERE id=1";
        $stmt_update = $pdo->prepare($sql_update);
        $stmt_update->execute([
            $cor_primaria, 
            $cor_secundaria, 
            $nome_fonte, 
            $logo_path,
            $cliente_virar_usuario,
            $logo_max_width,
            $logo_max_height
        ]);

        $pdo->commit();
        $sucesso = "Configurações atualizadas com sucesso!" . $sucesso;
        // Redireciona para exibir a mensagem de sucesso e recarregar
        header("Location: configuracoes.php?success=" . urlencode($sucesso));
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $erro = "Erro ao salvar: " . $e->getMessage();
    }
}

// Recarrega as configurações (para exibir a mensagem de sucesso se houver)
if ($_SERVER["REQUEST_METHOD"] != "POST" && isset($_GET['success'])) {
    $sucesso = htmlspecialchars($_GET['success']);
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Configurações do Sistema</title>
    <link rel="stylesheet" href="../css/crud_styles.css">
    <link rel="stylesheet" href="../css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"> 
</head>
<body>
    <?php
    include_once("../navbar.php");
    ?>
<div class="container">
    <h2>Configurações do Sistema</h2>
    
    <?php if ($erro): ?>
        <p class="error"><?php echo $erro; ?></p>
    <?php endif; ?>
    <?php if ($sucesso): ?>
        <p class="success"><?php echo $sucesso; ?></p>
    <?php endif; ?>

    <form action="" method="POST" class="crud-form" enctype="multipart/form-data">
        
        <fieldset>
            <legend>Customização Visual</legend>
            <label for="cor_primaria">Cor Primária (Botões, Títulos):</label>
            <input type="color" id="cor_primaria" name="cor_primaria" value="<?php echo htmlspecialchars($config_atual['cor_primaria'] ?? '#007bff'); ?>">

            <label for="cor_secundaria">Cor Secundária (Botões Secundários):</label>
            <input type="color" id="cor_secundaria" name="cor_secundaria" value="<?php echo htmlspecialchars($config_atual['cor_secundaria'] ?? '#6c757d'); ?>">

            <label for="nome_fonte">Nome da Fonte (Ex: Arial, Roboto):</label>
            <input type="text" id="nome_fonte" name="nome_fonte" value="<?php echo htmlspecialchars($config_atual['nome_fonte'] ?? 'Segoe UI'); ?>">
        </fieldset>

        <fieldset style="margin-top: 20px;">
            <legend>Logotipo</legend>
            
            <?php 
            $logo_w = htmlspecialchars($config_atual['logo_max_width'] ?? 200);
            $logo_h = htmlspecialchars($config_atual['logo_max_height'] ?? 100);
            
            if (!empty($config_atual['logo_path']) && file_exists($config_atual['logo_path'])): 
            ?>
                <p>Logo Atual (Pré-visualização no tamanho definido):</p>
                <img src="<?php echo htmlspecialchars($config_atual['logo_path']); ?>" 
                     alt="Logo Atual" 
                     style="max-width: <?php echo $logo_w; ?>px; 
                            max-height: <?php echo $logo_h; ?>px; 
                            height: auto; margin-bottom: 10px; border: 1px solid #ccc; object-fit: contain;">
                <small style="display: block; margin-bottom: 15px;">Tamanho aplicado no Painel/Login: <?php echo $logo_w; ?>px (Largura) x <?php echo $logo_h; ?>px (Altura)</small>

                <label for="remover_logo" style="display: flex; align-items: center; margin-top: 5px;">
                    <input type="checkbox" id="remover_logo" name="remover_logo" value="1" style="width: auto; margin-right: 10px;">
                    Remover logo atual (O nome do sistema será exibido no lugar)
                </label>
            <?php endif; ?>
            
            <label for="logo" style="margin-top: 15px;">Nova Logo (Arquivo PNG/JPG):</label>
            <input type="file" id="logo" name="logo" accept="image/png, image/jpeg">
            
            <div style="display: flex; gap: 20px; margin-top: 20px;">
                <div style="flex: 1;">
                    <label for="logo_max_width">Largura Máxima (px):</label>
                    <input type="number" id="logo_max_width" name="logo_max_width" 
                           value="<?php echo $logo_w; ?>" min="50" required>
                </div>
                <div style="flex: 1;">
                    <label for="logo_max_height">Altura Máxima (px):</label>
                    <input type="number" id="logo_max_height" name="logo_max_height" 
                           value="<?php echo $logo_h; ?>" min="20" required>
                </div>
            </div>
            <small>Estes limites são aplicados como **`max-width`** e **`max-height`** no Painel Principal e na Tela de Login.</small>
        </fieldset>
        
        <fieldset style="margin-top: 20px;">
            <legend>Acesso e Integração</legend>
            <label for="cliente_virar_usuario" style="display: flex; align-items: center; margin-top: 5px;">
                <input type="checkbox" id="cliente_virar_usuario" name="cliente_virar_usuario" value="1" 
                       <?php echo ($config_atual['cliente_virar_usuario'] ?? FALSE) ? 'checked' : ''; ?> style="width: auto; margin-right: 10px;">
                Permitir que Clientes abram chamados (Transforma Clientes em Usuários)
            </label>
            <small style="display: block; margin-top: 5px; color: <?php echo ($config_atual['cliente_virar_usuario'] ?? FALSE) ? '#28a745' : '#dc3545'; ?>;">
                Ao ativar, clientes sem conta de usuário serão criados com a **senha padrão 123456**.
            </small>
        </fieldset>

        <button type="submit" class="btn btn-primary" style="margin-top: 30px;">Salvar Configurações</button>
        <a href="../index.php" class="btn btn-secondary">Voltar ao Painel</a>
    </form>
</div>
</body>
</html>