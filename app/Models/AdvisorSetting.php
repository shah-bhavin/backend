<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvisorSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'firm_name',
        'advisor_name',
        'logo_path',
        'phone',
        'whatsapp_number',
        'email',
        'address',
        'disclaimer',
    ];

    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'firm_name' => 'Wealth Advisory Partners',
            'advisor_name' => 'Principal Advisor',
            'phone' => '',
            'whatsapp_number' => '',
            'email' => '',
            'address' => '',
            'disclaimer' => 'FD maturity and accrued figures are indicative estimates based on recorded terms.',
        ]);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->logo_path, '/'));
    }

    public function getWhatsappLinkAttribute(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string)$this->whatsapp_number);

        return $digits ? "https://wa.me/{$digits}" : null;
    }
}