<?php
require_once '../config.php';
require_once '../ml_service.php';

$user_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($user_id) {
    try {
        // Query de exclusão
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$user_id]);
        
        // Redireciona com mensagem de sucesso
        header("Location: usuarios.php?success=deleted");
        exit();
        
    } catch (PDOException $e) {
        // Redireciona com mensagem de erro (você precisará configurar como exibir o erro na página usuarios.php)
        header("Location: usuarios.php?error=Erro ao excluir: " . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: usuarios.php");
    exit();
}
?>