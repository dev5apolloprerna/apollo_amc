<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Table `industry_templates`.
 */
class IndustryTemplate extends Model
{
    protected $table = 'industry_templates';

    protected $fillable = [
        'code',
        'name',
        'description',
        'equipment_categories',
        'custom_fields',
        'amc_types',
        'service_types',
        'checklists',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'equipment_categories' => 'array',
            'custom_fields' => 'array',
            'amc_types' => 'array',
            'service_types' => 'array',
            'checklists' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
