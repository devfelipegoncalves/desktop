<?php
$host = 'localhost';
$db   = 'desktop'; // Mude para o nome real do seu BD
$user = 'root';              // Mude se for diferente
$pass = '';                  // Mude se for diferente
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     // A variável de conexão DEVE ser $pdo para o código funcionar
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Em caso de erro na conexão, pare o script e mostre a mensagem
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Inicia a sessão se ainda não foi iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// ===============================================
// VERIFICAÇÃO DE TEMPO DE SESSÃO (2 Horas)
// ===============================================
$tempo_limite = 2 * 60 * 60; // 2 horas em segundos

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $tempo_limite)) {
    // Se o tempo excedeu o limite, destrói a sessão e redireciona
    session_unset();     
    session_destroy();   
    header("Location: login.php?expired=true");
    exit();
}

// Atualiza o tempo da última atividade para a sessão atual
$_SESSION['LAST_ACTIVITY'] = time(); 

// ===============================================
// LÓGICA DE PROTEÇÃO DE PÁGINAS (exceto login/auth/logout)
// ===============================================
$pagina_atual = basename($_SERVER['PHP_SELF']);
$paginas_publicas = ['login.php', 'auth.php', 'logout.php', 'tema.php']; 

// Se o usuário não está logado E a página atual não é pública, redireciona para o login
if (!isset($_SESSION['usuario_id']) && !in_array($pagina_atual, $paginas_publicas)) {
    // Verifica se a página atual está em um subdiretório e ajusta o caminho do redirecionamento
    $path = (dirname($_SERVER['PHP_SELF']) != '/') ? '../login.php' : 'login.php';
    header("Location: " . $path);
    exit();
}


// O RESTANTE DO SEU CÓDIGO DE CONEXÃO PDO VEM AQUI
$host = 'localhost';
$db   = 'seu_banco';
$user = 'seu_usuario';
$pass = 'sua_senha';

// ... resto do PDO