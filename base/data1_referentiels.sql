-- ============================================================
-- SIRH « TalentFlow » — Données de démonstration : Référentiels
-- Fichier : base/data1_referentiels.sql
-- ============================================================

USE rh;

-- ============================================================
-- 1. RÔLES
-- ============================================================
INSERT INTO role (id, libelle, description) VALUES
(1, 'dg', 'Direction générale — tous les droits'),
(2, 'rh', 'Ressources humaines — gestion RH'),
(3, 'manager', 'Manager d\'équipe — validation équipe'),
(4, 'employe', 'Employé — ses propres données'),
(5, 'acheteur', 'Acheteur — service achats'),
(6, 'magasinier', 'Magasinier — stock, réceptions, inventaires'),
(7, 'finance', 'Finance — validation, paiements, factures'),
(8, 'commercial', 'Commercial — ventes, clients, devis')
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle), description=VALUES(description);

-- ============================================================
-- 2. DÉPARTEMENTS
-- ============================================================
INSERT INTO departement (id, code, libelle, description) VALUES
(1, 'DIR', 'Direction générale', 'Direction et pilotage de l\'entreprise'),
(2, 'RH', 'Ressources humaines', 'Recrutement, paie, administration personnel'),
(3, 'ACH', 'Achats', 'Service achats et approvisionnements'),
(4, 'STK', 'Stock/Logistique', 'Gestion stock, réceptions, expéditions'),
(5, 'FIN', 'Finance', 'Comptabilité, trésorerie, facturation'),
(6, 'COM', 'Commercial', 'Ventes, clients, devis'),
(7, 'IT', 'Informatique', 'Développement, infrastructure, support')
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle), description=VALUES(description);

-- ============================================================
-- 3. POSTES
-- ============================================================
INSERT INTO poste (id, departement_id, libelle, salaire_base, salaire_max) VALUES
(1, 1, 'Directeur général', 5000000, 8000000),
(2, 2, 'Responsable RH', 1500000, 2500000),
(3, 2, 'Assistant RH', 600000, 900000),
(4, 3, 'Acheteur senior', 1200000, 2000000),
(5, 3, 'Acheteur junior', 700000, 1200000),
(6, 4, 'Responsable stock', 1000000, 1800000),
(7, 4, 'Magasinier', 500000, 900000),
(8, 5, 'Responsable finance', 1800000, 3000000),
(9, 5, 'Comptable fournisseurs', 800000, 1500000),
(10, 6, 'Commercial senior', 1000000, 2000000),
(11, 6, 'Commercial junior', 600000, 1200000),
(12, 7, 'Admin système', 1000000, 1800000)
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle), salaire_base=VALUES(salaire_base), salaire_max=VALUES(salaire_max);

-- ============================================================
-- 4. BUDGETS PAR DÉPARTEMENT ET ANNÉE
-- ============================================================
INSERT INTO budget_departement (departement_id, annee, type, montant_annuel) VALUES
(1, 2026, 'rh', 50000000),
(1, 2026, 'achat', 10000000),
(2, 2026, 'rh', 30000000),
(2, 2026, 'achat', 5000000),
(3, 2026, 'rh', 50000000),
(3, 2026, 'achat', 200000000),
(4, 2026, 'rh', 20000000),
(4, 2026, 'achat', 5000000),
(5, 2026, 'rh', 25000000),
(5, 2026, 'achat', 10000000),
(6, 2026, 'rh', 30000000),
(6, 2026, 'achat', 5000000)
ON DUPLICATE KEY UPDATE montant_annuel=VALUES(montant_annuel);

