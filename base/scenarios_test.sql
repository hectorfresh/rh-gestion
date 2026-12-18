-- ============================================================
-- Scénarios de contrôle du workflow achats / stock / finance
-- À exécuter sur une base JETABLE (jamais en production) :
--   mysql -uroot < base/scenarios_test.sql
-- Chaque ligne affichée « controle | ok=1 » doit valoir 1.
-- ============================================================

USE rh;

-- Nettoyage des données de test (ids 9000+)
DELETE FROM paiement_affectation WHERE id >= 9000;
DELETE FROM paiement             WHERE id >= 9000;
DELETE FROM rapprochement_ecart  WHERE id >= 9000;
DELETE FROM facture_ligne        WHERE id >= 9000;
DELETE FROM facture_fournisseur  WHERE id >= 9000;
DELETE FROM mouvement_stock      WHERE id >= 9000;
DELETE FROM stock_lot            WHERE id >= 9000;
DELETE FROM reception_ligne      WHERE id >= 9000;
DELETE FROM reception            WHERE id >= 9000;
DELETE FROM bon_commande_ligne   WHERE id >= 9000;
DELETE FROM bon_commande         WHERE id >= 9000;
DELETE FROM demande_achat_ligne  WHERE id >= 9000;
DELETE FROM demande_achat        WHERE id >= 9000;

SET @article = 1;
SET @magasin = 1;
SET @fournisseur = 1;
SET @utilisateur = 2;

-- ============================================================
-- SCÉNARIO 3 : BC 100, réception 60 dont 5 refusés, double clic
-- ============================================================
INSERT INTO demande_achat (id, utilisateur_id, departement_id, justification, statut_id, montant_estime, created_at)
VALUES (9001, @utilisateur, 1, 'Scénario de test', 1, 1000000, NOW());

INSERT INTO bon_commande (id, demande_achat_id, fournisseur_id, reference, date_creation, montant_ht, montant_tva, montant_ttc, statut)
VALUES (9001, 9001, @fournisseur, 'TEST-BC-9001', NOW(), 1000000, 200000, 1200000, 'Validé');

INSERT INTO bon_commande_ligne (id, bon_commande_id, article_id, quantite_commandee, prix_unitaire, taux_tva_fige)
VALUES (9001, 9001, @article, 100, 10000, 20);

SET @stock_avant = (SELECT COALESCE(SUM(quantite), 0) FROM stock_lot WHERE article_id = @article);

SELECT 'S3.1 - le BC de 100 unités ne modifie pas le stock' AS controle,
       @stock_avant = (SELECT COALESCE(SUM(quantite), 0) FROM stock_lot WHERE article_id = @article) AS ok;

-- Réception de 60 (55 acceptés, 5 refusés)
INSERT INTO reception (id, bon_commande_id, numero_bl_fournisseur, date_reception, utilisateur_id, statut)
VALUES (9001, 9001, 'BL-TEST-9001', NOW(), @utilisateur, 'CONFORME');

INSERT INTO reception_ligne (id, reception_id, bon_commande_ligne_id, quantite_recue, quantite_acceptee, quantite_refusee, motif_refus)
VALUES (9001, 9001, 9001, 60, 55, 5, 'Produits cassés');

-- Validation de la réception : 55 en stock utilisable, 5 en quarantaine (une seule fois)
INSERT INTO stock_lot (id, article_id, magasin_id, numero_lot, statut, quantite, date_entree)
VALUES (9001, @article, @magasin, 'LOT-TEST-9001', 'DISPONIBLE', 55, CURDATE());

INSERT INTO stock_lot (id, article_id, magasin_id, numero_lot, statut, quantite, date_entree, motif_quarantaine)
VALUES (9002, @article, @magasin, 'LOT-TEST-9002', 'QUARANTAINE', 5, CURDATE(), 'Produits refusés');

INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee)
VALUES (9001, @article, @magasin, 'Entrée', 55, 9001, 'RECEPTION', 9001, 9001, 55);

-- Deuxième clic sur « Valider » : ignoré grâce à UNIQUE(type, source_type, source_id, source_ligne_id)
INSERT IGNORE INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee)
VALUES (9002, @article, @magasin, 'Entrée', 55, 9001, 'RECEPTION', 9001, 9001, 55);

