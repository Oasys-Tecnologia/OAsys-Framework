<?php

namespace Framework\Infrastructure\MVC\View\Components\Fields;

/** Seleção de várias UFs, com atalhos por região (tipo "ufs" do FormFieldComponent.js). Valor: "PR,RS,SC". */
class UfsField extends MultiSelecaoField
{
    const UFS = [
        'AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA',
        'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO',
    ];

    public function __construct(string $nome, string $rotulo, bool $obrigatorio = false)
    {
        parent::__construct($nome, $rotulo, array_combine(self::UFS, self::UFS), $obrigatorio, self::TYPE_UFS);
    }
}
