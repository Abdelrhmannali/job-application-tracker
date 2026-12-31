<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Support\LikeSearch;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Fillable([
    'company_id',
    'role',
    'status',
    'source',
    'job_url',
    'location',
    'salary_min',
    'salary_max',
    'currency',
    'applied_at',
    'follow_up_date',
    'notes',
])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'applied_at' => 'date',
            'follow_up_date' => 'date',
            'salary_min' => 'integer',
            'salary_max' => 'integer',
        ];
    }

    /**
     * Apply the listing filters shared by the index endpoint and saved filters.
     *
     * @param  Builder<Application>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Application>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(filled($filters['status'] ?? null), function (Builder $query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when(filled($filters['company_id'] ?? null), function (Builder $query) use ($filters) {
                $query->where('company_id', (int) $filters['company_id']);
            })
            ->when(filled($filters['applied_from'] ?? null), function (Builder $query) use ($filters) {
                $query->where('applied_at', '>=', Carbon::parse($filters['applied_from'])->startOfDay());
            })
            ->when(filled($filters['applied_to'] ?? null), function (Builder $query) use ($filters) {
                $query->where('applied_at', '<', Carbon::parse($filters['applied_to'])->addDay()->startOfDay());
            })
            ->when(filled($filters['follow_up'] ?? null), function (Builder $query) use ($filters) {
                if ($filters['follow_up'] === 'due') {
                    $query->where('follow_up_date', '>=', today()->startOfDay())
                        ->where('follow_up_date', '<', today()->addDay()->startOfDay());
                } elseif ($filters['follow_up'] === 'overdue') {
                    $query->where('follow_up_date', '<', today()->startOfDay());
                }
            })
            ->when(filled($filters['search'] ?? null), function (Builder $query) use ($filters) {
                $term = LikeSearch::pattern((string) $filters['search']);

                $query->where(function (Builder $query) use ($term) {
                    $query->whereRaw(LikeSearch::condition('role'), [$term])
                        ->orWhereHas('company', fn (Builder $company) => $company->whereRaw(LikeSearch::condition('name'), [$term]));
                });
            });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return HasMany<Interview, $this>
     */
    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class);
    }

    /**
     * @return HasMany<ApplicationStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(ApplicationStatusChange::class);
    }

    /**
     * Append an entry to the status timeline of this application.
     */
    public function recordStatusChange(?ApplicationStatus $from, ApplicationStatus $to): ApplicationStatusChange
    {
        return $this->statusChanges()->create([
            'from_status' => $from,
            'to_status' => $to,
        ]);
    }

    /**
     * Keep the status timeline and cascaded interview deletes in step.
     */
    protected static function booted(): void
    {
        static::created(function (Application $application): void {
            $application->recordStatusChange(null, $application->status);
        });

        static::updated(function (Application $application): void {
            if (! $application->wasChanged('status')) {
                return;
            }

            $application->recordStatusChange($application->getOriginal('status'), $application->status);
        });

        static::deleted(function (Application $application): void {
            if ($application->isForceDeleting()) {
                return;
            }

            $application->interviews()->update([
                'deleted_at' => $application->deleted_at,
                'deleted_by_parent' => true,
            ]);
        });

        static::restoring(function (Application $application): void {
            $application->deleted_by_parent = false;
        });

        static::restored(function (Application $application): void {
            $application->interviews()->onlyTrashed()->where('deleted_by_parent', true)->update([
                'deleted_at' => null,
                'deleted_by_parent' => false,
            ]);
        });
    }
}