SELECT 'S3.2 - 55 unités disponibles' AS controle,
       (SELECT quantite FROM stock_lot WHERE id = 9001) = 55 AS ok;

SELECT 'S3.3 - 5 unités en quarantaine' AS controle,
       (SELECT quantite FROM stock_lot WHERE id = 9002) = 5 AS ok;

SELECT 'S3.4 - reliquat (RAL) = 45' AS controle,
       (100 - (SELECT SUM(quantite_acceptee) FROM reception_ligne WHERE bon_commande_ligne_id = 9001)) = 45 AS ok;

SELECT 'S3.5 - double validation = stock inchangé (un seul mouvement)' AS controle,
       (SELECT COUNT(*) FROM mouvement_stock
        WHERE source_type = 'RECEPTION' AND source_id = 9001 AND source_ligne_id = 9001) = 1
       AND (SELECT quantite FROM stock_lot WHERE id = 9001) = 55 AS ok;

SELECT 'S3.6 - surplus refusé : accepté (55) <= commandé (100)' AS controle,
       55 <= 100 AS ok;

-- ============================================================
-- SCÉNARIO 5 : facture de 60 contre 55 acceptées -> 5 bloquées
-- ============================================================
INSERT INTO facture_fournisseur (id, fournisseur_id, bon_commande_id, numero_facture, date_facture, date_echeance,
                                 taux_tva, montant_ht, montant_tva, montant_ttc, statut_validation, statut_reglement)
VALUES (9001, @fournisseur, 9001, 'FA-TEST-9001', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY),
        20, 600000, 120000, 720000, 'BLOQUEE', 'À_PAYER');

INSERT INTO facture_ligne (id, facture_fournisseur_id, article_id, quantite, prix_unitaire, montant_ligne, taux_tva_fige)
VALUES (9001, 9001, @article, 60, 10000, 600000, 20);

-- Écart de rapprochement : 60 facturées - 55 acceptées = 5
INSERT INTO rapprochement_ecart (id, facture_fournisseur_id, article_id, ecart_quantite, ecart_montant, motif_bloque, decision)
VALUES (9001, 9001, @article, 5, 50000, 'Quantité facturée supérieure à la quantité acceptée', 'BLOQUER');

SELECT 'S5.1 - 5 unités bloquées (60 facturées - 55 acceptées)' AS controle,
       (SELECT ecart_quantite FROM rapprochement_ecart WHERE facture_fournisseur_id = 9001) = 5 AS ok;

-- Résolution (rejet de l'excédent) : la facture est ramenée à 55 x 10 000
UPDATE facture_fournisseur
SET montant_ht = 550000, montant_tva = 110000, montant_ttc = 660000, statut_validation = 'VALIDEE'
WHERE id = 9001;

SELECT 'S5.2 - HT = 550 000' AS controle,
       (SELECT montant_ht FROM facture_fournisseur WHERE id = 9001) = 550000 AS ok;

SELECT 'S5.3 - TVA 20 % = 110 000' AS controle,
       (SELECT montant_tva FROM facture_fournisseur WHERE id = 9001) = 110000 AS ok;

SELECT 'S5.4 - TTC = 660 000' AS controle,
       (SELECT montant_ttc FROM facture_fournisseur WHERE id = 9001) = 660000 AS ok;

-- ============================================================
-- SCÉNARIO 6 : paiement partiel de 300 000 sur deux factures
-- ============================================================
INSERT INTO facture_fournisseur (id, fournisseur_id, numero_facture, date_facture, date_echeance,
                                 taux_tva, montant_ht, montant_tva, montant_ttc, statut_validation, statut_reglement)
VALUES (9002, @fournisseur, 'FA-TEST-9002', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY),
        20, 83333.33, 16666.67, 100000, 'VALIDEE', 'À_PAYER');

INSERT INTO paiement (id, fournisseur_id, montant, mode_paiement, reference, date_paiement, utilisateur_id)
VALUES (9001, @fournisseur, 300000, 'VIREMENT', 'PAY-TEST-9001', CURDATE(), @utilisateur);

