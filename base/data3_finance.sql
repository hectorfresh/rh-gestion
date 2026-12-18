-- ============================================================
-- SIRH « TalentFlow » — Données de démonstration : Finance
-- Fichier : base/data3_finance.sql
-- ============================================================

USE rh;

-- ============================================================
-- FACTURES FOURNISSEURS (Test Scénario 5 : Facture 60 vs 55 acceptées)
-- ============================================================

-- Facture 1 : BC 1 - Facture de 60 ramettes pour 55 acceptées (5 bloquées)
-- 55 × 9 500 = 522 500 HT + 20% TVA = 104 500 -> TTC 627 000
-- Mais facture envoyée pour 60 ramettes = 60 × 9 500 = 570 000 HT + 114 000 TVA = 684 000 TTC
-- Écart : 5 ramettes en trop -> 47 500 HT + 9 500 TVA = 57 000 TTC bloqués
INSERT INTO facture_fournisseur (id, fournisseur_id, bon_commande_id, numero_facture, date_facture, date_echeance, taux_tva, montant_ht, montant_tva, montant_ttc, statut_validation, statut_reglement, commentaire_validation) VALUES
(1, 1, 1, 'FAC-2026-001', '2026-02-12', '2026-03-14', 20.00, 570000, 114000, 684000, 'BLOQUEE', 'À_PAYER', 'Écart quantité : 5 ramettes facturées en trop (55 acceptées vs 60 facturées)')
ON DUPLICATE KEY UPDATE date_facture=VALUES(date_facture), date_echeance=VALUES(date_echeance), montant_ht=VALUES(montant_ht), montant_tva=VALUES(montant_tva), montant_ttc=VALUES(montant_ttc), statut_validation=VALUES(statut_validation), statut_reglement=VALUES(statut_reglement), commentaire_validation=VALUES(commentaire_validation);

INSERT INTO facture_ligne (id, facture_fournisseur_id, article_id, quantite, prix_unitaire, remise_pourcent, montant_ligne, taux_tva_fige) VALUES
(1, 1, 1, 60, 9500, 0, 570000, 20.00)
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), prix_unitaire=VALUES(prix_unitaire), montant_ligne=VALUES(montant_ligne), taux_tva_fige=VALUES(taux_tva_fige);

-- Écart de rapprochement : 5 ramettes en trop (5 × 9 500 = 47 500 HT)
INSERT INTO rapprochement_ecart (id, facture_fournisseur_id, article_id, ecart_quantite, ecart_montant, motif_bloque, decision, decider_par, date_decision, commentaire) VALUES
(1, 1, 1, 5, 47500, 'Excédent de facturation : 5 ramettes facturées non acceptées (reçues 60, acceptées 55)', 'BLOQUER', NULL, NULL, 'En attente décision finance : rejeter excédent / demander avoir / exception motivée')
ON DUPLICATE KEY UPDATE ecart_quantite=VALUES(ecart_quantite), ecart_montant=VALUES(ecart_montant), motif_bloque=VALUES(motif_bloque), decision=VALUES(decision), decider_par=VALUES(decider_par), commentaire=VALUES(commentaire);

-- Facture 2 : BC 2 - PC Urgent - Facture conforme (50 PC livrés, 50 facturés)
-- 50 × 850 000 = 42 500 000 HT + 20% TVA = 8 500 000 -> TTC 51 000 000
INSERT INTO facture_fournisseur (id, fournisseur_id, bon_commande_id, numero_facture, date_facture, date_echeance, taux_tva, montant_ht, montant_tva, montant_ttc, statut_validation, statut_reglement, commentaire_validation) VALUES
(2, 3, 2, 'FAC-2026-002', '2026-01-28', '2026-02-27', 20.00, 42500000, 8500000, 51000000, 'VALIDEE', 'À_PAYER', 'Facture conforme au BC et à la réception (50 PC livrés = 50 facturés)')
ON DUPLICATE KEY UPDATE date_facture=VALUES(date_facture), date_echeance=VALUES(date_echeance), montant_ht=VALUES(montant_ht), montant_tva=VALUES(montant_tva), montant_ttc=VALUES(montant_ttc), statut_validation=VALUES(statut_validation), statut_reglement=VALUES(statut_reglement), commentaire_validation=VALUES(commentaire_validation);

