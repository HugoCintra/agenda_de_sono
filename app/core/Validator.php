<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $data;
    private array $errors = [];

    private function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data): self
    {
        return new self($data);
    }

    public function validate(array $rules): array
    {
        $result = [];

        foreach ($rules as $field => $definition) {
            $ruleList = array_values(array_filter(explode('|', $definition)));
            $required = in_array('required', $ruleList, true);
            $nullable = in_array('nullable', $ruleList, true);
            $value = $this->data[$field] ?? null;
            $empty = $value === null || $value === '' || (is_array($value) && $value === []);

            if ($empty) {
                if ($required) {
                    $this->addError($field, 'Campo obrigatório.');
                } elseif ($nullable) {
                    $result[$field] = null;
                }
                continue;
            }

            $fieldError = false;
            foreach ($ruleList as $rule) {
                if ($rule === 'required' || $rule === 'nullable') {
                    continue;
                }
                [$name, $parameter] = array_pad(explode(':', $rule, 2), 2, null);
                if ($this->applyRule($field, $name, $parameter, $value)) {
                    $fieldError = true;
                    break;
                }
            }

            if (!$fieldError && !isset($this->errors[$field])) {
                $result[$field] = $value;
            }
        }

        if ($this->errors !== []) {
            throw new AppException('Dados inválidos.', 422, $this->errors);
        }

        return $result;
    }

    /** @return bool Retorna true quando há erro. */
    private function applyRule(string $field, string $rule, ?string $parameter, mixed $value): bool
    {
        switch ($rule) {
            case 'string':
                if (!is_string($value)) {
                    return $this->fail($field, 'Deve ser um texto.');
                }
                return false;

            case 'integer':
                if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                    return $this->fail($field, 'Deve ser um número inteiro.');
                }
                return false;

            case 'numeric':
                if (!is_numeric($value)) {
                    return $this->fail($field, 'Deve ser um número.');
                }
                return false;

            case 'email':
                if (!is_string($value) || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                    return $this->fail($field, 'Informe um e-mail válido.');
                }
                return false;

            case 'array':
                if (!is_array($value)) {
                    return $this->fail($field, 'Formato inválido.');
                }
                return false;

            case 'boolean':
                if (!in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false'], true)) {
                    return $this->fail($field, 'Deve ser verdadeiro ou falso.');
                }
                return false;

            case 'min':
                $min = (int) $parameter;
                if (is_array($value) && count($value) < $min) {
                    return $this->fail($field, "Informe pelo menos {$min} item(ns).");
                }
                if (is_string($value) && str_len($value) < $min) {
                    return $this->fail($field, "Deve ter pelo menos {$min} caracteres.");
                }
                if (is_numeric($value) && (float) $value < $min) {
                    return $this->fail($field, "Deve ser maior ou igual a {$min}.");
                }
                return false;

            case 'max':
                $max = (int) $parameter;
                if (is_array($value) && count($value) > $max) {
                    return $this->fail($field, "Informe no máximo {$max} item(ns).");
                }
                if (is_string($value) && str_len($value) > $max) {
                    return $this->fail($field, "Deve ter no máximo {$max} caracteres.");
                }
                if (is_numeric($value) && (float) $value > $max) {
                    return $this->fail($field, "Deve ser menor ou igual a {$max}.");
                }
                return false;

            case 'in':
                $allowed = $parameter !== null ? explode(',', $parameter) : [];
                if (!in_array((string) $value, $allowed, true)) {
                    return $this->fail($field, 'Valor inválido.');
                }
                return false;

            case 'date':
                if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                    return $this->fail($field, 'Informe uma data válida (AAAA-MM-DD).');
                }
                [$year, $month, $day] = array_map('intval', explode('-', $value));
                if (!checkdate($month, $day, $year)) {
                    return $this->fail($field, 'Informe uma data válida.');
                }
                return false;

            case 'time':
                if (!is_string($value) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value)) {
                    return $this->fail($field, 'Informe um horário válido (HH:MM).');
                }
                return false;

            case 'timezone':
                if (!is_string($value) || !in_array($value, \DateTimeZone::listIdentifiers(), true)) {
                    return $this->fail($field, 'Informe um fuso horário válido.');
                }
                return false;

            case 'regex':
                if (!is_string($value) || $parameter === null || @preg_match($parameter, $value) !== 1) {
                    return $this->fail($field, 'Formato inválido.');
                }
                return false;

            case 'same':
                if (!isset($this->data[$parameter]) || $value !== $this->data[$parameter]) {
                    return $this->fail($field, 'Os valores não conferem.');
                }
                return false;

            default:
                return false;
        }
    }

    private function fail(string $field, string $message): bool
    {
        $this->addError($field, $message);
        return true;
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }
}
