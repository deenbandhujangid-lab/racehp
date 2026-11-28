<?php

use yii\db\Migration;

/**
 * Charges, invoice and customer WhatsApp messages.
 */
class m261128_000001_billing extends Migration
{
    public function safeUp()
    {
        $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

        // Values the Super Admin can change from the Settings page.
        $this->createTable('settings', [
            'name' => $this->string(50)->notNull(),
            'value' => $this->text(),
            'PRIMARY KEY (name)',
        ], $opt);
        $this->batchInsert('settings', ['name', 'value'], [
            ['onsite_min_charge', '0'],
            ['offsite_min_charge', '0'],
            ['shop_whatsapp', ''],
            ['shop_address', ''],
            ['shop_gstin', ''],
            ['invoice_seq', '0'],
        ]);

        $this->addColumn('service_jobs', 'service_charge', $this->decimal(10, 2)->notNull()->defaultValue(0));
        $this->addColumn('service_jobs', 'freight_charge', $this->decimal(10, 2)->notNull()->defaultValue(0));
        $this->addColumn('service_jobs', 'invoice_no', $this->string(20)->unique());
        $this->addColumn('service_jobs', 'invoice_at', $this->integer());
        $this->addColumn('service_jobs', 'invoice_token', $this->string(40)->unique()); // public invoice link

        // Parts and other charges of a job.
        $this->createTable('job_charges', [
            'id' => $this->primaryKey(),
            'job_id' => $this->integer()->notNull(),
            'type' => $this->string(10)->notNull(), // part | other
            'description' => $this->string(200)->notNull(),
            'qty' => $this->decimal(8, 2)->notNull()->defaultValue(1),
            'rate' => $this->decimal(10, 2)->notNull(),
            'amount' => $this->decimal(10, 2)->notNull(),
            'added_by' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
        ], $opt);
        $this->addForeignKey('fk_charge_job', 'job_charges', 'job_id', 'service_jobs', 'id');
        $this->addForeignKey('fk_charge_user', 'job_charges', 'added_by', 'users', 'id');

        // Every WhatsApp message the system tried to send to a customer.
        $this->createTable('whatsapp_logs', [
            'id' => $this->primaryKey(),
            'job_id' => $this->integer(),
            'mobile' => $this->string(15)->notNull(),
            'message' => $this->text()->notNull(),
            'status' => $this->string(20)->notNull(), // sent | failed | not_set_up
            'error' => $this->string(),
            'created_at' => $this->integer()->notNull(),
        ], $opt);
        $this->addForeignKey('fk_walog_job', 'whatsapp_logs', 'job_id', 'service_jobs', 'id');
    }

    public function safeDown()
    {
        $this->dropTable('whatsapp_logs');
        $this->dropTable('job_charges');
        foreach (['invoice_token', 'invoice_at', 'invoice_no', 'freight_charge', 'service_charge'] as $col) {
            $this->dropColumn('service_jobs', $col);
        }
        $this->dropTable('settings');
    }
}
