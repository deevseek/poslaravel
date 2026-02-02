<?php

namespace App\Http\Controllers\Api;

use App\Models\Setting;

class SettingController extends BaseApiResourceController
{
    protected string $model = Setting::class;

    protected array $searchable = ['key', 'group'];
}
