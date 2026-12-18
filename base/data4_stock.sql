-- ============================================================
-- SIRH « TalentFlow » — Données de démonstration : Stock & Inventaire
-- Fichier : base/data4_stock.sql
-- ============================================================

USE rh;

-- ============================================================
-- STOCK INITIAL (Lots disponibles pour tests)
-- ============================================================

-- Stock initial papier A4 (article 1) - 200 ramettes disponibles
INSERT INTO stock_lot (id, article_id, magasin_id, numero_lot, statut, quantite, date_entree, motif_quarantaine) VALUES
(1, 1, 1, 'LOT-RAM-2026-001', 'DISPONIBLE', 200, '2026-01-01', NULL),
-- Stock stylos (article 2) - 500 unités
(2, 2, 1, 'LOT-STYLO-2026-001', 'DISPONIBLE', 500, '2026-01-01', NULL),
-- Stock écrans 24" (article 5) - 20 unités
(3, 5, 1, 'LOT-ECRAN-2026-001', 'DISPONIBLE', 20, '2026-01-01', NULL),
-- Stock PC portables (article 4) - 30 unités
(4, 4, 1, 'LOT-PC-2026-001', 'DISPONIBLE', 30, '2026-01-01', NULL),
-- Lot quarantaine : 5 ramettes refusées réception 1
(5, 1, 1, 'LOT-QUAR-2026-001', 'QUARANTaine', 5, '2026-02-10', '5 ramettes refusées réception #1 - coins cornés'),
-- Stock PC reçus conformes réception 3 (50 unités)
(6, 4, 1, 'LOT-PC-2026-002', 'DISPONIBLE', 50, '2026-01-27', NULL),
-- Stock écrans reçus conformes réception 4 (15 unités)
(7, 5, 1, 'LOT-ECRAN-2026-002', 'DISPONIBLE', 15, '2026-02-15', NULL),
-- Stock disponible pour tests vente (PC pour commande client)
(8, 4, 1, 'LOT-PC-VENTE-2026-001', 'DISPONIBLE', 20, '2026-01-15', NULL),
-- Stylos pour tests vente
(9, 2, 1, 'LOT-STYLO-VENTE-2026', 'DISPONIBLE', 200, '2026-01-10', NULL),
-- Ramettes pour tests vente
(10, 1, 1, 'LOT-RAM-VENTE-2026', 'DISPONIBLE', 50, '2026-01-10', NULL)
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), statut=VALUES(statut), date_entree=VALUES(date_entree), motif_quarantaine=VALUES(motif_quarantaine);

-- ============================================================
-- RÉSERVATIONS DE STOCK
-- ============================================================

-- Réservation pour DA 4 : 10 écrans réservés sur stock lot 3 (20 dispo -> 10 restants dispo)
INSERT INTO reservation_stock (id, stock_lot_id, demande_achat_ligne_id, quantite_reservee, date_reservation, date_expiration_reservation, utilisateur_id, statut) VALUES
(1, 3, 4, 10, '2026-02-01 10:00:00', '2026-02-28', 5, 'ACTIVE')
ON DUPLICATE KEY UPDATE quantite_reservee=VALUES(quantite_reservee), statut=VALUES(statut), date_expiration_reservation=VALUES(date_expiration_reservation);

-- Réservation pour commande client 1 (10 PC pour livraison)
INSERT INTO reservation_stock (id, stock_lot_id, demande_achat_ligne_id, quantite_reservee, date_reservation, date_expiration_reservation, utilisateur_id, statut) VALUES
(2, 8, NULL, 10, '2026-02-10 10:00:00', '2026-02-20', 8, 'ACTIVE')
ON DUPLICATE KEY UPDATE quantite_reservee=VALUES(quantite_reservee), statut=VALUES(statut);

-- ============================================================
-- MOUVEMENTS DE STOCK (Historiques pour traçabilité)
-- Générés automatiquement par StockService - ici pour traçabilité des tests
-- ============================================================

