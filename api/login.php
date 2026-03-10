<?php
// Debug log
$logData = "[" . date('Y-m-d H:i:s') . "] Request Method: " . $_SERVER['REQUEST_METHOD'] . "\n";
$logData .= "Headers: " . json_encode(getallheaders()) . "\n";
$logData .= "Raw Input: " . file_get_contents('php://input') . "\n";
file_put_contents('log.txt', $logData, FILE_APPEND);

// CORS Headers (just in case)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

session_start();
header('Content-Type: application/json; charset=utf-8');

$servername = "localhost";
$username = "root";
$password_db = "";
$dbname = "dion_store";

// Se for JSON, decodifica
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Pega os dados de $_POST (que virão do x-www-form-urlencoded) ou do JSON
$email = trim($_POST['email'] ?? $data['email'] ?? '');
$password = $_POST['senha'] ?? $data['senha'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'error' => 'Por favor, preencha todos os campos!']);
    exit;
}

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password_db);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $conn->prepare("SELECT id, nome, email, senha, usuario, cidade, estado FROM usuarios WHERE email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (password_verify($password, $user['senha'])) {
            // Senha correta, iniciando a sessão
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['nome'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['username'] = $user['usuario'];
            
            // Dados para o localStorage (usado pelo JS do site)
            $userData = [
                'id' => $user['id'],
                'nome' => $user['nome'],
                'email' => $user['email'],
                'cidade' => $user['cidade'] ?? '',
                'estado' => $user['estado'] ?? ''
            ];

            // Registrando o login no log de acessos
            try {
                $ip = $_SERVER['REMOTE_ADDR'];
                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                $pagina = "login.html";
                
                $stmt_log = $conn->prepare("INSERT INTO logs_acesso (id_usuario, ip, pagina_acessada, user_agent) VALUES (:id_usuario, :ip, :pagina, :user_agent)");
                $stmt_log->bindParam(':id_usuario', $user['id']);
                $stmt_log->bindParam(':ip', $ip);
                $stmt_log->bindParam(':pagina', $pagina);
                $stmt_log->bindParam(':user_agent', $user_agent);
                $stmt_log->execute();
            } catch (Exception $e) {
                // Silenciosamente ignora erro no log para não travar o login
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Login realizado com sucesso!',
                'userData' => $userData
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Senha incorreta. Por favor, tente novamente.']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Email não encontrado. Por favor, verifique seus dados ou cadastre-se.']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Erro ao conectar com o banco de dados: ' . $e->getMessage()]);
}
$conn = null;
?>
