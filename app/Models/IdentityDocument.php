<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class IdentityDocument extends Model
{
    protected $fillable = ['user_id', 'nik', 'ktp_path', 'uploaded_at'];
    protected $hidden = ['ktp_path', 'nik'];
    protected function casts(): array { return ['uploaded_at'=>'datetime']; }
}