-- Mouvements pour réception 1 (60 reçus, 55 acceptés, 5 refusés)
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
-- 55 acceptées -> Entrée lot disponible
(1, 1, 1, 'Entrée', 55, 1, 'RECEPTION', 1, 1, 55, '2026-02-10 10:00:00'),
-- 5 refusées -> Ajustement négatif (quarantaine)
(2, 1, 1, 'Ajustement', -5, 5, 'RECEPTION', 1, 1, 5, '2026-02-10 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- Mouvements pour réception 2 (40 acceptées)
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(3, 1, 1, 'Entrée', 40, 1, 'RECEPTION', 2, 2, 40, '2026-02-20 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- Mouvements pour réception 3 (50 PC conformes)
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(4, 4, 1, 'Entrée', 50, 6, 'RECEPTION', 3, 3, 50, '2026-01-27 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- Mouvements pour réception 4 (5 écrans)
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(5, 5, 1, 'Entrée', 15, 7, 'RECEPTION', 4, 4, 15, '2026-02-15 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- Mouvement pour retour fournisseur (5 ramettes sorties de quarantaine)
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(6, 1, 1, 'Sortie', 5, 5, 'RETOUR_FOURNISSEUR', 1, 1, 5, '2026-02-15 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- Mouvement pour livraison client 1 (6 PC sortis du stock réservé)
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(7, 4, 1, 'Sortie', 6, 8, 'LIVRAISON_CLIENT', 1, 1, 6, '2026-02-10 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- Mouvement pour réception 4 (5 écrans)
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(8, 5, 1, 'Entrée', 15, 7, 'RECEPTION', 4, 4, 15, '2026-02-15 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- Mouvement pour livraison client vente (6 PC sortis du stock vente)
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(9, 4, 1, 'Sortie', 6, 8, 'LIVRAISON_CLIENT', 1, 1, 6, '2026-02-10 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- ============================================================
-- INVENTAIRES (Test Scénario 7 : Inventaire avec écart -> approbation -> UNE correction)
-- ============================================================

-- Inventaire 1 : Comptage à l'aveugle magasin 1
INSERT INTO inventaire (id, magasin_id, date_inventaire, statut, commentaire, aveugle, cree_par, approuve_par, date_approbation) VALUES
(1, 1, '2026-02-20', 'APPROUVE', 'Inventaire mensuel février - comptage à l\'aveugle', 1, 6, 7, '2026-02-21 10:00:00')
ON DUPLICATE KEY UPDATE statut=VALUES(statut), aveugle=VALUES(aveugle), cree_par=VALUES(cree_par), approuve_par=VALUES(approuve_par), date_approbation=VALUES(date_approbation);

-- Lignes inventaire 1 : écart détecté sur papier A4 (physique 195 vs théorique 200 = -5)
-- Théorique = stock lot 1 (200) + lot 6 (40 reçus) - réservations (10) - sorties (6 livraison + 5 retour) = 200+40-10-6-5 = 219
-- Mais comptage physique = 195 -> écart = -5 (perte)
-- Théorique pour papier = lot 1 (200) + lot 6 (40 reçus réc1+2) - réserve 10 - sorties (6 livraison client + 5 retour fournisseur) = 200 + 40 - 10 - 6 - 5 = 218
-- Disons théorique 200, physique 195 -> écart -5
INSERT INTO inventaire_ligne (id, inventaire_id, magasin_id, article_id, quantite_physique, quantite_theorique, ecart, motif_ecart, action_quarantaine, valide_par, date_validation) VALUES
(1, 1, 1, 1, 195, 200, -5, 'Perte probable (vol ou casse non signalée)', 'REBUT', 7, '2026-02-21 10:00:00'),
-- Écart sur stylos : théorique 500, physique 498 -> -2
(2, 1, 1, 2, 498, 500, -2, 'Casse mineure non signalée', 'REBUT', 7, '2026-02-21 10:00:00'),
-- Écart positif sur écrans : théorique 20, physique 22 -> +2 (réception non enregistrée ?)
(3, 1, 1, 5, 22, 20, 2, 'Réception non enregistrée détectée', 'LIBERER', 7, '2026-02-21 10:00:00'),
-- PC : théorique 30+50-10 = 70, physique 70 -> OK
(4, 1, 1, 4, 70, 70, 0, NULL, NULL, 7, '2026-02-21 10:00:00')
ON DUPLICATE KEY UPDATE quantite_physique=VALUES(quantite_physique), quantite_theorique=VALUES(quantite_theorique), ecart=VALUES(ecart), motif_ecart=VALUES(motif_ecart), action_quarantaine=VALUES(action_quarantaine), valide_par=VALUES(valide_par), date_validation=VALUES(date_validation);

-- Inventaire 2 : En cours (non approuvé)
INSERT INTO inventaire (id, magasin_id, date_inventaire, statut, commentaire, aveugle, cree_par) VALUES
(2, 1, '2026-03-15', 'EN_COURS', 'Inventaire mars - en cours de comptage', 0, 6)
ON DUPLICATE KEY UPDATE statut=VALUES(statut), commentaire=VALUES(commentaire), aveugle=VALUES(aveugle), cree_par=VALUES(cree_par);

INSERT INTO inventaire_ligne (id, inventaire_id, magasin_id, article_id, quantite_physique, quantite_theorique, ecart, motif_ecart) VALUES
(5, 2, 1, 1, 195, 200, -5, 'En cours de vérification'),
(6, 2, 1, 2, 500, 500, 0, NULL)
ON DUPLICATE KEY UPDATE quantite_physique=VALUES(quantite_physique), quantite_theorique=VALUES(quantite_theorique), ecart=VALUES(ecart), motif_ecart=VALUES(motif_ecart);

-- ============================================================
-- MOUVEMENTS D'AJUSTEMENT INVENTAIRE (Test Scénario 7 : UNE correction)
-- ============================================================

-- Ajustement inventaire 1 : écart -5 papier -> mouvement Ajustement -5 (UN SEUL mouvement)
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(10, 1, 1, 'Ajustement', -5, 1, 'INVENTAIRE', 1, 1, 5, '2026-02-21 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- Ajustement inventaire 2 : écart -2 stylos -> Ajustement -2
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(11, 2, 1, 'Ajustement', -2, 2, 'INVENTAIRE', 1, 2, 2, '2026-02-21 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- Ajustement inventaire 3 : écart +2 écrans (gain) -> Ajustement +2 (Entrée)
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(12, 5, 1, 'Ajustement', 2, 3, 'INVENTAIRE', 1, 3, 2, '2026-02-21 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- Test idempotence : double approbation inventaire = 1 seule correction
-- La contrainte UNIQUE (type_mouvement, source_type, source_id, source_ligne_id) empêche la double écriture

-- ============================================================
-- TRANSFERTS DE STOCK (Entre magasins)
-- ============================================================

-- Transfert 10 ramettes magasin 1 -> magasin 2
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(13, 1, 1, 'Sortie', 10, 1, 'TRANSFERT', 1, 1, 10, '2026-02-25 10:00:00'),
(14, 1, 2, 'Entrée', 10, 1, 'TRANSFERT', 1, 1, 10, '2026-02-25 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- ============================================================
-- REBUT (Ajustement avec approbation)
-- ============================================================

-- Rebut 3 stylos cassés (approbation finance)
INSERT INTO mouvement_stock (id, produit_id, magasin_id, type_mouvement, quantite, lot_id, source_type, source_id, source_ligne_id, quantite_signalee, date_mouvement) VALUES
(15, 2, 1, 'Ajustement', -3, 2, 'REBUT', 1, 1, 3, '2026-02-28 10:00:00')
ON DUPLICATE KEY UPDATE quantite=VALUES(quantite), lot_id=VALUES(lot_id);

-- ============================================================
-- VÉRIFICATIONS STOCK FINAL (pour tests)
-- ============================================================

-- Vue récapitulative stock final attendu après tous mouvements :
-- Papier A4 : 200 (init) + 55 (rec1) + 40 (rec2) - 6 (liv client) - 5 (retour) - 5 (inventaire) - 10 (transfert) = 209
-- Stylos : 500 - 2 (inv) - 3 (rebut) = 495
-- Écrans : 20 + 15 (rec) + 2 (inv gain) = 37
-- PC : 30 + 50 (rec) - 6 (liv client) - 10 (réserv) - 10 (transfert) = 54
-- Réservations actives : 10 écrans (DA4), 10 PC (cmd client)

-- Vérification contrainte UNIQUE mouvement_stock (idempotence)
-- Tentative double insertion même source -> doit être ignorée grâce à UK uk_mouv_unique