<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Profile picture: file name of a 600×600 WebP in writable/uploads/avatars/.
 * The name changes on every upload, so its URL can be cached forever.
 */
class AddUserAvatar extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE ' . $this->db->prefixTable('user') . ' ADD COLUMN avatar VARCHAR(100) NULL AFTER display_name');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE ' . $this->db->prefixTable('user') . ' DROP COLUMN avatar');
    }
}
