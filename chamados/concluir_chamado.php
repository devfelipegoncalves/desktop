<?php
require_once '../config.php';
require_once '../ml_service.php';
// Apenas Usuários Internos (Nível 5) podem concluir chamados.
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['id'])) {
    
    $chamado_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    
    if (!$chamado_id) {
        header("Location: chamados.php?error=" . urlencode("ID de chamado inválido."));
        exit();
    }

    try {
        // Define o novo status e a data de fechamento
        $novo_status = 'Concluído';
        $data_fechamento = date('Y-m-d H:i:s');
        $usuario_responsavel_id = $_SESSION['usuario_id'];

        // Atualiza o chamado no banco de dados
        $sql = "UPDATE chamados 
                SET status = ?, data_fechamento = ?, usuario_responsavel_id = ?
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$novo_status, $data_fechamento, $usuario_responsavel_id, $chamado_id]);

        if ($stmt->rowCount() > 0) {
            header("Location: chamados.php?success=" . urlencode("Chamado ID {$chamado_id} concluído com sucesso!"));
        } else {
            header("Location: chamados.php?error=" . urlencode("Nenhum chamado encontrado ou status inalterado."));
        }
        exit();

    } catch (PDOException $e) {
        error_log("Erro ao concluir chamado: " . $e->getMessage());
        header("Location: chamados.php?error=" . urlencode("Erro no banco de dados ao tentar concluir o chamado."));
        exit();
    }
} else {
    header("Location: chamados.php");
    exit();
}