<?php

namespace App\Services\Service;

use App\Exceptions\ApiException;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateVersion;
use App\Models\EquipmentCategory;
use App\Models\ServiceChecklistAnswer;
use App\Models\ServiceVisit;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Versioned checklists. Editing questions publishes a new version, so reports
 * already submitted keep pointing at the questions they actually answered.
 */
class ChecklistService
{
    public const TYPES = ['yes_no', 'pass_fail', 'good_average_poor', 'multiple_choice', 'numeric', 'text', 'not_applicable'];

    public const FIXED_OPTIONS = ['yes_no' => ['yes', 'no'], 'pass_fail' => ['pass', 'fail'], 'good_average_poor' => ['good', 'average', 'poor']];

    public function __construct(private readonly TenantContext $tenant) {}

    public function create(array $d): ChecklistTemplate
    {
        return DB::transaction(function () use ($d) {
            $t = ChecklistTemplate::create([
                'name' => $d['name'], 'equipment_category_id' => $d['equipment_category_id'] ?? null,
                'service_type_id' => $d['service_type_id'] ?? null, 'is_active' => $d['is_active'] ?? true,
            ]);
            $this->publish($t, $d['questions'], 'First version');
            $this->syncDefault($t, (bool) ($d['is_default'] ?? true));

            return $t;
        });
    }

    public function update(ChecklistTemplate $t, array $d): ChecklistTemplate
    {
        return DB::transaction(function () use ($t, $d) {
            $t->fill(array_intersect_key($d, array_flip(['name', 'equipment_category_id', 'service_type_id', 'is_active'])))->save();
            if (array_key_exists('questions', $d)) {
                $current = $t->current_version_id ? ChecklistQuestion::where('version_id', $t->current_version_id)->orderBy('sort_order')->get() : collect();
                if ($this->changed($current, $d['questions'])) {
                    $this->publish($t, $d['questions'], $d['version_notes'] ?? null);
                }
            }
            if (array_key_exists('is_default', $d)) {
                $this->syncDefault($t, (bool) $d['is_default']);
            }

            return $t->fresh();
        });
    }

    public function delete(ChecklistTemplate $t): void
    {
        $versionIds = ChecklistTemplateVersion::where('checklist_template_id', $t->id)->pluck('id');
        $used = ServiceChecklistAnswer::whereIn('question_id', ChecklistQuestion::whereIn('version_id', $versionIds)->select('id'))->exists();
        if ($used) {
            throw ApiException::conflict('This checklist has been used in service reports. Mark it inactive instead.');
        }
        DB::transaction(function () use ($t) {
            EquipmentCategory::where('default_checklist_template_id', $t->id)->update(['default_checklist_template_id' => null]);
            $t->forceFill(['current_version_id' => null])->save();
            $t->delete();
        });
    }

    /**
     * Checklists that apply to a visit: the default checklist of each equipment
     * type on the visit, else one for the visit's service type.
     *
     * @return Collection<int, ChecklistTemplateVersion>
     */
    public function forVisit(ServiceVisit $v): Collection
    {
        $categoryIds = $v->equipment->pluck('category_id')->filter()->unique();
        $templateIds = EquipmentCategory::whereIn('id', $categoryIds)->whereNotNull('default_checklist_template_id')->pluck('default_checklist_template_id');
        $templates = ChecklistTemplate::whereIn('id', $templateIds)->where('is_active', true)->whereNotNull('current_version_id')->get();
        if ($templates->isEmpty() && $v->service_type_id) {
            $templates = ChecklistTemplate::where('service_type_id', $v->service_type_id)->whereNull('equipment_category_id')
                ->where('is_active', true)->whereNotNull('current_version_id')->limit(1)->get();
        }
        if ($templates->isEmpty()) {
            $templates = ChecklistTemplate::whereIn('equipment_category_id', $categoryIds)->where('is_active', true)->whereNotNull('current_version_id')->limit(1)->get();
        }

        return ChecklistTemplateVersion::whereIn('id', $templates->pluck('current_version_id'))
            ->with(['checklistTemplate:id,name,equipment_category_id', 'checklistQuestions' => fn ($q) => $q->orderBy('sort_order')])->get();
    }

