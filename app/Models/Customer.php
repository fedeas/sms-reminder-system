<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'filter_model',
        'last_filter_change_at',
        'interval_months',
        'next_change_override_at',
        'sms_enabled',
        'sms_language',
        'use_custom_message',
        'custom_message',
        'notes',
    ];

    /** @var array<string, string> */
    public const LANGUAGES = ['el' => 'Ελληνικά', 'en' => 'English'];

    protected $attributes = [
        'sms_language' => 'el',
        'use_custom_message' => false,
    ];

    protected function casts(): array
    {
        return [
            'last_filter_change_at' => 'date',
            'interval_months' => 'integer',
            'next_change_override_at' => 'date',
            'next_change_at' => 'date',
            'reminder_due_at' => 'date',
            'reminder_sent_at' => 'datetime',
            'sms_enabled' => 'boolean',
            'use_custom_message' => 'boolean',
        ];
    }

    /**
     * The SMS template for this customer: their own text if chosen, otherwise the
     * Settings page text in their language.
     */
    public function reminderTemplate(): string
    {
        if ($this->use_custom_message && filled($this->custom_message)) {
            return $this->custom_message;
        }

        return $this->sms_language === 'en'
            ? config('filters.customer_template_en')
            : config('filters.customer_template');
    }

    protected static function booted(): void
    {
        static::saving(function (Customer $customer) {
            if ($customer->isDirty(['last_filter_change_at', 'interval_months', 'next_change_override_at'])) {
                $customer->recalculateSchedule();
            }
        });
    }

    /** This customer's own interval, or the default (8 months). */
    public function intervalMonths(): int
    {
        return $this->interval_months ?: (int) config('filters.interval_months');
    }

    /**
     * Compute the next change date (a specific date if one was set, otherwise last change + months)
     * and the reminder date a week before it, and re-arm the reminder for the new cycle.
     */
    public function recalculateSchedule(): void
    {
        if (! $this->last_filter_change_at) {
            $this->next_change_at = null;
            $this->reminder_due_at = null;
        } else {
            $next = $this->next_change_override_at
                ? Carbon::parse($this->next_change_override_at)
                : Carbon::parse($this->last_filter_change_at)->addMonthsNoOverflow($this->intervalMonths());
            $this->next_change_at = $next;
            $this->reminder_due_at = $next->copy()->subDays(config('filters.reminder_days_before'));
        }

        $this->reminder_sent_at = null;
    }

    public function markFiltersChanged(?Carbon $date = null): void
    {
        // Reload first so the reminder_sent_at reset is persisted even if this instance is stale.
        $this->refresh();
        $this->last_filter_change_at = ($date ?? today())->toDateString();
        // A specific date only applies to the cycle it was set for; the new one counts months again.
        $this->next_change_override_at = null;
        $this->save();
    }

    public function smsMessages(): HasMany
    {
        return $this->hasMany(SmsMessage::class);
    }

    /**
     * Customers whose reminder date has arrived and who haven't been reminded for this cycle.
     * Nothing is sent once the change date itself has passed (no "overdue" reminders).
     */
    public function scopeDueForReminder(Builder $query): Builder
    {
        return $query
            ->where('sms_enabled', true)
            ->whereNotNull('reminder_due_at')
            ->whereDate('reminder_due_at', '<=', today())
            ->whereDate('next_change_at', '>=', today())
            ->whereNull('reminder_sent_at');
    }
}
