<?php
declare(strict_types=1);

function render(string $viewName, array $data = []): void {
  // IMPORTANTE:
  // - As views usam a variável $page para paginação (número da página atual).
  // - O layout precisa do caminho do arquivo da view para fazer include.
  // Se a gente usar $page aqui para guardar o caminho do arquivo, o extract(..., EXTR_SKIP)
  // não sobrescreve a variável e a paginação fica quebrada (o $page vira 0 e tudo fica clicável).
  $viewFile = __DIR__ . "/pages/{$viewName}.php";
  if (!is_file($viewFile)) {
    http_response_code(500);
    echo "View não encontrada: " . e($viewName);
    exit;
  }
  $title = $data['title'] ?? 'Hub dos Blindados';
  // extrai dados para a página
  extract($data, EXTR_SKIP);
  // variáveis esperadas pelo layout
  include __DIR__ . "/layout.php";
}

function not_found(): void {
  http_response_code(404);
  render('not_found', ['title'=>'404 — Não encontrado']);
}
