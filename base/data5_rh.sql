-- ============================================================
-- SIRH « TalentFlow » — Données de démonstration : RH
-- Fichier : base/data5_rh.sql
-- ============================================================

USE rh;

-- ============================================================
-- RÉFÉRENTIELS RH
-- ============================================================
INSERT INTO type_conge (id, libelle, jours_max_par_an, justificatif_requis, couleur, actif) VALUES
(1, 'Congé payé', 30, 0, '#3498db', 1),
(2, 'Congé maladie', 15, 1, '#e74c3c', 1),
(3, 'Congé sans solde', NULL, 0, '#95a5a6', 1),
(4, 'Congé maternité', 112, 1, '#9b59b6', 1),
(5, 'Congé paternité', 11, 1, '#2ecc71', 1)
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle), jours_max_par_an=VALUES(jours_max_par_an), justificatif_requis=VALUES(justificatif_requis);

INSERT INTO statut_conge (id, libelle) VALUES
(1, 'En attente'), (2, 'Valide manager'), (3, 'Valide RH'), (4, 'Refuse'), (5, 'Annule')
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle);

INSERT INTO statut_besoin (id, libelle) VALUES
(1, 'En attente RH'), (2, 'Valide RH'), (3, 'Valide'), (4, 'Refuse'), (5, 'En attente DG')
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle);

INSERT INTO statut_candidature (id, libelle) VALUES
(1, 'Recue'), (2, 'Preselectionnee'), (3, 'Entretien'), (4, 'Retenue'), (5, 'Refusee')
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle);

INSERT INTO statut_entretien (id, libelle) VALUES
(1, 'Planifie'), (2, 'Realise'), (3, 'Annule')
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle);

INSERT INTO type_document (id, libelle, obligatoire, actif) VALUES
(1, 'CIN', 1, 1), (2, 'Diplome', 0, 1), (3, 'CV', 0, 1), (4, 'Contrat', 1, 1), (5, 'RIB', 1, 1)
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle);

-- ============================================================
-- RÉGIMES DE TRAVAIL
-- ============================================================
INSERT INTO regime_travail (id, libelle, heures_hebdomadaires, actif) VALUES
(1, 'Temps plein (40h/semaine)', 40, 1),
(2, 'Temps partiel (20h/semaine)', 20, 1)
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle), heures_hebdomadaires=VALUES(heures_hebdomadaires);

-- ============================================================
-- SALARIÉS (liés aux utilisateurs de data1)
-- ============================================================
INSERT INTO salarie (id, utilisateur_id, candidature_id, matricule, nom, prenom, email, date_embauche, departement_id, poste_id, manager_id, regime_travail_id, actif) VALUES
(1, 1, NULL, 'EMP-TF-0001', 'Rakoto', 'Jean',  'dg@talentflow.mg',         '2020-01-15', 1, 1,  NULL, 1, 1),
(2, 2, NULL, 'EMP-TF-0002', 'Rasoa', 'Marie', 'rh@talentflow.mg',         '2021-03-01', 2, 2,  1,    1, 1),
(3, 3, NULL, 'EMP-TF-0003', 'Randria', 'Paul','acheteur@talentflow.mg',   '2022-06-01', 3, 4,  1,    1, 1),
(4, 4, NULL, 'EMP-TF-0004', 'Rabe', 'Luc',    'employe.it@talentflow.mg', '2024-09-01', 7, 12, 3,    1, 1)
ON DUPLICATE KEY UPDATE nom=VALUES(nom);

-- ============================================================
-- SALARIÉS ET CONTRATS (complément data1_referentiels.sql)
-- ============================================================

-- Affectations déjà dans data1_referentiels.sql

-- Contrats
INSERT INTO contrat (id, salarie_id, type_contrat, date_debut, date_fin, salaire_mensuel, regime_travail_id, heure_debut, heure_fin, statut, date_reponse) VALUES
(1, 1, 'CDI', '2020-01-15', NULL, 5000000, 1, '08:00:00', '17:00:00', 'Accepte', '2020-01-15 09:00:00'),
(2, 2, 'CDI', '2021-03-01', NULL, 2000000, 1, '08:00:00', '17:00:00', 'Accepte', '2021-03-01 09:00:00'),
(3, 3, 'CDI', '2022-06-01', NULL, 2500000, 1, '08:00:00', '17:00:00', 'Accepte', '2022-06-01 09:00:00'),
(4, 4, 'CDI', '2024-09-01', NULL, 600000, 1, '08:00:00', '17:00:00', 'Accepte', '2024-09-01 09:00:00')
ON DUPLICATE KEY UPDATE type_contrat=VALUES(type_contrat), date_debut=VALUES(date_debut), date_fin=VALUES(date_fin), salaire_mensuel=VALUES(salaire_mensuel), statut=VALUES(statut), date_reponse=VALUES(date_reponse);

