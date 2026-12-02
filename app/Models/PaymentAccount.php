<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A place where customers can send the advance (bank, JazzCash, Easypaisa...). Managed in the control panel. */
class PaymentAccount extends Model
{
    public const TYPES = ['bank' => 'Bank account', 'jazzcash' => 'JazzCash', 'easypaisa' => 'Easypaisa', 'other' => 'Other'];

    protected $fillable = ['type', 'bank_name', 'account_title', 'account_number', 'iban', 'qr_path', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    /** Public URL of the QR picture; absolute https for emails. */
    public function qrUrl(bool $absolute = false): ?string
    {
        if (! $this->qr_path) {
            return null;
        }

        return $absolute ? \App\Support\Seo::absolute('storage/'.$this->qr_path) : asset('storage/'.$this->qr_path);
    }

    public function isDummy(): bool
    {
        return stripos($this->account_title.' '.$this->bank_name, 'DUMMY') !== false;
    }
}
