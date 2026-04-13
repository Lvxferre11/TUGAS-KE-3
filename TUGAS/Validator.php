<?php

class Validator {
    private $errors = [];
    private $data = [];

    public function __construct($data) {
        $this->data = $data;
    }

    public function validate($field, $label, $rules) {
        $rules_array = explode('|', $rules);
        $value = isset($this->data[$field]) ? trim($this->data[$field]) : '';

        foreach ($rules_array as $rule) {
            if ($rule == 'required') {
                if ($value === '') {
                    $this->addError($field, "$label wajib diisi.");
                    break;
                }
            } elseif (strpos($rule, 'min_length:') === 0) {
                $min = (int)str_replace('min_length:', '', $rule);
                if (strlen($value) < $min) {
                    $this->addError($field, "$label minimal $min karakter.");
                }
            } elseif ($rule == 'numeric') {
                if (!is_numeric($value) && $value !== '') {
                    $this->addError($field, "$label harus berupa angka.");
                }
            } elseif ($rule == 'positive_numeric') {
                if ((!is_numeric($value) || $value < 0) && $value !== '') {
                    $this->addError($field, "$label harus berupa angka positif.");
                }
            } elseif ($rule == 'alpha_spaces') {
                // Rule khusus untuk nama barang: Hanya huruf dan spasi
                if (!preg_match("/^[a-zA-Z\s]+$/", $value) && $value !== '') {
                    $this->addError($field, "$label tidak boleh mengandung angka atau karakter spesial.");
                }
            } elseif ($rule == 'strong_password') {
                // Password minimal 8 karakter, mengandung huruf besar, huruf kecil, angka, dan karakter spesial
                if ($value !== '') {
                    if (strlen($value) < 8 || 
                        !preg_match("/[A-Z]/", $value) || 
                        !preg_match("/[a-z]/", $value) || 
                        !preg_match("/[0-9]/", $value) || 
                        !preg_match("/[^a-zA-Z0-9]/", $value)) {
                        $this->addError($field, "$label harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, angka, serta karakter spesial.");
                    }
                }
            }
        }
        return $value;
    }

    private function addError($field, $message) {
        $this->errors[$field][] = $message;
    }

    public function getErrors() {
        return $this->errors;
    }

    public function hasErrors() {
        return !empty($this->errors);
    }

    public function getAllErrorMessages() {
        $messages = [];
        foreach ($this->errors as $field_errors) {
            foreach ($field_errors as $msg) {
                $messages[] = $msg;
            }
        }
        return $messages;
    }

    public static function sanitize($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = self::sanitize($value);
            }
        } else {
            $data = htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
        }
        return $data;
    }
}
