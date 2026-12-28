<?php

declare(strict_types=1);

namespace App\BankSoal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ValidatorScope extends Model
{
    protected $table = 'bs_validator_scopes';

    /**
     * @var list<string>
     */
    protected $fillable = ['semester_id', 'validator_id', 'subject_id'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validator_id');
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
