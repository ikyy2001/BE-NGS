<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BugReportStatusLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['bug_report_id', 'status', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];
}
