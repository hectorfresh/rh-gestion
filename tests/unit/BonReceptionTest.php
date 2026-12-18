<?php

namespace Tests\Unit;

use App\Models\BonReceptionModel;
use App\Models\BonCommandeModel;
use App\Models\ArticleModel;
use App\Models\MouvementStockModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

class BonReceptionTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $refresh = true;
    protected $namespace = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrate();
    }

    protected function creerDonneesDeBase()
    {
        // Créer un fournisseur
        $fournisseurId = $this->db->table('fournisseur')->insert([
            'nom' => 'Fournisseur Test',
            'email' => 'test@fournisseur.com',
            'actif' => 1
        ]);
        $fournisseurId = $this->db->insertID();

        // Créer un article
        $articleId = $this->db->table('article')->insert([
            'code' => 'ART-001',
            'libelle' => 'Article Test',
            'unite_mesure' => 'Unité',
            'seuil_alerte' => 5,
            'actif' => 1
        ]);
        $articleId = $this->db->insertID();

        // Créer un département
        $departementId = $this->db->table('departement')->insert([
            'libelle' => 'IT',
            'actif' => 1
        ]);
        $departementId = $this->db->insertID();

        // Créer un utilisateur
        $userId = $this->db->table('utilisateur')->insert([
            'nom' => 'Test',
            'prenom' => 'User',
            'email' => 'test@test.com',
            'mot_de_passe' => password_hash('test', PASSWORD_DEFAULT),
            'role_id' => 1,
            'actif' => 1
        ]);
        $userId = $this->db->insertID();

        // Créer une demande d'achat
        $daId = $this->db->table('demande_achat')->insert([
            'utilisateur_id' => $userId,
            'departement_id' => $departementId,
            'justification' => 'Test',
            'statut_id' => 1,
            'statut_achat' => 'COMMANDÉ'
        ]);
        $daId = $this->db->insertID();

        // Créer un bon de commande
        $bcId = $this->db->table('bon_commande')->insert([
            'demande_achat_id' => $daId,
            'fournisseur_id' => $fournisseurId,
            'reference' => 'BC-TEST-001',
            'date_creation' => date('Y-m-d H:i:s'),
            'montant_ht' => 1000,
            'montant_tva' => 200,
            'montant_ttc' => 1200,
            'statut' => 'ENVOYE'
        ]);
        $bcId = $this->db->insertID();

        // Ligne BC : 100 unités commandées
        $this->db->table('bon_commande_ligne')->insert([
            'bon_commande_id' => $bcId,
            'article_id' => $articleId,
            'quantite_commandee' => 100,
            'prix_unitaire' => 10,
            'taux_tva_fige' => 20
        ]);

        return [
            'bcId' => $bcId,
            'articleId' => $articleId,
            'fournisseurId' => $fournisseurId,
            'userId' => $userId
        ];
    }

    public function testReceptionPartielleSimple()
    {
        $data = $this->creerDonneesDeBase();
        $model = new BonReceptionModel();

        // Réception 1 : reçu 60, accepté 55, refusé 5
        $receptionData = [
            'bon_commande_id' => $data['bcId'],
            'date_reception' => date('Y-m-d H:i:s'),
            'utilisateur_id' => $data['userId'],
            'numero_bl_fournisseur' => 'BL-001'
        ];

        $lignes = [
            [
                'bon_commande_ligne_id' => 1,
                'produit_id' => $data['articleId'],
                'quantite_recue' => 60,
                'quantite_acceptee' => 55,
                'quantite_refusee' => 5,
                'quantite_commandee' => 100,
                'motif_refus' => 'Emballage endommagé'
            ]
        ];

        $result = $model->enregistrerReceptionComplete($receptionData, $lignes);

        $this->assertEquals('PBM', $result['statut']); // Quarantaine présente
        $this->assertEquals(45, $result['ral_total']); // RAL = 100 - 55

        // Vérifier les mouvements de stock
        $mouvements = $this->db->table('mouvement_stock')
            ->where('source_type', 'RECEPTION')
            ->where('source_id', $result['reception_id'])
            ->get()->getResultArray();

        $this->assertCount(2, $mouvements); // 1 entrée + 1 ajustement (quarantaine)

        $entree = null;
        $quarantaine = null;
        foreach ($mouvements as $m) {
            if ($m['type_mouvement'] === 'Entrée') $entree = $m;
            if ($m['type_mouvement'] === 'Ajustement' && $m['quantite'] < 0) $quarantaine = $m;
        }

        $this->assertNotNull($entree);
        $this->assertEquals(55, $entree['quantite']); // 55 acceptés

        $this->assertNotNull($quarantaine);
        $this->assertEquals(-5, $quarantaine['quantite']); // 5 en quarantaine
    }

    public function testIdempotenceDoubleValidation()
    {
        $data = $this->creerDonneesDeBase();
        $model = new BonReceptionModel();

        $receptionData = [
            'bon_commande_id' => $data['bcId'],
            'date_reception' => date('Y-m-d H:i:s'),
            'utilisateur_id' => $data['userId']
        ];

        $lignes = [
            [
                'bon_commande_ligne_id' => 1,
                'produit_id' => $data['articleId'],
                'quantite_recue' => 60,
                'quantite_acceptee' => 55,
                'quantite_refusee' => 5,
                'quantite_commandee' => 100
            ]
        ];

        // Première validation
        $result1 = $model->enregistrerReceptionComplete($receptionData, $lignes);
        $receptionId = $result1['reception_id'];

        // Deuxième validation (simulation double-clic) - doit être idempotent
        // On essaie de réinsérer les mêmes mouvements (devrait être ignoré grâce à UNIQUE)
        $model2 = new BonReceptionModel();
        $model2->creerMouvementsStock($receptionId, $lignes, [['bon_commande_ligne_id'=>1, 'produit_id'=>$data['articleId'], 'quantite_refusee'=>5]]);

        // Vérifier qu'il n'y a qu'UN seul mouvement d'entrée et UN seul de quarantaine
        $mouvements = $this->db->table('mouvement_stock')
            ->where('source_type', 'RECEPTION')
            ->where('source_id', $receptionId)
            ->get()->getResultArray();

        $this->assertCount(2, $mouvements);
    }

    public function testSurplusRefuse()
    {
        $data = $this->creerDonneesDeBase();
        $model = new BonReceptionModel();

        // Tentative de réception qui dépasse le commandé : reçu 110, accepté 105
        $receptionData = [
            'bon_commande_id' => $data['bcId'],
            'date_reception' => date('Y-m-d H:i:s'),
            'utilisateur_id' => $data['userId']
        ];

        $lignes = [
            [
                'bon_commande_ligne_id' => 1,
                'produit_id' => $data['articleId'],
                'quantite_recue' => 110,
                'quantite_acceptee' => 105, // Dépasse le commandé (100)
                'quantite_refusee' => 5,
                'quantite_commandee' => 100
            ]
        ];

        $this->expectException(\DomainException::class);
        // Doit lever une exception car surplus détecté
        // Mais notre modèle signale l'anomalie sans bloquer - vérifions les anomalies
        $result = $model->enregistrerReceptionComplete($receptionData, $lignes);

        // Vérifier que l'anomalie est détectée
        $anomalies = $result['anomalies'];
        $surplusDetecte = false;
        foreach ($anomalies as $a) {
            if ($a['type'] === 'SURPLUS') {
                $surplusDetecte = true;
                break;
            }
        }
        $this->assertTrue($surplusDetecte, 'Surplus devrait être détecté');
    }

    public function testReceptionMultipleCumulRAL()
    {
        $data = $this->creerDonneesDeBase();
        $model = new BonReceptionModel();

        // Réception 1 : 40 acceptés
        $receptionData1 = [
            'bon_commande_id' => $data['bcId'],
            'date_reception' => date('Y-m-d H:i:s'),
            'utilisateur_id' => $data['userId'],
            'numero_bl_fournisseur' => 'BL-001'
        ];
        $lignes1 = [[
            'bon_commande_ligne_id' => 1,
            'produit_id' => $data['articleId'],
            'quantite_recue' => 40,
            'quantite_acceptee' => 40,
            'quantite_refusee' => 0,
            'quantite_commandee' => 100
        ]];
        $result1 = $model->enregistrerReceptionComplete($receptionData1, $lignes1);
        $this->assertEquals('RECU_PARTIAL', $result1['statut']);

        // Réception 2 : 35 acceptés (total 75)
        $receptionData2 = [
            'bon_commande_id' => $data['bcId'],
            'date_reception' => date('Y-m-d H:i:s'),
            'utilisateur_id' => $data['userId'],
            'numero_bl_fournisseur' => 'BL-002'
        ];
        $lignes2 = [[
            'bon_commande_ligne_id' => 1,
            'produit_id' => $data['articleId'],
            'quantite_recue' => 35,
            'quantite_acceptee' => 35,
            'quantite_refusee' => 0,
            'quantite_commandee' => 100
        ]];
        $result2 = $model->enregistrerReceptionComplete($receptionData2, $lignes2);
        $this->assertEquals('RECU_PARTIAL', $result2['statut']);

        // Vérifier RAL = 100 - 75 = 25
        $ral = $model->calculerRALGlobal($data['bcId']);
        $this->assertEquals(25, $ral[0]['qte_ral']);

        // Réception 3 : 25 acceptés (total 100 = clôture)
        $receptionData3 = [
            'bon_commande_id' => $data['bcId'],
            'date_reception' => date('Y-m-d H:i:s'),
            'utilisateur_id' => $data['userId'],
            'numero_bl_fournisseur' => 'BL-003'
        ];
        $lignes3 = [[
            'bon_commande_ligne_id' => 1,
            'produit_id' => $data['articleId'],
            'quantite_recue' => 25,
            'quantite_acceptee' => 25,
            'quantite_refusee' => 0,
            'quantite_commandee' => 100
        ]];
        $result3 = $model->enregistrerReceptionComplete($receptionData3, $lignes3);
        $this->assertEquals('CONFORME', $result3['statut']);

        // Vérifier RAL = 0
        $ral = $model->calculerRALGlobal($data['bcId']);
        $this->assertEquals(0, $ral[0]['qte_ral']);
    }

    public function testClotureManuelle()
    {
        $data = $this->creerDonneesDeBase();
        $model = new BonReceptionModel();

        $receptionData = [
            'bon_commande_id' => $data['bcId'],
            'date_reception' => date('Y-m-d H:i:s'),
            'utilisateur_id' => $data['userId']
        ];
        $lignes = [[
            'bon_commande_ligne_id' => 1,
            'produit_id' => $data['articleId'],
            'quantite_recue' => 30,
            'quantite_acceptee' => 30,
            'quantite_refusee' => 0,
            'quantite_commandee' => 100
        ]];
        $result = $model->enregistrerReceptionComplete($receptionData, $lignes);
        $receptionId = $result['reception_id'];

        // Clôturer manuellement avec RAL > 0
        $model->cloturerManuellement($receptionId, $data['userId'], 'Fournisseur annule le reliquat');

        $reception = $model->find($receptionId);
        $this->assertEquals('CLOTURE', $reception['statut']);
        $this->assertEquals(1, $reception['cloture_manuelle']);
    }
}