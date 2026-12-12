<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffAttendance extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['work_date' => 'date', 'check_in' => 'datetime', 'check_out' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
}
