-- ============================================================
-- SIRH « TalentFlow » — Données de démonstration : Achats
-- Fichier : base/data2_achats.sql
-- ============================================================

USE rh;

-- ============================================================
-- DEMANDES D'ACHAT (Scénario de test Module 1-4)
-- ============================================================

-- DA 1 : 100 unités, stock 0 -> 3 offres (test Module 4)
INSERT INTO demande_achat (id, utilisateur_id, departement_id, justification, urgence, date_souhaitee, statut_id, montant_estime, centre_cout, statut_achat) VALUES
(1, 4, 3, 'Besoin de 100 ramettes papier A4 pour l\'équipe IT', 0, '2026-02-15', 2, 350000, 'achat', 'EN_ATTENTE_STOCK')
ON DUPLICATE KEY UPDATE justification=VALUES(justification), urgence=VALUES(urgence), date_souhaitee=VALUES(date_souhaitee), statut_id=VALUES(statut_id), montant_estime=VALUES(montant_estime), centre_cout=VALUES(centre_cout), statut_achat=VALUES(statut_achat);

INSERT INTO demande_achat_ligne (id, demande_achat_id, article_id, quantite, qte_stock_couverte, qte_a_acheter, stock_disponible, statut_ligne) VALUES
(1, 1, 1, 100, 0, 100, 0, 'A_ACHETER')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), qte_stock_couverte=VALUES(qte_stock_couverte), qte_a_acheter=VALUES(qte_a_acheter), stock_disponible=VALUES(stock_disponible), statut_ligne=VALUES(statut_ligne);

-- DA 2 : Urgent - 50 PC Portables
INSERT INTO demande_achat (id, utilisateur_id, departement_id, justification, urgence, date_souhaitee, statut_id, montant_estime, centre_cout, statut_achat) VALUES
(2, 4, 7, 'Remplacement 50 PC portables obsolètes - URGENT', 1, '2026-02-01', 2, 42500000, 'achat', 'EN_ATTENTE_STOCK')
ON DUPLICATE KEY UPDATE justification=VALUES(justification), urgence=VALUES(urgence), date_souhaitee=VALUES(date_souhaitee), statut_id=VALUES(statut_id), montant_estime=VALUES(montant_estime), centre_cout=VALUES(centre_cout), statut_achat=VALUES(statut_achat);

INSERT INTO demande_achat_ligne (id, demande_achat_id, article_id, quantite, qte_stock_couverte, qte_a_acheter, stock_disponible, statut_ligne) VALUES
(2, 2, 4, 50, 0, 50, 0, 'A_ACHETER')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), qte_stock_couverte=VALUES(qte_stock_couverte), qte_a_acheter=VALUES(qte_a_acheter), stock_disponible=VALUES(stock_disponible), statut_ligne=VALUES(statut_ligne);

-- DA 3 : Couverte par stock (test Module 7)
INSERT INTO demande_achat (id, utilisateur_id, departement_id, justification, urgence, date_souhaitee, statut_id, montant_estime, centre_cout, statut_achat) VALUES
(3, 4, 7, 'Besoin 10 stylos bleus - déjà en stock', 0, '2026-02-20', 6, 20000, 'achat', 'SATISFAITE_PAR_STOCK')
ON DUPLICATE KEY UPDATE justification=VALUES(justification), urgence=VALUES(urgence), date_souhaitee=VALUES(date_souhaitee), statut_id=VALUES(statut_id), montant_estime=VALUES(montant_estime), centre_cout=VALUES(centre_cout), statut_achat=VALUES(statut_achat);

INSERT INTO demande_achat_ligne (id, demande_achat_id, article_id, quantite, qte_stock_couverte, qte_a_acheter, stock_disponible, statut_ligne) VALUES
(3, 3, 2, 10, 10, 0, 100, 'SATISFAITE_STOCK')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), qte_stock_couverte=VALUES(qte_stock_couverte), qte_a_acheter=VALUES(qte_a_acheter), stock_disponible=VALUES(stock_disponible), statut_ligne=VALUES(statut_ligne);

