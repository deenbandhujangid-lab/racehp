<?php

namespace app\services;

use app\models\AuditLog;
use app\models\EngineerPart;
use app\models\Notification;
use app\models\Part;
use app\models\PartMove;
use app\models\User;
use DomainException;
use Yii;
use yii\db\Expression;

/**
 * Stock rules: shop stock -> engineer's stock -> used on a job.
 *
 * Every count is changed with one SQL statement that also checks the count,
 * so the stock can never go below zero, even when two people press a button together.
 *
 * A DomainException carries a message that is safe to show to the user.
 */
class PartService
{
    // ------------------------------------------------------- Super Admin actions

    /** New part with its starting quantity. */
    public static function create(User $admin, $name, $qty, $price): Part
    {
        $name = self::name($name);
        $qty = self::wholeNumber($qty, 0);
        $price = self::price($price);
        if (Part::find()->where(['name' => $name])->exists()) {
            throw new DomainException("\"$name\" is already in the list. Use \"Add Stock\" on that part.");
        }
        return self::transaction(function () use ($admin, $name, $qty, $price) {
            $part = new Part(['name' => $name, 'qty' => $qty, 'price' => $price]);
            $part->save(false);
            if ($qty > 0) {
                PartMove::add('stock_in', $part->id, $qty, null, null, $admin->id);
            }
            AuditLog::add('part_created', 'part', $part->id, "$name, qty $qty");
            return $part;
        });
    }

    /** More pieces of a part came to the shop. */
    public static function addStock(Part $part, User $admin, $qty): void
    {
        $qty = self::wholeNumber($qty, 1);
        self::transaction(function () use ($part, $admin, $qty) {
            self::changeShop($part->id, $qty);
            PartMove::add('stock_in', $part->id, $qty, null, null, $admin->id);
            AuditLog::add('part_stock_in', 'part', $part->id, "{$part->name} +$qty");
        });
    }

    /** Change the name or price, or correct a wrong shop quantity. */
    public static function update(Part $part, User $admin, $name, $price, $shopQty): void
    {
        $name = self::name($name);
        $price = self::price($price);
        $shopQty = self::wholeNumber($shopQty, 0);
        if (Part::find()->where(['name' => $name])->andWhere(['<>', 'id', $part->id])->exists()) {
            throw new DomainException("Another part with the name \"$name\" is already in the list.");
        }
        self::transaction(function () use ($part, $admin, $name, $price, $shopQty) {
            $part->refresh();
            $diff = $shopQty - (int) $part->qty;
            $part->name = $name;
            $part->price = $price;
            $part->qty = $shopQty;
            $part->save(false);
            if ($diff !== 0) {
                PartMove::add('correction', $part->id, $diff, null, null, $admin->id);
            }
            AuditLog::add('part_updated', 'part', $part->id, "$name, price $price, shop qty $shopQty");
        });
    }

    /** Shop -> engineer. */
    public static function give(Part $part, int $engineerId, $qty, User $admin): User
    {
        $qty = self::wholeNumber($qty, 1);
        $engineer = User::findOne(['id' => $engineerId, 'role' => User::ROLE_ENGINEER, 'is_active' => 1]);
        if (!$engineer) {
            throw new DomainException('Please select an active engineer.');
        }
        self::transaction(function () use ($part, $engineer, $qty, $admin) {
            if (!self::changeShop($part->id, -$qty)) {
                $part->refresh();
                throw new DomainException("Only {$part->qty} x {$part->name} in the shop. Add stock first.");
            }
            self::addToEngineer($engineer->id, $part->id, $qty);
            PartMove::add('given', $part->id, $qty, $engineer->id, null, $admin->id);
            $now = self::qtyWith($engineer->id, $part->id);
            Notification::send($engineer->id, "$qty x {$part->name} given to you by the shop. You now have $now.");
            AuditLog::add('part_given', 'part', $part->id, "$qty x {$part->name} to {$engineer->name}");
        });
        return $engineer;
    }

