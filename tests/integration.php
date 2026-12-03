<?php
declare(strict_types=1);

// Requer servidor MySQL descartável. Recusa nomes fora do padrão de teste.
$banco = getenv('DB_NAME') ?: '';
if (!preg_match('/^[a-zA-Z0-9_]+_test$/', $banco)) {
    fwrite(STDERR, "DB_NAME deve terminar em _test.\n");
    exit(1);
}
$host = getenv('DB_HOST') ?: '127.0.0.1';
$porta = getenv('DB_PORT') ?: '3306';
$pdo = new PDO("mysql:host={$host};port={$porta};charset=utf8mb4", getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$existe = $pdo->prepare('SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = ?');
$existe->execute([$banco]);
if ((int)$existe->fetchColumn() !== 0) {
    throw new RuntimeException('Use um banco de teste novo; nenhum banco existente será sobrescrito.');
}
$base = dirname(__DIR__) . '/gerenciador_e_criador_de_projetos';
$schema = str_replace('sistema_contatos', $banco, file_get_contents($base . '/database.sql'));
$pdo->exec($schema);
$pdo->exec("INSERT INTO portfolio_projetos (titulo,categoria,stack_tecnologica,descricao) VALUES ('AlvoTitulo','web','AlvoStack','AlvoDescricao')");
$pdo->exec("INSERT INTO contacts (name,phone,email,company) VALUES ('BuscaNome','11999999001','fixture@example.invalid','BuscaEmpresa')");
$senha = bin2hex(random_bytes(20));
putenv('ADMIN_USER=teste');
putenv('ADMIN_PASSWORD_HASH=' . password_hash($senha, PASSWORD_DEFAULT));
$socket = stream_socket_server('tcp://127.0.0.1:0');
$endereco = stream_socket_get_name($socket, false);
fclose($socket);
$log = tempnam(sys_get_temp_dir(), 'php-test-');
$processo = proc_open([PHP_BINARY, '-S', $endereco, '-t', $base], [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes);
function requisitar(string $url, ?string $senha = null, string $metodo = 'GET', ?array $dados = null): array {
    $headers = ['Content-Type: application/json'];
    if ($senha !== null) $headers[] = 'Authorization: Basic ' . base64_encode('teste:' . $senha);
    $contexto = stream_context_create(['http' => ['method' => $metodo, 'header' => implode("\r\n", $headers), 'content' => $dados === null ? '' : json_encode($dados), 'ignore_errors' => true, 'timeout' => 5]]);
    $corpo = file_get_contents($url, false, $contexto);
    preg_match('/HTTP\/\S+ (\d+)/', $http_response_header[0], $status);
    return [(int)$status[1], json_decode($corpo, true)];
}
function conferir(bool $ok, string $nome): void {
    if (!$ok) throw new RuntimeException($nome);
    echo 'PASS: ' . $nome . "\n";
}
try {
    for ($i = 0; $i < 50; $i++) {
        $s = @stream_socket_client('tcp://' . $endereco, $erro, $mensagem, 0.1);
        if ($s) { fclose($s); break; }
        usleep(100000);
    }
    $url = 'http://' . $endereco;
    conferir(requisitar($url . '/api/contacts.php')[0] === 401, 'contatos bloqueados sem autenticação');
    conferir(requisitar($url . '/api/contacts.php', 'senha-incorreta')[0] === 401, 'senha inválida recusada');
    conferir(requisitar($url . '/api/portfolio.php?recurso=leads')[0] === 401, 'leads privados');
    conferir(requisitar($url . '/api/portfolio.php', null, 'POST', ['acao' => 'criar_projeto'])[0] === 401, 'escrita administrativa protegida');
    conferir(requisitar($url . '/instalar_banco.php')[0] === 404, 'instalador não executa por HTTP');
    conferir(requisitar($url . '/api/portfolio.php')[0] === 200, 'catálogo público acessível');
    foreach (['AlvoTitulo', 'AlvoStack', 'AlvoDescricao'] as $busca) {
        [$status, $dados] = requisitar($url . '/api/portfolio.php?busca=' . urlencode($busca));
        conferir($status === 200 && count($dados['dados']) === 1, 'busca de projetos: ' . $busca);
    }
    foreach (['BuscaNome', '11999999001', 'fixture@example.invalid', 'BuscaEmpresa'] as $busca) {
        [$status, $dados] = requisitar($url . '/api/contacts.php?search=' . urlencode($busca), $senha);
        conferir($status === 200 && count($dados['data']) === 1, 'busca autenticada de contatos');
    }
    [$status, $dados] = requisitar($url . '/api/portfolio.php?busca=sem-correspondencia');
    conferir($status === 200 && count($dados['dados']) === 0, 'busca sem resultados');
    conferir(requisitar($url . '/api/portfolio.php?recurso=leads', $senha)[0] === 200, 'administrador consulta leads');
} finally {
    proc_terminate($processo);
    proc_close($processo);
    @unlink($log);
    $pdo->exec('DROP DATABASE `' . $banco . '`');
}