-- DA 4 : Achat partiel (stock partiel)
INSERT INTO demande_achat (id, utilisateur_id, departement_id, justification, urgence, date_souhaitee, statut_id, montant_estime, centre_cout, statut_achat) VALUES
(4, 4, 7, 'Besoin 15 écrans - 10 en stock', 0, '2026-03-01', 2, 2700000, 'achat', 'ACHAT_PARTIEL')
ON DUPLICATE KEY UPDATE justification=VALUES(justification), urgence=VALUES(urgence), date_souhaitee=VALUES(date_souhaitee), statut_id=VALUES(statut_id), montant_estime=VALUES(montant_estime), centre_cout=VALUES(centre_cout), statut_achat=VALUES(statut_achat);

INSERT INTO demande_achat_ligne (id, demande_achat_id, article_id, quantite, qte_stock_couverte, qte_a_acheter, stock_disponible, statut_ligne) VALUES
(4, 4, 5, 15, 10, 5, 10, 'ACHAT_PARTIEL')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), qte_stock_couverte=VALUES(qte_stock_couverte), qte_a_acheter=VALUES(qte_a_acheter), stock_disponible=VALUES(stock_disponible), statut_ligne=VALUES(statut_ligne);

-- ============================================================
-- CONSULTATIONS ET OFFRES (Module 4 - Test Scénario 1)
-- ============================================================

-- Consultation pour DA 1 (100 ramettes, montant 350 000 > seuil 100 000 -> 3 offres min)
INSERT INTO consultation (id, demande_achat_id, statut, date_debut, commentaire) VALUES
(1, 1, 'TERMINE', '2026-01-15 09:00:00', 'Consultation pour 100 ramettes A4 - montant 350 000 Ar > seuil')
ON DUPLICATE KEY UPDATE statut=VALUES(statut), date_debut=VALUES(date_debut), commentaire=VALUES(commentaire);

-- Offre A : 10 000 Ar/ramette, délai 2j, paiement 30j (TOTAL = 1 000 000)
INSERT INTO offre_fournisseur (id, consultation_id, fournisseur_id, delai_livraison, delai_paiement, conditions, qualite, statut, score_comparatif) VALUES
(1, 1, 2, 2, 30, 'Livraison express possible', 'STANDARD', 'ANALYSE', 85.50)
ON DUPLICATE KEY UPDATE delai_livraison=VALUES(delai_livraison), delai_paiement=VALUES(delai_paiement), statut=VALUES(statut), score_comparatif=VALUES(score_comparatif);

INSERT INTO offre_ligne (id, offre_id, article_id, da_ligne_id, prix_unitaire, quantite_offre, remise_pourcent) VALUES
(1, 1, 1, 1, 10000, 100, 0)
ON DUPLICATE KEY UPDATE prix_unitaire=VALUES(prix_unitaire), quantite_offre=VALUES(quantite_offre);

-- Offre B : 9 500 Ar/ramette, délai 10j, paiement 15j (TOTAL = 950 000) - MOINS CHER mais plus LENT
INSERT INTO offre_fournisseur (id, consultation_id, fournisseur_id, delai_livraison, delai_paiement, conditions, qualite, statut, score_comparatif) VALUES
(2, 1, 1, 10, 15, 'Paiement à 15j seulement', 'STANDARD', 'ANALYSE', 92.00)
ON DUPLICATE KEY UPDATE delai_livraison=VALUES(delai_livraison), delai_paiement=VALUES(delai_paiement), statut=VALUES(statut), score_comparatif=VALUES(score_comparatif);

INSERT INTO offre_ligne (id, offre_id, article_id, da_ligne_id, prix_unitaire, quantite_offre, remise_pourcent) VALUES
(2, 2, 1, 1, 9500, 100, 0)
ON DUPLICATE KEY UPDATE prix_unitaire=VALUES(prix_unitaire), quantite_offre=VALUES(quantite_offre);

