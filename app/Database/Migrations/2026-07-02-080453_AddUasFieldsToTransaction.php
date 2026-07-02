<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUasFieldsToTransaction extends Migration
{
    public function up()
    {
        $this->forge->addColumn('transaction', [
            'ppn' => [
                'type' => 'DOUBLE',
                'null' => TRUE,
            ],
            'biaya_admin' => [
                'type' => 'DOUBLE',
                'null' => TRUE,
            ],
            'voucher_code' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'null' => TRUE,
            ],
            'diskon_voucher' => [
                'type' => 'DOUBLE',
                'null' => TRUE,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('transaction', ['ppn', 'biaya_admin', 'voucher_code', 'diskon_voucher']);
    }
}
