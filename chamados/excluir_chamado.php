<?php
require_once '../config.php';
require_once '../ml_service.php'; 

$chamado_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($chamado_id) {
    try {
        // Query de exclusão do chamado principal. 
        // A exclusão dos vínculos de produtos é feita em cascata pelo DB.
        $stmt = $pdo->prepare("DELETE FROM chamados WHERE id = ?");
        $stmt->execute([$chamado_id]);
        
        // Redireciona com mensagem de sucesso
        header("Location: chamados.php?success=deleted");
        exit();
        
    } catch (PDOException $e) {
        // Redireciona com mensagem de erro
        header("Location: chamados.php?error=Erro ao excluir chamado: " . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: chamados.php");
    exit();
}
?>