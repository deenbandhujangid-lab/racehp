<?php

use yii\db\Migration;

/**
 * Parts / stock: the Super Admin enters parts with a quantity, gives them to engineers,
 * and the engineer's count goes down when a part is used on a job.
 */
class m261207_000001_parts extends Migration
{
    public function safeUp()
    {
        $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

        // A part and how many of it are lying in the shop.
        $this->createTable('parts', [
            'id' => $this->primaryKey(),
            'name' => $this->string(150)->notNull()->unique(),
            'price' => $this->decimal(10, 2)->notNull()->defaultValue(0), // price for the customer (used in the invoice)
            'qty' => $this->integer()->notNull()->defaultValue(0),        // in the shop, not given to anyone
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ], $opt);

        // How many of a part an engineer has in hand right now.
        $this->createTable('engineer_parts', [
            'id' => $this->primaryKey(),
            'engineer_id' => $this->integer()->notNull(),
            'part_id' => $this->integer()->notNull(),
            'qty' => $this->integer()->notNull()->defaultValue(0),
            'updated_at' => $this->integer()->notNull(),
        ], $opt);
        $this->createIndex('idx_engpart_unique', 'engineer_parts', ['engineer_id', 'part_id'], true);
        $this->addForeignKey('fk_engpart_engineer', 'engineer_parts', 'engineer_id', 'users', 'id');
        $this->addForeignKey('fk_engpart_part', 'engineer_parts', 'part_id', 'parts', 'id');

        // Every movement of stock, so the Super Admin can see where each part went.
        $this->createTable('part_moves', [
            'id' => $this->primaryKey(),
            'part_id' => $this->integer()->notNull(),
            'type' => $this->string(20)->notNull(), // stock_in | correction | given | taken_back | used | use_cancelled
            'qty' => $this->integer()->notNull(),
            'engineer_id' => $this->integer(),
            'job_id' => $this->integer(),
            'user_id' => $this->integer(), // who did it
            'created_at' => $this->integer()->notNull(),
        ], $opt);
        $this->createIndex('idx_partmove_engineer', 'part_moves', 'engineer_id');
        $this->addForeignKey('fk_partmove_part', 'part_moves', 'part_id', 'parts', 'id');
        $this->addForeignKey('fk_partmove_engineer', 'part_moves', 'engineer_id', 'users', 'id');
        $this->addForeignKey('fk_partmove_job', 'part_moves', 'job_id', 'service_jobs', 'id');
        $this->addForeignKey('fk_partmove_user', 'part_moves', 'user_id', 'users', 'id');

        // A job charge that came from an engineer's stock. Removing the charge gives the part back.
        $this->addColumn('job_charges', 'part_id', $this->integer());
        $this->addColumn('job_charges', 'stock_engineer_id', $this->integer());
        $this->addForeignKey('fk_charge_part', 'job_charges', 'part_id', 'parts', 'id');
        $this->addForeignKey('fk_charge_stock_engineer', 'job_charges', 'stock_engineer_id', 'users', 'id');
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk_charge_stock_engineer', 'job_charges');
        $this->dropForeignKey('fk_charge_part', 'job_charges');
        $this->dropColumn('job_charges', 'stock_engineer_id');
        $this->dropColumn('job_charges', 'part_id');
        $this->dropTable('part_moves');
        $this->dropTable('engineer_parts');
        $this->dropTable('parts');
    }
}
