<?php

namespace Framework\Infrastructure\MVC\View\Components\Fields;

class FormField extends Field
{
    protected bool $required;
    protected bool $renderLabel;
    protected ?string $onChange;
    protected ?string $width;
    /** @var string[]|null */
    protected ?array $accept = null;
    protected ?int $maxFileSize = null;

    public function __construct(string $field, string $label, string $type, bool $required = true, bool $disabled = false, mixed $value = null)
    {
        parent::__construct($field, $label, $type);
        $this->required = $required;
        $this->bDisabled = $disabled;
        $this->value = $value;
        $this->renderLabel = true;
        $this->onChange = null;
        $this->width = null;
    }

    public function setRenderLabel(bool $renderLabel = true): void
    {
        $this->renderLabel = $renderLabel;
    }

    public function setOnChange(string $onChange): void
    {
        $this->onChange = $onChange;
    }

    public function setWidth(string $width): void
    {
        $this->width = $width;
    }

    /**
     * Extensões que um campo TYPE_FILE oferece para escolher, sem ponto (ex.: ['pdf', 'png']). Sem isso, só imagens.
     * É uma ajuda na tela: quem recebe o arquivo continua validando.
     * @param string[] $extensoes
     */
    public function setAccept(array $extensoes): void
    {
        $this->accept = array_values(array_map(fn (string $extensao) => '.' . ltrim(strtolower($extensao), '.'), $extensoes));
    }

    /** Tamanho máximo, em bytes, de um campo TYPE_FILE: um arquivo maior é recusado já na escolha. */
    public function setMaxFileSize(int $bytes): void
    {
        $this->maxFileSize = $bytes;
    }

    public function toArray(): array
    {
        return [
            'component' => 'FormFieldComponent',
            'FormFieldComponent' => [
                'name' => $this->name,
                'label' => $this->label,
                'type' => $this->type,
                'options' => $this->options,
                'required' => $this->required,
                'disabled' => $this->bDisabled,
                'value' => $this->value,
                'renderLabel' => $this->renderLabel,
                'maxLength' => $this->maxLength,
                'decimalsLength' => $this->decimalsLength,
                'onChange' => $this->onChange,
                'width' => $this->width,
                'accept' => $this->accept,
                'maxFileSize' => $this->maxFileSize
            ]
        ];
    }
}
