<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdentityDocument extends Model
{
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    protected $fillable = ['user_id', 'nik', 'ktp_path', 'ktp_disk', 'uploaded_at'];
    protected $hidden = ['ktp_path', 'ktp_disk', 'nik'];
    protected function casts(): array { return ['uploaded_at'=>'datetime']; }
}
