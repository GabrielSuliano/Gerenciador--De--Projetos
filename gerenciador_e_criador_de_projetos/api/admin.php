<?php
declare(strict_types=1);
require __DIR__ . '/admin-auth.php';
exigirAdministrador();
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'");
echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Administração</title><p>Acesso autenticado. <a href="../index.php">Voltar ao painel</a>.</p></html>';