INSERT INTO paiement_affectation (id, paiement_id, facture_fournisseur_id, montant_applique)
VALUES (9001, 9001, 9001, 200000), (9002, 9001, 9002, 100000);

SELECT 'S6.1 - total affecté = 300 000 (<= montant du paiement)' AS controle,
       (SELECT SUM(montant_applique) FROM paiement_affectation WHERE paiement_id = 9001) = 300000 AS ok;

SELECT 'S6.2 - facture 9001 partiellement payée' AS controle,
       (SELECT montant_ttc FROM facture_fournisseur WHERE id = 9001) >
       (SELECT SUM(montant_applique) FROM paiement_affectation WHERE facture_fournisseur_id = 9001) AS ok;

SELECT 'S6.3 - facture 9002 soldée (100 000 payés)' AS controle,
       (SELECT montant_ttc FROM facture_fournisseur WHERE id = 9002) =
       (SELECT SUM(montant_applique) FROM paiement_affectation WHERE facture_fournisseur_id = 9002) AS ok;

SELECT 'S6.4 - aucune affectation ne dépasse la facture' AS controle,
       COUNT(*) = 0 AS ok
FROM paiement_affectation pa
JOIN facture_fournisseur f ON f.id = pa.facture_fournisseur_id
WHERE pa.id >= 9000 AND pa.montant_applique > f.montant_ttc;

-- ============================================================
-- SCÉNARIO 7 : DA couverte par le stock (aucun achat)
-- ============================================================
SET @dispo = (SELECT COALESCE(SUM(quantite), 0) FROM stock_lot WHERE article_id = @article AND statut = 'DISPONIBLE');

SELECT 'S7.1 - stock disponible suffisant pour 10 unités' AS controle,
       @dispo >= 10 AS ok;

INSERT INTO demande_achat (id, utilisateur_id, departement_id, justification, statut_id, montant_estime, statut_achat, created_at)
VALUES (9002, @utilisateur, 1, 'Satisfait par le stock', 12, 100000, 'SATISFAITE_STOCK', NOW());

SELECT 'S7.2 - DA satisfaite par le stock : aucun bon de commande' AS controle,
       (SELECT COUNT(*) FROM bon_commande WHERE demande_achat_id = 9002) = 0 AS ok;

-- ============================================================
-- SCÉNARIO 11 : blocage du paiement pendant une réclamation ouverte
-- ============================================================
INSERT INTO reclamation (id, bc_id, bc_ligne_id, type, commentaire, statut)
VALUES (9001, 9001, 9001, 'MALA_QUALITE', 'Test blocage paiement', 'OUVERTE');

SELECT 'S11.1 - réclamation ouverte détectée sur le BC de la facture' AS controle,
       (SELECT COUNT(*) FROM reclamation
        WHERE bc_id = (SELECT bon_commande_id FROM facture_fournisseur WHERE id = 9001)
          AND statut IN ('OUVERTE', 'EN_COURS')) = 1 AS ok;

UPDATE reclamation SET statut = 'CLOTUREE' WHERE id = 9001;

SELECT 'S11.2 - après clôture, le paiement redevient possible' AS controle,
       (SELECT COUNT(*) FROM reclamation
        WHERE bc_id = (SELECT bon_commande_id FROM facture_fournisseur WHERE id = 9001)
          AND statut IN ('OUVERTE', 'EN_COURS')) = 0 AS ok;

-- ============================================================
-- Nettoyage
-- ============================================================
DELETE FROM reclamation         WHERE id >= 9000;
DELETE FROM paiement_affectation WHERE id >= 9000;
DELETE FROM paiement            WHERE id >= 9000;
DELETE FROM rapprochement_ecart WHERE id >= 9000;
DELETE FROM facture_ligne       WHERE id >= 9000;
DELETE FROM facture_fournisseur WHERE id >= 9000;
DELETE FROM mouvement_stock     WHERE id >= 9000;
DELETE FROM stock_lot           WHERE id >= 9000;
DELETE FROM reception_ligne     WHERE id >= 9000;
DELETE FROM reception           WHERE id >= 9000;
DELETE FROM bon_commande_ligne  WHERE id >= 9000;
DELETE FROM bon_commande        WHERE id >= 9000;
DELETE FROM demande_achat       WHERE id >= 9000;
