<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonorApplication extends Model
{
    protected $guarded = ['*'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    protected function casts(): array { return ['submitted_at'=>'datetime', 'reviewed_at'=>'datetime']; }
}