-- Historique carrière
INSERT INTO historique_carriere (id, salarie_id, type_evenement, date_evenement, nouveau_poste_id, nouveau_departement_id, nouveau_salaire, commentaire, created_by) VALUES
(1, 1, 'embauche', '2020-01-15', 1, 1, 5000000, 'Embauche initiale', 1),
(2, 2, 'embauche', '2021-03-01', 2, 2, 2000000, 'Embauche initiale', 1),
(3, 3, 'embauche', '2022-06-01', 4, 3, 2500000, 'Embauche initiale', 1),
(4, 4, 'embauche', '2024-09-01', 5, 3, 600000, 'Embauche initiale', 3)
ON DUPLICATE KEY UPDATE type_evenement=VALUES(type_evenement), date_evenement=VALUES(date_evenement), nouveau_poste_id=VALUES(nouveau_poste_id), nouveau_departement_id=VALUES(nouveau_departement_id), nouveau_salaire=VALUES(nouveau_salaire), commentaire=VALUES(commentaire), created_by=VALUES(created_by);

-- ============================================================
-- CONGÉS
-- ============================================================

-- Droits congés (calculés pour 2026)
INSERT INTO solde_conge (id, salarie_id, type_conge_id, annee, jours_acquis, jours_pris) VALUES
(1, 1, 1, 2026, 30, 0),
(2, 1, 2, 2026, 15, 0),
(3, 2, 1, 2026, 30, 0),
(4, 2, 2, 2026, 15, 0),
(5, 3, 1, 2026, 30, 0),
(6, 3, 2, 2026, 15, 0),
(7, 4, 1, 2026, 30, 0),
(8, 4, 2, 2026, 15, 0)
ON DUPLICATE KEY UPDATE jours_acquis=VALUES(jours_acquis), jours_pris=VALUES(jours_pris);

-- Demandes de congés
INSERT INTO demande_conge (id, salarie_id, type_conge_id, date_debut, date_fin, nombre_jours, motif, statut_id, traite_par, date_traitement, date_demande) VALUES
(1, 4, 1, '2026-03-02', '2026-03-06', 5, 'Congé annuel', 1, NULL, NULL, '2026-02-15 10:00:00'),
(2, 4, 2, '2026-02-20', '2026-02-21', 2, 'Maladie', 3, 3, '2026-02-20 09:00:00', '2026-02-19 14:00:00')
ON DUPLICATE KEY UPDATE type_conge_id=VALUES(type_conge_id), date_debut=VALUES(date_debut), date_fin=VALUES(date_fin), nombre_jours=VALUES(nombre_jours), motif=VALUES(motif), statut_id=VALUES(statut_id), traite_par=VALUES(traite_par), date_traitement=VALUES(date_traitement);

-- Historique statuts congés
INSERT INTO historique_statut_conge (demande_conge_id, statut_id, utilisateur_id, commentaire, date_changement) VALUES
(1, 1, 4, 'Demande soumise', '2026-02-15 10:00:00'),
(1, 2, 3, 'Validé par manager', '2026-02-16 09:00:00'),
(1, 3, 2, 'Accepté par RH', '2026-02-17 10:00:00'),
(2, 1, 4, 'Demande soumise', '2026-02-19 14:00:00'),
(2, 3, 3, 'Validé par manager', '2026-02-20 09:00:00')
ON DUPLICATE KEY UPDATE statut_id=VALUES(statut_id), utilisateur_id=VALUES(utilisateur_id), commentaire=VALUES(commentaire);

-- Soldes congés (après validation congé 2)
UPDATE solde_conge SET jours_pris = 2 WHERE id = 6;

-- ============================================================
-- BESOINS DE RECRUTEMENT (Module 1 RH)
-- ============================================================

