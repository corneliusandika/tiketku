<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;

class ActivityController extends BaseController
{
    public function index()
    {
        return $this->render('admin/activity/index', [
            'title'    => 'Log Aktivitas',
            'activity' => (new ActivityLogModel())->latest(200),
        ]);
    }
}
