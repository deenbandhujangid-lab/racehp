<?php

use yii\db\Migration;

/**
 * Creates all tables of the Service Center system and adds the starting data.
 * All *_at columns hold UTC unix timestamps.
 */
class m261125_000001_init extends Migration
{
    public function safeUp()
    {
        $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

        $this->createTable('users', [
            'id' => $this->primaryKey(),
            'role' => $this->string(20)->notNull(), // admin | engineer
            'name' => $this->string(100)->notNull(),
            'username' => $this->string(50)->notNull()->unique(),
            'mobile' => $this->string(15),
            'email' => $this->string(150),
            'password_hash' => $this->string()->notNull(),
            'auth_key' => $this->string(32)->notNull(),
            'access_token' => $this->string(64)->unique(), // mobile app API token
            'is_active' => $this->boolean()->notNull()->defaultValue(1),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ], $opt);
        $this->createIndex('idx_users_role', 'users', 'role');

        $this->createTable('engineer_profiles', [
            'user_id' => $this->integer()->notNull(),
            'engineer_type' => $this->string(20)->notNull()->defaultValue('both'), // onsite | offsite | both
            'skills' => $this->string(), // comma separated service category ids
            'service_area' => $this->string(150),
            'availability' => $this->string(20)->notNull()->defaultValue('available'), // available | busy | on_leave
            'PRIMARY KEY (user_id)',
        ], $opt);
        $this->addForeignKey('fk_engprofile_user', 'engineer_profiles', 'user_id', 'users', 'id', 'CASCADE');

        $this->createTable('customers', [
            'id' => $this->primaryKey(),
            'name' => $this->string(100)->notNull(),
            'mobile' => $this->string(15)->notNull(),
            'email' => $this->string(150),
            'created_at' => $this->integer()->notNull(),
        ], $opt);
        $this->createIndex('idx_customers_mobile', 'customers', 'mobile', true);

        $this->createTable('service_categories', [
            'id' => $this->primaryKey(),
            'name' => $this->string(80)->notNull(),
            'description' => $this->string(),
            'is_active' => $this->boolean()->notNull()->defaultValue(1),
            'sort_order' => $this->integer()->notNull()->defaultValue(0),
        ], $opt);

        $this->createTable('enquiries', [
            'id' => $this->primaryKey(),
            'enquiry_no' => $this->string(20)->unique(),
            'customer_id' => $this->integer()->notNull(),
            'category_id' => $this->integer()->notNull(),
            'device_brand_model' => $this->string(150),
            'problem' => $this->text()->notNull(),
            'service_mode' => $this->string(20)->notNull(), // onsite | offsite | not_sure
            'address' => $this->text(),
            'pincode' => $this->string(6),
            'preferred_at' => $this->integer(),
            'source' => $this->string(20)->notNull()->defaultValue('website'), // website | phone | walk_in
            'status' => $this->string(20)->notNull()->defaultValue('new'),
            'admin_notes' => $this->text(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ], $opt);
        $this->createIndex('idx_enq_status', 'enquiries', 'status');
        $this->createIndex('idx_enq_created', 'enquiries', 'created_at');
        $this->addForeignKey('fk_enq_customer', 'enquiries', 'customer_id', 'customers', 'id');
        $this->addForeignKey('fk_enq_category', 'enquiries', 'category_id', 'service_categories', 'id');

        $this->createTable('service_jobs', [
            'id' => $this->primaryKey(),
            'job_no' => $this->string(20)->unique(),
            'enquiry_id' => $this->integer()->unique(),
            'customer_id' => $this->integer()->notNull(),
            'category_id' => $this->integer()->notNull(),
            'device_brand_model' => $this->string(150),
            'problem' => $this->text()->notNull(),
            'service_mode' => $this->string(20)->notNull(), // onsite | offsite
            'priority' => $this->string(10)->notNull()->defaultValue('normal'), // normal | urgent
            'address' => $this->text(),
            'pincode' => $this->string(6),
            'scheduled_at' => $this->integer(),
            'engineer_id' => $this->integer(),
            'status' => $this->string(30)->notNull()->defaultValue('needs_assignment'),
            'admin_notes' => $this->text(),
            'completed_at' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ], $opt);
        $this->createIndex('idx_job_status', 'service_jobs', 'status');
        $this->createIndex('idx_job_created', 'service_jobs', 'created_at');
        $this->addForeignKey('fk_job_enquiry', 'service_jobs', 'enquiry_id', 'enquiries', 'id');
        $this->addForeignKey('fk_job_customer', 'service_jobs', 'customer_id', 'customers', 'id');
        $this->addForeignKey('fk_job_category', 'service_jobs', 'category_id', 'service_categories', 'id');
        $this->addForeignKey('fk_job_engineer', 'service_jobs', 'engineer_id', 'users', 'id');

        $this->createTable('job_assignments', [
            'id' => $this->primaryKey(),
            'job_id' => $this->integer()->notNull(),
            'engineer_id' => $this->integer()->notNull(),
            'assigned_by' => $this->integer()->notNull(),
            'status' => $this->string(20)->notNull()->defaultValue('pending'), // pending | accepted | rejected | reassigned
            'reason' => $this->string(),
            'created_at' => $this->integer()->notNull(),
            'responded_at' => $this->integer(),
        ], $opt);
        $this->addForeignKey('fk_assign_job', 'job_assignments', 'job_id', 'service_jobs', 'id');
        $this->addForeignKey('fk_assign_engineer', 'job_assignments', 'engineer_id', 'users', 'id');
        $this->addForeignKey('fk_assign_by', 'job_assignments', 'assigned_by', 'users', 'id');

        $this->createTable('job_status_history', [
            'id' => $this->primaryKey(),
            'job_id' => $this->integer()->notNull(),
            'status' => $this->string(30)->notNull(),
            'user_id' => $this->integer(),
            'note' => $this->string(),
            'created_at' => $this->integer()->notNull(),
        ], $opt);
        $this->addForeignKey('fk_hist_job', 'job_status_history', 'job_id', 'service_jobs', 'id');
        $this->addForeignKey('fk_hist_user', 'job_status_history', 'user_id', 'users', 'id');

        $this->createTable('job_work_logs', [
            'id' => $this->primaryKey(),
            'job_id' => $this->integer()->notNull(),
            'engineer_id' => $this->integer()->notNull(),
            'type' => $this->string(20)->notNull()->defaultValue('note'), // note | completion
            'note' => $this->text(),
            'work_performed' => $this->text(),
            'parts_used' => $this->text(),
            'customer_confirm_name' => $this->string(100),
            'resolved' => $this->boolean(),
            'created_at' => $this->integer()->notNull(),
        ], $opt);
        $this->addForeignKey('fk_log_job', 'job_work_logs', 'job_id', 'service_jobs', 'id');
        $this->addForeignKey('fk_log_engineer', 'job_work_logs', 'engineer_id', 'users', 'id');

        $this->createTable('job_attachments', [
            'id' => $this->primaryKey(),
            'enquiry_id' => $this->integer(),
            'job_id' => $this->integer(),
            'uploaded_by' => $this->integer(), // null = customer (website)
            'file_path' => $this->string()->notNull(),
            'original_name' => $this->string(),
            'mime_type' => $this->string(50),
            'size' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
        ], $opt);
        $this->addForeignKey('fk_att_enquiry', 'job_attachments', 'enquiry_id', 'enquiries', 'id');
        $this->addForeignKey('fk_att_job', 'job_attachments', 'job_id', 'service_jobs', 'id');
        $this->addForeignKey('fk_att_user', 'job_attachments', 'uploaded_by', 'users', 'id');

        // Used in Phase 2 (onsite GPS tracking).
        $this->createTable('engineer_locations', [
            'id' => $this->bigPrimaryKey(),
            'job_id' => $this->integer()->notNull(),
            'engineer_id' => $this->integer()->notNull(),
            'latitude' => $this->decimal(10, 7)->notNull(),
            'longitude' => $this->decimal(10, 7)->notNull(),
            'accuracy' => $this->float(),
            'recorded_at' => $this->integer()->notNull(),
        ], $opt);
        $this->createIndex('idx_loc_job', 'engineer_locations', ['job_id', 'recorded_at']);
        $this->addForeignKey('fk_loc_job', 'engineer_locations', 'job_id', 'service_jobs', 'id');
        $this->addForeignKey('fk_loc_engineer', 'engineer_locations', 'engineer_id', 'users', 'id');

        $this->createTable('notifications', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'title' => $this->string()->notNull(),
            'url' => $this->string(),
            'is_read' => $this->boolean()->notNull()->defaultValue(0),
            'created_at' => $this->integer()->notNull(),
        ], $opt);
        $this->createIndex('idx_notif_user', 'notifications', ['user_id', 'is_read']);
        $this->addForeignKey('fk_notif_user', 'notifications', 'user_id', 'users', 'id', 'CASCADE');

        $this->createTable('audit_logs', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer(),
            'action' => $this->string(50)->notNull(),
            'entity' => $this->string(30),
            'entity_id' => $this->integer(),
            'details' => $this->string(),
            'created_at' => $this->integer()->notNull(),
        ], $opt);
        $this->addForeignKey('fk_audit_user', 'audit_logs', 'user_id', 'users', 'id');

        // ---- Starting data ----
        $now = time();
        $this->batchInsert('service_categories', ['name', 'description', 'sort_order'], [
            ['Laptop', 'Not starting, slow, screen, keyboard, battery and software problems', 1],
            ['Desktop / Computer', 'Repair, upgrade, formatting and networking', 2],
            ['CCTV Camera', 'New installation, no display, DVR and wiring problems', 3],
            ['Printer', 'Paper jam, print quality, refilling and setup', 4],
            ['Other', 'Any other electronic device', 5],
        ]);

        // First login: admin / admin123  (change the password after the first login)
        $this->insert('users', [
            'role' => 'admin',
            'name' => 'Shop Owner',
            'username' => 'admin',
            'password_hash' => Yii::$app->security->generatePasswordHash('admin123'),
            'auth_key' => Yii::$app->security->generateRandomString(),
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function safeDown()
    {
        foreach ([
            'audit_logs', 'notifications', 'engineer_locations', 'job_attachments', 'job_work_logs',
            'job_status_history', 'job_assignments', 'service_jobs', 'enquiries', 'service_categories',
            'customers', 'engineer_profiles', 'users',
        ] as $table) {
            $this->dropTable($table);
        }
    }
}
