<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Server-side validator with translation-aware error messages.
 */
class Validator
{
    /** @var array<string, array<int, string>> */
    private array $errors = [];

    /** @var array<string, mixed> */
    private array $clean = [];

    /** @var array<string, mixed> */
    private array $data = [];

    /** @var array<string, mixed> */
    private array $messages = [];

    public function __construct(
        private readonly Database $db,
        private readonly Translator $translator
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $rules
     * @param array<string, string> $messages
     */
    public function validate(array $data, array $rules, array $messages = []): bool
    {
        $this->errors = [];
        $this->clean = [];
        $this->data = $data;
        $this->messages = $messages;

        foreach ($rules as $field => $ruleString) {
            $ruleList = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $value = $this->value($field);
            $nullable = in_array('nullable', $ruleList, true);

            if ($nullable && ($value === null || $value === '')) {
                $this->clean[$field] = null;
                continue;
            }

            foreach ($ruleList as $rule) {
                $rule = trim($rule);

                if ($rule === '' || $rule === 'nullable') {
                    continue;
                }

                $this->applyRule($field, $value, $rule);

                if ($this->hasError($field)) {
                    break;
                }
            }

            if (!$this->hasError($field) && isset($this->data[$field]) && !is_array($this->data[$field])) {
                $this->clean[$field] = is_string($value) ? trim($value) : $value;
            }
        }

        return $this->errors === [];
    }

    /** @return array<string, array<int, string>> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $messages) {
            if ($messages !== []) {
                return $messages[0];
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function validated(): array
    {
        return $this->clean;
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        return $this->data;
    }

    private function applyRule(string $field, mixed $value, string $rule): void
    {
        [$name, $parameters] = array_pad(explode(':', $rule, 2), 2, '');
        $params = $parameters === '' ? [] : explode(',', $parameters);

        switch ($name) {
            case 'required':
                if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && $value === [])) {
                    $this->addError($field, 'required');
                }
                break;

            case 'email':
                if ($value !== null && $value !== '' && filter_var((string) $value, FILTER_VALIDATE_EMAIL) === false) {
                    $this->addError($field, 'email');
                }
                break;

            case 'string':
                if ($value !== null && !is_string($value)) {
                    $this->addError($field, 'string');
                }
                break;

            case 'integer':
                if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->addError($field, 'integer');
                }
                break;

            case 'numeric':
                if ($value !== null && $value !== '' && !is_numeric($value)) {
                    $this->addError($field, 'numeric');
                }
                break;

            case 'boolean':
                if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) === null) {
                    $this->addError($field, 'boolean');
                }
                break;

            case 'min':
                $minimum = (float) ($params[0] ?? 0);

                if (is_string($value) && mb_strlen(trim($value)) < $minimum) {
                    $this->addError($field, 'min.string', ['min' => (string) $minimum]);
                } elseif (is_numeric($value) && (float) $value < $minimum) {
                    $this->addError($field, 'min.numeric', ['min' => (string) $minimum]);
                }
                break;

            case 'max':
                $maximum = (float) ($params[0] ?? 0);

                if (is_string($value) && mb_strlen(trim($value)) > $maximum) {
                    $this->addError($field, 'max.string', ['max' => (string) $maximum]);
                } elseif (is_numeric($value) && (float) $value > $maximum) {
                    $this->addError($field, 'max.numeric', ['max' => (string) $maximum]);
                }
                break;

            case 'between':
                $minimum = (float) ($params[0] ?? 0);
                $maximum = (float) ($params[1] ?? 0);

                if (is_numeric($value) && ((float) $value < $minimum || (float) $value > $maximum)) {
                    $this->addError($field, 'between.numeric', ['min' => (string) $minimum, 'max' => (string) $maximum]);
                }
                break;

            case 'confirmed':
                if ((string) $value !== (string) $this->value($field . '_confirmation')) {
                    $this->addError($field, 'confirmed');
                }
                break;

            case 'same':
                if ((string) $value !== (string) $this->value($params[0] ?? '')) {
                    $this->addError($field, 'same', ['other' => (string) ($params[0] ?? '')]);
                }
                break;

            case 'in':
                if (!in_array((string) $value, $params, true)) {
                    $this->addError($field, 'in');
                }
                break;

            case 'regex':
                $pattern = '/' . str_replace('/', '\/', $parameters) . '/';

                if ($value !== null && $value !== '' && @preg_match($pattern, (string) $value) !== 1) {
                    $this->addError($field, 'regex');
                }
                break;

            case 'unique':
                $this->validateUnique($field, $value, $params);
                break;

            case 'exists':
                $this->validateExists($field, $value, $params);
                break;

            case 'date':
                if ($value !== null && $value !== '' && strtotime((string) $value) === false) {
                    $this->addError($field, 'date');
                }
                break;

            case 'accepted':
                if (!in_array($value, [true, 1, '1', 'on', 'yes'], true)) {
                    $this->addError($field, 'accepted');
                }
                break;

            case 'url':
                if ($value !== null && $value !== '' && filter_var((string) $value, FILTER_VALIDATE_URL) === false) {
                    $this->addError($field, 'url');
                }
                break;

            case 'alpha_dash':
                if ($value !== null && $value !== '' && preg_match('/^[a-zA-Z0-9_-]+$/', (string) $value) !== 1) {
                    $this->addError($field, 'alpha_dash');
                }
                break;

            case 'username':
                if ($value !== null && preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', (string) $value) !== 1) {
                    $this->addError($field, 'username');
                }
                break;

            case 'password_policy':
                $this->validatePasswordPolicy($field, (string) $value);
                break;

            case 'file':
                if (is_array($value) && ($value['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    if (($value['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                        $this->addError($field, 'file');
                    }
                }
                break;

            case 'max_size':
                $maxBytes = (int) ($params[0] ?? 0);

                if (is_array($value) && (int) ($value['size'] ?? 0) > $maxBytes) {
                    $this->addError($field, 'max_size', ['max' => (string) round($maxBytes / 1048576, 1)]);
                }
                break;
        }
    }

    private function validateUnique(string $field, mixed $value, array $params): void
    {
        $table = $params[0] ?? '';
        $column = $params[1] ?? $field;
        $ignoreId = $params[2] ?? '';
        $ignoreColumn = $params[3] ?? 'id';

        if ($table === '' || preg_match('/^[a-zA-Z0-9_]+$/', $table) !== 1 || preg_match('/^[a-zA-Z0-9_]+$/', $column) !== 1) {
            return;
        }

        $sql = sprintf('SELECT COUNT(*) FROM `%s` WHERE `%s` = ?', $table, $column);
        $bindings = [$value];

        if ($ignoreId !== '') {
            $sql .= sprintf(' AND `%s` <> ?', $ignoreColumn);
            $bindings[] = $ignoreId;
        }

        if ((int) $this->db->scalar($sql, $bindings) > 0) {
            $this->addError($field, 'unique');
        }
    }

    private function validateExists(string $field, mixed $value, array $params): void
    {
        $table = $params[0] ?? '';
        $column = $params[1] ?? $field;

        if ($table === '' || preg_match('/^[a-zA-Z0-9_]+$/', $table) !== 1 || preg_match('/^[a-zA-Z0-9_]+$/', $column) !== 1) {
            return;
        }

        if ((int) $this->db->scalar(sprintf('SELECT COUNT(*) FROM `%s` WHERE `%s` = ?', $table, $column), [$value]) === 0) {
            $this->addError($field, 'exists');
        }
    }

    private function validatePasswordPolicy(string $field, string $value): void
    {
        if (mb_strlen($value) < 10) {
            $this->addError($field, 'password.length');
            return;
        }

        if (!preg_match('/[a-z]/', $value) || !preg_match('/[A-Z]/', $value) || !preg_match('/[0-9]/', $value)) {
            $this->addError($field, 'password.complexity');
            return;
        }

        $common = ['123456789', 'password', 'qwertyuiop', 'contraseña', '1234567890', 'admin1234'];

        if (in_array(strtolower($value), $common, true)) {
            $this->addError($field, 'password.common');
        }
    }

    private function value(string $field): mixed
    {
        return $this->data[$field] ?? null;
    }

    private function hasError(string $field): bool
    {
        return !empty($this->errors[$field]);
    }

    private function addError(string $field, string $rule, array $replacements = []): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }

        $custom = $this->messages[$field . '.' . $rule] ?? $this->messages[$field] ?? null;
        $message = $custom
            ?? $this->translator->get('validation.' . $rule, array_merge(['attribute' => $field], $replacements));

        $this->errors[$field][] = $message;
    }
}