-- Offre C : 9 800 Ar/ramette, délai 5j, paiement 30j (TOTAL = 980 000)
INSERT INTO offre_fournisseur (id, consultation_id, fournisseur_id, delai_livraison, delai_paiement, conditions, qualite, statut, score_comparatif) VALUES
(3, 1, 4, 5, 30, 'Qualité premium', 'SUP', 'ANALYSE', 78.00)
ON DUPLICATE KEY UPDATE delai_livraison=VALUES(delai_livraison), delai_paiement=VALUES(delai_paiement), statut=VALUES(statut), score_comparatif=VALUES(score_comparatif);

INSERT INTO offre_ligne (id, offre_id, article_id, da_ligne_id, prix_unitaire, quantite_offre, remise_pourcent) VALUES
(3, 3, 1, 1, 9800, 100, 0)
ON DUPLICATE KEY UPDATE prix_unitaire=VALUES(prix_unitaire), quantite_offre=VALUES(quantite_offre);

-- Choix fournisseur : Offre B retenue (moins cher en mode normal)
INSERT INTO choix_fournisseur (id, demande_achat_id, offre_id, motif, avantages, inconvenients, choisi_par, statut) VALUES
(1, 1, 2, 'Prix le plus bas (9 500 Ar) avec écart 5% > 1% seuil', 'Prix le plus bas ; économie 50 000 Ar', 'Délai plus long (10j vs 2j)', 3, 'VALIDEE')
ON DUPLICATE KEY UPDATE motif=VALUES(motif), avantages=VALUES(avantages), inconvenients=VALUES(inconvenients), statut=VALUES(statut);

-- Circuit validation choix fournisseur
INSERT INTO choix_fournisseur_validation (choix_id, ordre, role_approbateur, valideur_id, decision, poids, date_decision, commentaire) VALUES
(1, 1, 'demandeur', 4, 'APPROUVE', 1, '2026-01-20 10:00:00', 'Demandeur valide son besoin'),
(1, 2, 'chef_hierarchique', 3, 'APPROUVE', 1, '2026-01-20 10:30:00', 'Validé par manager IT'),
(1, 3, 'finance', 7, 'APPROUVE', 1, '2026-01-20 11:00:00', 'Budget disponible'),
(1, 4, 'dg', 1, 'APPROUVE', 1, '2026-01-20 14:00:00', 'Choix validé par DG')
ON DUPLICATE KEY UPDATE decision=VALUES(decision), date_decision=VALUES(date_decision), commentaire=VALUES(commentaire);

-- Consultation pour DA 2 (URGENT - 50 PC, 42.5M > seuil)
INSERT INTO consultation (id, demande_achat_id, statut, date_debut, commentaire) VALUES
(2, 2, 'TERMINE', '2026-01-20 09:00:00', 'Consultation URGENTE 50 PC - montant 42.5M > seuil')
ON DUPLICATE KEY UPDATE statut=VALUES(statut), date_debut=VALUES(date_debut), commentaire=VALUES(commentaire);

-- Offre A : 850 000 Ar/PC, délai 2j (TOTAL = 42 500 000)
INSERT INTO offre_fournisseur (id, consultation_id, fournisseur_id, delai_livraison, delai_paiement, conditions, qualite, statut) VALUES
(4, 2, 3, 2, 30, 'Livraison express 48h', 'PREMIUM', 'ANALYSE')
ON DUPLICATE KEY UPDATE delai_livraison=VALUES(delai_livraison), delai_paiement=VALUES(delai_paiement), statut=VALUES(statut);

INSERT INTO offre_ligne (id, offre_id, article_id, da_ligne_id, prix_unitaire, quantite_offre, remise_pourcent) VALUES
(4, 4, 4, 2, 850000, 50, 0)
ON DUPLICATE KEY UPDATE prix_unitaire=VALUES(prix_unitaire), quantite_offre=VALUES(quantite_offre);