INSERT INTO facture_ligne (id, facture_fournisseur_id, article_id, quantite, prix_unitaire, remise_pourcent, montant_ligne, taux_tva_fige) VALUES
(2, 2, 4, 50, 850000, 0, 42500000, 20.00)
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), prix_unitaire=VALUES(prix_unitaire), montant_ligne=VALUES(montant_ligne), taux_tva_fige=VALUES(taux_tva_fige);

-- Facture 3 : BC 3 - 5 écrans - conforme
INSERT INTO facture_fournisseur (id, fournisseur_id, bon_commande_id, numero_facture, date_facture, date_echeance, taux_tva, montant_ht, montant_tva, montant_ttc, statut_validation, statut_reglement) VALUES
(3, 4, 3, 'FAC-2026-003', '2026-02-16', '2026-03-18', 20.00, 900000, 180000, 1080000, 'VALIDEE', 'À_PAYER')
ON DUPLICATE KEY UPDATE date_facture=VALUES(date_facture), date_echeance=VALUES(date_echeance), montant_ht=VALUES(montant_ht), montant_tva=VALUES(montant_tva), montant_ttc=VALUES(montant_ttc), statut_validation=VALUES(statut_validation), statut_reglement=VALUES(statut_reglement);

INSERT INTO facture_ligne (id, facture_fournisseur_id, article_id, quantite, prix_unitaire, montant_ligne, taux_tva_fige) VALUES
(3, 3, 5, 5, 180000, 900000, 20.00)
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), prix_unitaire=VALUES(prix_unitaire), montant_ligne=VALUES(montant_ligne), taux_tva_fige=VALUES(taux_tva_fige);

-- ============================================================
-- RAPPROCHEMENT 3-PIÈCES (Test Scénario 5 : Facture 60 vs 55 acceptées)
-- ============================================================

-- Écart pour facture 1 : 5 ramettes en trop (60 facturées vs 55 acceptées)
-- 5 × 9 500 = 47 500 HT + 9 500 TVA = 57 000 TTC
INSERT INTO rapprochement_ecart (id, facture_fournisseur_id, article_id, ecart_quantite, ecart_montant, motif_bloque, decision, commentaire) VALUES
(1, 1, 1, 5, 57000, 'Excédent de facturation : 5 ramettes facturées non acceptées (reçues 60, acceptées 55). Montant écarts : 47 500 HT + 9 500 TVA = 57 000 TTC', 'BLOQUER', 'En attente décision finance : rejeter excédent / demander avoir / exception motivée')
ON DUPLICATE KEY UPDATE ecart_quantite=VALUES(ecart_quantite), ecart_montant=VALUES(ecart_montant), motif_bloque=VALUES(motif_bloque), decision=VALUES(decision), commentaire=VALUES(commentaire);

-- Résolution par finance : exception motivée pour les 55 acceptées, avoir demandé pour les 5 excédentaires
UPDATE rapprochement_ecart SET decision = 'PARTIEL', decider_par = 7, date_decision = '2026-02-15 10:00:00', commentaire = 'Exception motivée : 55 ramettes acceptées validées (55 × 9 500 = 522 500 HT). Avoir demandé pour 5 ramettes excédentaires (57 000 TTC).'
WHERE id = 1;

-- Mise à jour facture après résolution : VALIDEE pour la partie conforme
UPDATE facture_fournisseur SET statut_validation = 'VALIDEE', utilisateur_valide = 7, date_validation = '2026-02-15 10:00:00', commentaire_validation = 'Partiellement validée : 55 ramettes acceptées (522 500 HT + 104 500 TVA = 627 000 TTC). 5 ramettes excédentaires bloquées -> avoir demandé.' WHERE id = 1;

-- Avoir fournisseur pour les 5 ramettes excédentaires
INSERT INTO avoir_fournisseur (id, facture_fournisseur_id, fournisseur_id, montant_ht, taux_tva, montant_tva, montant_ttc, motif, statut, utilisateur_id) VALUES
(1, 1, 1, 47500, 20.00, 9500, 57000, 'Avoir pour 5 ramettes excédentaires facturées non acceptées (BC-2026-0001)', 'VALIDE', 7)
ON DUPLICATE KEY UPDATE motif=VALUES(motif), statut=VALUES(statut);