    /** Engineer -> shop (unused parts returned). */
    public static function takeBack(EngineerPart $holding, $qty, User $admin): void
    {
        $qty = self::wholeNumber($qty, 1);
        $part = $holding->part;
        $engineer = $holding->engineer;
        self::transaction(function () use ($holding, $part, $engineer, $qty, $admin) {
            if (!self::removeFromEngineer($holding->engineer_id, $holding->part_id, $qty)) {
                $have = self::qtyWith($holding->engineer_id, $holding->part_id);
                throw new DomainException("{$engineer->name} has only $have x {$part->name}.");
            }
            self::changeShop($part->id, $qty);
            PartMove::add('taken_back', $part->id, $qty, $engineer->id, null, $admin->id);
            $now = self::qtyWith($engineer->id, $part->id);
            Notification::send($engineer->id, "$qty x {$part->name} taken back by the shop. You now have $now.");
            AuditLog::add('part_taken_back', 'part', $part->id, "$qty x {$part->name} from {$engineer->name}");
        });
    }

    // ------------------------------------- Used by JobService inside its transaction

    /** The engineer uses a part on a job: the engineer's count goes down. */
    public static function useFromEngineer(User $engineer, Part $part, int $qty, int $jobId): void
    {
        if (!self::removeFromEngineer($engineer->id, $part->id, $qty)) {
            $have = self::qtyWith($engineer->id, $part->id);
            throw new DomainException($have
                ? "You have only $have x {$part->name}."
                : "You do not have {$part->name}. Ask the shop to give it to you.");
        }
        PartMove::add('used', $part->id, $qty, $engineer->id, $jobId, $engineer->id);
    }

    /** A "used" line was removed from the job: the part goes back to the engineer. */
    public static function cancelUse(int $engineerId, int $partId, int $qty, int $jobId, ?int $userId): void
    {
        self::addToEngineer($engineerId, $partId, $qty);
        PartMove::add('use_cancelled', $partId, $qty, $engineerId, $jobId, $userId);
    }

    public static function qtyWith($engineerId, $partId): int
    {
        return (int) EngineerPart::find()->select('qty')
            ->where(['engineer_id' => $engineerId, 'part_id' => $partId])->scalar();
    }

    // ---------------------------------------------------------------- Helpers

    /** Adds to (or with a minus number takes from) the shop stock. False when there is not enough. */
    private static function changeShop(int $partId, int $by): bool
    {
        $where = ['and', ['id' => $partId]];
        if ($by < 0) {
            $where[] = ['>=', 'qty', -$by];
        }
        return (bool) Yii::$app->db->createCommand()->update('parts', [
            'qty' => new Expression('qty + :by', [':by' => $by]),
            'updated_at' => time(),
        ], $where)->execute();
    }

    private static function addToEngineer(int $engineerId, int $partId, int $qty): void
    {
        Yii::$app->db->createCommand()->upsert('engineer_parts', [
            'engineer_id' => $engineerId,
            'part_id' => $partId,
            'qty' => $qty,
            'updated_at' => time(),
        ], [
            'qty' => new Expression('qty + :add', [':add' => $qty]),
            'updated_at' => time(),
        ])->execute();
    }

    /** False when the engineer does not have that many. */
    private static function removeFromEngineer(int $engineerId, int $partId, int $qty): bool
    {
        return (bool) Yii::$app->db->createCommand()->update('engineer_parts', [
            'qty' => new Expression('qty - :less', [':less' => $qty]),
            'updated_at' => time(),
        ], ['and', ['engineer_id' => $engineerId, 'part_id' => $partId], ['>=', 'qty', $qty]])->execute();
    }

    private static function name($name): string
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $name));
        if ($name === '') {
            throw new DomainException('Please write the name of the part.');
        }
        return mb_substr($name, 0, 150);
    }

    /** Quantities are whole numbers (1, 2, 3 ...). */
    public static function wholeNumber($value, int $min): int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);
        if ($number === false || $number < $min || $number > 100000) {
            throw new DomainException($min > 0
                ? 'Enter the quantity as a whole number (1 or more).'
                : 'Enter the quantity as a whole number (0 or more).');
        }
        return $number;
    }

    private static function price($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (!is_numeric($value) || $value < 0 || $value > 9999999) {
            throw new DomainException('Enter a valid price.');
        }
        return round((float) $value, 2);
    }

    private static function transaction(callable $work)
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $result = $work();
            $tx->commit();
            return $result;
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
    }
}
