<?php

namespace Framework\Infrastructure\MVC\View\Components\Fields;

use Framework\Infrastructure\Mensagem;
use MongoDB\BSON\Type;

abstract class Field extends FormComponent
{
    const TYPE_NUMBER   = 'number';
    const TYPE_REAL     = 'real';
    const TYPE_TEXT     = 'text';
    const TYPE_TEXTAREA = 'textarea';
    const TYPE_DATE     = 'date';
    const TYPE_DATETIME = 'datetime-local';
    const TYPE_LIST     = 'list';
    const TYPE_CHECK    = 'checkbox';
    const TYPE_PASSWORD = 'password';
    const TYPE_EMAIL    = 'email';
    const TYPE_FILE     = 'file';
    const TYPE_SUGGEST  = 'suggest';
    const TYPE_INTEGER = 'integer';
    const TYPE_CPF_CNPJ = 'cpf_cnpj';
    const TYPE_IMAGE    = 'image';
    const TYPE_HIDDEN   = 'hidden';
    const TYPE_TIME     = 'time';
    const TYPE_COLOR    = 'color';
    const TYPE_RICHEXT    = 'richext';
    const TYPE_HINT       = 'hint';
    const TYPE_MULTIPLA   = 'multipla';
    const TYPE_UFS        = 'ufs';

    protected string $name;
    protected string $label;
    protected string $type;
    protected mixed $value = null;
    protected array $options = [];
    protected $maxLength = null;
    protected $decimalsLength = null;
    protected $allowHtml = false;

    public function __construct(string $name, string $label, string $type)
    {
        $this->name = $name;
        $this->label = $label;
        $this->type = $type;

        if (in_array($type, [self::TYPE_NUMBER, self::TYPE_REAL, self::TYPE_INTEGER])) {
            $this->setMaxLength(8);
            $this->setDecimalsLength(2);
        }
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setLabel(string $label): void
    {
        $this->label = $label;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    public function addOption($value, $description): void
    {
        $this->options[$value] = $description;
    }

    public function setOptions(array $options): void
    {
        $this->options = $options;
    }

    public function getOptions(): array
    {
        return $this->options;
    }

    public function setValue(mixed $value): void
    {
        $this->value = $value;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function setMaxLength(int $value): void
    {
        $this->maxLength = $value;
    }

    public function setDecimalsLength(int $value): void
    {
        $this->decimalsLength = $value;
    }

    public function getMaxLength(): ?int
    {
        return $this->maxLength;
    }

    public function setAllowHtml(bool $allowHtml = true): void
    {
        if ($this->getType() != self::TYPE_RICHEXT) {
            throw new Mensagem("O campo deve ser richext para permitir HTML");
        }

        $this->allowHtml = $allowHtml;
    }

    public function toArray(): array
    {
        return [
            'component' => 'FieldComponent',
            'FieldComponent' => [
                'name' => $this->name,
                'label' => $this->label,
                'type' => $this->type,
                'options' => $this->options,
                'maxLength' => $this->maxLength,
                'decimalsLength' => $this->decimalsLength,
                'allowHtml' => $this->allowHtml
            ]
        ];
    }
}