INSERT INTO avoir_fournisseur_ligne (id, avoir_fournisseur_id, article_id, quantite, prix_unitaire, remise_pourcent, montant_ligne, taux_tva_fige) VALUES
(1, 1, 1, 5, 9500, 0, 47500, 20.00)
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), prix_unitaire=VALUES(prix_unitaire), montant_ligne=VALUES(montant_ligne), taux_tva_fige=VALUES(taux_tva_fige);

-- Validation de l'avoir
UPDATE avoir_fournisseur SET statut = 'VALIDE' WHERE id = 1;
-- Mise à jour statut règlement facture 1 après avoir
UPDATE facture_fournisseur SET statut_reglement = 'PARTIELLEMENT_PAYEE' WHERE id = 1;

-- ============================================================
-- PAIEMENTS FOURNISSEURS (Test Scénario 6 : Paiement 300 000 sur 2 factures)
-- ============================================================

-- Facture 4 : Fournisseur 2 - Montant 200 000 (pour test paiement partiel)
INSERT INTO facture_fournisseur (id, fournisseur_id, bon_commande_id, numero_facture, date_facture, date_echeance, taux_tva, montant_ht, montant_tva, montant_ttc, statut_validation, statut_reglement) VALUES
(4, 2, NULL, 'FAC-2026-004', '2026-02-01', '2026-03-03', 20.00, 166667, 33333, 200000, 'VALIDEE', 'À_PAYER')
ON DUPLICATE KEY UPDATE date_facture=VALUES(date_facture), date_echeance=VALUES(date_echeance), montant_ht=VALUES(montant_ht), montant_tva=VALUES(montant_tva), montant_ttc=VALUES(montant_ttc), statut_validation=VALUES(statut_validation), statut_reglement=VALUES(statut_reglement);

INSERT INTO facture_ligne (id, facture_fournisseur_id, article_id, quantite, prix_unitaire, montant_ligne, taux_tva_fige) VALUES
(4, 4, 2, 1000, 167, 167000, 20.00)
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), prix_unitaire=VALUES(prix_unitaire), montant_ligne=VALUES(montant_ligne), taux_tva_fige=VALUES(taux_tva_fige);

-- Facture 5 : Fournisseur 2 - 100 000
INSERT INTO facture_fournisseur (id, fournisseur_id, bon_commande_id, numero_facture, date_facture, date_echeance, taux_tva, montant_ht, montant_tva, montant_ttc, statut_validation, statut_reglement) VALUES
(5, 2, NULL, 'FAC-2026-005', '2026-02-10', '2026-03-12', 20.00, 83333, 16667, 100000, 'VALIDEE', 'À_PAYER')
ON DUPLICATE KEY UPDATE date_facture=VALUES(date_facture), date_echeance=VALUES(date_echeance), montant_ht=VALUES(montant_ht), montant_tva=VALUES(montant_tva), montant_ttc=VALUES(montant_ttc), statut_validation=VALUES(statut_validation), statut_reglement=VALUES(statut_reglement);

INSERT INTO facture_ligne (id, facture_fournisseur_id, article_id, quantite, prix_unitaire, montant_ligne, taux_tva_fige) VALUES
(5, 5, 3, 100, 833, 83333, 20.00)
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), prix_unitaire=VALUES(prix_unitaire), montant_ligne=VALUES(montant_ligne), taux_tva_fige=VALUES(taux_tva_fige);

-- Paiement 1 : 300 000 réparti sur factures 4 (200 000) et 5 (100 000)
INSERT INTO paiement (id, fournisseur_id, montant, mode_paiement, reference, date_paiement, utilisateur_id) VALUES
(1, 2, 300000, 'VIREMENT', 'VIR-2026-001', '2026-02-20', 7)
ON DUPLICATE KEY UPDATE montant=VALUES(montant), mode_paiement=VALUES(mode_paiement), reference=VALUES(reference), date_paiement=VALUES(date_paiement), utilisateur_id=VALUES(utilisateur_id);