-- Offre B : 800 000 Ar/PC, délai 10j (TOTAL = 40 000 000) - MOINS CHER mais PLUS LENT
INSERT INTO offre_fournisseur (id, consultation_id, fournisseur_id, delai_livraison, delai_paiement, conditions, qualite, statut) VALUES
(5, 2, 4, 10, 30, 'Paiement 30j', 'STANDARD', 'ANALYSE')
ON DUPLICATE KEY UPDATE delai_livraison=VALUES(delai_livraison), delai_paiement=VALUES(delai_paiement), statut=VALUES(statut);

INSERT INTO offre_ligne (id, offre_id, article_id, da_ligne_id, prix_unitaire, quantite_offre, remise_pourcent) VALUES
(5, 5, 4, 2, 800000, 50, 0)
ON DUPLICATE KEY UPDATE prix_unitaire=VALUES(prix_unitaire), quantite_offre=VALUES(quantite_offre);

-- Choix fournisseur DA 2 : Offre A retenue (URGENT -> délai prioritaire)
INSERT INTO choix_fournisseur (id, demande_achat_id, offre_id, motif, avantages, inconvenients, choisi_par, statut) VALUES
(2, 2, 4, 'Mode URGENT : délai 2j prioritaire sur prix', 'Livraison 2j vs 10j ; conforme urgence', 'Prix plus élevé 50 000 Ar/PC', 3, 'VALIDEE')
ON DUPLICATE KEY UPDATE motif=VALUES(motif), avantages=VALUES(avantages), inconvenients=VALUES(inconvenients), statut=VALUES(statut);

INSERT INTO choix_fournisseur_validation (choix_id, ordre, role_approbateur, valideur_id, decision, poids, date_decision, commentaire) VALUES
(2, 1, 'demandeur', 4, 'APPROUVE', 2, '2026-01-22 10:00:00', 'Urgent validé par demandeur'),
(2, 2, 'chef_hierarchique', 3, 'APPROUVE', 1, '2026-01-22 10:30:00', 'Urgence confirmée'),
(2, 3, 'finance', 7, 'APPROUVE', 2, '2026-01-22 11:00:00', 'Budget urgence disponible'),
(2, 4, 'dg', 1, 'APPROUVE', 1, '2026-01-22 14:00:00', 'Urgence validée DG')
ON DUPLICATE KEY UPDATE decision=VALUES(decision), date_decision=VALUES(date_decision), commentaire=VALUES(commentaire);

-- ============================================================
-- BONS DE COMMANDE (Module 5)
-- ============================================================

-- BC pour DA 1 (choix 1 - Offre B : 9 500 Ar/ramette)
INSERT INTO bon_commande (id, demande_achat_id, fournisseur_id, reference, date_creation, date_validation, valide_par, montant_ht, montant_tva, montant_ttc, statut, engagement_budgetaire, delai_livraison, delai_paiement, conditions_paiement) VALUES
(1, 1, 1, 'BC-2026-0001', '2026-01-25 10:00:00', '2026-01-25 14:00:00', 7, 950000, 190000, 1140000, 'Validé', 1, 10, 15, 'Paiement à 15 jours')
ON DUPLICATE KEY UPDATE reference=VALUES(reference), date_creation=VALUES(date_creation), date_validation=VALUES(date_validation), valide_par=VALUES(valide_par), montant_ht=VALUES(montant_ht), montant_tva=VALUES(montant_tva), montant_ttc=VALUES(montant_ttc), statut=VALUES(statut), engagement_budgetaire=VALUES(engagement_budgetaire), delai_livraison=VALUES(delai_livraison), delai_paiement=VALUES(delai_paiement), conditions_paiement=VALUES(conditions_paiement);