-- ============================================================
-- 5. ARTICLES / PRODUITS
-- ============================================================
INSERT INTO article (id, code, libelle, type, unite_mesure, seuil_mini, prix_reference, actif) VALUES
(1, 'RAM-A4-500', 'Ramette papier A4 500 feuilles', 'consommable', 'Ramette', 20, 3500, 1),
(2, 'STYLO-BLEU', 'Stylo bille bleu', 'consommable', 'Unité', 100, 200, 1),
(3, 'CLASS-A4', 'Classeur A4', 'consommable', 'Unité', 30, 1200, 1),
(4, 'PC-PORT-15', 'PC Portable 15" i5/8Go/256Go', 'produit_fini', 'Unité', 5, 850000, 1),
(5, 'ECRAN-24', 'Écran 24" Full HD', 'produit_fini', 'Unité', 10, 180000, 1),
(6, 'CLAV-SOURIS', 'Kit clavier/souris sans fil', 'consommable', 'Kit', 20, 45000, 1),
(7, 'DISQUE-SSD', 'Disque SSD 500Go', 'produit_fini', 'Unité', 10, 65000, 1),
(8, 'RAM-8GO', 'Mémoire RAM DDR4 8Go', 'produit_fini', 'Unité', 10, 45000, 1),
(9, 'ONDULEUR', 'Onduleur 1000VA', 'produit_fini', 'Unité', 5, 250000, 1),
(10, 'CABLE-HDMI', 'Câble HDMI 2m', 'consommable', 'Unité', 50, 8000, 1),
(11, 'PAPIER-A3', 'Papier A3 500 feuilles', 'consommable', 'Ramette', 10, 5500, 1),
(12, 'CARTE-VISITE', 'Cartes de visite 500 ex', 'consommable', 'Boîte', 20, 15000, 1),
(13, 'ENVELOPE-C4', 'Enveloppes C4 100 ex', 'consommable', 'Boîte', 30, 8000, 1),
(14, 'TAMBOUR', 'Tambour imprimante', 'consommable', 'Unité', 5, 85000, 1),
(15, 'TONER-NOIR', 'Toner noir compatible', 'consommable', 'Unité', 10, 45000, 1)
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle), prix_reference=VALUES(prix_reference), seuil_mini=VALUES(seuil_mini);

-- ============================================================
-- 6. MAGASINS
-- ============================================================
INSERT INTO magasin (id, code, libelle, emplacement, actif) VALUES
(1, 'MAG-PRINC', 'Magasin Principal', 'Bâtiment A - Rez-de-chaussée', 1),
(2, 'MAG-SEC', 'Magasin Secondaire', 'Bâtiment B - Étage 1', 1),
(3, 'MAG-RETOUR', 'Magasin Retours/Quarantaine', 'Bâtiment A - Sous-sol', 1)
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle), emplacement=VALUES(emplacement), actif=VALUES(actif);

-- ============================================================
-- 7. FOURNISSEURS
-- ============================================================
INSERT INTO fournisseur (id, nom, contact, email, telephone, adresse, delai_paiement_jours, actif) VALUES
(1, 'BUREAUMATIK', 'Jean RAKOTO', 'contact@bureautik.mg', '034 12 345 67', 'Zone Industrielle Forello, Antananarivo', 30, 1),
(2, 'PAPETERIE MADA', 'Marie RASOA', 'achats@papeterie-mada.mg', '034 11 222 33', 'Lot II K 45, Antananarivo', 45, 1),
(3, 'INFORMATIQUE PRO', 'Paul RANDRIA', 'commercial@info-pro.mg', '032 99 88 77', 'Immeuble Galaxy, Andraharo', 30, 1),
(4, 'EQUIPEMENT BUREAU', 'Luc RABE', 'ventes@equip-bureau.mg', '033 44 55 66', 'Zone Franche, Toamasina', 60, 1),
(5, 'CONSOMMABLES EXPRESS', 'Sarah ANDRIA', 'commandes@conso-express.mg', '034 77 88 99', 'Ankorondrano, Antananarivo', 15, 1)
ON DUPLICATE KEY UPDATE nom=VALUES(nom), email=VALUES(email), delai_paiement_jours=VALUES(delai_paiement_jours), actif=VALUES(actif);