INSERT INTO besoin (id, poste_id, departement_id, demandeur_id, nombre, type_besoin, description, motif, salaire_estime, date_souhaitee, statut_id, date_creation, date_cloture) VALUES
(1, 5, 3, 3, 1, 'creation', 'Renfort équipe web PHP/MySQL', 'Croissance activité', 600000, '2026-03-01', 3, '2026-01-10 09:00:00', '2026-01-12 11:00:00'),
(2, 6, 3, 3, 1, 'remplacement', 'Remplacement développeur senior', 'Départ collaborateur', 1400000, '2026-04-01', 1, '2026-02-10 09:00:00', NULL),
(3, 5, 3, 3, 1, 'creation', 'Deuxième renfort junior équipe web', 'Croissance activité', 600000, '2026-05-01', 2, '2026-02-12 09:00:00', NULL)
ON DUPLICATE KEY UPDATE poste_id=VALUES(poste_id), departement_id=VALUES(departement_id), demandeur_id=VALUES(demandeur_id), nombre=VALUES(nombre), type_besoin=VALUES(type_besoin), description=VALUES(description), motif=VALUES(motif), salaire_estime=VALUES(salaire_estime), date_souhaitee=VALUES(date_souhaitee), statut_id=VALUES(statut_id), date_creation=VALUES(date_creation), date_cloture=VALUES(date_cloture);

INSERT INTO historique_statut_besoin (besoin_id, statut_id, utilisateur_id, commentaire, date_changement) VALUES
(1, 1, 3, 'Besoin soumis, en attente validation RH', '2026-01-10 09:00:00'),
(1, 2, 2, 'Décision RH : validé. Finance : accepté.', '2026-01-11 10:00:00'),
(1, 3, 1, 'Décision finale DG : Validé', '2026-01-12 11:00:00'),
(2, 1, 3, 'Besoin soumis, en attente validation RH', '2026-02-10 09:00:00'),
(3, 1, 3, 'Besoin soumis, en attente validation RH', '2026-02-12 09:00:00'),
(3, 2, 2, 'Décision RH : validé. Finance : accepté.', '2026-02-13 10:00:00')
ON DUPLICATE KEY UPDATE statut_id=VALUES(statut_id), utilisateur_id=VALUES(utilisateur_id), commentaire=VALUES(commentaire), date_changement=VALUES(date_changement);

INSERT INTO workflow_validation (objet_type, objet_id, etape, decision, valideur_id, automatique, commentaire, details_json, date_decision) VALUES
('besoin', 1, 'rh', 'accepte', 2, 0, 'Besoin conforme au plan de recrutement.', '{"departement_id":3,"annee":2026}', '2026-01-11 10:00:00'),
('besoin', 1, 'finance', 'accepte', NULL, 1, 'Coût compatible avec le budget disponible.', '{"departement_id":3,"annee":2026,"budget_annuel":50000000,"masse_salariale":3720000,"engagements":0,"cout":7200000,"budget_disponible":42800000,"reste_apres_cout":35600000,"nombre":1,"salaire_estime":600000,"formule":"nombre × salaire_estime × 12"}', '2026-01-11 10:00:01'),
('besoin', 1, 'dg', 'accepte', 1, 0, 'Recrutement validé.', '{"rh":"accepte","finance":"accepte"}', '2026-01-12 11:00:00'),
('besoin', 2, 'rh', 'en_attente', NULL, 0, 'En attente de la décision RH.', NULL, NULL),
('besoin', 2, 'finance', 'accepte', NULL, 1, 'Coût compatible avec le budget disponible.', '{"departement_id":3,"annee":2026,"budget_annuel":50000000,"masse_salariale":3720000,"engagements":7200000,"cout":16800000,"budget_disponible":42800000,"reste_apres_cout":255600000,"nombre":1,"salaire_estime":1400000,"formule":"nombre × salaire_estime × 12"}', '2026-02-10 09:00:01'),
('besoin', 2, 'dg', 'en_attente', NULL, 0, 'En attente de la décision du DG.', NULL, NULL),
('besoin', 3, 'rh', 'accepte', 2, 0, 'Profil junior cohérent avec le besoin.', '{"commentaire":"Validé RH"}', '2026-02-13 10:00:00'),
('besoin', 3, 'finance', 'accepte', NULL, 1, 'Coût compatible avec le budget disponible.', '{"departement_id":3,"annee":2026,"budget_annuel":50000000,"masse_salariale":3720000,"engagements":7200000,"cout":7200000,"budget_disponible":42800000,"reste_apres_cout":35600000,"nombre":1,"salaire_estime":600000,"formule":"nombre × salaire_estime × 12"}', '2026-02-12 09:00:01'),
('besoin', 3, 'dg', 'en_attente', NULL, 0, 'En attente de la décision du DG.', NULL, NULL)
ON DUPLICATE KEY UPDATE decision=VALUES(decision), valideur_id=VALUES(valideur_id), commentaire=VALUES(commentaire), details_json=VALUES(details_json), date_decision=VALUES(date_decision);

