<?php

namespace Framework\Infrastructure\MVC\View\Interface;

use Framework\Infrastructure\MVC\View\Components\RelatorioPreview\RelatorioPreview;

/** Janela da pré-visualização de relatório dinâmico, aberta direto pelo controller. */
class RelatorioPreviewView extends View
{
    public static function janela(string $titulo, string $rota): self
    {
        $view = new self();
        $view->setTitulo($titulo);
        $view->setRota($rota);
        return $view;
    }

    protected function instanciaViewComponent(): void
    {
        $this->setViewComponent(new RelatorioPreview());
    }

    protected function create(): void
    {
    }

    public function relatorio(): RelatorioPreview
    {
        return $this->getViewComponent();
    }

    public function render($aData = []): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        $window = ['window' => ['title' => $this->getTitulo(), 'route' => $this->getRota(), 'width' => '95%']];
        echo json_encode(array_merge($window, $this->getViewComponent()->toArray()), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