-- Affectation : 200 000 sur facture 4, 100 000 sur facture 5
INSERT INTO paiement_affectation (id, paiement_id, facture_fournisseur_id, montant_applique) VALUES
(1, 1, 4, 200000),
(2, 1, 5, 100000)
ON DUPLICATE KEY UPDATE montant_applique=VALUES(montant_applique);

-- Mise à jour statuts règlement (auto via trigger ou service)
-- Facture 4 : 200 000 / 200 000 = SOLDEE
-- Facture 5 : 100 000 / 100 000 = SOLDEE
UPDATE facture_fournisseur SET statut_reglement = 'SOLDEE' WHERE id IN (4, 5);

-- ============================================================
-- AVOIRS FOURNISSEURS (suite réclamations/retours)
-- ============================================================

-- Avoir 1 : Pour les 5 ramettes excédentaires facture 1 (créé ci-dessus)
-- Avoir validé -> met à jour règlement facture 1

-- Nouvel avoir 2 : Retour fournisseur réclamation 1 (5 ramettes abîmées)
INSERT INTO avoir_fournisseur (id, facture_fournisseur_id, fournisseur_id, montant_ht, taux_tva, montant_tva, montant_ttc, motif, statut, utilisateur_id) VALUES
(2, 1, 1, 47500, 20.00, 9500, 57000, 'Remplacement 5 ramettes abîmées (réclamation #1)', 'VALIDE', 7)
ON DUPLICATE KEY UPDATE motif=VALUES(motif), statut=VALUES(statut);

INSERT INTO avoir_fournisseur_ligne (id, avoir_fournisseur_id, article_id, quantite, prix_unitaire, remise_pourcent, montant_ligne, taux_tva_fige) VALUES
(2, 2, 1, 5, 9500, 0, 47500, 20.00)
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), prix_unitaire=VALUES(prix_unitaire), montant_ligne=VALUES(montant_ligne), taux_tva_fige=VALUES(taux_tva_fige);

-- Marquer avoir 2 comme utilisé (remplacement effectué)
UPDATE avoir_fournisseur SET statut = 'UTILISE' WHERE id = 2;

-- ============================================================
-- FACTURES CLIENTS & ENCAISSEMENTS (Module 10 - Ventes)
-- ============================================================

-- Devis client 1
INSERT INTO devis (id, client_id, reference, date_devis, date_validite, montant_ht, taux_tva, montant_tva, montant_ttc, statut, utilisateur_id) VALUES
(1, 1, 'DEV-2026-001', '2026-01-15', '2026-02-14', 5000000, 20.00, 1000000, 6000000, 'ENVOYE', 8)
ON DUPLICATE KEY UPDATE reference=VALUES(reference), date_devis=VALUES(date_devis), date_validite=VALUES(date_validite), montant_ht=VALUES(montant_ht), montant_tva=VALUES(montant_tva), montant_ttc=VALUES(montant_ttc), statut=VALUES(statut);

INSERT INTO devis_ligne (id, devis_id, article_id, quantite, prix_unitaire, remise_pourcent) VALUES
(1, 1, 4, 10, 500000, 0)
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), prix_unitaire=VALUES(prix_unitaire), remise_pourcent=VALUES(remise_pourcent);

-- Commande client 1 (depuis devis 1 accepté)
INSERT INTO commande_client (id, client_id, devis_id, reference, date_commande, date_livraison_souhaitee, montant_ht, taux_tva, montant_tva, montant_ttc, statut, utilisateur_id) VALUES
(1, 1, 1, 'CC-2026-001', '2026-01-20', '2026-02-15', 5000000, 20.00, 1000000, 6000000, 'VALIDEE', 8)
ON DUPLICATE KEY UPDATE reference=VALUES(reference), date_commande=VALUES(date_commande), date_livraison_souhaitee=VALUES(date_livraison_souhaitee), montant_ht=VALUES(montant_ht), montant_tva=VALUES(montant_tva), montant_ttc=VALUES(montant_ttc), statut=VALUES(statut);

INSERT INTO commande_client_ligne (id, commande_client_id, article_id, quantite_commandee, prix_unitaire, remise_pourcent) VALUES
(1, 1, 4, 10, 500000, 0)
ON DUPLICATE KEY UPDATE quantite_commandee=VALUES(quantite_commandee), prix_unitaire=VALUES(prix_unitaire), remise_pourcent=VALUES(remise_pourcent);