-- Annonce pour besoin 1
INSERT INTO annonce (id, besoin_id, createur_id, titre, description, profil, date_publication, date_limite, est_cloture) VALUES
(1, 1, 2, 'Développeur junior PHP / MySQL', 'Rejoignez l\'équipe informatique pour concevoir et maintenir nos applications web.', 'Bac+2/3 en informatique, bases solides en PHP, MySQL et HTML/CSS.', '2026-02-01 09:00:00', '2026-12-31', 0)
ON DUPLICATE KEY UPDATE titre=VALUES(titre), description=VALUES(description), profil=VALUES(profil), date_publication=VALUES(date_publication), date_limite=VALUES(date_limite), est_cloture=VALUES(est_cloture);

-- CV du candidat (requis par la candidature)
INSERT INTO cv (id, utilisateur_id, titre, descri) VALUES
(1, 5, 'CV Sarah Andria', 'CV de démonstration pour la candidature #1')
ON DUPLICATE KEY UPDATE titre=VALUES(titre), descri=VALUES(descri);

-- Candidature
INSERT INTO candidature (id, annonce_id, utilisateur_id, cv_id, statut_id, lettre_motivation, date_candidature) VALUES
(1, 1, 5, 1, 3, 'Je souhaite mettre mes compétences en développement PHP au service de votre équipe.', '2026-02-05 14:30:00')
ON DUPLICATE KEY UPDATE annonce_id=VALUES(annonce_id), utilisateur_id=VALUES(utilisateur_id), cv_id=VALUES(cv_id), statut_id=VALUES(statut_id), lettre_motivation=VALUES(lettre_motivation), date_candidature=VALUES(date_candidature);

INSERT INTO historique_statut_candidature (candidature_id, statut_id, utilisateur_id, commentaire, date_changement) VALUES
(1, 1, 5, 'Candidature déposée.', '2026-02-05 14:30:00'),
(1, 3, 2, 'Entretien planifié avec le candidat.', '2026-12-08 10:00:00')
ON DUPLICATE KEY UPDATE statut_id=VALUES(statut_id), utilisateur_id=VALUES(utilisateur_id), commentaire=VALUES(commentaire), date_changement=VALUES(date_changement);

-- Entretien
INSERT INTO entretien (id, candidature_id, type, date_entretien, lieu, commentaire, statut_id, intervieweur_id, reponse_candidat) VALUES
(1, 1, 'RH', '2026-12-20 09:30:00', 'Salle RH — 2e étage', 'Premier entretien de motivation.', 1, 2, 'en_attente')
ON DUPLICATE KEY UPDATE type=VALUES(type), date_entretien=VALUES(date_entretien), lieu=VALUES(lieu), commentaire=VALUES(commentaire), statut_id=VALUES(statut_id), intervieweur_id=VALUES(intervieweur_id), reponse_candidat=VALUES(reponse_candidat);

-- ============================================================
-- POINTAGES
-- ============================================================

INSERT INTO pointage (id, salarie_id, jour, heure_entree, heure_sortie, statut, commentaire) VALUES
(1, 4, '2026-02-10', '2026-02-10 08:00:00', '2026-02-10 17:00:00', 'present', 'Journée normale'),
(2, 4, '2026-02-11', '2026-02-11 08:15:00', '2026-02-11 17:00:00', 'retard', 'Retard 15min - transport'),
(3, 4, '2026-02-12', '2026-02-12 08:00:00', '2026-02-12 16:30:00', 'present', 'Rendez-vous médical'),
(4, 3, '2026-02-10', '2026-02-10 08:00:00', '2026-02-10 18:00:00', 'present', 'Projet urgent')
ON DUPLICATE KEY UPDATE heure_entree=VALUES(heure_entree), heure_sortie=VALUES(heure_sortie), commentaire=VALUES(commentaire);

-- ============================================================
-- ABSENCES
-- ============================================================

INSERT INTO absence (id, salarie_id, type, date_debut, date_fin, motif, justifie) VALUES
(1, 4, 'maladie', '2026-02-20', '2026-02-21', 'Maladie grippale', 1)
ON DUPLICATE KEY UPDATE type=VALUES(type), date_debut=VALUES(date_debut), date_fin=VALUES(date_fin), motif=VALUES(motif), justifie=VALUES(justifie);

-- ============================================================
-- DOSSIERS & DOCUMENTS (GED)
-- ============================================================

