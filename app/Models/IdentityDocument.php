<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdentityDocument extends Model
{
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    protected $fillable = ['user_id', 'nik', 'ktp_path', 'uploaded_at'];
    protected $hidden = ['ktp_path', 'nik'];
    protected function casts(): array { return ['uploaded_at'=>'datetime']; }
}
