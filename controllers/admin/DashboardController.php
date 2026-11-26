<?php

namespace app\controllers\admin;

use app\models\Enquiry;
use app\models\ServiceJob;
use app\models\Status;
use app\models\User;

class DashboardController extends BaseController
{
    public function actionIndex()
    {
        $jobs = function ($where) {
            return (int) ServiceJob::find()->where($where)->count();
        };
        $todayStart = strtotime('today'); // midnight in Asia/Kolkata

        $cards = [
            ['New enquiries', (int) Enquiry::find()->where(['status' => 'new'])->count(),
                ['/admin/enquiry/index', 'status' => 'new'], 'danger'],
            ['Jobs waiting for engineer', $jobs(['status' => 'needs_assignment']),
                ['/admin/job/index', 'status' => 'needs_assignment'], 'danger'],
            ['Jobs assigned', $jobs(['status' => ['assigned', 'accepted']]),
                ['/admin/job/index', 'group' => 'assigned'], 'warning'],
            ['Onsite jobs in progress', $jobs(['status' => Status::IN_PROGRESS, 'service_mode' => 'onsite']),
                ['/admin/job/index', 'group' => 'progress', 'mode' => 'onsite'], 'primary'],
            ['Offsite jobs in progress', $jobs(['status' => Status::IN_PROGRESS, 'service_mode' => 'offsite']),
                ['/admin/job/index', 'group' => 'progress', 'mode' => 'offsite'], 'primary'],
            ['Waiting for your review', $jobs(['status' => 'work_completed']),
                ['/admin/job/index', 'status' => 'work_completed'], 'success'],
            ['Jobs completed today', $jobs(['and', ['status' => 'completed'], ['>=', 'completed_at', $todayStart]]),
                ['/admin/job/index', 'status' => 'completed'], 'success'],
            ['Active engineers', (int) User::find()->where(['role' => 'engineer', 'is_active' => 1])->count(),
                ['/admin/engineer/index'], 'secondary'],
        ];

        return $this->render('index', [
            'cards' => $cards,
            'enquiries' => Enquiry::find()->with('customer', 'category')->orderBy(['id' => SORT_DESC])->limit(6)->all(),
            'jobs' => ServiceJob::find()->with('customer', 'engineer')
                ->where(['not in', 'status', Status::FINISHED])
                ->orderBy(['updated_at' => SORT_DESC])->limit(8)->all(),
        ]);
    }
}