-- ============================================================
-- 8. CLIENTS
-- ============================================================
INSERT INTO client (id, nom, contact, email, telephone, adresse, ville, code_postal, pays, plafond_credit, conditions_paiement, actif) VALUES
(1, 'MINISTÈRE SANTÉ', 'Dr RAKOTO', 'achats@sante.gov.mg', '020 22 33 44', 'Anosy, Antananarivo', 'Antananarivo', '101', 'Madagascar', 50000000, '60 jours', 1),
(2, 'UNIVERSITÉ ANTANANARIVO', 'Pr. RASOA', 'achats@univ-antananarivo.mg', '020 22 55 66', 'Ankatso, Antananarivo', 'Antananarivo', '101', 'Madagascar', 30000000, '45 jours', 1),
(3, 'ENTREPRISE RAKOTO', 'M. RAKOTO', 'direction@rakoto.mg', '034 12 34 56', 'Zone Industrielle, Toamasina', 'Toamasina', '501', 'Madagascar', 10000000, '30 jours', 1),
(4, 'HÔPITAL BE', 'Dr. RANDRIA', 'achats@hopital-be.mg', '020 22 77 88', 'Analakely, Antananarivo', 'Antananarivo', '101', 'Madagascar', 20000000, '45 jours', 1),
(5, 'SOCIÉTÉ ANDRIA', 'Mme ANDRIA', 'gestion@andria.mg', '032 11 22 33', 'Ivandry, Antananarivo', 'Antananarivo', '101', 'Madagascar', 15000000, '30 jours', 1)
ON DUPLICATE KEY UPDATE nom=VALUES(nom), email=VALUES(email), plafond_credit=VALUES(plafond_credit), actif=VALUES(actif);

-- ============================================================
-- 9. TAUX TVA
-- ============================================================
INSERT INTO taux_tva (id, taux, date_debut, date_fin, actif) VALUES
(1, 20.00, '2020-01-01', NULL, 1)
ON DUPLICATE KEY UPDATE taux=VALUES(taux), date_fin=VALUES(date_fin), actif=VALUES(actif);

-- ============================================================
-- 10. SEUILS D'APPROBATION
-- ============================================================
INSERT INTO seuil_approbation (id, niveau, role_approver, montant_max, cumulatif, actif) VALUES
(1, 1, 'chef_hierarchique', 1000000, 0, 1),
(2, 2, 'finance', 5000000, 1, 1),
(3, 3, 'dg', 999999999, 1, 1)
ON DUPLICATE KEY UPDATE montant_max=VALUES(montant_max), cumulatif=VALUES(cumulatif), actif=VALUES(actif);

-- ============================================================
-- 11. SEUILS DE CONSULTATION
-- ============================================================
INSERT INTO seuil_consultation (id, document_type, montant_seuil, nb_min_offres, nb_max_offres, seuil_ecart_prix_pourcent, seuil_ecart_delai_jours, seuil_ecart_paiement_jours, actif) VALUES
(1, 'demande_achat', 100000, 3, 5, 1.00, 3, 5, 1)
ON DUPLICATE KEY UPDATE nb_min_offres=VALUES(nb_min_offres), nb_max_offres=VALUES(nb_max_offres), seuil_ecart_prix_pourcent=VALUES(seuil_ecart_prix_pourcent);

-- ============================================================
-- 12. TOLÉRANCES DE RAPPROCHEMENT
-- ============================================================
INSERT INTO tolerance_rapprochement (id, document_type, pourcent_prix, pourcent_quantite, actif) VALUES
(1, 'facture_fournisseur', 1.00, 0.00, 1),
(2, 'facture_client', 1.00, 0.00, 1)
ON DUPLICATE KEY UPDATE pourcent_prix=VALUES(pourcent_prix), pourcent_quantite=VALUES(pourcent_quantite), actif=VALUES(actif);