INSERT INTO bon_commande_ligne (id, bon_commande_id, article_id, da_ligne_id, quantite_commandee, prix_unitaire, taux_tva_fige, remise_pourcent) VALUES
(1, 1, 1, 1, 100, 9500, 20.00, 0)
ON DUPLICATE KEY UPDATE quantite_commandee=VALUES(quantite_commandee), prix_unitaire=VALUES(prix_unitaire), taux_tva_fige=VALUES(taux_tva_fige), remise_pourcent=VALUES(remise_pourcent);

-- Engagement budgétaire pour BC 1
INSERT INTO engagement_budgetaire (bon_commande_id, demande_achat_id, departement_id, montant_engage, montant_restant, annee) VALUES
(1, 1, 1, 1140000, 98600000, 2026)
ON DUPLICATE KEY UPDATE montant_engage=VALUES(montant_engage), montant_restant=VALUES(montant_restant);

-- BC pour DA 2 (choix 2 - Offre A : 850 000 Ar/PC, URGENT)
INSERT INTO bon_commande (id, demande_achat_id, fournisseur_id, reference, date_creation, date_validation, valide_par, montant_ht, montant_tva, montant_ttc, statut, engagement_budgetaire, delai_livraison, delai_paiement, conditions_paiement) VALUES
(2, 2, 3, 'BC-2026-0002', '2026-01-25 11:00:00', '2026-01-25 15:00:00', 7, 42500000, 8500000, 51000000, 'Validé', 1, 2, 30, 'Paiement 30j - Livraison express 48h')
ON DUPLICATE KEY UPDATE reference=VALUES(reference), date_creation=VALUES(date_creation), date_validation=VALUES(date_validation), valide_par=VALUES(valide_par), montant_ht=VALUES(montant_ht), montant_tva=VALUES(montant_tva), montant_ttc=VALUES(montant_ttc), statut=VALUES(statut), engagement_budgetaire=VALUES(engagement_budgetaire), delai_livraison=VALUES(delai_livraison), delai_paiement=VALUES(delai_paiement), conditions_paiement=VALUES(conditions_paiement);

INSERT INTO bon_commande_ligne (id, bon_commande_id, article_id, da_ligne_id, quantite_commandee, prix_unitaire, taux_tva_fige, remise_pourcent) VALUES
(2, 2, 4, 2, 50, 850000, 20.00, 0)
ON DUPLICATE KEY UPDATE quantite_commandee=VALUES(quantite_commandee), prix_unitaire=VALUES(prix_unitaire), taux_tva_fige=VALUES(taux_tva_fige), remise_pourcent=VALUES(remise_pourcent);

INSERT INTO engagement_budgetaire (bon_commande_id, demande_achat_id, departement_id, montant_engage, montant_restant, annee) VALUES
(2, 2, 3, 51000000, 149000000, 2026)
ON DUPLICATE KEY UPDATE montant_engage=VALUES(montant_engage), montant_restant=VALUES(montant_restant);

-- BC pour DA 4 (achat partiel - 5 écrans à acheter)
INSERT INTO bon_commande (id, demande_achat_id, fournisseur_id, reference, date_creation, date_validation, valide_par, montant_ht, montant_tva, montant_ttc, statut, engagement_budgetaire, delai_livraison, delai_paiement) VALUES
(3, 4, 4, 'BC-2026-0003', '2026-02-01 10:00:00', '2026-02-01 14:00:00', 7, 900000, 180000, 1080000, 'Validé', 1, 15, 30)
ON DUPLICATE KEY UPDATE reference=VALUES(reference), date_creation=VALUES(date_creation), date_validation=VALUES(date_validation), valide_par=VALUES(valide_par), montant_ht=VALUES(montant_ht), montant_tva=VALUES(montant_tva), montant_ttc=VALUES(montant_ttc), statut=VALUES(statut), engagement_budgetaire=VALUES(engagement_budgetaire), delai_livraison=VALUES(delai_livraison), delai_paiement=VALUES(delai_paiement);

