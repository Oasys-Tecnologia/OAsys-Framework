<?php

namespace Framework\Infrastructure\MVC\View\Components\PmpPanel;

use Framework\Infrastructure\MVC\View\Components\IComponent;

/**
 * Painel do Plano Mestre de Produção: o que produzir (OPs sugeridas por urgência), o estoque projetado por semana e a
 * classificação ABC × XYZ, com a memória de cálculo de cada produto. Troca de horizonte e previsão, atualização do
 * cálculo e geração das OPs são feitas pelo JS nas rotas informadas.
 */
class PmpPanel implements IComponent
{
    private array $dados = [];
    private array $routes = [];

    public function getName(): string
    {
        return 'PmpPanelComponent';
    }

    /** @param array<string, mixed> $dados o plano pronto para desenhar (produtos, semanas, horizonte, previsão, regras) */
    public function setDados(array $dados): self
    {
        $this->dados = $dados;
        return $this;
    }

    /** @param array<string, string> $routes nome lógico => rota (dados, atualizar, gerar) */
    public function setRoutes(array $routes): self
    {
        $this->routes = $routes;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'component' => 'PmpPanelComponent',
            'PmpPanelComponent' => [
                'dados' => $this->dados,
                'routes' => $this->routes,
            ],
        ];
    }
}
