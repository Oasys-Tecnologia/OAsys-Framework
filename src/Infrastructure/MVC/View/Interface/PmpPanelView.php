<?php

namespace Framework\Infrastructure\MVC\View\Interface;

use Framework\Infrastructure\MVC\View\Components\PmpPanel\PmpPanel;

abstract class PmpPanelView extends View
{
    protected function instanciaViewComponent(): void
    {
        $this->setViewComponent(new PmpPanel());
    }

    protected function getPanel(): PmpPanel
    {
        return $this->getViewComponent();
    }

    public function render($aData = []): void
    {
        $window = [
            'window' => [
                'title' => $this->getTitulo(),
                'route' => $this->getRota(),
                'width' => '1480px',
            ],
        ];

        $component = array_merge($window, $this->getViewComponent()->toArray());
        echo json_encode($component, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
