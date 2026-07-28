<?php

namespace Fenixthelord\FacebookAutomation\Models;

use Illuminate\Database\Eloquent\Model;

class AutomationSetting extends Model
{
    protected $table = 'facebook_automation_settings';

    protected $fillable = ['key', 'value'];
}