    /**
     * Validate technician answers against the questions; returns rows for service_checklist_answers.
     *
     * @param  Collection<int, ChecklistTemplateVersion>  $versions
     */
    public function validateAnswers(Collection $versions, array $answers): array
    {
        $questions = $versions->flatMap->checklistQuestions->keyBy('id');
        $given = collect($answers)->keyBy(fn ($a) => (int) ($a['question_id'] ?? 0));
        $errors = [];
        $rows = [];
        foreach ($given->keys() as $qid) {
            if (! $questions->has($qid)) {
                $errors['answers'] = ['Some answers do not match this visit\'s checklist. Reload the job and try again.'];
            }
        }
        foreach ($questions as $q) {
            /** @var ChecklistQuestion $q */
            $a = $given->get($q->id, []);
            $na = (bool) ($a['is_na'] ?? false);
            $value = is_string($a['answer'] ?? null) ? trim($a['answer']) : ($a['answer'] ?? null);
            $key = "answers.{$q->id}";
            if ($na) {
                if (! $q->allow_na && $q->type !== 'not_applicable') {
                    $errors[$key] = ["\"{$q->question}\" cannot be marked not applicable."];
                }
                $rows[] = ['question_id' => $q->id, 'is_na' => true, 'remarks' => $a['remarks'] ?? null];

                continue;
            }
            if ($value === null || $value === '') {
                if ($q->is_required && $q->type !== 'not_applicable') {
                    $errors[$key] = ["Answer \"{$q->question}\"."];
                }
                if (! empty($a['remarks'])) {
                    $rows[] = ['question_id' => $q->id, 'is_na' => false, 'remarks' => $a['remarks']];
                }

                continue;
            }
            $row = ['question_id' => $q->id, 'is_na' => false, 'remarks' => isset($a['remarks']) ? mb_substr((string) $a['remarks'], 0, 255) : null];
            switch ($q->type) {
                case 'numeric':
                    if (! is_numeric($value)) {
                        $errors[$key] = ["\"{$q->question}\" needs a number."];
                        break;
                    }
                    $row['answer_numeric'] = (float) $value;
                    break;
                case 'text':
                    $row['answer_text'] = mb_substr((string) $value, 0, 2000);
                    break;
                default:
                    $allowed = self::FIXED_OPTIONS[$q->type] ?? (array) $q->options;
                    if (! in_array((string) $value, array_map('strval', $allowed), true)) {
                        $errors[$key] = ["Choose a valid answer for \"{$q->question}\"."];
                        break;
                    }
                    $row['answer_option'] = (string) $value;
            }
            $rows[] = $row;
        }
        if ($errors) {
            throw ApiException::validation($errors, 'Please complete the checklist.');
        }

        return $rows;
    }

    /** A reading outside the expected range (shown in red on reports). */
    public static function outOfRange(ChecklistQuestion $q, ?string $numeric): bool
    {
        if ($numeric === null) {
            return false;
        }

        return ($q->min_value !== null && (float) $numeric < (float) $q->min_value) || ($q->max_value !== null && (float) $numeric > (float) $q->max_value);
    }

    /** "Bad" answers to flag: no, fail, poor. */
    public static function isNegative(?string $option): bool
    {
        return in_array($option, ['no', 'fail', 'poor'], true);
    }

    private function publish(ChecklistTemplate $t, array $questions, ?string $notes): ChecklistTemplateVersion
    {
        if ($questions === []) {
            throw ApiException::validation(['questions' => ['Add at least one question.']]);
        }
        $next = (int) ChecklistTemplateVersion::where('checklist_template_id', $t->id)->max('version') + 1;
        $v = ChecklistTemplateVersion::create(['checklist_template_id' => $t->id, 'version' => $next, 'published_at' => now(),
            'published_by' => $this->tenant->user()?->id, 'notes' => $notes]);
        foreach (array_values($questions) as $i => $q) {
            $options = $q['type'] === 'multiple_choice' ? array_values(array_filter(array_map('trim', (array) ($q['options'] ?? [])), 'strlen')) : null;
            if ($q['type'] === 'multiple_choice' && count($options) < 2) {
                throw ApiException::validation(["questions.{$i}.options" => ['Give at least two choices.']]);
            }
            ChecklistQuestion::create([
                'version_id' => $v->id, 'question' => $q['question'], 'type' => $q['type'], 'options' => $options,
                'is_required' => $q['is_required'] ?? true, 'allow_na' => $q['allow_na'] ?? false, 'unit' => $q['unit'] ?? null,
                'min_value' => $q['type'] === 'numeric' ? ($q['min_value'] ?? null) : null, 'max_value' => $q['type'] === 'numeric' ? ($q['max_value'] ?? null) : null,
                'sort_order' => $i + 1,
            ]);
        }
        $t->forceFill(['current_version_id' => $v->id])->save();

        return $v;
    }

    private function changed(Collection $current, array $incoming): bool
    {
        $norm = fn ($q) => [trim((string) $q['question']), $q['type'], $q['type'] === 'multiple_choice' ? array_values((array) ($q['options'] ?? [])) : [], (bool) ($q['is_required'] ?? true),
            (bool) ($q['allow_na'] ?? false), ($q['unit'] ?? null) ?: null, isset($q['min_value']) && $q['min_value'] !== '' ? (float) $q['min_value'] : null,
            isset($q['max_value']) && $q['max_value'] !== '' ? (float) $q['max_value'] : null];
        $a = $current->map(fn ($q) => $norm(['question' => $q->question, 'type' => $q->type, 'options' => $q->options ?? [], 'is_required' => $q->is_required,
            'allow_na' => $q->allow_na, 'unit' => $q->unit, 'min_value' => $q->min_value, 'max_value' => $q->max_value]))->all();
        $b = array_map($norm, array_values($incoming));

        return json_encode($a) !== json_encode($b);
    }

    private function syncDefault(ChecklistTemplate $t, bool $makeDefault): void
    {
        if (! $t->equipment_category_id) {
            return;
        }
        $cat = EquipmentCategory::find($t->equipment_category_id);
        if ($cat && $makeDefault && $t->is_active) {
            $cat->forceFill(['default_checklist_template_id' => $t->id])->save();
        } elseif ($cat && ! $makeDefault && (int) $cat->default_checklist_template_id === $t->id) {
            $cat->forceFill(['default_checklist_template_id' => null])->save();
        }
    }
}
