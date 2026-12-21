<?php

namespace Framework\Infrastructure\MVC\View\Components\RelatorioPreview;

use Framework\Infrastructure\MVC\View\Components\IComponent;

/**
 * Pré-visualização de um relatório dinâmico: a tabela com as linhas, o rodapé de totais e os links do PDF e do Excel.
 *
 * Formatos de coluna (formato para as linhas, formatoTotal para o rodapé): texto (padrão), moeda (R$ 1.234,56),
 * decimal (1.234,56), decimal4 (1.234,5678), inteiro (1.235) e imagem (data:image/...). Verdadeiro/falso vira Sim/Não.
 */
class RelatorioPreview implements IComponent
{
    public const FORMATOS = ['texto', 'moeda', 'decimal', 'decimal4', 'inteiro', 'imagem'];

    private string $titulo = '';
    private array $colunas = [];
    private array $linhas = [];
    private ?array $totais = null;
    private array $downloads = [];

    public function getName(): string
    {
        return 'RelatorioPreviewComponent';
    }

    public function setTitulo(string $titulo): self
    {
        $this->titulo = $titulo;
        return $this;
    }

    /** @param array<int, array{key: string, label: string, formato?: string, formatoTotal?: string}> $colunas */
    public function setColunas(array $colunas): self
    {
        $this->colunas = array_map(fn ($c) => [
            'key' => (string) $c['key'],
            'label' => (string) $c['label'],
            'formato' => $c['formato'] ?? 'texto',
            'formatoTotal' => $c['formatoTotal'] ?? ($c['formato'] ?? 'texto'),
        ], array_values($colunas));
        return $this;
    }

    /** @param array<int, array<string, mixed>> $linhas */
    public function setLinhas(array $linhas): self
    {
        $this->linhas = array_values($linhas);
        return $this;
    }

    /** @param array<string, int|float>|null $totais total por chave de coluna */
    public function setTotais(?array $totais): self
    {
        $this->totais = $totais ?: null;
        return $this;
    }

    /** Query strings (sem o ? inicial) das rotas do PDF e do Excel. */
    public function setDownloads(string $pdf, string $excel): self
    {
        $this->downloads = ['pdf' => $pdf, 'excel' => $excel];
        return $this;
    }

    public function toArray(): array
    {
        return [
            'component' => 'RelatorioPreviewComponent',
            'RelatorioPreviewComponent' => [
                'titulo' => $this->titulo,
                'colunas' => $this->colunas,
                'linhas' => $this->linhas,
                'totais' => $this->totais,
                'downloads' => $this->downloads,
            ],
        ];
    }
}
