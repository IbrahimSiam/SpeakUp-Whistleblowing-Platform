<?php

namespace App\Services;

class ValidationService
{
    /**
     * Validate report answers against form structure
     */
    public function validateAnswers(array $formStructure, array $answers): array
    {
        $errors = [];
        $questions = $this->flattenQuestions($formStructure);

        // Validate each question
        foreach ($questions as $question) {
            $answer = $this->findAnswer($answers, $question['question_key']);

            // Check required
            if ($question['is_required'] && empty($answer)) {
                $errors[$question['question_key']] = $question['label'] . ' is required';
                continue;
            }

            // Skip validation if answer is empty and not required
            if (empty($answer)) {
                continue;
            }

            // Validate based on validation rules
            if (!empty($question['validation_rules'])) {
                $ruleErrors = $this->validateAgainstRules($answer, $question['validation_rules'], $question['label']);
                if (!empty($ruleErrors)) {
                    $errors[$question['question_key']] = $ruleErrors;
                }
            }

            // Validate based on question type
            $typeError = $this->validateByType($answer, $question);
            if ($typeError) {
                $errors[$question['question_key']] = $typeError;
            }
        }

        return $errors;
    }

    /**
     * Flatten all questions from form structure
     */
    private function flattenQuestions(array $formStructure): array
    {
        $questions = [];

        // Questions from sections
        if (!empty($formStructure['sections'])) {
            foreach ($formStructure['sections'] as $section) {
                if (!empty($section['questions'])) {
                    $questions = array_merge($questions, $section['questions']);
                }
            }
        }

        // Questions without section
        if (!empty($formStructure['questions_without_section'])) {
            $questions = array_merge($questions, $formStructure['questions_without_section']);
        }

        return $questions;
    }

    /**
     * Find answer by question key
     */
    private function findAnswer(array $answers, string $questionKey): mixed
    {
        foreach ($answers as $answer) {
            if ($answer['question_key'] === $questionKey) {
                return $answer['answer'] ?? null;
            }
        }
        return null;
    }

    /**
     * Validate against validation rules
     */
    private function validateAgainstRules(mixed $answer, array $rules, string $label): ?string
    {
        // Min length
        if (isset($rules['min_length']) && is_string($answer)) {
            if (strlen($answer) < $rules['min_length']) {
                return $label . ' must be at least ' . $rules['min_length'] . ' characters';
            }
        }

        // Max length
        if (isset($rules['max_length']) && is_string($answer)) {
            if (strlen($answer) > $rules['max_length']) {
                return $label . ' must not exceed ' . $rules['max_length'] . ' characters';
            }
        }

        // Min value
        if (isset($rules['min_value']) && is_numeric($answer)) {
            if ($answer < $rules['min_value']) {
                return $label . ' must be at least ' . $rules['min_value'];
            }
        }

        // Max value
        if (isset($rules['max_value']) && is_numeric($answer)) {
            if ($answer > $rules['max_value']) {
                return $label . ' must not exceed ' . $rules['max_value'];
            }
        }

        // Pattern
        if (isset($rules['pattern']) && is_string($answer)) {
            if (!preg_match('/' . $rules['pattern'] . '/', $answer)) {
                return $rules['custom_error_message'] ?? $label . ' format is invalid';
            }
        }

        return null;
    }

    /**
     * Validate by question type
     */
    private function validateByType(mixed $answer, array $question): ?string
    {
        $type = $question['question_type'];
        $label = $question['label'];

        switch ($type) {
            case 'email':
                if (!filter_var($answer, FILTER_VALIDATE_EMAIL)) {
                    return $label . ' must be a valid email address';
                }
                break;

            case 'number':
                if (!is_numeric($answer)) {
                    return $label . ' must be a number';
                }
                break;

            case 'phone':
                // Basic phone validation (can be customized)
                if (!preg_match('/^[+]?[0-9\s\-\(\)]+$/', $answer)) {
                    return $label . ' must be a valid phone number';
                }
                break;

            case 'date':
                if (!$this->isValidDate($answer)) {
                    return $label . ' must be a valid date';
                }
                break;

            case 'select':
            case 'radio':
                // Validate that answer is one of the options
                if (!$this->isValidOption($answer, $question['options'])) {
                    return $label . ' has an invalid selection';
                }
                break;

            case 'checkbox':
            case 'multiselect':
                // Validate that all answers are valid options
                $answers = is_array($answer) ? $answer : [$answer];
                foreach ($answers as $ans) {
                    if (!$this->isValidOption($ans, $question['options'])) {
                        return $label . ' has invalid selections';
                    }
                }
                break;
        }

        return null;
    }

    /**
     * Check if date is valid
     */
    private function isValidDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    /**
     * Check if answer is a valid option
     */
    private function isValidOption(string $answer, array $options): bool
    {
        foreach ($options as $option) {
            if ($option['option_value'] === $answer) {
                return true;
            }
        }
        return false;
    }

    /**
     * Evaluate conditional logic
     */
    public function evaluateConditionalLogic(array $conditionalLogic, array $answers): bool
    {
        if (empty($conditionalLogic) || empty($conditionalLogic['show_if'])) {
            return true; // No conditions, always show
        }

        $condition = $conditionalLogic['show_if'];

        // Handle complex conditions (AND/OR)
        if (isset($condition['operator']) && in_array($condition['operator'], ['AND', 'OR'])) {
            return $this->evaluateComplexCondition($condition, $answers);
        }

        // Handle simple condition
        return $this->evaluateSimpleCondition($condition, $answers);
    }

    /**
     * Evaluate complex conditional logic (AND/OR)
     */
    private function evaluateComplexCondition(array $condition, array $answers): bool
    {
        $operator = $condition['operator'];
        $conditions = $condition['conditions'] ?? [];

        if (empty($conditions)) {
            return true;
        }

        $results = [];
        foreach ($conditions as $subCondition) {
            $results[] = $this->evaluateSimpleCondition($subCondition, $answers);
        }

        if ($operator === 'AND') {
            return !in_array(false, $results, true);
        } elseif ($operator === 'OR') {
            return in_array(true, $results, true);
        }

        return true;
    }

    /**
     * Evaluate simple conditional logic
     */
    private function evaluateSimpleCondition(array $condition, array $answers): bool
    {
        $questionKey = $condition['question_key'] ?? null;
        $operator = $condition['operator'] ?? null;
        $expectedValue = $condition['value'] ?? null;

        if (!$questionKey || !$operator) {
            return true;
        }

        $actualValue = $this->findAnswer($answers, $questionKey);

        switch ($operator) {
            case 'equals':
                return $actualValue == $expectedValue;

            case 'not_equals':
                return $actualValue != $expectedValue;

            case 'contains':
                return is_string($actualValue) && strpos($actualValue, $expectedValue) !== false;

            case 'greater_than':
                return is_numeric($actualValue) && $actualValue > $expectedValue;

            case 'less_than':
                return is_numeric($actualValue) && $actualValue < $expectedValue;

            case 'is_empty':
                return empty($actualValue);

            case 'is_not_empty':
                return !empty($actualValue);

            default:
                return true;
        }
    }
}
