<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'company_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public const ROLES = ['admin' => 'مدير', 'editor' => 'محرر', 'company' => 'شركة', 'seeker' => 'باحث عن عمل'];

    /** المدير والمحرر بيدخلوا لوحة التحكم */
    /** إيميل «نسيت كلمة المرور» بالعربي */
    public function sendPasswordResetNotification($token): void
    {
        $url = route('password.reset', ['token' => $token, 'email' => $this->email]);
        \Illuminate\Support\Facades\Mail::to($this->email)->send(new \App\Mail\ResetPasswordMail($this->name, $url));
    }

    /** صاحب الموقع (OWNER_EMAIL في .env) */
    public function isOwner(): bool
    {
        $owner = config('wazafna.owner_email');

        return $owner && strcasecmp((string) $this->email, (string) $owner) === 0;
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'editor'], true);
    }

    public function company(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function savedJobs(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(JobListing::class, 'saved_jobs')
            ->withPivot('created_at')
            ->orderByDesc('saved_jobs.created_at');
    }

    public function appliedJobs(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(JobListing::class, 'job_applications')
            ->withPivot(['applied_at', 'note'])
            ->orderByDesc('job_applications.applied_at');
    }

    public function hasSavedJob(int $jobId): bool
    {
        return $this->savedJobs()->where('job_listings.id', $jobId)->exists();
    }

    public function hasAppliedJob(int $jobId): bool
    {
        return $this->appliedJobs()->where('job_listings.id', $jobId)->exists();
    }

    public function isEmployer(): bool
    {
        return $this->role === 'company' && $this->company_id !== null;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        // حساب المالك يفضل مدير مهما حصل، ومابيتمسحش
        static::saving(function (User $u) {
            $owner = (string) config('wazafna.owner_email');
            if ($owner === '') {
                return;
            }
            // ماحدش يغيّر إيميل حساب المالك (عشان مايفقدش الحماية)
            if ($u->exists && $u->isDirty('email') && strcasecmp((string) $u->getOriginal('email'), $owner) === 0) {
                $u->email = $u->getOriginal('email');
            }
            if ($u->isOwner()) {
                $u->role = 'admin';
            }
        });
        static::deleting(fn (User $u) => ! $u->isOwner());
    }
}
