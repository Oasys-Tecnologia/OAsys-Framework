<?php

namespace Framework\Infrastructure\MVC\View\Components\Fields;

/**
 * Busca que junta vários cadastros numa lista (MultiSuggestFieldComponent.js). Dá para colar
 * códigos de uma planilha. O valor vai com um código por linha; na volta, setItens() traz também as descrições.
 */
class MultiSuggestField extends FormComponent
{
    /** @var array{codigo: string, descricao: string}[] */
    private array $itens = [];

    /**
     * @param SuggestField $busca com o nome "{$nome}Busca"
     * @param string|null $livre expressão regular do que entra na lista mesmo sem cadastro
     */
    public function __construct(private string $nome, private SuggestField $busca, private ?string $livre = null)
    {
    }

    public function getName(): string
    {
        return $this->nome;
    }

    public function setItens(array $itens): void
    {
        $this->itens = $itens;
    }

    /** Os itens chegam por setItens(). */
    public function bean(array $aData): void
    {
    }

    public function toArray(): array
    {
        $this->busca->setDisabled((bool) $this->bDisabled);

        return [
            'component' => 'MultiSuggestFieldComponent',
            'MultiSuggestFieldComponent' => [
                'name' => $this->nome,
                'itens' => array_map(fn ($item) => ['codigo' => $item['codigo'], 'descricao' => $item['descricao']], $this->itens),
                'livre' => $this->livre,
                'busca' => $this->busca->toArray()['SuggestFieldComponent'],
            ],
        ];
    }
}