-- Livraison client 1 (partielle : 6 sur 10)
INSERT INTO livraison_client (id, commande_client_id, reference, date_livraison, transporteur, reference_transport, statut, utilisateur_id) VALUES
(1, 1, 'LC-2026-001', '2026-02-10', 'Transporteur Express', 'TRK-20260210-001', 'LIVREE', 6)
ON DUPLICATE KEY UPDATE reference=VALUES(reference), date_livraison=VALUES(date_livraison), transporteur=VALUES(transporteur), reference_transport=VALUES(reference_transport), statut=VALUES(statut), utilisateur_id=VALUES(utilisateur_id);

INSERT INTO livraison_client_ligne (id, livraison_client_id, commande_client_ligne_id, quantite_livree, quantite_retour, etat) VALUES
(1, 1, 1, 6, 0, 'CONFORME')
ON DUPLICATE KEY UPDATE quantite_livree=VALUES(quantite_livree), quantite_retour=VALUES(quantite_retour), etat=VALUES(etat);

-- Facture client 1 (sur livraison 6/10)
INSERT INTO facture_client (id, client_id, commande_client_id, livraison_client_id, reference, date_facture, date_echeance, montant_ht, taux_tva, montant_tva, montant_ttc, statut, utilisateur_id) VALUES
(1, 1, 1, 1, 'FC-2026-001', '2026-02-11', '2026-03-13', 3000000, 20.00, 600000, 3600000, 'EMITTEE', 8)
ON DUPLICATE KEY UPDATE reference=VALUES(reference), date_facture=VALUES(date_facture), date_echeance=VALUES(date_echeance), montant_ht=VALUES(montant_ht), montant_tva=VALUES(montant_tva), montant_ttc=VALUES(montant_ttc), statut=VALUES(statut);

INSERT INTO facture_client_ligne (id, facture_client_id, article_id, quantite, prix_unitaire, remise_pourcent, montant_ligne, taux_tva_fige) VALUES
(1, 1, 4, 6, 500000, 0, 3000000, 20.00)
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), prix_unitaire=VALUES(prix_unitaire), montant_ligne=VALUES(montant_ligne), taux_tva_fige=VALUES(taux_tva_fige);

-- Encaissement partiel : 2 000 000 sur 3 600 000
INSERT INTO encaissement (id, client_id, montant, mode_paiement, reference, date_encaissement, utilisateur_id) VALUES
(1, 1, 2000000, 'VIREMENT', 'VIR-CLT-2026-001', '2026-02-20', 7)
ON DUPLICATE KEY UPDATE montant=VALUES(montant), mode_paiement=VALUES(mode_paiement), reference=VALUES(reference), date_encaissement=VALUES(date_encaissement), utilisateur_id=VALUES(utilisateur_id);

INSERT INTO encaissement_affectation (id, encaissement_id, facture_client_id, montant_applique) VALUES
(1, 1, 1, 2000000)
ON DUPLICATE KEY UPDATE montant_applique=VALUES(montant_applique);

-- Statut facture client -> PARTIELLEMENT_PAYEE
UPDATE facture_client SET statut = 'PARTIELLEMENT_PAYEE' WHERE id = 1;

-- Second encaissement : solde 1 600 000
INSERT INTO encaissement (id, client_id, montant, mode_paiement, reference, date_encaissement, utilisateur_id) VALUES
(2, 1, 1600000, 'VIREMENT', 'VIR-CLT-2026-002', '2026-02-25', 7)
ON DUPLICATE KEY UPDATE montant=VALUES(montant), mode_paiement=VALUES(mode_paiement), reference=VALUES(reference), date_encaissement=VALUES(date_encaissement), utilisateur_id=VALUES(utilisateur_id);

INSERT INTO encaissement_affectation (id, encaissement_id, facture_client_id, montant_applique) VALUES
(2, 2, 1, 1600000)
ON DUPLICATE KEY UPDATE montant_applique=VALUES(montant_applique);

UPDATE facture_client SET statut = 'PAYEE' WHERE id = 1;