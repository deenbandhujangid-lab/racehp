<?php

namespace app\controllers\admin;

use app\models\ServiceJob;
use app\models\Status;
use Yii;
use yii\db\Query;

class ReportController extends BaseController
{
    public function actionIndex($from = null, $to = null)
    {
        [$from, $to, $start, $end] = $this->range($from, $to);
        $jobRange = ['and', ['>=', 'j.created_at', $start], ['<', 'j.created_at', $end]];

        // Days are counted in Indian time (the app time zone).
        $enquiriesByDate = [];
        $times = (new Query())->select('created_at')->from('enquiries')
            ->where(['and', ['>=', 'created_at', $start], ['<', 'created_at', $end]])
            ->orderBy('created_at')->column();
        foreach ($times as $t) {
            $day = date('d M Y', (int) $t);
            $enquiriesByDate[$day] = ($enquiriesByDate[$day] ?? 0) + 1;
        }

        $group = function ($column) use ($jobRange) {
            return (new Query())->select(['k' => $column, 'c' => 'COUNT(*)'])
                ->from(['j' => 'service_jobs'])->where($jobRange)->groupBy('k')->orderBy(['c' => SORT_DESC])->all();
        };

        $byCategory = (new Query())->select(['k' => 'c.name', 'c' => 'COUNT(*)'])
            ->from(['j' => 'service_jobs'])->innerJoin(['c' => 'service_categories'], 'c.id = j.category_id')
            ->where($jobRange)->groupBy('c.id')->orderBy(['c' => SORT_DESC])->all();

        $byEngineer = (new Query())
            ->select([
                'name' => 'u.name',
                'assigned' => 'COUNT(DISTINCT a.job_id)',
                'completed' => "COUNT(DISTINCT CASE WHEN j.status = 'completed' AND j.engineer_id = u.id THEN j.id END)",
            ])
            ->from(['u' => 'users'])
            ->leftJoin(['a' => 'job_assignments'], ['and', 'a.engineer_id = u.id',
                ['>=', 'a.created_at', $start], ['<', 'a.created_at', $end]])
            ->leftJoin(['j' => 'service_jobs'], 'j.id = a.job_id')
            ->where(['u.role' => 'engineer'])
            ->groupBy('u.id')->orderBy('u.name')->all();

        return $this->render('index', [
            'from' => $from,
            'to' => $to,
            'enquiriesByDate' => $enquiriesByDate,
            'byStatus' => $group('j.status'),
            'byMode' => $group('j.service_mode'),
            'byCategory' => $byCategory,
            'byEngineer' => $byEngineer,
            'pending' => (int) ServiceJob::find()->where(['not in', 'status', Status::FINISHED])->count(),
        ]);
    }

    /** Download the jobs of the selected dates as a CSV file (opens in Excel). */
    public function actionCsv($from = null, $to = null)
    {
        [$from, $to, $start, $end] = $this->range($from, $to);
        $jobs = ServiceJob::find()->with('customer', 'category', 'engineer')
            ->where(['and', ['>=', 'created_at', $start], ['<', 'created_at', $end]])
            ->orderBy('id')->all();

        $f = Yii::$app->formatter;
        $out = fopen('php://temp', 'w+');
        fputcsv($out, ['Job No', 'Created', 'Customer', 'Mobile', 'Device', 'Service Type', 'Priority',
            'Engineer', 'Status', 'Completed']);
        foreach ($jobs as $j) {
            fputcsv($out, array_map([$this, 'csvSafe'], [
                $j->job_no,
                $f->asDatetime($j->created_at, 'php:d-m-Y H:i'),
                $j->customer->name,
                $j->customer->mobile,
                $j->category->name,
                ucfirst($j->service_mode),
                ucfirst($j->priority),
                $j->engineer ? $j->engineer->name : '',
                $j->statusLabel(),
                $j->completed_at ? $f->asDatetime($j->completed_at, 'php:d-m-Y H:i') : '',
            ]));
        }
        rewind($out);
        return Yii::$app->response->sendContentAsFile(stream_get_contents($out), "jobs_{$from}_to_{$to}.csv", [
            'mimeType' => 'text/csv',
        ]);
    }

    /** Stops spreadsheet programs from running customer-typed text as a formula. */
    private function csvSafe($value)
    {
        $value = (string) $value;
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    private function range($from, $to)
    {
        $from = ($from && strtotime($from)) ? date('Y-m-d', strtotime($from)) : date('Y-m-01');
        $to = ($to && strtotime($to)) ? date('Y-m-d', strtotime($to)) : date('Y-m-d');
        return [$from, $to, strtotime($from), strtotime($to . ' +1 day')];
    }
}
