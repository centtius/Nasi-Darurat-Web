<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class DonorApplication extends Model
{
    protected $guarded = ['*'];
    protected function casts(): array { return ['submitted_at'=>'datetime', 'reviewed_at'=>'datetime']; }
}
