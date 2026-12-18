<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAchatWorkflow extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('demande_achat') || ! $this->db->tableExists('demande_achat_ligne')) {
            throw new \RuntimeException('Les tables de demandes d’achat doivent exister avant la migration du workflow achat.');
        }

        if (! $this->db->fieldExists('statut_achat', 'demande_achat')) {
            $this->forge->addColumn('demande_achat', [
                'statut_achat' => [
                    'type' => 'VARCHAR',
                    'constraint' => 40,
                    'default' => 'EN_ATTENTE_STOCK',
                ],
            ]);
        }

        $colonnesLigne = [
            'stock_disponible' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'qte_stock_confirmee' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'stock_confirme_par' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'statut_ligne' => [
                'type' => 'ENUM',
                'constraint' => ['A_VERIFIER', 'A_CONFIRMER', 'ATTENTE_MAGASINIER', 'SATISFAITE_STOCK', 'ACHAT_PARTIEL', 'A_ACHETER'],
                'default' => 'A_VERIFIER',
            ],
        ];
        foreach ($colonnesLigne as $nom => $definition) {
            if (! $this->db->fieldExists($nom, 'demande_achat_ligne')) {
                $this->forge->addColumn('demande_achat_ligne', [$nom => $definition]);
            }
        }

        if (! $this->db->tableExists('choix_fournisseur_validation')) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'choix_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'ordre' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true],
                'role_approbateur' => ['type' => 'VARCHAR', 'constraint' => 40],
                'valideur_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'decision' => ['type' => 'ENUM', 'constraint' => ['EN_ATTENTE', 'APPROUVE', 'REJETE'], 'default' => 'EN_ATTENTE'],
                'poids' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 1],
                'commentaire' => ['type' => 'TEXT', 'null' => true],
                'date_decision' => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP')],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['choix_id', 'ordre'], false, true, 'uk_choix_ordre');
            $this->forge->addKey(['choix_id', 'decision'], false, false, 'idx_choix_validation_pending');
            $this->forge->addForeignKey('choix_id', 'choix_fournisseur', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('valideur_id', 'utilisateur', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->createTable('choix_fournisseur_validation', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('choix_fournisseur_validation', true);
        foreach (['stock_disponible', 'qte_stock_confirmee', 'stock_confirme_par', 'statut_ligne'] as $colonne) {
            if ($this->db->tableExists('demande_achat_ligne') && $this->db->fieldExists($colonne, 'demande_achat_ligne')) {
                $this->forge->dropColumn('demande_achat_ligne', $colonne);
            }
        }
        if ($this->db->tableExists('demande_achat') && $this->db->fieldExists('statut_achat', 'demande_achat')) {
            $this->forge->dropColumn('demande_achat', 'statut_achat');
        }
    }
}
