<?php

namespace app\controllers\admin;

use app\models\EngineerPart;
use app\models\Part;
use app\models\PartMove;
use app\models\User;
use app\services\PartService;
use DomainException;
use Yii;
use yii\web\NotFoundHttpException;

/**
 * Parts / stock: enter parts with a quantity and give them to engineers.
 */
class PartController extends BaseController
{
    protected $postOnly = ['create', 'stock', 'give', 'take-back'];

    public function actionIndex()
    {
        return $this->render('index', [
            'parts' => Part::find()->with('holdings')->orderBy('name')->all(),
            'holdings' => EngineerPart::find()->joinWith(['part', 'engineer'])
                ->where(['>', 'engineer_parts.qty', 0])->orderBy(['users.name' => SORT_ASC, 'parts.name' => SORT_ASC])->all(),
            'engineers' => User::find()->select('name')->where(['role' => 'engineer', 'is_active' => 1])
                ->orderBy('name')->indexBy('id')->column(),
            'moves' => PartMove::find()->with('part', 'engineer', 'job')->orderBy(['id' => SORT_DESC])->limit(30)->all(),
        ]);
    }

    /** New part with its quantity. */
    public function actionCreate()
    {
        return $this->run_(function () {
            $post = Yii::$app->request;
            $part = PartService::create($this->admin(), $post->post('name'), $post->post('qty'), $post->post('price'));
            return "{$part->name} added with quantity {$part->qty}. Now you can give it to an engineer.";
        });
    }

    /** More pieces of a part came to the shop. */
    public function actionStock($id)
    {
        return $this->run_(function () use ($id) {
            $part = $this->find($id);
            $qty = Yii::$app->request->post('qty');
            PartService::addStock($part, $this->admin(), $qty);
            return (int) $qty . " x {$part->name} added to the shop stock.";
        });
    }

    /** Change the name or price, or correct the quantity. */
    public function actionUpdate($id)
    {
        $part = $this->find($id);
        $post = Yii::$app->request;
        if ($post->isPost) {
            try {
                PartService::update($part, $this->admin(), $post->post('name'), $post->post('price'), $post->post('qty'));
                $this->ok('Part saved.');
                return $this->redirect(['index']);
            } catch (DomainException $e) {
                $this->fail($e->getMessage());
            }
        }
        return $this->render('update', ['part' => $part]);
    }

    /** Shop -> engineer. */
    public function actionGive()
    {
        return $this->run_(function () {
            $post = Yii::$app->request;
            $part = $this->find($post->post('part_id'));
            $qty = $post->post('qty');
            $engineer = PartService::give($part, (int) $post->post('engineer_id'), $qty, $this->admin());
            return (int) $qty . " x {$part->name} given to {$engineer->name}. The engineer can see it in \"My Parts\".";
        });
    }

    /** Engineer -> shop. */
    public function actionTakeBack($id)
    {
        return $this->run_(function () use ($id) {
            $holding = EngineerPart::findOne((int) $id);
            if (!$holding) {
                throw new NotFoundHttpException('Not found.');
            }
            $qty = Yii::$app->request->post('qty');
            PartService::takeBack($holding, $qty, $this->admin());
            return (int) $qty . " x {$holding->part->name} taken back from {$holding->engineer->name}.";
        });
    }

    private function run_(callable $work)
    {
        try {
            $this->ok($work());
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
        return $this->redirect(['index']);
    }

    private function find($id)
    {
        $part = Part::findOne((int) $id);
        if (!$part) {
            throw new NotFoundHttpException('Part not found.');
        }
        return $part;
    }
}