INSERT INTO document (id, salarie_id, type_document_id, nom_original, nom_fichier, chemin, mime, taille, uploaded_by, date_emission) VALUES
(1, 1, 1, 'contrat_rakoto.pdf', 'contrat_rakoto.pdf', '/uploads/docs/1/contrat_rakoto.pdf', 'application/pdf', 245000, 2, '2020-01-15'),
(2, 1, 2, 'diplome_rakoto.pdf', 'diplome_rakoto.pdf', '/uploads/docs/1/diplome_rakoto.pdf', 'application/pdf', 180000, 2, '2020-01-15'),
(3, 1, 3, 'cni_rakoto.pdf', 'cni_rakoto.pdf', '/uploads/docs/1/cni_rakoto.pdf', 'image/pdf', 95000, 2, '2020-01-15'),
(4, 1, 4, 'rib_rakoto.pdf', 'rib_rakoto.pdf', '/uploads/docs/1/rib_rakoto.pdf', 'application/pdf', 12000, 2, '2020-01-15')
ON DUPLICATE KEY UPDATE nom_fichier=VALUES(nom_fichier), chemin=VALUES(chemin), taille=VALUES(taille), mime=VALUES(mime), uploaded_by=VALUES(uploaded_by), date_emission=VALUES(date_emission);

-- ============================================================
-- RAPPELS / NOTIFICATIONS
-- ============================================================

INSERT INTO notification (utilisateur_id, message, lien, lu, created_at) VALUES
(2, 'Nouvelle candidature #1 reçue.', 'candidatures/1', 0, '2026-02-05 14:30:00'),
(3, 'Votre besoin #1 a été accepté par le DG.', 'besoins/1', 0, '2026-01-12 11:00:00'),
(4, 'Votre congé #1 a été validé par votre manager.', 'conges/1', 0, '2026-02-16 09:00:00'),
(3, 'Besoin #2 en attente de votre validation RH.', 'besoins/2', 0, '2026-02-10 09:00:00'),
(7, 'Facture #1 bloquée : écart quantité détecté.', 'facture/controle/1', 0, '2026-02-12 10:00:00')
ON DUPLICATE KEY UPDATE message=VALUES(message), lien=VALUES(lien), lu=VALUES(lu), created_at=VALUES(created_at);

-- ============================================================
-- AUDIT LOG (exemples)
-- ============================================================

INSERT INTO audit_log (utilisateur_id, action, entite, entite_id, details_json, ip, created_at) VALUES
(3, 'besoin.creer', 'besoin', 1, '{"poste_id":5,"departement_id":3,"nombre":1,"type_besoin":"creation","salaire_estime":600000}', '127.0.0.1', '2026-01-10 09:00:00'),
(3, 'besoin.soumettre', 'besoin', 1, '{"statut":"En attente RH","finance":"accepte"}', '127.0.0.1', '2026-01-10 09:00:01'),
(2, 'workflow.rh.accepte', 'besoin', 1, '{"finance":"accepte","commentaire":"Besoin conforme au plan de recrutement."}', '127.0.0.1', '2026-01-11 10:00:00'),
(1, 'workflow.dg.accepte', 'besoin', 1, '{"rh":"accepte","finance":"accepte","commentaire":"Recrutement validé."}', '127.0.0.1', '2026-01-12 11:00:00'),
(3, 'besoin.creer', 'besoin', 2, '{"poste_id":6,"departement_id":3,"nombre":1,"type_besoin":"remplacement","salaire_estime":1400000}', '127.0.0.1', '2026-02-10 09:00:00'),
(3, 'besoin.creer', 'besoin', 3, '{"poste_id":5,"departement_id":3,"nombre":1,"type_besoin":"creation","salaire_estime":600000}', '127.0.0.1', '2026-02-12 09:00:00'),
(2, 'workflow.rh.accepte', 'besoin', 3, '{"finance":"accepte","commentaire":"Profil junior cohérent avec le besoin."}', '127.0.0.1', '2026-02-13 10:00:00'),
(4, 'conge.creer', 'conge', 1, '{"type_conge_id":1,"date_debut":"2026-03-02","date_fin":"2026-03-06","nombre_jours":5}', '127.0.0.1', '2026-02-15 10:00:00'),
(4, 'conge.soumettre', 'conge', 1, '{"statut":"En attente manager"}', '127.0.0.1', '2026-02-15 10:00:01'),
(3, 'workflow.manager.accepte', 'conge', 1, '{"commentaire":"Validé"}', '127.0.0.1', '2026-02-16 09:00:00'),
(2, 'workflow.rh.accepte', 'conge', 1, '{"manager":"accepte"}', '127.0.0.1', '2026-02-17 10:00:00')
ON DUPLICATE KEY UPDATE action=VALUES(action), entite=VALUES(entite), entite_id=VALUES(entite_id), details_json=VALUES(details_json), ip=VALUES(ip), created_at=VALUES(created_at);