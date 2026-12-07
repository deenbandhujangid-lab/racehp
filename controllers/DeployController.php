<?php

namespace app\controllers;

use Yii;
use yii\console\controllers\MigrateController;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Used only by the GitHub deploy (.github/workflows/deploy.yml).
 *
 * The live server has no SSH, so after the files are uploaded GitHub calls
 *   POST /deploy/migrate   with the header  X-Deploy-Token: <secret>
 * and this runs the NEW migration files (it adds tables / columns, it never deletes data).
 *
 * The secret is checked against config/live.php, a file the deploy writes on the live server.
 * That file is not in git, so on any other computer this address answers "Page not found".
 */
class DeployController extends Controller
{
    public $enableCsrfValidation = false; // called by GitHub, not from a browser form

    public function actionMigrate()
    {
        $file = Yii::getAlias('@app/config/live.php');
        $live = is_file($file) ? require $file : [];
        $hash = (string) ($live['deployTokenHash'] ?? '');
        $token = (string) Yii::$app->request->headers->get('X-Deploy-Token');
        if (!Yii::$app->request->isPost || $hash === '' || $token === ''
            || !hash_equals($hash, hash('sha256', $token))) {
            throw new NotFoundHttpException('Page not found.');
        }

        @set_time_limit(300);
        if (function_exists('opcache_reset')) {
            @opcache_reset(); // the new PHP files are used at once
        }

        // The migration tool is a console tool: give it a place to print.
        defined('STDOUT') or define('STDOUT', fopen('php://output', 'w'));
        defined('STDERR') or define('STDERR', fopen('php://output', 'w'));

        ob_start();
        try {
            $tool = new MigrateController('migrate', Yii::$app, [
                'interactive' => false,
                'color' => false,
                'migrationPath' => ['@app/migrations'],
                'db' => Yii::$app->db,
            ]);
            $exitCode = (int) $tool->runAction('up');
        } catch (\Throwable $e) {
            echo "\nERROR: " . $e->getMessage() . "\n";
            $exitCode = 1;
        }
        $output = ob_get_clean();

        // The table details are remembered for speed on the live server: forget them now.
        Yii::$app->db->schema->refresh();
        Yii::$app->cache->flush();

        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'text/plain; charset=UTF-8');
        $response->statusCode = $exitCode === 0 ? 200 : 500;
        return $output . ($exitCode === 0 ? "\nDatabase is up to date.\n" : "\nDatabase update FAILED.\n");
    }
}