INSERT INTO bon_commande_ligne (id, bon_commande_id, article_id, da_ligne_id, quantite_commandee, prix_unitaire, taux_tva_fige, remise_pourcent) VALUES
(3, 3, 5, 4, 5, 180000, 20.00, 0)
ON DUPLICATE KEY UPDATE quantite_commandee=VALUES(quantite_commandee), prix_unitaire=VALUES(prix_unitaire), taux_tva_fige=VALUES(taux_tva_fige), remise_pourcent=VALUES(remise_pourcent);

INSERT INTO engagement_budgetaire (bon_commande_id, demande_achat_id, departement_id, montant_engage, montant_restant, annee) VALUES
(3, 4, 3, 1080000, 198920000, 2026)
ON DUPLICATE KEY UPDATE montant_engage=VALUES(montant_engage), montant_restant=VALUES(montant_restant);

-- ============================================================
-- RÉCEPTIONS PARTIELLES (Module 6 - Test Scénario 3)
-- ============================================================

-- Réception 1 pour BC 1 : 60 reçus, 55 acceptés, 5 refusés
INSERT INTO reception (id, bon_commande_id, numero_bl_fournisseur, date_reception, utilisateur_id, statut, commentaire_reception) VALUES
(1, 1, 'BL-2026-001', '2026-02-10 10:00:00', 6, 'PBM', '5 ramettes abîmées (coins cornés) - refusées')
ON DUPLICATE KEY UPDATE numero_bl_fournisseur=VALUES(numero_bl_fournisseur), date_reception=VALUES(date_reception), utilisateur_id=VALUES(utilisateur_id), statut=VALUES(statut), commentaire_reception=VALUES(commentaire_reception);

INSERT INTO reception_ligne (id, reception_id, bon_commande_ligne_id, quantite_recue, quantite_acceptee, quantite_refusee, motif_refus) VALUES
(1, 1, 1, 60, 55, 5, 'Coins cornés - qualité insuffisante')
ON DUPLICATE KEY UPDATE quantite_recue=VALUES(quantite_recue), quantite_acceptee=VALUES(quantite_acceptee), quantite_refusee=VALUES(quantite_refusee), motif_refus=VALUES(motif_refus);

-- Mouvements de stock pour réception 1 (gérés par StockService automatiquement)
-- 55 Entrée (DISPONIBLE) + 5 Ajustement négatif (QUARANTAINE)

-- Réception 2 pour BC 1 (complément) : 40 reçus, 40 acceptés
INSERT INTO reception (id, bon_commande_id, numero_bl_fournisseur, date_reception, utilisateur_id, statut, commentaire_reception) VALUES
(2, 1, 'BL-2026-002', '2026-02-20 10:00:00', 6, 'CONFORME', 'Complément livraison - 40 ramettes conformes')
ON DUPLICATE KEY UPDATE numero_bl_fournisseur=VALUES(numero_bl_fournisseur), date_reception=VALUES(date_reception), utilisateur_id=VALUES(utilisateur_id), statut=VALUES(statut), commentaire_reception=VALUES(commentaire_reception);

INSERT INTO reception_ligne (id, reception_id, bon_commande_ligne_id, quantite_recue, quantite_acceptee, quantite_refusee, motif_refus) VALUES
(2, 2, 1, 40, 40, 0, NULL)
ON DUPLICATE KEY UPDATE quantite_recue=VALUES(quantite_recue), quantite_acceptee=VALUES(quantite_acceptee), quantite_refusee=VALUES(quantite_refusee), motif_refus=VALUES(motif_refus);

-- Réception pour BC 2 (PC Urgent) : 50 reçus, tous conformes
INSERT INTO reception (id, bon_commande_id, numero_bl_fournisseur, date_reception, utilisateur_id, statut, commentaire_reception) VALUES
(3, 2, 'BL-2026-003', '2026-01-27 10:00:00', 6, 'CONFORME', '50 PC livrés conformes - livraison express 48h respectée')
ON DUPLICATE KEY UPDATE numero_bl_fournisseur=VALUES(numero_bl_fournisseur), date_reception=VALUES(date_reception), utilisateur_id=VALUES(utilisateur_id), statut=VALUES(statut), commentaire_reception=VALUES(commentaire_reception);

