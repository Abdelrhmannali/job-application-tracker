<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'website', 'location', 'notes'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * Restore only applications that were deleted by this company cascade.
     */
    protected static function booted(): void
    {
        static::deleted(function (Company $company): void {
            if ($company->isForceDeleting()) {
                return;
            }

            $company->applications()->eachById(function (Application $application): void {
                $application->deleted_by_parent = true;
                $application->saveQuietly();
                $application->delete();
            });
        });

        static::restored(function (Company $company): void {
            $company->applications()->onlyTrashed()->where('deleted_by_parent', true)
                ->eachById(fn (Application $application) => $application->restore());
        });
    }
}
