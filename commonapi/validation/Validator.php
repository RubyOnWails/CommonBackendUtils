<?php

namespace CommonBackendUtils\commonapi\validation;

class Validator
{
    private array $errors = [];
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data): self
    {
        return new self($data);
    }

    public function validate(array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $this->getValue($field);
            $ruleSet = is_string($ruleString) ? explode('|', $ruleString) : $ruleString;

            foreach ($ruleSet as $rule) {
                // Parse rule with parameters e.g. min:5
                $params = [];
                if (str_contains($rule, ':')) {
                    [$ruleName, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                    $rule = $ruleName;
                }

                if (!$this->checkRule($field, $value, $rule, $params)) {
                    $this->addError($field, $rule, $params);
                    // If 'required' fails, stop checking other rules for this field
                    if ($rule === 'required') break;
                }
            }
        }

        return empty($this->errors);
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    private function getValue(string $field): mixed
    {
        return $this->data[$field] ?? null;
    }

    private function checkRule(string $field, mixed $value, string $rule, array $params): bool
    {
        return match ($rule) {
            'required' => !empty($value) || $value === '0' || $value === 0,
            'string' => is_string($value),
            'numeric' => is_numeric($value),
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false,
            'array' => is_array($value),
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'min' => $this->checkMin($value, $params[0] ?? 0),
            'max' => $this->checkMax($value, $params[0] ?? 0),
            'in' => in_array((string)$value, $params),
            'accepted' => in_array($value, ['yes', 'on', '1', 1, true, 'true'], true),
            'url' => filter_var($value, FILTER_VALIDATE_URL) !== false,
            'alpha' => is_string($value) && ctype_alpha($value),
            'alpha_num' => is_string($value) && ctype_alnum($value),
            default => true // Unknown rules pass by default or throw exception? Let's pass for flexibility or log warning
        };
    }

    private function checkMin(mixed $value, int $min): bool
    {
        if (is_numeric($value)) {
            return $value >= $min;
        }
        if (is_string($value)) {
            return mb_strlen($value) >= $min;
        }
        if (is_array($value)) {
            return count($value) >= $min;
        }
        return true;
    }

    private function checkMax(mixed $value, int $max): bool
    {
        if (is_numeric($value)) {
            return $value <= $max;
        }
        if (is_string($value)) {
            return mb_strlen($value) <= $max;
        }
        if (is_array($value)) {
            return count($value) <= $max;
        }
        return true;
    }

    private function addError(string $field, string $rule, array $params): void
    {
        $messages = [
            'required' => "$field is required.",
            'email' => "$field must be a valid email address.",
            'min' => "$field must be at least {$params[0]}.",
            'max' => "$field must not be greater than {$params[0]}.",
            'numeric' => "$field must be a number.",
            'integer' => "$field must be an integer.",
            'string' => "$field must be a string.",
            'in' => "$field must be one of: " . implode(', ', $params),
            'url' => "$field must be a valid URL.",
            'accepted' => "$field must be accepted.",
        ];

        $this->errors[$field][] = $messages[$rule] ?? "$field failed validation rule: $rule";
    }
}
