-- ============================================================
-- SIRH « TalentFlow » — Chargement complet des données de démo
-- Fichier : base/load_all_data.sql
-- Exécute dans l'ordre : init.sql -> data1 -> data2 -> data3 -> data4 -> data5
-- Chemin de base : /home/fandresena-loic/s5/projet/php/code igniter/rh-gestion/base/
-- ============================================================

SET @base_path = '/home/fandresena-loic/s5/projet/php/code igniter/rh-gestion/base/';

-- ============================================================
-- 1. Structure de base (tables, contraintes, vues)
-- ============================================================
SOURCE /home/fandresena-loic/s5/projet/php/code igniter/rh-gestion/base/init.sql;

-- ============================================================
-- 2. Référentiels (rôles, départements, articles, fournisseurs, clients, utilisateurs, permissions)
-- ============================================================
SOURCE /home/fandresena-loic/s5/projet/php/code igniter/rh-gestion/base/data1_referentiels.sql;

-- ============================================================
-- 3. Données Achats (DA, consultations, offres, choix, BC, réceptions, réclamations, retours)
-- ============================================================
SOURCE /home/fandresena-loic/s5/projet/php/code igniter/rh-gestion/base/data2_achats.sql;

-- ============================================================
-- 4. Données Finance (factures, rapprochement 3-pièces, paiements, avoirs, factures clients, encaissements)
-- ============================================================
SOURCE /home/fandresena-loic/s5/projet/php/code igniter/rh-gestion/base/data3_finance.sql;

-- ============================================================
-- 5. Données Stock (lots, réservations, mouvements, inventaires, ajustements)
-- ============================================================
SOURCE /home/fandresena-loic/s5/projet/php/code igniter/rh-gestion/base/data4_stock.sql;

-- ============================================================
-- 6. Données RH (salariés, contrats, congés, besoins, candidatures, pointages, paie, documents)
-- ============================================================
SOURCE /home/fandresena-loic/s5/projet/php/code igniter/rh-gestion/base/data5_rh.sql;

-- ============================================================
-- VÉRIFICATIONS POST-CHARGEMENT
-- ============================================================

-- Compter les enregistrements principaux
SELECT 'role' AS table_name, COUNT(*) AS count FROM role
UNION ALL SELECT 'utilisateur', COUNT(*) FROM utilisateur
UNION ALL SELECT 'departement', COUNT(*) FROM departement
UNION ALL SELECT 'article', COUNT(*) FROM article
UNION ALL SELECT 'magasin', COUNT(*) FROM magasin
UNION ALL SELECT 'fournisseur', COUNT(*) FROM fournisseur
UNION ALL SELECT 'client', COUNT(*) FROM client
UNION ALL SELECT 'demande_achat', COUNT(*) FROM demande_achat
UNION ALL SELECT 'bon_commande', COUNT(*) FROM bon_commande
UNION ALL SELECT 'reception', COUNT(*) FROM reception
UNION ALL SELECT 'facture_fournisseur', COUNT(*) FROM facture_fournisseur
UNION ALL SELECT 'paiement', COUNT(*) FROM paiement
UNION ALL SELECT 'stock_lot', COUNT(*) FROM stock_lot
UNION ALL SELECT 'mouvement_stock', COUNT(*) FROM mouvement_stock
UNION ALL SELECT 'inventaire', COUNT(*) FROM inventaire
UNION ALL SELECT 'facture_client', COUNT(*) FROM facture_client
UNION ALL SELECT 'encaissement', COUNT(*) FROM encaissement
UNION ALL SELECT 'salarie', COUNT(*) FROM salarie
UNION ALL SELECT 'conge', COUNT(*) FROM conge
UNION ALL SELECT 'besoin', COUNT(*) FROM besoin;

-- Vérifier les contraintes critiques
SELECT 'uk_mouv_unique' AS constraint_name, 'mouvement_stock' AS table_name, 'UNIQUE (type_mouvement, source_type, source_id, source_ligne_id)' AS definition
UNION ALL SELECT 'uk_ff_fourn_numero', 'facture_fournisseur', 'UNIQUE (fournisseur_id, numero_facture)'
UNION ALL SELECT 'uk_mouv_unique', 'mouvement_stock', 'UNIQUE (type_mouvement, source_type, source_id, source_ligne_id)';

-- Test rapide scénario 1 : DA 100, stock 0, 3 offres
SELECT 'SCENARIO 1' AS test,
       (SELECT COUNT(*) FROM offre_fournisseur WHERE consultation_id = 1) AS nb_offres_da1,
       (SELECT offre_id FROM choix_fournisseur WHERE demande_achat_id = 1) AS choix_da1;

-- Test rapide scénario 3 : BC 100, réception 60/55/5
SELECT 'SCENARIO 3' AS test,
       (SELECT SUM(quantite_acceptee) FROM reception_ligne rl JOIN reception r ON r.id = rl.reception_id WHERE r.bon_commande_id = 1) AS total_acceptee_bc1,
       (SELECT SUM(quantite_refusee) FROM reception_ligne rl JOIN reception r ON r.id = rl.reception_id WHERE r.bon_commande_id = 1) AS total_refusee_bc1;

-- Test scénario 5 : Facture 60 vs 55 acceptées
SELECT 'SCENARIO 5' AS test,
       f.id, f.numero_facture, f.montant_ht, f.montant_tva, f.montant_ttc,
       f.statut_validation, f.statut_reglement,
       (SELECT SUM(rl.quantite_acceptee) FROM reception_ligne rl JOIN reception r ON r.id = rl.reception_id WHERE r.bon_commande_id = f.bon_commande_id) AS total_acceptee,
       (SELECT SUM(fl.quantite) FROM facture_ligne fl WHERE fl.facture_fournisseur_id = f.id) AS total_facturee
FROM facture_fournisseur f WHERE f.id = 1;

-- Test scénario 6 : Paiement 300k sur 2 factures
SELECT 'SCENARIO 6' AS test,
       p.id, p.montant AS total_paiement,
       GROUP_CONCAT(CONCAT(pa.facture_fournisseur_id, ':', pa.montant_applique) SEPARATOR '; ') AS repartition,
       GROUP_CONCAT(CONCAT(f.id, ':', f.statut_reglement) SEPARATOR '; ') AS statuts_apres
FROM paiement p
JOIN paiement_affectation pa ON pa.paiement_id = p.id
JOIN facture_fournisseur f ON f.id = pa.facture_fournisseur_id
WHERE p.id = 1
GROUP BY p.id;

-- Test scénario 7 : Inventaire + ajustement UNIQUE
SELECT 'SCENARIO 7' AS test,
       COUNT(*) AS nb_mouvements_inventaire
FROM mouvement_stock
WHERE source_type = 'INVENTAIRE' AND source_id = 1;

-- Vérifier contrainte UNIQUE mouvement_stock (idempotence)
SHOW INDEX FROM mouvement_stock WHERE Key_name = 'uk_mouv_unique';

-- ============================================================
-- FIN
-- ============================================================
SELECT 'CHARGEMENT TERMINÉ AVEC SUCCÈS' AS message;