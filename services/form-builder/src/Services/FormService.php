<?php

namespace App\Services;

use App\Models\Form;
use App\Models\FormSection;
use App\Models\FormQuestion;
use App\Models\QuestionOption;

class FormService
{
    /**
     * Get complete form structure with sections, questions, and options
     */
    public function getFormStructure(int $formId): ?array
    {
        $form = Form::findById($formId);
        if (!$form) {
            return null;
        }

        // Get sections
        $sections = FormSection::getByFormId($formId);

        // Get all questions for the form
        $questions = FormQuestion::getByFormId($formId);

        // Organize questions by section
        $sectionsWithQuestions = [];

        foreach ($sections as $section) {
            $sectionData = $section;
            $sectionData['questions'] = [];

            foreach ($questions as $question) {
                if ($question['section_id'] === $section['id']) {
                    // Get options for this question
                    $question['options'] = QuestionOption::getByQuestionId($question['id']);
                    $sectionData['questions'][] = $question;
                }
            }

            $sectionsWithQuestions[] = $sectionData;
        }

        // Add questions without section
        $questionsWithoutSection = [];
        foreach ($questions as $question) {
            if ($question['section_id'] === null) {
                $question['options'] = QuestionOption::getByQuestionId($question['id']);
                $questionsWithoutSection[] = $question;
            }
        }

        $form['sections'] = $sectionsWithQuestions;
        $form['questions_without_section'] = $questionsWithoutSection;

        return $form;
    }

    /**
     * Get active form structure for specific language
     *
     * @param string $languageCode ISO 639-1 language code (default: 'en')
     * @return array|null
     */
    public function getActiveFormStructure(string $languageCode = 'en'): ?array
    {
        $form = Form::getActive($languageCode);
        if (!$form) {
            return null;
        }

        return $this->getFormStructure($form['id']);
    }

    /**
     * Create form with sections and questions
     */
    public function createFormWithStructure(array $data, int $createdBy): ?array
    {
        // Create form
        $formId = Form::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'language_code' => $data['language_code'] ?? 'en',
            'created_by' => $createdBy,
        ]);

        if (!$formId) {
            return null;
        }

        // Create sections if provided
        if (!empty($data['sections'])) {
            foreach ($data['sections'] as $sectionData) {
                $sectionId = FormSection::create([
                    'form_id' => $formId,
                    'name' => $sectionData['name'],
                    'description' => $sectionData['description'] ?? null,
                    'order_index' => $sectionData['order_index'] ?? 0,
                ]);

                // Create questions for this section
                if (!empty($sectionData['questions']) && $sectionId) {
                    foreach ($sectionData['questions'] as $questionData) {
                        $this->createQuestion($formId, $sectionId, $questionData);
                    }
                }
            }
        }

        // Create questions without section if provided
        if (!empty($data['questions'])) {
            foreach ($data['questions'] as $questionData) {
                $this->createQuestion($formId, null, $questionData);
            }
        }

        return $this->getFormStructure($formId);
    }

    /**
     * Create a question with options
     */
    private function createQuestion(int $formId, ?int $sectionId, array $data): ?int
    {
        $questionId = FormQuestion::create([
            'form_id' => $formId,
            'section_id' => $sectionId,
            'question_key' => $data['question_key'],
            'question_type' => $data['question_type'],
            'label' => $data['label'],
            'placeholder' => $data['placeholder'] ?? null,
            'help_text' => $data['help_text'] ?? null,
            'is_required' => $data['is_required'] ?? false,
            'order_index' => $data['order_index'] ?? 0,
            'validation_rules' => $data['validation_rules'] ?? null,
            'conditional_logic' => $data['conditional_logic'] ?? null,
        ]);

        if ($questionId && !empty($data['options'])) {
            QuestionOption::bulkCreate($questionId, $data['options']);
        }

        return $questionId;
    }

    /**
     * Duplicate form with all structure
     */
    public function duplicateForm(int $formId, int $createdBy): ?array
    {
        $original = $this->getFormStructure($formId);
        if (!$original) {
            return null;
        }

        // Create new form
        $newFormData = [
            'name' => $original['name'] . ' (Copy)',
            'description' => $original['description'],
            'language_code' => $original['language_code'],
            'sections' => [],
        ];

        // Copy sections and questions
        foreach ($original['sections'] as $section) {
            $newSection = [
                'name' => $section['name'],
                'description' => $section['description'],
                'order_index' => $section['order_index'],
                'questions' => [],
            ];

            foreach ($section['questions'] as $question) {
                $newQuestion = [
                    'question_key' => $question['question_key'],
                    'question_type' => $question['question_type'],
                    'label' => $question['label'],
                    'placeholder' => $question['placeholder'],
                    'help_text' => $question['help_text'],
                    'is_required' => $question['is_required'],
                    'order_index' => $question['order_index'],
                    'validation_rules' => $question['validation_rules'],
                    'conditional_logic' => $question['conditional_logic'],
                    'options' => $question['options'],
                ];
                $newSection['questions'][] = $newQuestion;
            }

            $newFormData['sections'][] = $newSection;
        }

        // Copy questions without section
        $newFormData['questions'] = [];
        foreach ($original['questions_without_section'] as $question) {
            $newQuestion = [
                'question_key' => $question['question_key'],
                'question_type' => $question['question_type'],
                'label' => $question['label'],
                'placeholder' => $question['placeholder'],
                'help_text' => $question['help_text'],
                'is_required' => $question['is_required'],
                'order_index' => $question['order_index'],
                'validation_rules' => $question['validation_rules'],
                'conditional_logic' => $question['conditional_logic'],
                'options' => $question['options'],
            ];
            $newFormData['questions'][] = $newQuestion;
        }

        return $this->createFormWithStructure($newFormData, $createdBy);
    }

    /**
     * Validate form data
     */
    public function validateFormData(array $data): array
    {
        $errors = [];

        if (empty($data['name'])) {
            $errors['name'] = 'Form name is required';
        }

        return $errors;
    }

    /**
     * Validate question data
     */
    public function validateQuestionData(array $data, int $formId): array
    {
        $errors = [];

        if (empty($data['question_key'])) {
            $errors['question_key'] = 'Question key is required';
        } elseif (FormQuestion::questionKeyExists($formId, $data['question_key'], $data['id'] ?? null)) {
            $errors['question_key'] = 'Question key already exists in this form';
        }

        if (empty($data['question_type'])) {
            $errors['question_type'] = 'Question type is required';
        }

        if (empty($data['label'])) {
            $errors['label'] = 'Question label is required';
        }

        // Validate question type
        $validTypes = [
            'text', 'textarea', 'email', 'number', 'phone', 'date', 'time', 'datetime',
            'select', 'radio', 'checkbox', 'multiselect', 'file', 'files',
            'heading', 'paragraph', 'divider'
        ];

        if (!empty($data['question_type']) && !in_array($data['question_type'], $validTypes)) {
            $errors['question_type'] = 'Invalid question type';
        }

        // Validate options for choice-type questions
        $choiceTypes = ['select', 'radio', 'checkbox', 'multiselect'];
        if (!empty($data['question_type']) && in_array($data['question_type'], $choiceTypes)) {
            if (empty($data['options']) || !is_array($data['options'])) {
                $errors['options'] = 'Options are required for ' . $data['question_type'] . ' type questions';
            }
        }

        return $errors;
    }
}