-- ============================================================
-- 13. MOTIFS D'ANNULATION
-- ============================================================
INSERT INTO motif_annulation (document_type, motif, code_court, actif) VALUES
('demande_achat', 'Montant supérieur au seuil DG', 'seuil_dg', 1),
('demande_achat', 'Insuffisance budgétaire', 'budget_insuffisant', 1),
('demande_achat', 'Demande non justifiée', 'non_justifie', 1),
('demande_achat', 'Produit en stock disponible', 'stock_disponible', 1)
ON DUPLICATE KEY UPDATE motif=VALUES(motif), actif=VALUES(actif);

-- ============================================================
-- 13. STATUTS DEMANDE ACHAT
-- ============================================================
INSERT INTO statut_da (id, libelle, ordre, couleur) VALUES
(1, 'Brouillon', 1, '#6c757d'),
(2, 'Soumis', 2, '#007bff'),
(3, 'En attente validation N1', 3, '#ffc107'),
(4, 'En attente validation N2', 4, '#fd7e14'),
(5, 'En attente validation N3 (DG)', 5, '#dc3545'),
(6, 'Approuvé', 6, '#28a745'),
(6, 'Rejeté', 7, '#dc3545'),
(7, 'Annulé', 8, '#6c757d'),
(8, 'En attente stock', 9, '#6f42c1'),
(9, 'À vérifier', 10, '#ffc107'),
(10, 'À confirmer', 11, '#fd7e14'),
(11, 'Attente magasinier', 12, '#6f42c1'),
(12, 'Satisfaite par stock', 13, '#28a745'),
(13, 'Achat partiel', 14, '#17a2b8'),
(14, 'À acheter', 15, '#007bff'),
(15, 'Commandé', 16, '#007bff'),
(16, 'En attente consultation', 17, '#ffc107'),
(17, 'Consultation en cours', 18, '#fd7e14'),
(18, 'Choix en validation', 19, '#dc3545'),
(19, 'Choix validé', 20, '#28a745'),
(20, 'BC Brouillon', 21, '#6c757d'),
(21, 'BC Approuvé', 22, '#007bff'),
(22, 'BC Envoyé', 23, '#17a2b8')
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle), ordre=VALUES(ordre), couleur=VALUES(couleur);

