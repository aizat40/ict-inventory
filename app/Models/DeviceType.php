<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeviceType extends Model
{
    public const CATALOG = [
        'laptop-low' => ['Laptop Low End', 'Laptops', true],
        'pc-low' => ['PC Low End', 'PCs', true],
        'laptop-high' => ['Laptop High End', 'Laptops', true],
        'pc-high' => ['PC High End', 'PCs', true],
        'printer-mono' => ['Printer Mono', 'Printers', false],
        'printer-colour' => ['Printer Colour', 'Printers', false],
        'projector' => ['Projector', 'Projectors', false],
    ];

    public const GROUPS = ['Laptops', 'PCs', 'Printers', 'Projectors'];

    protected function casts(): array
    {
        return ['requires_computer_specs' => 'boolean'];
    }

    public function models(): HasMany
    {
        return $this->hasMany(DeviceModel::class);
    }
}
