<?php
header('Content-Type: application/json; charset=utf-8');

$servername = "localhost";
$username = "root";
$password_db = "";
$dbname = "dion_store";

// Se for JSON, decodifica
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Pega os dados de $_POST (que virão do x-www-form-urlencoded) ou do JSON
$nome = trim($_POST['nome'] ?? $data['nome'] ?? '');
$usuario = trim($_POST['usuario'] ?? $data['usuario'] ?? '');
$email = trim($_POST['email'] ?? $data['email'] ?? '');
$senha_raw = $_POST['senha'] ?? $data['senha'] ?? '';
$telefone = trim($_POST['telefone'] ?? $data['telefone'] ?? '');
$endereco = trim($_POST['endereco'] ?? $data['endereco'] ?? '');
$cidade = trim($_POST['cidade'] ?? $data['cidade'] ?? '');
$estado = trim($_POST['estado'] ?? $data['estado'] ?? '');
$cep = trim($_POST['cep'] ?? $data['cep'] ?? '');

if (empty($nome) || empty($usuario) || empty($email) || empty($senha_raw)) {
    echo json_encode(['success' => false, 'error' => 'Por favor, preencha os campos obrigatórios (Nome, Usuário, Email e Senha).']);
    exit;
}

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password_db);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Verifica se usuário ou email já existe
    $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = :email OR usuario = :usuario");
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':usuario', $usuario);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'error' => 'Este usuário ou email já está cadastrado.']);
        exit;
    }

    // Hash da senha
    $senha = password_hash($senha_raw, PASSWORD_DEFAULT);
    $data_cadastro = date("Y-m-d H:i:s");

    // Insere novo usuário
    $sql = "INSERT INTO usuarios (nome, usuario, email, senha, telefone, endereco, cidade, estado, cep, data_cadastro) 
            VALUES (:nome, :usuario, :email, :senha, :telefone, :endereco, :cidade, :estado, :cep, :data_cadastro)";
    
    $stmt_insert = $conn->prepare($sql);
    $stmt_insert->bindParam(':nome', $nome);
    $stmt_insert->bindParam(':usuario', $usuario);
    $stmt_insert->bindParam(':email', $email);
    $stmt_insert->bindParam(':senha', $senha);
    $stmt_insert->bindParam(':telefone', $telefone);
    $stmt_insert->bindParam(':endereco', $endereco);
    $stmt_insert->bindParam(':cidade', $cidade);
    $stmt_insert->bindParam(':estado', $estado);
    $stmt_insert->bindParam(':cep', $cep);
    $stmt_insert->bindParam(':data_cadastro', $data_cadastro);
    
    if ($stmt_insert->execute()) {
        echo json_encode(['success' => true, 'message' => 'Cadastro realizado com sucesso! Você pode fazer login agora.']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Erro ao realizar cadastro.']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Erro no banco de dados: ' . $e->getMessage()]);
}
$conn = null;
?>
