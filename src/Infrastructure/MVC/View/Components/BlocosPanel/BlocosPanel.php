<?php

namespace Framework\Infrastructure\MVC\View\Components\BlocosPanel;

use Framework\Infrastructure\MVC\View\Components\IComponent;

/**
 * Janela de leitura montada em blocos: títulos, parágrafos, tabelas, listas, código e ações. Serve para resultados,
 * prévias e confirmações que não são grade nem formulário. O texto vai sempre como texto: o JS não interpreta HTML.
 *
 * Um trecho de parágrafo é uma string ou BlocosPanel::forte('...'). Uma célula de tabela é um valor ou
 * BlocosPanel::celula($valor, 'erro'), para destacar.
 */
class BlocosPanel implements IComponent
{
    public const FORMATO_TEXTO = 'texto';
    /** número com 2 casas (1.234,56), alinhado à direita; texto passa sem mudar */
    public const FORMATO_MOEDA = 'moeda';

    public const TOM_ERRO = 'erro';

    private array $blocos = [];

    public function getName(): string
    {
        return 'BlocosPanelComponent';
    }

    /** @return array{texto: string, forte: true} */
    public static function forte(string $texto): array
    {
        return ['texto' => $texto, 'forte' => true];
    }

    /** @return array{valor: mixed, tom: string} */
    public static function celula(mixed $valor, string $tom): array
    {
        return ['valor' => $valor, 'tom' => $tom];
    }

    public function titulo(string $texto): self
    {
        return $this->bloco(['tipo' => 'titulo', 'texto' => $texto]);
    }

    /** @param string|array{texto: string, forte: bool} ...$trechos */
    public function paragrafo(string|array ...$trechos): self
    {
        $trechos = array_map(fn ($t) => is_string($t) ? ['texto' => $t, 'forte' => false] : $t, $trechos);
        return $this->bloco(['tipo' => 'paragrafo', 'trechos' => $trechos]);
    }

    /** Texto discreto: data, observação. */
    public function nota(string $texto): self
    {
        return $this->bloco(['tipo' => 'nota', 'texto' => $texto]);
    }

    /**
     * @param array<int, string|array{rotulo: string, formato?: string}> $colunas sem rótulo nenhum, a tabela não tem cabeçalho
     * @param array<int, array<int, mixed>> $linhas valores na ordem das colunas
     */
    public function tabela(array $colunas, array $linhas): self
    {
        $colunas = array_map(
            fn ($c) => is_string($c) ? ['rotulo' => $c, 'formato' => self::FORMATO_TEXTO] : $c + ['rotulo' => '', 'formato' => self::FORMATO_TEXTO],
            $colunas
        );
        return $this->bloco(['tipo' => 'tabela', 'colunas' => $colunas, 'linhas' => array_map('array_values', array_values($linhas))]);
    }

    /** @param string[] $itens */
    public function lista(array $itens): self
    {
        return $this->bloco(['tipo' => 'lista', 'itens' => array_values(array_map('strval', $itens))]);
    }

    /** Valor para copiar, como um hash. */
    public function codigo(string $rotulo, string $texto): self
    {
        return $this->bloco(['tipo' => 'codigo', 'rotulo' => $rotulo, 'texto' => $texto]);
    }

    /** Botão que abre outra tela. */
    public function abrir(string $rotulo, string $rota): self
    {
        return $this->acao('abrir', $rotulo, $rota);
    }

    /** Botão que baixa um arquivo da rota numa aba nova. */
    public function baixar(string $rotulo, string $rota): self
    {
        return $this->acao('baixar', $rotulo, $rota);
    }

    /**
     * Botão que executa a rota por POST, fecha a janela e atualiza as grades abertas que a ação muda.
     * @param string[] $atualizar rotas das grades
     */
    public function confirmar(string $rotulo, string $rota, array $atualizar = []): self
    {
        return $this->acao('confirmar', $rotulo, $rota, $atualizar);
    }

    public function getBlocos(): array
    {
        return $this->blocos;
    }

    public function toArray(): array
    {
        return [
            'component' => 'BlocosPanelComponent',
            'BlocosPanelComponent' => ['blocos' => $this->blocos],
        ];
    }

    private function acao(string $tipo, string $rotulo, string $rota, array $atualizar = []): self
    {
        return $this->bloco(['tipo' => 'acao', 'acao' => $tipo, 'rotulo' => $rotulo, 'rota' => $rota, 'atualizar' => array_values($atualizar)]);
    }

    private function bloco(array $bloco): self
    {
        $this->blocos[] = $bloco;
        return $this;
    }
}