INSERT INTO reception_ligne (id, reception_id, bon_commande_ligne_id, quantite_recue, quantite_acceptee, quantite_refusee, motif_refus) VALUES
(3, 3, 2, 50, 50, 0, NULL)
ON DUPLICATE KEY UPDATE quantite_recue=VALUES(quantite_recue), quantite_acceptee=VALUES(quantite_acceptee), quantite_refusee=VALUES(quantite_refusee), motif_refus=VALUES(motif_refus);

-- Réception pour BC 3 (5 écrans)
INSERT INTO reception (id, bon_commande_id, numero_bl_fournisseur, date_reception, utilisateur_id, statut, commentaire_reception) VALUES
(4, 3, 'BL-2026-004', '2026-02-15 10:00:00', 6, 'CONFORME', '5 écrans livrés conformes')
ON DUPLICATE KEY UPDATE numero_bl_fournisseur=VALUES(numero_bl_fournisseur), date_reception=VALUES(date_reception), utilisateur_id=VALUES(utilisateur_id), statut=VALUES(statut), commentaire_reception=VALUES(commentaire_reception);

INSERT INTO reception_ligne (id, reception_id, bon_commande_ligne_id, quantite_recue, quantite_acceptee, quantite_refusee, motif_refus) VALUES
(4, 4, 3, 5, 5, 0, NULL)
ON DUPLICATE KEY UPDATE quantite_recue=VALUES(quantite_recue), quantite_acceptee=VALUES(quantite_acceptee), quantite_refusee=VALUES(quantite_refusee), motif_refus=VALUES(motif_refus);

-- ============================================================
-- RÉCLAMATIONS ET RETOURS (Test Scénario 4)
-- ============================================================

-- Réclamation pour les 5 ramettes refusées (réception 1, ligne 1)
INSERT INTO reclamation (id, bc_id, bc_ligne_id, reception_ligne_id, type, commentaire, statut, motif_retour_fournisseur) VALUES
(1, 1, 1, 1, 'MALA_QUALITE', '5 ramettes avec coins cornés - papier inutilisable pour imprimante', 'OUVERTE', 'Demande remplacement 5 ramettes')
ON DUPLICATE KEY UPDATE type=VALUES(type), commentaire=VALUES(commentaire), statut=VALUES(statut), motif_retour_fournisseur=VALUES(motif_retour_fournisseur);

-- Bon de retour pour réclamation 1
INSERT INTO retour_fournisseur (id, reclamation_id, reception_ligne_id, date_retour, motif_retour, statut, avoir_id) VALUES
(1, 1, 1, '2026-02-15 10:00:00', 'Retour 5 ramettes abîmées - remplacement demandé', 'EN_COURS', NULL)
ON DUPLICATE KEY UPDATE date_retour=VALUES(date_retour), motif_retour=VALUES(motif_retour), statut=VALUES(statut), avoir_id=VALUES(avoir_id);

INSERT INTO retour_fournisseur_ligne (id, retour_id, article_id, quantite_retournee, motif_etat, etat_final) VALUES
(1, 1, 1, 5, 'Coins cornés - papier inutilisable', 'DECHET')
ON DUPLICATE KEY UPDATE quantite_retournee=VALUES(quantite_retournee), motif_etat=VALUES(motif_etat), etat_final=VALUES(etat_final);

-- Mouvement de stock pour retour (sortie depuis quarantaine)
-- StockService.retourFournisseur() génère mouvement Sortie depuis lot QUARANTaine

-- ============================================================
-- STOCK INITIAL (pour tests)
-- ============================================================

