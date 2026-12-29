<?php

namespace Framework\Infrastructure\MVC\View\Components\Fields;

/**
 * Várias opções em botões que ligam e desligam (tipo "multipla" do FormFieldComponent.js).
 * O valor vai e volta como texto separado por vírgula.
 */
class MultiSelecaoField extends FormField
{
    /** @param array<int|string, string> $opcoes valor => rótulo */
    public function __construct(string $nome, string $rotulo, array $opcoes, bool $obrigatorio = false, string $tipo = self::TYPE_MULTIPLA)
    {
        parent::__construct($nome, $rotulo, $tipo, $obrigatorio);
        $this->setOptions($opcoes);
    }
}