-- ============================================================
-- 14. SEEDS UTILISATEURS (Mots de passe : 1234 = $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi)
-- ============================================================
INSERT INTO utilisateur (id, nom, prenom, email, telephone, mdp, role_id, actif, manager_id, departement_id, poste_id) VALUES
-- DG
(1, 'Rakoto', 'Jean', 'dg@talentflow.mg', '034 00 00 001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1, NULL, 1, 1),
-- RH
(2, 'Rasoa', 'Marie', 'rh@talentflow.mg', '034 00 00 002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 1, 1, 2, 2),
-- Manager Achat
(3, 'Randria', 'Paul', 'acheteur@talentflow.mg', '034 00 00 003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 1, 1, 3, 4),
-- Employé IT
(4, 'Rabe', 'Luc', 'employe.it@talentflow.mg', '034 00 00 004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 4, 1, 3, 7, 12),
-- Acheteur
(5, 'Andria', 'Sarah', 'acheteur2@talentflow.mg', '034 00 00 005', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 5, 1, 3, 3, 5),
-- Magasinier
(6, 'Rakoto', 'Pierre', 'magasinier@talentflow.mg', '034 00 00 006', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 6, 1, 3, 4, 7),
-- Finance
(7, 'Rasoa', 'Hanta', 'finance@talentflow.mg', '034 00 00 007', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 7, 1, 1, 5, 8),
-- Commercial
(8, 'Rabe', 'Tiana', 'commercial@talentflow.mg', '034 00 00 008', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 8, 1, 1, 6, 10),
-- DG (pour test DG)
(9, 'DG', 'Test', 'dg@test.mg', '034 00 00 009', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1, NULL, 1, 1)
ON DUPLICATE KEY UPDATE nom=VALUES(nom), prenom=VALUES(prenom), email=VALUES(email), role_id=VALUES(role_id), manager_id=VALUES(manager_id), departement_id=VALUES(departement_id), poste_id=VALUES(poste_id);

-- Affectation des managers (hierarchie)
UPDATE utilisateur SET manager_id = 1 WHERE id IN (2,3,7,8) AND id != 1;
UPDATE utilisateur SET manager_id = 3 WHERE id IN (5,6) AND id != 3;

-- ============================================================
-- 15. PERMISSIONS PAR RÔLE (Module 11)
-- ============================================================
-- DG : tout
INSERT INTO role_permission (role_id, module, action, portee, actif) VALUES
(1, 'achats', 'creer', 'tout', 1), (1, 'achats', 'lire', 'tout', 1), (1, 'achats', 'modifier', 'tout', 1), (1, 'achats', 'supprimer', 'tout', 1), (1, 'achats', 'valider', 'tout', 1),
(1, 'stock', 'creer', 'tout', 1), (1, 'stock', 'lire', 'tout', 1), (1, 'stock', 'modifier', 'tout', 1), (1, 'stock', 'supprimer', 'tout', 1), (1, 'stock', 'inventaire', 'tout', 1),
(1, 'finance', 'creer', 'tout', 1), (1, 'finance', 'lire', 'tout', 1), (1, 'finance', 'modifier', 'tout', 1), (1, 'finance', 'valider', 'tout', 1), (1, 'finance', 'paiement', 'tout', 1), (1, 'finance', 'avoir', 'tout', 1), (1, 'finance', 'budget', 'tout', 1),
(1, 'ventes', 'creer', 'tout', 1), (1, 'ventes', 'lire', 'tout', 1), (1, 'ventes', 'modifier', 'tout', 1), (1, 'ventes', 'valider', 'tout', 1),
(1, 'rh', 'creer', 'tout', 1), (1, 'rh', 'lire', 'tout', 1), (1, 'rh', 'modifier', 'tout', 1), (1, 'rh', 'valider', 'tout', 1),
(1, 'admin', 'creer', 'tout', 1), (1, 'admin', 'lire', 'tout', 1), (1, 'admin', 'modifier', 'tout', 1)
ON DUPLICATE KEY UPDATE portee=VALUES(portee), actif=VALUES(actif);

-- Finance
INSERT INTO role_permission (role_id, module, action, portee, actif) VALUES
(7, 'finance', 'creer', 'equipe', 1), (7, 'finance', 'lire', 'tout', 1), (7, 'finance', 'modifier', 'equipe', 1), (7, 'finance', 'valider', 'equipe', 1), (7, 'finance', 'paiement', 'equipe', 1), (7, 'finance', 'avoir', 'equipe', 1), (7, 'finance', 'budget', 'equipe', 1), (7, 'finance', 'rapprochement', 'equipe', 1),
(7, 'achats', 'lire', 'tout', 1), (7, 'achats', 'valider', 'equipe', 1), (7, 'achats', 'avoir', 'equipe', 1),
(7, 'stock', 'lire', 'equipe', 1),
(7, 'ventes', 'lire', 'tout', 1)
ON DUPLICATE KEY UPDATE portee=VALUES(portee), actif=VALUES(actif);

-- Acheteur
INSERT INTO role_permission (role_id, module, action, portee, actif) VALUES
(3, 'achats', 'creer', 'equipe', 1), (3, 'achats', 'lire', 'tout', 1), (3, 'achats', 'modifier', 'equipe', 1), (3, 'achats', 'valider', 'equipe', 1), (3, 'achats', 'suivre', 'equipe', 1),
(3, 'stock', 'lire', 'equipe', 1), (3, 'stock', 'reception', 'equipe', 1),
(3, 'finance', 'lire', 'equipe', 1),
(3, 'ventes', 'lire', 'tout', 1)
ON DUPLICATE KEY UPDATE portee=VALUES(portee), actif=VALUES(actif);

-- Magasinier
INSERT INTO role_permission (role_id, module, action, portee, actif) VALUES
(6, 'stock', 'creer', 'equipe', 1), (6, 'stock', 'lire', 'tout', 1), (6, 'stock', 'modifier', 'equipe', 1), (6, 'stock', 'inventaire', 'equipe', 1), (6, 'stock', 'reception', 'equipe', 1), (6, 'stock', 'transfert', 'equipe', 1), (6, 'stock', 'retour', 'equipe', 1),
(6, 'achats', 'lire', 'equipe', 1), (6, 'achats', 'reception', 'equipe', 1), (6, 'achats', 'retour', 'equipe', 1),
(6, 'finance', 'lire', 'soi', 1)
ON DUPLICATE KEY UPDATE portee=VALUES(portee), actif=VALUES(actif);

-- Commercial
INSERT INTO role_permission (role_id, module, action, portee, actif) VALUES
(8, 'ventes', 'creer', 'equipe', 1), (8, 'ventes', 'lire', 'tout', 1), (8, 'ventes', 'modifier', 'equipe', 1), (8, 'ventes', 'devis', 'equipe', 1), (8, 'ventes', 'commande', 'equipe', 1), (8, 'ventes', 'livraison', 'equipe', 1), (8, 'ventes', 'facture', 'equipe', 1), (8, 'ventes', 'encaissement', 'equipe', 1),
(8, 'client', 'creer', 'equipe', 1), (8, 'client', 'lire', 'tout', 1), (8, 'client', 'modifier', 'equipe', 1),
(8, 'stock', 'lire', 'soi', 1),
(8, 'achats', 'lire', 'soi', 1)
ON DUPLICATE KEY UPDATE portee=VALUES(portee), actif=VALUES(actif);

-- Manager (chef hiérarchique)
INSERT INTO role_permission (role_id, module, action, portee, actif) VALUES
(3, 'achats', 'creer', 'equipe', 1), (3, 'achats', 'lire', 'equipe', 1), (3, 'achats', 'modifier', 'equipe', 1), (3, 'achats', 'valider', 'equipe', 1), (3, 'achats', 'approuver', 'equipe', 1),
(3, 'rh', 'creer', 'equipe', 1), (3, 'rh', 'lire', 'equipe', 1), (3, 'rh', 'modifier', 'equipe', 1), (3, 'rh', 'conge', 'equipe', 1), (3, 'rh', 'approuver', 'equipe', 1)
ON DUPLICATE KEY UPDATE portee=VALUES(portee), actif=VALUES(actif);

-- Employé
INSERT INTO role_permission (role_id, module, action, portee, actif) VALUES
(4, 'achats', 'creer', 'soi', 1), (4, 'achats', 'lire', 'soi', 1), (4, 'achats', 'suivre', 'soi', 1),
(4, 'rh', 'creer', 'soi', 1), (4, 'rh', 'lire', 'soi', 1), (4, 'rh', 'conge', 'soi', 1),
(4, 'ventes', 'lire', 'soi', 1)
ON DUPLICATE KEY UPDATE portee=VALUES(portee), actif=VALUES(actif);

-- Commercial
INSERT INTO role_permission (role_id, module, action, portee, actif) VALUES
(8, 'ventes', 'creer', 'equipe', 1), (8, 'ventes', 'lire', 'tout', 1), (8, 'ventes', 'modifier', 'equipe', 1), (8, 'ventes', 'devis', 'equipe', 1), (8, 'ventes', 'commande', 'equipe', 1), (8, 'ventes', 'livraison', 'equipe', 1), (8, 'ventes', 'facture', 'equipe', 1), (8, 'ventes', 'encaissement', 'equipe', 1),
(8, 'client', 'creer', 'equipe', 1), (8, 'client', 'lire', 'tout', 1), (8, 'client', 'modifier', 'equipe', 1),
(8, 'stock', 'lire', 'soi', 1),
(8, 'achats', 'lire', 'soi', 1)
ON DUPLICATE KEY UPDATE portee=VALUES(portee), actif=VALUES(actif);