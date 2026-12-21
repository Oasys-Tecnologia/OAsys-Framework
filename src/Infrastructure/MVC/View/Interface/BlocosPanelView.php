<?php

namespace Framework\Infrastructure\MVC\View\Interface;

use Framework\Infrastructure\MVC\View\Components\BlocosPanel\BlocosPanel;

/**
 * Janela de blocos aberta direto pelo controller:
 * BlocosPanelView::janela('Aviso', 'sys_aviso_abrir_1', '520px')->painel()->titulo('...')->paragrafo('...');
 */
class BlocosPanelView extends View
{
    private string $largura = '640px';

    public static function janela(string $titulo, string $rota, string $largura = '640px'): self
    {
        $view = new self();
        $view->setTitulo($titulo);
        $view->setRota($rota);
        $view->largura = $largura;
        return $view;
    }

    protected function instanciaViewComponent(): void
    {
        $this->setViewComponent(new BlocosPanel());
    }

    protected function create(): void
    {
    }

    public function painel(): BlocosPanel
    {
        return $this->getViewComponent();
    }

    public function render($aData = []): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        $window = ['window' => ['title' => $this->getTitulo(), 'route' => $this->getRota(), 'width' => $this->largura]];
        echo json_encode(array_merge($window, $this->getViewComponent()->toArray()), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