-- Stock initial pour tests (lot disponible)
INSERT INTO stock_lot (id, article_id, magasin_id, numero_lot, statut, quantite, date_entree) VALUES
(1, 1, 1, 'LOT-RAM-2026-001', 'DISPONIBLE', 200, '2026-01-01'),  -- 200 ramettes papier
(2, 2, 1, 'LOT-STYLO-2026-001', 'DISPONIBLE', 500, '2026-01-01'),  -- 500 stylos
(3, 5, 1, 'LOT-ECRAN-2026-001', 'DISPONIBLE', 20, '2026-01-01'),   -- 20 écrans
(4, 4, 1, 'LOT-PC-2026-001', 'DISPONIBLE', 30, '2026-01-01'),       -- 30 PC
(5, 1, 1, 'LOT-QUAR-2026-001', 'QUARANTaine', 5, '2026-02-10'),     -- 5 ramettes en quarantaine (refusées réception 1)
(6, 4, 1, 'LOT-PC-2026-002', 'DISPONIBLE', 50, '2026-01-27'),       -- 50 PC reçus conformes
(5, 5, 1, 'LOT-ECRAN-2026-002', 'DISPONIBLE', 15, '2026-02-15')     -- 15 écrans reçus
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), statut=VALUES(statut), date_entree=VALUES(date_entree);

-- Réservations pour DA 4 (10 écrans réservés sur 15 dispo)
INSERT INTO reservation_stock (id, stock_lot_id, demande_achat_ligne_id, quantite_reservee, date_reservation, utilisateur_id, statut) VALUES
(1, 3, 4, 10, '2026-02-01 10:00:00', 5, 'ACTIVE')
ON DUPLICATE KEY UPDATE quantite_reservee=VALUES(quantite_reservee), statut=VALUES(statut);

-- Historique statuts DA
INSERT INTO historique_da (demande_achat_id, ancien_statut, nouveau_statut, changement_par, motif_code, commentaire) VALUES
(1, 'Brouillon', 'Soumis', 4, 'soumission', 'DA soumise pour validation'),
(1, 'Soumis', 'En attente validation N1', 3, 'validation_n1', 'En attente validation manager IT'),
(1, 'En attente validation N1', 'En attente validation N2', 3, 'validation_n2', 'Validé par manager IT'),
(1, 'En attente validation N2', 'Approuvé', 7, 'validation_finance', 'Budget validé par finance'),
(1, 'Approuvé', 'En attente stock', 5, 'verif_stock', 'Vérification stock magasinier'),
(1, 'En attente stock', 'En attente consultation', 5, 'consultation', 'Stock insuffisant - consultation lancée'),
(1, 'En attente consultation', 'Choix en validation', 3, 'choix_fournisseur', 'Offre B retenue'),
(1, 'Choix en validation', 'Choix validé', 1, 'validation_dg', 'DG valide choix fournisseur'),
(1, 'Choix validé', 'BC Brouillon', 3, 'bc_cree', 'BC créé par acheteur'),
(1, 'BC Brouillon', 'BC Approuvé', 7, 'validation_finance_bc', 'Engagement budgétaire validé'),
(1, 'BC Approuvé', 'BC Envoyé', 3, 'bc_envoye', 'BC envoyé au fournisseur'),
(1, 'BC Envoyé', 'Reçu partiel', 6, 'reception_partielle', 'Réception 1 : 60 reçus, 55 acceptés, 5 refusés'),
(1, 'Reçu partiel', 'Reçu partiel', 6, 'reception_complement', 'Réception 2 : 40 reçus, 40 acceptés'),
(1, 'Reçu partiel', 'Reçu', 6, 'reception_complete', 'Réception complète - BC clôturé')
ON DUPLICATE KEY UPDATE ancien_statut=VALUES(ancien_statut), nouveau_statut=VALUES(nouveau_statut), changement_par=VALUES(changement_par), motif_code=VALUES(motif_code), commentaire=VALUES(commentaire);