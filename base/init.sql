-- ============================================================
-- SIRH « TalentFlow » — Socle de base de données
-- Fichier : base/init.sql
-- MySQL 5.7+ / 8.0+ / MariaDB 10.6+ — InnoDB / utf8mb4
-- ============================================================

DROP DATABASE IF EXISTS rh;

CREATE DATABASE rh CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE rh;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. RÉFÉRENTIELS
-- ============================================================

CREATE TABLE role (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL,
    description VARCHAR(255) NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_role_libelle (libelle)
) ENGINE=InnoDB;

CREATE TABLE permission_module (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL,
    libelle VARCHAR(100) NOT NULL,
    UNIQUE KEY uk_permission_module_code (code)
) ENGINE=InnoDB;

CREATE TABLE permission_action (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL,
    libelle VARCHAR(100) NOT NULL,
    UNIQUE KEY uk_permission_action_code (code)
) ENGINE=InnoDB;

CREATE TABLE role_permission (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL,
    module VARCHAR(50) NOT NULL,
    action VARCHAR(50) NOT NULL,
    portee ENUM('tout','equipe','soi') NOT NULL DEFAULT 'soi',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_role_permission (role_id, module, action),
    KEY idx_role_permission_module (module, action),
    CONSTRAINT fk_role_permission_role FOREIGN KEY (role_id)
        REFERENCES role(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE departement (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL,
    libelle VARCHAR(100) NOT NULL,
    description TEXT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_departement_code (code)
) ENGINE=InnoDB;

CREATE TABLE poste (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    departement_id INT UNSIGNED NOT NULL,
    libelle VARCHAR(100) NOT NULL,
    salaire_base DECIMAL(14,2) NOT NULL,
    salaire_max DECIMAL(14,2) NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_poste_departement (departement_id),
    KEY idx_poste_actif (actif),
    CONSTRAINT fk_poste_departement FOREIGN KEY (departement_id)
        REFERENCES departement(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_poste_fourchette CHECK (salaire_max >= salaire_base)
) ENGINE=InnoDB;

CREATE TABLE budget_departement (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    departement_id INT UNSIGNED NOT NULL,
    annee SMALLINT UNSIGNED NOT NULL,
    type ENUM('rh','achat') NOT NULL DEFAULT 'rh',
    montant_annuel DECIMAL(14,2) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_budget_departement_annee_type (departement_id, annee, type),
    KEY idx_budget_annee (annee),
    CONSTRAINT fk_budget_departement FOREIGN KEY (departement_id)
        REFERENCES departement(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_budget_positif CHECK (montant_annuel >= 0)
) ENGINE=InnoDB;

CREATE TABLE regime_travail (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(80) NOT NULL,
    heures_hebdomadaires DECIMAL(5,2) NOT NULL DEFAULT 40,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uk_regime_travail_libelle (libelle),
    CONSTRAINT chk_regime_heures CHECK (heures_hebdomadaires > 0 AND heures_hebdomadaires <= 60)
) ENGINE=InnoDB;

CREATE TABLE type_conge (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(80) NOT NULL,
    jours_max_par_an DECIMAL(5,2) NULL,
    justificatif_requis TINYINT(1) NOT NULL DEFAULT 0,
    couleur VARCHAR(7) NOT NULL DEFAULT '#3498db',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uk_type_conge_libelle (libelle)
) ENGINE=InnoDB;

CREATE TABLE droit_conge (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_conge_id INT UNSIGNED NOT NULL,
    anciennete_min_mois SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    jours_par_mois DECIMAL(4,2) NOT NULL DEFAULT 0,
    jours_max_annuel DECIMAL(5,2) NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uk_droit_conge_type_anciennete (type_conge_id, anciennete_min_mois),
    CONSTRAINT fk_droit_conge_type FOREIGN KEY (type_conge_id)
        REFERENCES type_conge(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE type_document (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    obligatoire TINYINT(1) NOT NULL DEFAULT 0,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uk_type_document_libelle (libelle)
) ENGINE=InnoDB;

CREATE TABLE langue (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL,
    UNIQUE KEY uk_langue_libelle (libelle)
) ENGINE=InnoDB;

CREATE TABLE niveau (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL,
    UNIQUE KEY uk_niveau_libelle (libelle)
) ENGINE=InnoDB;

CREATE TABLE jour_ferie (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    jour DATE NOT NULL,
    libelle VARCHAR(100) NOT NULL,
    UNIQUE KEY uk_jour_ferie_jour (jour)
) ENGINE=InnoDB;

-- Statuts métier (libellés séparés des tables pour éviter les ENUM accentués)
CREATE TABLE statut_besoin (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(80) NOT NULL,
    UNIQUE KEY uk_statut_besoin_libelle (libelle)
) ENGINE=InnoDB;

CREATE TABLE statut_candidature (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(80) NOT NULL,
    UNIQUE KEY uk_statut_candidature_libelle (libelle)
) ENGINE=InnoDB;

CREATE TABLE statut_entretien (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(80) NOT NULL,
    UNIQUE KEY uk_statut_entretien_libelle (libelle)
) ENGINE=InnoDB;

CREATE TABLE statut_conge (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(80) NOT NULL,
    UNIQUE KEY uk_statut_conge_libelle (libelle)
) ENGINE=InnoDB;

-- ============================================================
-- 2. UTILISATEURS
-- ============================================================

CREATE TABLE utilisateur (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL DEFAULT '',
    email VARCHAR(150) NOT NULL,
    telephone VARCHAR(30) NULL,
    mdp VARCHAR(255) NOT NULL,
    role_id INT UNSIGNED NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    derniere_connexion DATETIME NULL,
    manager_id INT UNSIGNED NULL,
    departement_id INT UNSIGNED NULL,
    poste_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_utilisateur_email (email),
    KEY idx_utilisateur_role (role_id),
    KEY idx_utilisateur_actif (actif),
    CONSTRAINT fk_utilisateur_role FOREIGN KEY (role_id)
        REFERENCES role(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 3. BLOC 1 — BESOIN ET HISTORIQUE
-- ============================================================

CREATE TABLE besoin (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    poste_id INT UNSIGNED NOT NULL,
    departement_id INT UNSIGNED NOT NULL,
    demandeur_id INT UNSIGNED NOT NULL,
    nombre SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    type_besoin ENUM('creation','remplacement') NOT NULL DEFAULT 'creation',
    description TEXT NULL,
    motif VARCHAR(255) NULL,
    salaire_estime DECIMAL(14,2) NOT NULL DEFAULT 0,
    date_souhaitee DATE NULL,
    statut_id INT UNSIGNED NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_cloture DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_besoin_poste (poste_id),
    KEY idx_besoin_departement (departement_id),
    KEY idx_besoin_demandeur (demandeur_id),
    KEY idx_besoin_statut (statut_id),
    KEY idx_besoin_date (date_creation),
    CONSTRAINT fk_besoin_poste FOREIGN KEY (poste_id)
        REFERENCES poste(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_besoin_departement FOREIGN KEY (departement_id)
        REFERENCES departement(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_besoin_demandeur FOREIGN KEY (demandeur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_besoin_statut FOREIGN KEY (statut_id)
        REFERENCES statut_besoin(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_besoin_nombre CHECK (nombre > 0),
    CONSTRAINT chk_besoin_salaire CHECK (salaire_estime >= 0)
) ENGINE=InnoDB;

CREATE TABLE historique_statut_besoin (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    besoin_id INT UNSIGNED NOT NULL,
    statut_id INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NULL,
    commentaire VARCHAR(255) NULL,
    date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_historique_besoin (besoin_id),
    KEY idx_historique_besoin_statut (statut_id),
    CONSTRAINT fk_historique_besoin FOREIGN KEY (besoin_id)
        REFERENCES besoin(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_historique_besoin_statut FOREIGN KEY (statut_id)
        REFERENCES statut_besoin(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_historique_besoin_utilisateur FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 4. WORKFLOW GÉNÉRIQUE (besoin et contre-proposition)
-- ============================================================

CREATE TABLE workflow_validation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    objet_type ENUM('besoin','proposition_element') NOT NULL,
    objet_id INT UNSIGNED NOT NULL,
    etape ENUM('rh','finance','dg') NOT NULL,
    decision ENUM('en_attente','accepte','refuse') NOT NULL DEFAULT 'en_attente',
    valideur_id INT UNSIGNED NULL COMMENT 'NULL pour l etape automatique finance',
    automatique TINYINT(1) NOT NULL DEFAULT 0,
    commentaire TEXT NULL,
    details_json JSON NULL,
    date_decision DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_workflow_objet_etape (objet_type, objet_id, etape),
    KEY idx_workflow_decision (decision),
    KEY idx_workflow_etape (etape),
    KEY idx_workflow_objet (objet_type, objet_id),
    CONSTRAINT fk_workflow_valideur FOREIGN KEY (valideur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 5. BLOC 2 — ANNONCES, CV, CANDIDATURES, ENTRETIENS
-- ============================================================

CREATE TABLE annonce (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    besoin_id INT UNSIGNED NOT NULL,
    createur_id INT UNSIGNED NULL,
    titre VARCHAR(190) NOT NULL,
    description TEXT NULL,
    profil TEXT NULL,
    date_publication DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_limite DATE NULL,
    est_cloture TINYINT(1) NOT NULL DEFAULT 0,
    date_cloture DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_annonce_besoin (besoin_id),
    KEY idx_annonce_createur (createur_id),
    KEY idx_annonce_cloture (est_cloture),
    KEY idx_annonce_publication (date_publication),
    CONSTRAINT fk_annonce_besoin FOREIGN KEY (besoin_id)
        REFERENCES besoin(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_annonce_createur FOREIGN KEY (createur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE cv (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    titre VARCHAR(150) NOT NULL,
    descri TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_cv_utilisateur (utilisateur_id),
    CONSTRAINT fk_cv_utilisateur FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cv_identite (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cv_id INT UNSIGNED NOT NULL,
    nom VARCHAR(100) NULL,
    telephone VARCHAR(30) NULL,
    adresse VARCHAR(255) NULL,
    ville VARCHAR(100) NULL,
    email VARCHAR(150) NULL,
    UNIQUE KEY uk_cv_identite_cv (cv_id),
    CONSTRAINT fk_cv_identite_cv FOREIGN KEY (cv_id)
        REFERENCES cv(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cv_formation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cv_id INT UNSIGNED NOT NULL,
    diplome VARCHAR(150) NULL,
    etablissement VARCHAR(150) NULL,
    date_debut DATE NULL,
    date_fin DATE NULL,
    KEY idx_cv_formation_cv (cv_id),
    CONSTRAINT fk_cv_formation_cv FOREIGN KEY (cv_id)
        REFERENCES cv(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cv_experience (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cv_id INT UNSIGNED NOT NULL,
    poste VARCHAR(150) NULL,
    entreprise VARCHAR(150) NULL,
    date_debut DATE NULL,
    date_fin DATE NULL,
    description TEXT NULL,
    KEY idx_cv_experience_cv (cv_id),
    CONSTRAINT fk_cv_experience_cv FOREIGN KEY (cv_id)
        REFERENCES cv(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cv_langue (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cv_id INT UNSIGNED NOT NULL,
    langue_id INT UNSIGNED NOT NULL,
    niveau_id INT UNSIGNED NOT NULL,
    UNIQUE KEY uk_cv_langue (cv_id, langue_id),
    CONSTRAINT fk_cv_langue_cv FOREIGN KEY (cv_id)
        REFERENCES cv(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_cv_langue_langue FOREIGN KEY (langue_id)
        REFERENCES langue(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cv_langue_niveau FOREIGN KEY (niveau_id)
        REFERENCES niveau(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE candidature (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    annonce_id INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    cv_id INT UNSIGNED NOT NULL,
    statut_id INT UNSIGNED NOT NULL,
    lettre_motivation TEXT NULL,
    date_candidature DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_candidature_annonce_utilisateur (annonce_id, utilisateur_id),
    KEY idx_candidature_annonce (annonce_id),
    KEY idx_candidature_utilisateur (utilisateur_id),
    KEY idx_candidature_cv (cv_id),
    KEY idx_candidature_statut (statut_id),
    KEY idx_candidature_date (date_candidature),
    CONSTRAINT fk_candidature_annonce FOREIGN KEY (annonce_id)
        REFERENCES annonce(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_candidature_utilisateur FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_candidature_cv FOREIGN KEY (cv_id)
        REFERENCES cv(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_candidature_statut FOREIGN KEY (statut_id)
        REFERENCES statut_candidature(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE historique_statut_candidature (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    candidature_id INT UNSIGNED NOT NULL,
    statut_id INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NULL,
    commentaire VARCHAR(255) NULL,
    date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_historique_candidature (candidature_id),
    CONSTRAINT fk_historique_candidature FOREIGN KEY (candidature_id)
        REFERENCES candidature(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_historique_candidature_statut FOREIGN KEY (statut_id)
        REFERENCES statut_candidature(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_historique_candidature_utilisateur FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE entretien (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    candidature_id INT UNSIGNED NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'RH',
    date_entretien DATETIME NOT NULL,
    lieu VARCHAR(190) NOT NULL,
    commentaire TEXT NULL,
    statut_id INT UNSIGNED NOT NULL,
    intervieweur_id INT UNSIGNED NULL,
    note DECIMAL(4,2) NULL,
    reponse_candidat ENUM('en_attente','accepte','refuse') NOT NULL DEFAULT 'en_attente',
    motif_reponse VARCHAR(255) NULL,
    date_reponse DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_entretien_candidature (candidature_id),
    KEY idx_entretien_date (date_entretien),
    KEY idx_entretien_statut (statut_id),
    CONSTRAINT fk_entretien_candidature FOREIGN KEY (candidature_id)
        REFERENCES candidature(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_entretien_statut FOREIGN KEY (statut_id)
        REFERENCES statut_entretien(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_entretien_intervieweur FOREIGN KEY (intervieweur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_entretien_note CHECK (note IS NULL OR (note >= 0 AND note <= 20))
) ENGINE=InnoDB;

CREATE TABLE evaluation_candidat (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    candidature_id INT UNSIGNED NOT NULL,
    entretien_id INT UNSIGNED NULL,
    note DECIMAL(4,2) NOT NULL,
    appreciation TEXT NULL,
    decision ENUM('retenu','refuse','reserve') NOT NULL DEFAULT 'reserve',
    evaluateur_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_evaluation_candidature (candidature_id),
    KEY idx_evaluation_entretien (entretien_id),
    CONSTRAINT fk_evaluation_candidature FOREIGN KEY (candidature_id)
        REFERENCES candidature(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_evaluation_entretien FOREIGN KEY (entretien_id)
        REFERENCES entretien(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_evaluation_utilisateur FOREIGN KEY (evaluateur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_evaluation_note CHECK (note >= 0 AND note <= 20)
) ENGINE=InnoDB;

-- ============================================================
-- 6. BLOC 3 — PROPOSITION D'EMBAUCHE ET QUESTIONNAIRE
-- ============================================================

CREATE TABLE proposition_embauche (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    candidature_id INT UNSIGNED NOT NULL,
    statut ENUM('en_cours','en_attente','confirmable','confirmee','abandonnee') NOT NULL DEFAULT 'en_cours',
    created_by INT UNSIGNED NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_envoi DATETIME NULL,
    date_confirmation DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_proposition_embauche_candidature (candidature_id),
    KEY idx_proposition_embauche_statut (statut),
    KEY idx_proposition_embauche_envoi (date_envoi),
    CONSTRAINT fk_proposition_embauche_candidature FOREIGN KEY (candidature_id)
        REFERENCES candidature(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_proposition_embauche_createur FOREIGN KEY (created_by)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE proposition_element (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    proposition_id INT UNSIGNED NOT NULL,
    code VARCHAR(40) NOT NULL,
    libelle VARCHAR(150) NOT NULL,
    valeur_proposee VARCHAR(190) NOT NULL,
    reponse ENUM('en_attente','oui','non') NOT NULL DEFAULT 'en_attente',
    contre_valeur VARCHAR(190) NULL,
    motif_candidat VARCHAR(255) NULL,
    statut ENUM('propose','accepte','contre_proposition','contre_validee','contre_refusee') NOT NULL DEFAULT 'propose',
    valeur_finale VARCHAR(190) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_proposition_element_code (proposition_id, code),
    KEY idx_proposition_element_statut (statut),
    CONSTRAINT fk_proposition_element_proposition FOREIGN KEY (proposition_id)
        REFERENCES proposition_embauche(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 7. BLOC 4/5 — SALARIÉ, CONTRAT, CARRIÈRE, GED, ONBOARDING
-- ============================================================

CREATE TABLE salarie (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    candidature_id INT UNSIGNED NULL,
    matricule VARCHAR(30) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL DEFAULT '',
    email VARCHAR(150) NOT NULL,
    telephone VARCHAR(30) NULL,
    adresse VARCHAR(255) NULL,
    ville VARCHAR(100) NULL,
    date_naissance DATE NULL,
    date_embauche DATE NOT NULL,
    date_sortie DATE NULL,
    departement_id INT UNSIGNED NOT NULL,
    poste_id INT UNSIGNED NOT NULL,
    manager_id INT UNSIGNED NULL,
    regime_travail_id INT UNSIGNED NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_salarie_utilisateur (utilisateur_id),
    UNIQUE KEY uk_salarie_matricule (matricule),
    KEY idx_salarie_candidature (candidature_id),
    KEY idx_salarie_departement (departement_id),
    KEY idx_salarie_poste (poste_id),
    KEY idx_salarie_manager (manager_id),
    KEY idx_salarie_actif (actif),
    CONSTRAINT fk_salarie_utilisateur FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_salarie_candidature FOREIGN KEY (candidature_id)
        REFERENCES candidature(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_salarie_departement FOREIGN KEY (departement_id)
        REFERENCES departement(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_salarie_poste FOREIGN KEY (poste_id)
        REFERENCES poste(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_salarie_manager FOREIGN KEY (manager_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_salarie_regime FOREIGN KEY (regime_travail_id)
        REFERENCES regime_travail(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE contrat (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NULL,
    candidature_id INT UNSIGNED NULL,
    type_contrat ENUM('Essai','CDD','CDI','Stage','Alternance') NOT NULL DEFAULT 'CDI',
    date_debut DATE NOT NULL,
    date_fin DATE NULL,
    salaire_mensuel DECIMAL(14,2) NOT NULL,
    regime_travail_id INT UNSIGNED NOT NULL,
    heure_debut TIME NOT NULL DEFAULT '08:00:00',
    heure_fin TIME NOT NULL DEFAULT '17:00:00',
    periode_essai_mois TINYINT UNSIGNED NOT NULL DEFAULT 0,
    statut ENUM('Propose','Accepte','Refuse','Rompu','Termine','Remplacé') NOT NULL DEFAULT 'Propose',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_reponse DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_contrat_candidature (candidature_id),
    KEY idx_contrat_salarie (salarie_id),
    KEY idx_contrat_statut (statut),
    KEY idx_contrat_dates (date_debut, date_fin),
    CONSTRAINT fk_contrat_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_contrat_candidature FOREIGN KEY (candidature_id)
        REFERENCES candidature(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_contrat_regime FOREIGN KEY (regime_travail_id)
        REFERENCES regime_travail(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_contrat_salaire CHECK (salaire_mensuel > 0),
    CONSTRAINT chk_contrat_dates CHECK (date_fin IS NULL OR date_fin >= date_debut)
) ENGINE=InnoDB;

CREATE TABLE affectation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NOT NULL,
    departement_id INT UNSIGNED NOT NULL,
    poste_id INT UNSIGNED NOT NULL,
    manager_id INT UNSIGNED NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NULL,
    motif VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_affectation_salarie (salarie_id),
    KEY idx_affectation_departement (departement_id),
    KEY idx_affectation_manager (manager_id),
    CONSTRAINT fk_affectation_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_affectation_departement FOREIGN KEY (departement_id)
        REFERENCES departement(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_affectation_poste FOREIGN KEY (poste_id)
        REFERENCES poste(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_affectation_manager FOREIGN KEY (manager_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE onboarding (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NOT NULL,
    contrat_id INT UNSIGNED NULL,
    statut ENUM('a_faire','en_cours','termine') NOT NULL DEFAULT 'a_faire',
    date_debut DATE NULL,
    date_fin DATE NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_onboarding_salarie (salarie_id),
    CONSTRAINT fk_onboarding_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_onboarding_contrat FOREIGN KEY (contrat_id)
        REFERENCES contrat(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE onboarding_tache (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    onboarding_id INT UNSIGNED NOT NULL,
    libelle VARCHAR(150) NOT NULL,
    description TEXT NULL,
    responsable_id INT UNSIGNED NULL,
    date_echeance DATE NULL,
    statut ENUM('a_faire','en_cours','terminee') NOT NULL DEFAULT 'a_faire',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_onboarding_tache_onboarding (onboarding_id),
    CONSTRAINT fk_onboarding_tache_onboarding FOREIGN KEY (onboarding_id)
        REFERENCES onboarding(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_onboarding_tache_responsable FOREIGN KEY (responsable_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE document (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NULL,
    candidature_id INT UNSIGNED NULL,
    type_document_id INT UNSIGNED NOT NULL,
    nom_original VARCHAR(190) NOT NULL,
    nom_fichier VARCHAR(190) NOT NULL,
    chemin VARCHAR(255) NOT NULL,
    mime VARCHAR(100) NULL,
    taille INT UNSIGNED NOT NULL DEFAULT 0,
    date_emission DATE NULL,
    date_expiration DATE NULL,
    uploaded_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_document_salarie (salarie_id),
    KEY idx_document_candidature (candidature_id),
    KEY idx_document_type (type_document_id),
    KEY idx_document_expiration (date_expiration),
    CONSTRAINT fk_document_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_document_candidature FOREIGN KEY (candidature_id)
        REFERENCES candidature(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_document_type FOREIGN KEY (type_document_id)
        REFERENCES type_document(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_document_uploaded_by FOREIGN KEY (uploaded_by)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE historique_carriere (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NOT NULL,
    type_evenement ENUM('embauche','affectation','promotion','augmentation','sortie','autre') NOT NULL DEFAULT 'autre',
    date_evenement DATE NOT NULL,
    ancien_poste_id INT UNSIGNED NULL,
    nouveau_poste_id INT UNSIGNED NULL,
    ancien_departement_id INT UNSIGNED NULL,
    nouveau_departement_id INT UNSIGNED NULL,
    ancien_salaire DECIMAL(14,2) NULL,
    nouveau_salaire DECIMAL(14,2) NULL,
    commentaire VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_historique_carriere_salarie (salarie_id),
    KEY idx_historique_carriere_date (date_evenement),
    CONSTRAINT fk_historique_carriere_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_historique_carriere_ancien_poste FOREIGN KEY (ancien_poste_id)
        REFERENCES poste(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_historique_carriere_nouveau_poste FOREIGN KEY (nouveau_poste_id)
        REFERENCES poste(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_historique_carriere_ancien_departement FOREIGN KEY (ancien_departement_id)
        REFERENCES departement(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_historique_carriere_nouveau_departement FOREIGN KEY (nouveau_departement_id)
        REFERENCES departement(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_historique_carriere_utilisateur FOREIGN KEY (created_by)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 8. BLOC 6 — TEMPS DE TRAVAIL, POINTAGE, PAIE VARIABLE
-- ============================================================

CREATE TABLE planning_salarie (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NOT NULL,
    jour DATE NOT NULL,
    heure_debut TIME NULL,
    heure_fin TIME NULL,
    type ENUM('travail','repos','conge','ferie') NOT NULL DEFAULT 'travail',
    commentaire VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_planning_salarie_jour (salarie_id, jour),
    KEY idx_planning_jour (jour),
    CONSTRAINT fk_planning_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pointage (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NOT NULL,
    jour DATE NOT NULL,
    heure_entree DATETIME NULL,
    heure_sortie DATETIME NULL,
    minutes_travaillees SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    minutes_sup SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    statut ENUM('present','retard','absent','incomplet') NOT NULL DEFAULT 'incomplet',
    commentaire VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_pointage_salarie_jour (salarie_id, jour),
    KEY idx_pointage_jour (jour),
    KEY idx_pointage_statut (statut),
    CONSTRAINT fk_pointage_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE anomalie_pointage (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    pointage_id INT UNSIGNED NULL,
    type ENUM('retard','sortie_anticipee','entree_manquante','sortie_manquante','heures_sup','absence','double_entree','jour_non_travaille','duree_incoherente') NOT NULL,
    description VARCHAR(255) NOT NULL,
    resolue TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_anomalie_salarie_date (salarie_id, date),
    KEY idx_anomalie_pointage (pointage_id),
    KEY idx_anomalie_resolue (resolue),
    CONSTRAINT fk_anomalie_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_anomalie_pointage FOREIGN KEY (pointage_id)
        REFERENCES pointage(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE variable_paie (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NOT NULL,
    annee SMALLINT UNSIGNED NOT NULL,
    mois TINYINT UNSIGNED NOT NULL,
    libelle VARCHAR(150) NOT NULL,
    montant DECIMAL(14,2) NOT NULL,
    type ENUM('prime','retenue','heure_sup','autre') NOT NULL DEFAULT 'prime',
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_variable_paie_salarie_mois_libelle (salarie_id, annee, mois, libelle),
    KEY idx_variable_paie_periode (annee, mois),
    CONSTRAINT fk_variable_paie_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_variable_paie_utilisateur FOREIGN KEY (created_by)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_variable_paie_mois CHECK (mois BETWEEN 1 AND 12),
    CONSTRAINT chk_variable_paie_montant CHECK (montant <> 0)
) ENGINE=InnoDB;

-- ============================================================
-- 9. BLOC 7 — CONGÉS ET ABSENCES
-- ============================================================

CREATE TABLE solde_conge (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NOT NULL,
    type_conge_id INT UNSIGNED NOT NULL,
    annee SMALLINT UNSIGNED NOT NULL,
    jours_acquis DECIMAL(5,2) NOT NULL DEFAULT 0,
    jours_pris DECIMAL(5,2) NOT NULL DEFAULT 0,
    dernier_mois_credite TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_solde_conge_salarie_type_annee (salarie_id, type_conge_id, annee),
    KEY idx_solde_conge_annee (annee),
    CONSTRAINT fk_solde_conge_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_solde_conge_type FOREIGN KEY (type_conge_id)
        REFERENCES type_conge(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_solde_conge_mois CHECK (dernier_mois_credite BETWEEN 0 AND 12)
) ENGINE=InnoDB;

CREATE TABLE demande_conge (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NOT NULL,
    type_conge_id INT UNSIGNED NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    nombre_jours DECIMAL(4,1) NOT NULL,
    motif TEXT NULL,
    justificatif VARCHAR(255) NULL,
    statut_id INT UNSIGNED NOT NULL,
    date_demande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    valide_manager_par INT UNSIGNED NULL,
    date_validation_manager DATETIME NULL,
    traite_par INT UNSIGNED NULL,
    date_traitement DATETIME NULL,
    commentaire_validation TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_demande_conge_salarie (salarie_id),
    KEY idx_demande_conge_statut (statut_id),
    KEY idx_demande_conge_dates (date_debut, date_fin),
    CONSTRAINT fk_demande_conge_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_demande_conge_type FOREIGN KEY (type_conge_id)
        REFERENCES type_conge(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_demande_conge_statut FOREIGN KEY (statut_id)
        REFERENCES statut_conge(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_demande_conge_manager FOREIGN KEY (valide_manager_par)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_demande_conge_traite FOREIGN KEY (traite_par)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_demande_conge_dates CHECK (date_fin >= date_debut),
    CONSTRAINT chk_demande_conge_jours CHECK (nombre_jours > 0)
) ENGINE=InnoDB;

CREATE TABLE historique_statut_conge (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    demande_conge_id INT UNSIGNED NOT NULL,
    statut_id INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NULL,
    commentaire VARCHAR(255) NULL,
    date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_historique_conge (demande_conge_id),
    CONSTRAINT fk_historique_conge FOREIGN KEY (demande_conge_id)
        REFERENCES demande_conge(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_historique_conge_statut FOREIGN KEY (statut_id)
        REFERENCES statut_conge(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_historique_conge_utilisateur FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE absence (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salarie_id INT UNSIGNED NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    type ENUM('maladie','injustifiee','autorisee','autre') NOT NULL DEFAULT 'autre',
    motif VARCHAR(255) NULL,
    justificatif VARCHAR(255) NULL,
    justifie TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_absence_salarie (salarie_id),
    KEY idx_absence_dates (date_debut, date_fin),
    CONSTRAINT fk_absence_salarie FOREIGN KEY (salarie_id)
        REFERENCES salarie(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_absence_dates CHECK (date_fin >= date_debut)
) ENGINE=InnoDB;

-- ============================================================
-- 10. AUDIT ET NOTIFICATIONS
-- ============================================================

CREATE TABLE audit_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    entite VARCHAR(80) NOT NULL,
    entite_id INT UNSIGNED NULL,
    details_json JSON NULL,
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_utilisateur (utilisateur_id),
    KEY idx_audit_entite (entite, entite_id),
    KEY idx_audit_date (created_at),
    CONSTRAINT fk_audit_utilisateur FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notification (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    message VARCHAR(255) NOT NULL,
    lien VARCHAR(255) NULL,
    lu TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notification_utilisateur (utilisateur_id),
    KEY idx_notification_lu (lu),
    KEY idx_notification_date (created_at),
    CONSTRAINT fk_notification_utilisateur FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;


-- ============================================================
-- 5. NOYAU ERP (Achats, Stock, Ventes, Finance)
-- ============================================================


-- ============================================================
-- 1. RÉFÉRENTIELS (Module Achats/Stock/Ventes/Finance)
-- ============================================================

-- Table des articles/produits
CREATE TABLE article (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    libelle VARCHAR(100) NOT NULL,
    type ENUM('matiere_premiere', 'consommable', 'produit_fini') NOT NULL DEFAULT 'produit_fini',
    unite_mesure VARCHAR(20) DEFAULT 'Unité',
    seuil_mini INT UNSIGNED DEFAULT 0,
    prix_reference DECIMAL(14,2) DEFAULT 0.00,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_article_code (code),
    KEY idx_article_active (actif)
) ENGINE=InnoDB;

-- Table des magasins/entrepôts
CREATE TABLE magasin (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    libelle VARCHAR(100) NOT NULL,
    emplacement VARCHAR(100),
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_mag_code (code)
) ENGINE=InnoDB;

-- Table fournisseur
CREATE TABLE fournisseur (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    contact VARCHAR(100),
    email VARCHAR(100),
    telephone VARCHAR(20),
    adresse TEXT,
    delai_paiement_jours INT UNSIGNED DEFAULT 30,
    distance_km DECIMAL(6,2) NULL,
    conditions_paiement VARCHAR(255) NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_fournisseur_actif (actif)
) ENGINE=InnoDB;

-- Table client
CREATE TABLE client (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    contact VARCHAR(100),
    email VARCHAR(100),
    telephone VARCHAR(20),
    adresse TEXT,
    ville VARCHAR(100),
    code_postal VARCHAR(20),
    pays VARCHAR(50) DEFAULT 'Madagascar',
    tva_intra VARCHAR(30),
    plafond_credit DECIMAL(14,2) DEFAULT 0,
    conditions_paiement VARCHAR(100) DEFAULT '30 jours',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_client_actif (actif),
    KEY idx_client_ville (ville)
) ENGINE=InnoDB;

-- Table des taux de TVA (historique)
CREATE TABLE taux_tva (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    taux DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    date_debut DATE NOT NULL,
    date_fin DATE NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_taux_tva_periode (date_debut, date_fin),
    KEY idx_taux_tva_actif (actif)
) ENGINE=InnoDB;

-- Seuils d'approbation configurables
CREATE TABLE seuil_approbation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    niveau INT NOT NULL, -- N1, N2, N3
    role_approver VARCHAR(50) NOT NULL, -- 'chef_hierarchique', 'finance', 'dg', 'commercial'
    montant_max DECIMAL(14,2) NOT NULL,
    cumulatif TINYINT(1) NOT NULL DEFAULT 0,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_seuil_approbation (niveau, role_approver)
) ENGINE=InnoDB;

-- Seuils de consultation fournisseurs
CREATE TABLE seuil_consultation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_type VARCHAR(50) NOT NULL, -- 'demande_achat', 'proforma'
    montant_seuil DECIMAL(14,2) NOT NULL,
    nb_min_offres TINYINT UNSIGNED NOT NULL DEFAULT 3,
    nb_max_offres TINYINT UNSIGNED NOT NULL DEFAULT 5,
    seuil_ecart_prix_pourcent DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    seuil_ecart_delai_jours INT UNSIGNED NOT NULL DEFAULT 3,
    seuil_ecart_paiement_jours INT UNSIGNED NOT NULL DEFAULT 5,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_seuil_consultation (document_type)
) ENGINE=InnoDB;

-- Tolérances de rapprochement (facturation)
CREATE TABLE tolerance_rapprochement (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_type VARCHAR(50) NOT NULL, -- 'facture_fournisseur', 'facture_client'
    pourcent_prix DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    pourcent_quantite DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- 2. ACHATS : Demande, Consultation, Choix, BC, Réception
-- ============================================================

-- Statuts pour demande d'achat
CREATE TABLE statut_da (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE,
    ordre INT NOT NULL DEFAULT 0,
    couleur VARCHAR(7) DEFAULT '#6c757d',
    actif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Demande d'achat
CREATE TABLE demande_achat (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    departement_id INT UNSIGNED NOT NULL,
    justification TEXT,
    urgence TINYINT(1) NOT NULL DEFAULT 0,
    date_souhaitee DATE,
    statut_id INT UNSIGNED NOT NULL DEFAULT 1,
    montant_estime DECIMAL(14,2) NOT NULL DEFAULT 0,
    centre_cout ENUM('rh', 'achat') DEFAULT 'rh',
    statut_achat VARCHAR(40) DEFAULT 'EN_ATTENTE_STOCK',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_da_utilisateur (utilisateur_id),
    CONSTRAINT fk_da_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_da_departement FOREIGN KEY (departement_id) REFERENCES departement(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_da_statut FOREIGN KEY (statut_id) REFERENCES statut_da(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Lignes de demande d'achat
CREATE TABLE demande_achat_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    demande_achat_id INT UNSIGNED NOT NULL,
    article_id INT UNSIGNED NOT NULL,
    quantite INT UNSIGNED NOT NULL,
    qte_stock_couverte INT UNSIGNED NOT NULL DEFAULT 0,
    qte_a_acheter INT UNSIGNED NOT NULL DEFAULT 0,
    stock_disponible INT UNSIGNED NOT NULL DEFAULT 0,
    qte_stock_confirmee INT UNSIGNED NULL,
    stock_confirme_par INT UNSIGNED NULL,
    statut_ligne ENUM('A_VERIFIER', 'A_CONFIRMER', 'ATTENTE_MAGASINIER', 'SATISFAITE_STOCK', 'ACHAT_PARTIEL', 'A_ACHETER') NOT NULL DEFAULT 'A_VERIFIER',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_dal_da (demande_achat_id),
    CONSTRAINT fk_dal_da FOREIGN KEY (demande_achat_id) REFERENCES demande_achat(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_dal_article FOREIGN KEY (article_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Historique des changements de statut DA
CREATE TABLE historique_da (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    demande_achat_id INT UNSIGNED NOT NULL,
    ancien_statut VARCHAR(50) NOT NULL,
    nouveau_statut VARCHAR(50) NOT NULL,
    changement_par INT UNSIGNED NOT NULL,
    motif_code VARCHAR(50),
    commentaire TEXT,
    date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_hda_da (demande_achat_id),
    CONSTRAINT fk_hda_da FOREIGN KEY (demande_achat_id) REFERENCES demande_achat(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_hda_utilisateur FOREIGN KEY (changement_par) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Table d'approbation générique
-- « bande » de validation = niveau / étape de la chaîne d'approbation (colonne level).
-- Chaque bande est décidée par un approbateur ; un rejet arrête la chaîne.
CREATE TABLE approval_step (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_type VARCHAR(50) NOT NULL,
    document_id INT UNSIGNED NOT NULL,
    level INT NOT NULL,
    approver_id INT UNSIGNED NOT NULL,
    decision ENUM('En attente', 'Approuvé', 'Rejeté') DEFAULT 'En attente',
    commentaire TEXT,
    decided_at DATETIME,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_ap_document (document_type, document_id),
    CONSTRAINT fk_ap_approver FOREIGN KEY (approver_id) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Motifs d'annulation/rejet
CREATE TABLE motif_annulation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_type VARCHAR(50) NOT NULL,
    motif VARCHAR(255) NOT NULL,
    code_court VARCHAR(50) NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_motif_code (document_type, code_court)
) ENGINE=InnoDB;

-- Consultation fournisseurs
CREATE TABLE consultation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    demande_achat_id INT UNSIGNED NOT NULL,
    statut ENUM('EN_ATTENTE', 'EN_COURS', 'TERMINE') DEFAULT 'EN_ATTENTE',
    date_debut DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_fin DATETIME NULL,
    commentaire TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_cons_da (demande_achat_id),
    KEY idx_cons_da (demande_achat_id),
    CONSTRAINT fk_cons_da FOREIGN KEY (demande_achat_id) REFERENCES demande_achat(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Offres fournisseurs
CREATE TABLE offre_fournisseur (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consultation_id INT UNSIGNED NOT NULL,
    fournisseur_id INT UNSIGNED NOT NULL,
    delai_livraison INT UNSIGNED NOT NULL,
    delai_paiement INT UNSIGNED NOT NULL,
    conditions TEXT,
    qualite ENUM('STANDARD', 'SUP', 'PREMIUM') DEFAULT 'STANDARD',
    fichier_proforma VARCHAR(255),
    statut ENUM('SOUMIS', 'ANALYSE', 'CHOISI', 'REJETE') DEFAULT 'SOUMIS',
    score_comparatif DECIMAL(10,2),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_of_cons (consultation_id),
    UNIQUE KEY uk_of_fourn_cons (consultation_id, fournisseur_id),
    CONSTRAINT fk_of_cons FOREIGN KEY (consultation_id) REFERENCES consultation(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_of_fourn FOREIGN KEY (fournisseur_id) REFERENCES fournisseur(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Lignes d'offre fournisseur
CREATE TABLE offre_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    offre_id INT UNSIGNED NOT NULL,
    article_id INT UNSIGNED NOT NULL,
    da_ligne_id INT UNSIGNED NULL,
    prix_unitaire DECIMAL(14,2) NOT NULL,
    quantite_offre INT UNSIGNED NOT NULL,
    remise_pourcent DECIMAL(5,2) DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_ol_offre (offre_id),
    CONSTRAINT fk_ol_offre FOREIGN KEY (offre_id) REFERENCES offre_fournisseur(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ol_article FOREIGN KEY (article_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ol_da_ligne FOREIGN KEY (da_ligne_id) REFERENCES demande_achat_ligne(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Choix fournisseur
CREATE TABLE choix_fournisseur (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    demande_achat_id INT UNSIGNED NOT NULL,
    offre_id INT UNSIGNED NOT NULL,
    motif TEXT,
    avantages TEXT,
    inconvenients TEXT,
    date_choix DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    choisi_par INT UNSIGNED NOT NULL,
    statut ENUM('EN_ATTENTE', 'VALIDEE', 'REJETEE') DEFAULT 'EN_ATTENTE',
    commentaire_final TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_cf_da (demande_achat_id),
    CONSTRAINT fk_cf_da FOREIGN KEY (demande_achat_id) REFERENCES demande_achat(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cf_offre FOREIGN KEY (offre_id) REFERENCES offre_fournisseur(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_cf_choisi_par FOREIGN KEY (choisi_par) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Validation du choix fournisseur (circuit approbation)
CREATE TABLE choix_fournisseur_validation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    choix_id INT UNSIGNED NOT NULL,
    ordre TINYINT UNSIGNED NOT NULL,
    role_approbateur VARCHAR(40) NOT NULL,
    valideur_id INT UNSIGNED NULL,
    decision ENUM('EN_ATTENTE', 'APPROUVE', 'REJETE') NOT NULL DEFAULT 'EN_ATTENTE',
    poids TINYINT UNSIGNED NOT NULL DEFAULT 1,
    commentaire TEXT,
    date_decision DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_choix_ordre (choix_id, ordre),
    KEY idx_choix_validation_pending (choix_id, decision),
    CONSTRAINT fk_cfv_choix FOREIGN KEY (choix_id) REFERENCES choix_fournisseur(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cfv_valideur FOREIGN KEY (valideur_id) REFERENCES utilisateur(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Bon de commande
CREATE TABLE bon_commande (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    demande_achat_id INT UNSIGNED NOT NULL,
    fournisseur_id INT UNSIGNED NOT NULL,
    reference VARCHAR(50) UNIQUE NOT NULL,
    date_creation DATETIME NOT NULL,
    date_validation DATETIME NULL,
    valide_par INT UNSIGNED NULL,
    montant_ht DECIMAL(14,2) NOT NULL DEFAULT 0,
    montant_tva DECIMAL(14,2) NOT NULL DEFAULT 0,
    montant_ttc DECIMAL(14,2) NOT NULL DEFAULT 0,
    statut ENUM('Brouillon', 'Validé', 'Reçu partiel', 'Clôturé', 'Annulé') DEFAULT 'Brouillon',
    engagement_budgetaire TINYINT(1) NOT NULL DEFAULT 0,
    delai_livraison INT UNSIGNED NULL,
    delai_paiement INT UNSIGNED NULL,
    conditions_paiement TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_bc_da (demande_achat_id),
    CONSTRAINT fk_bc_da FOREIGN KEY (demande_achat_id) REFERENCES demande_achat(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_bc_fourn FOREIGN KEY (fournisseur_id) REFERENCES fournisseur(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_bc_valide FOREIGN KEY (valide_par) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Lignes de bon de commande
CREATE TABLE bon_commande_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bon_commande_id INT UNSIGNED NOT NULL,
    article_id INT UNSIGNED NOT NULL,
    da_ligne_id INT UNSIGNED NULL,
    quantite_commandee INT UNSIGNED NOT NULL,
    prix_unitaire DECIMAL(14,2) NOT NULL,
    taux_tva_fige DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    remise_pourcent DECIMAL(5,2) DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_bcl_bc (bon_commande_id),
    CONSTRAINT fk_bcl_bc FOREIGN KEY (bon_commande_id) REFERENCES bon_commande(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bcl_article FOREIGN KEY (article_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_bcl_da_ligne FOREIGN KEY (da_ligne_id) REFERENCES demande_achat_ligne(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Versions/Avenants du BC
CREATE TABLE bon_commande_version (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bon_commande_id INT UNSIGNED NOT NULL,
    version_parent INT UNSIGNED NULL,
    date_version DATETIME NOT NULL,
    motif_avenant TEXT,
    montant_ht DECIMAL(14,2) NOT NULL,
    montant_tva DECIMAL(14,2) NOT NULL,
    montant_ttc DECIMAL(14,2) NOT NULL,
    statut ENUM('Brouillon', 'Validé') DEFAULT 'Brouillon',
    valide_par INT UNSIGNED NULL,
    instantane_json JSON,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_bcv_bc (bon_commande_id),
    CONSTRAINT fk_bcv_bc FOREIGN KEY (bon_commande_id) REFERENCES bon_commande(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bcv_parent FOREIGN KEY (version_parent) REFERENCES bon_commande_version(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Engagement budgétaire
CREATE TABLE engagement_budgetaire (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bon_commande_id INT UNSIGNED NOT NULL,
    demande_achat_id INT UNSIGNED NOT NULL,
    departement_id INT UNSIGNED NOT NULL,
    montant_engage DECIMAL(14,2) NOT NULL DEFAULT 0,
    montant_restant DECIMAL(14,2) NOT NULL DEFAULT 0,
    annee SMALLINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_engagement (bon_commande_id),
    KEY idx_eng_da (demande_achat_id),
    CONSTRAINT fk_eng_bc FOREIGN KEY (bon_commande_id) REFERENCES bon_commande(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_eng_da FOREIGN KEY (demande_achat_id) REFERENCES demande_achat(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_eng_dept FOREIGN KEY (departement_id) REFERENCES departement(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 3. RÉCEPTION, RETOUR, RÉCLAMATION
-- ============================================================

-- Réception des marchandises
CREATE TABLE reception (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bon_commande_id INT UNSIGNED NOT NULL,
    numero_bl_fournisseur VARCHAR(50),
    date_reception DATETIME NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    statut ENUM('CONFORME', 'PBM', 'RECU_PARTIAL', 'CLOTURE') DEFAULT 'CONFORME',
    commentaire_reception TEXT,
    cloture_manuelle TINYINT(1) NOT NULL DEFAULT 0,
    motif_cloture TEXT,
    cloture_par INT UNSIGNED NULL,
    date_cloture DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_rec_bc (bon_commande_id),
    CONSTRAINT fk_rec_bc FOREIGN KEY (bon_commande_id) REFERENCES bon_commande(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Lignes de réception
CREATE TABLE reception_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reception_id INT UNSIGNED NOT NULL,
    bon_commande_ligne_id INT UNSIGNED NOT NULL,
    quantite_recue INT UNSIGNED NOT NULL,
    quantite_acceptee INT UNSIGNED NOT NULL,
    quantite_refusee INT UNSIGNED NOT NULL,
    motif_refus VARCHAR(255),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_rl_rec (reception_id),
    CONSTRAINT fk_rl_rec FOREIGN KEY (reception_id) REFERENCES reception(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rl_bcl FOREIGN KEY (bon_commande_ligne_id) REFERENCES bon_commande_ligne(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Réclamations
CREATE TABLE reclamation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bc_id INT UNSIGNED NOT NULL,
    bc_ligne_id INT UNSIGNED NOT NULL,
    reception_ligne_id INT UNSIGNED NULL,
    type ENUM('MALA_QUALITE', 'DOMMAGE', 'RETARD', 'AUTRE') NOT NULL,
    commentaire TEXT NOT NULL,
    statut ENUM('OUVERTE', 'EN_COURS', 'CLOTUREE') DEFAULT 'OUVERTE',
    motif_retour_fournisseur TEXT,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_cloture DATETIME NULL,
    cloture_par INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_rec_bc (bc_id),
    CONSTRAINT fk_recl_bc FOREIGN KEY (bc_id) REFERENCES bon_commande(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rec_bcl FOREIGN KEY (bc_ligne_id) REFERENCES bon_commande_ligne(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_rec_rl FOREIGN KEY (reception_ligne_id) REFERENCES reception_ligne(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_rec_cloture FOREIGN KEY (cloture_par) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Retour fournisseur
-- NB : fk_rf_avoir cible avoir_fournisseur, créée plus bas (autorisé grâce à FOREIGN_KEY_CHECKS=0).
CREATE TABLE retour_fournisseur (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reclamation_id INT UNSIGNED NOT NULL,
    reception_ligne_id INT UNSIGNED NULL,
    date_retour DATETIME NOT NULL,
    motif_retour VARCHAR(255) NOT NULL,
    statut ENUM('EN_COURS', 'RECU', 'TRAITE') DEFAULT 'EN_COURS',
    avoir_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_rf_recl (reclamation_id),
    CONSTRAINT fk_rf_recl FOREIGN KEY (reclamation_id) REFERENCES reclamation(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rf_rl FOREIGN KEY (reception_ligne_id) REFERENCES reception_ligne(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_rf_avoir FOREIGN KEY (avoir_id) REFERENCES avoir_fournisseur(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Lignes de retour fournisseur
CREATE TABLE retour_fournisseur_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    retour_id INT UNSIGNED NOT NULL,
    article_id INT UNSIGNED NOT NULL,
    quantite_retournee INT UNSIGNED NOT NULL,
    motif_etat VARCHAR(100),
    etat_final ENUM('REPARABLE', 'RECYCLABLE', 'DECHET') DEFAULT 'REPARABLE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_rfl_retour (retour_id),
    CONSTRAINT fk_rfl_retour FOREIGN KEY (retour_id) REFERENCES retour_fournisseur(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rfl_article FOREIGN KEY (article_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 4. STOCK : Gestion des lots et inventaires
-- ============================================================

-- Stock par lot par article par magasin
CREATE TABLE stock_lot (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    article_id INT UNSIGNED NOT NULL,
    magasin_id INT UNSIGNED NOT NULL,
    numero_lot VARCHAR(50) NOT NULL,
    statut ENUM('DISPONIBLE', 'QUARANTAINE', 'RESERVE') DEFAULT 'DISPONIBLE',
    quantite INT UNSIGNED NOT NULL DEFAULT 0,
    date_entree DATE NOT NULL,
    date_sortie_prevue DATE NULL,
    date_expiration DATE NULL,
    motif_quarantaine VARCHAR(255),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_stock_lot (article_id, magasin_id, numero_lot),
    KEY idx_sl_article (article_id),
    KEY idx_sl_statut (statut),
    CONSTRAINT fk_sl_article FOREIGN KEY (article_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_sl_magasin FOREIGN KEY (magasin_id) REFERENCES magasin(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Réservation de stock
CREATE TABLE reservation_stock (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stock_lot_id INT UNSIGNED NOT NULL,
    demande_achat_ligne_id INT UNSIGNED NULL,
    quantite_reservee INT UNSIGNED NOT NULL,
    date_reservation DATETIME NOT NULL,
    date_expiration_reservation DATE NULL,
    utilisateur_id INT UNSIGNED NULL,
    statut ENUM('ACTIVE', 'EXPIREE', 'LIBEREE') DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_rs_lot (stock_lot_id),
    CONSTRAINT fk_rs_lot FOREIGN KEY (stock_lot_id) REFERENCES stock_lot(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rs_dal FOREIGN KEY (demande_achat_ligne_id) REFERENCES demande_achat_ligne(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Inventaires
CREATE TABLE inventaire (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    magasin_id INT UNSIGNED NOT NULL,
    date_inventaire DATE NOT NULL,
    statut ENUM('EN_COURS', 'TERMINE', 'APPROUVE') DEFAULT 'EN_COURS',
    commentaire TEXT,
    aveugle TINYINT(1) NOT NULL DEFAULT 0,
    cree_par INT UNSIGNED NOT NULL,
    approuve_par INT UNSIGNED NULL,
    date_approbation DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_inv_magasin (magasin_id),
    CONSTRAINT fk_inv_magasin FOREIGN KEY (magasin_id) REFERENCES magasin(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_inv_cree_par FOREIGN KEY (cree_par) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_inv_approuve_par FOREIGN KEY (approuve_par) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Lignes d'inventaire
CREATE TABLE inventaire_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    inventaire_id INT UNSIGNED NOT NULL,
    magasin_id INT UNSIGNED NOT NULL,
    article_id INT UNSIGNED NOT NULL,
    quantite_physique INT UNSIGNED NOT NULL,
    quantite_theorique INT UNSIGNED NOT NULL DEFAULT 0,
    ecart INT NOT NULL DEFAULT 0,
    motif_ecart VARCHAR(255),
    action_quarantaine ENUM('LIBERER', 'RETOUR_FOURNISSEUR', 'REBUT') NULL,
    valide_par INT UNSIGNED NULL,
    date_validation DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_il_inventaire (inventaire_id),
    CONSTRAINT fk_il_inventaire FOREIGN KEY (inventaire_id) REFERENCES inventaire(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_il_article FOREIGN KEY (article_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_il_magasin FOREIGN KEY (magasin_id) REFERENCES magasin(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Mouvements de stock (UNIQUE = idempotence)
CREATE TABLE mouvement_stock (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    produit_id INT UNSIGNED NOT NULL,
    magasin_id INT UNSIGNED NOT NULL,
    type_mouvement ENUM('Entrée', 'Sortie', 'Ajustement') NOT NULL,
    quantite INT NOT NULL,
    lot_id INT UNSIGNED NULL,
    source_type ENUM('DEMANDE_ACHAT', 'BON_COMMANDE', 'RECEPTION', 'INVENTAIRE', 'AJUSTEMENT', 'RETOUR_FOURNISSEUR', 'RETOUR_CLIENT', 'LIVRAISON_CLIENT', 'TRANSFERT', 'REBUT', 'LIBERATION_QUARANTAINE') NOT NULL,
    source_id INT UNSIGNED NOT NULL,
    source_ligne_id INT UNSIGNED NOT NULL,
    quantite_signalee INT UNSIGNED NOT NULL,
    date_mouvement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_mouv_unique (type_mouvement, source_type, source_id, source_ligne_id),
    KEY idx_ms_produit (produit_id),
    KEY idx_ms_date (date_mouvement),
    CONSTRAINT fk_ms_article FOREIGN KEY (produit_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ms_magasin FOREIGN KEY (magasin_id) REFERENCES magasin(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ms_lot FOREIGN KEY (lot_id) REFERENCES stock_lot(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 5. FINANCE : Factures fournisseurs, paiements, avoirs
-- ============================================================

-- Factures fournisseurs
CREATE TABLE facture_fournisseur (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fournisseur_id INT UNSIGNED NOT NULL,
    bon_commande_id INT UNSIGNED NULL,
    numero_facture VARCHAR(50) NOT NULL,
    date_facture DATE NOT NULL,
    date_echeance DATE NULL,
    taux_tva DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    montant_ht DECIMAL(14,2) NOT NULL DEFAULT 0,
    montant_tva DECIMAL(14,2) NOT NULL DEFAULT 0,
    montant_ttc DECIMAL(14,2) NOT NULL DEFAULT 0,
    statut_validation ENUM('EN_ATTENTE', 'VALIDEE', 'BLOQUEE', 'REFUSEE') DEFAULT 'EN_ATTENTE',
    statut_reglement ENUM('À_PAYER', 'PARTIELLEMENT_PAYEE', 'SOLDEE', 'EN_RETARD') DEFAULT 'À_PAYER',
    commentaire_validation TEXT,
    utilisateur_valide INT UNSIGNED NULL,
    date_validation DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_ff_fourn_numero (fournisseur_id, numero_facture),
    KEY idx_ff_fourn (fournisseur_id),
    CONSTRAINT fk_ff_fourn FOREIGN KEY (fournisseur_id) REFERENCES fournisseur(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ff_bc FOREIGN KEY (bon_commande_id) REFERENCES bon_commande(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_ff_valide FOREIGN KEY (utilisateur_valide) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Lignes de facture fournisseur
CREATE TABLE facture_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    facture_fournisseur_id INT UNSIGNED NOT NULL,
    article_id INT UNSIGNED NOT NULL,
    quantite INT UNSIGNED NOT NULL,
    prix_unitaire DECIMAL(14,2) NOT NULL,
    remise_pourcent DECIMAL(5,2) DEFAULT 0,
    montant_ligne DECIMAL(14,2) NOT NULL,
    taux_tva_fige DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_fl_ff (facture_fournisseur_id),
    CONSTRAINT fk_fl_ff FOREIGN KEY (facture_fournisseur_id) REFERENCES facture_fournisseur(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_fl_article FOREIGN KEY (article_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Rapprochement 3-pièces
CREATE TABLE rapprochement_ecart (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    facture_fournisseur_id INT UNSIGNED NOT NULL,
    article_id INT UNSIGNED NULL,
    ecart_quantite INT NOT NULL DEFAULT 0,
    ecart_montant DECIMAL(14,2) NOT NULL DEFAULT 0,
    motif_bloque VARCHAR(255),
    decision VARCHAR(50),
    decider_par INT UNSIGNED NULL,
    date_decision DATETIME NULL,
    commentaire TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_re_ff (facture_fournisseur_id),
    CONSTRAINT fk_re_ff FOREIGN KEY (facture_fournisseur_id) REFERENCES facture_fournisseur(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_re_decider FOREIGN KEY (decider_par) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Paiements fournisseurs
CREATE TABLE paiement (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fournisseur_id INT UNSIGNED NOT NULL,
    montant DECIMAL(14,2) NOT NULL,
    mode_paiement ENUM('VIREMENT', 'CHEQUE', 'EMP', 'CARTE', 'AUTRE') NOT NULL,
    reference VARCHAR(100),
    date_paiement DATE NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pa_fourn (fournisseur_id),
    KEY idx_pa_date (date_paiement),
    CONSTRAINT fk_pa_fourn FOREIGN KEY (fournisseur_id) REFERENCES fournisseur(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pa_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Affectation des paiements aux factures
CREATE TABLE paiement_affectation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    paiement_id INT UNSIGNED NOT NULL,
    facture_fournisseur_id INT UNSIGNED NOT NULL,
    montant_applique DECIMAL(14,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_pa_affect (paiement_id, facture_fournisseur_id),
    KEY idx_pa_paiement (paiement_id),
    CONSTRAINT fk_pa_paiement FOREIGN KEY (paiement_id) REFERENCES paiement(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pa_facture FOREIGN KEY (facture_fournisseur_id) REFERENCES facture_fournisseur(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Avoir fournisseur
CREATE TABLE avoir_fournisseur (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    facture_fournisseur_id INT UNSIGNED NOT NULL,
    fournisseur_id INT UNSIGNED NOT NULL,
    montant_ht DECIMAL(14,2) NOT NULL,
    taux_tva DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    montant_tva DECIMAL(14,2) NOT NULL,
    montant_ttc DECIMAL(14,2) NOT NULL,
    motif VARCHAR(255) NOT NULL,
    statut ENUM('BROUILLON', 'VALIDE', 'UTILISE') DEFAULT 'BROUILLON',
    utilisateur_id INT UNSIGNED NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_af_ff (facture_fournisseur_id),
    CONSTRAINT fk_af_ff FOREIGN KEY (facture_fournisseur_id) REFERENCES facture_fournisseur(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_af_fourn FOREIGN KEY (fournisseur_id) REFERENCES fournisseur(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_af_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Lignes d'avoir fournisseur
CREATE TABLE avoir_fournisseur_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    avoir_fournisseur_id INT UNSIGNED NOT NULL,
    article_id INT UNSIGNED NOT NULL,
    quantite INT UNSIGNED NOT NULL,
    prix_unitaire DECIMAL(14,2) NOT NULL,
    remise_pourcent DECIMAL(5,2) DEFAULT 0,
    montant_ligne DECIMAL(14,2) NOT NULL,
    taux_tva_fige DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_afl_af (avoir_fournisseur_id),
    CONSTRAINT fk_afl_af FOREIGN KEY (avoir_fournisseur_id) REFERENCES avoir_fournisseur(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_afl_article FOREIGN KEY (article_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 6. VENTES : Client, Devis, Commande, Livraison, Facture, Encaissement
-- ============================================================

-- Devis
CREATE TABLE devis (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NOT NULL,
    reference VARCHAR(50) UNIQUE NOT NULL,
    date_devis DATE NOT NULL,
    date_validite DATE NOT NULL,
    montant_ht DECIMAL(14,2) NOT NULL DEFAULT 0,
    taux_tva DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    montant_tva DECIMAL(14,2) NOT NULL DEFAULT 0,
    montant_ttc DECIMAL(14,2) NOT NULL DEFAULT 0,
    statut ENUM('BROUILLON', 'ENVOYE', 'ACCEPTE', 'REFUSE', 'EXPIRE') DEFAULT 'BROUILLON',
    utilisateur_id INT UNSIGNED NOT NULL,
    commentaire TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_dev_client (client_id),
    CONSTRAINT fk_dev_client FOREIGN KEY (client_id) REFERENCES client(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_dev_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE devis_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    devis_id INT UNSIGNED NOT NULL,
    article_id INT UNSIGNED NOT NULL,
    quantite INT UNSIGNED NOT NULL,
    prix_unitaire DECIMAL(14,2) NOT NULL,
    remise_pourcent DECIMAL(5,2) DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_dl_dev (devis_id),
    CONSTRAINT fk_dl_dev FOREIGN KEY (devis_id) REFERENCES devis(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_dl_article FOREIGN KEY (article_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Commande client
CREATE TABLE commande_client (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NOT NULL,
    devis_id INT UNSIGNED NULL,
    reference VARCHAR(50) UNIQUE NOT NULL,
    date_commande DATE NOT NULL,
    date_livraison_souhaitee DATE NULL,
    montant_ht DECIMAL(14,2) NOT NULL DEFAULT 0,
    taux_tva DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    montant_tva DECIMAL(14,2) NOT NULL DEFAULT 0,
    montant_ttc DECIMAL(14,2) NOT NULL DEFAULT 0,
    statut ENUM('BROUILLON', 'VALIDEE', 'EN_PREPARATION', 'LIVREE_PARTIELLE', 'LIVREE', 'FACTUREE', 'ANNULEE') DEFAULT 'BROUILLON',
    utilisateur_id INT UNSIGNED NOT NULL,
    commentaire TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_cc_client (client_id),
    CONSTRAINT fk_cc_client FOREIGN KEY (client_id) REFERENCES client(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cc_devis FOREIGN KEY (devis_id) REFERENCES devis(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_cc_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE commande_client_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    commande_client_id INT UNSIGNED NOT NULL,
    article_id INT UNSIGNED NOT NULL,
    quantite_commandee INT UNSIGNED NOT NULL,
    quantite_livree INT UNSIGNED NOT NULL DEFAULT 0,
    quantite_facturee INT UNSIGNED NOT NULL DEFAULT 0,
    prix_unitaire DECIMAL(14,2) NOT NULL,
    remise_pourcent DECIMAL(5,2) DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_ccl_cc (commande_client_id),
    CONSTRAINT fk_ccl_cc FOREIGN KEY (commande_client_id) REFERENCES commande_client(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ccl_article FOREIGN KEY (article_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Livraison client
CREATE TABLE livraison_client (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    commande_client_id INT UNSIGNED NOT NULL,
    reference VARCHAR(50) UNIQUE NOT NULL,
    date_livraison DATE NOT NULL,
    transporteur VARCHAR(100),
    reference_transport VARCHAR(100),
    statut ENUM('BROUILLON', 'EXPEDIEE', 'LIVREE', 'RETOUR') DEFAULT 'BROUILLON',
    utilisateur_id INT UNSIGNED NOT NULL,
    commentaire TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_lc_cc (commande_client_id),
    CONSTRAINT fk_lc_cc FOREIGN KEY (commande_client_id) REFERENCES commande_client(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_lc_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE livraison_client_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    livraison_client_id INT UNSIGNED NOT NULL,
    commande_client_ligne_id INT UNSIGNED NOT NULL,
    quantite_livree INT UNSIGNED NOT NULL,
    quantite_retour INT UNSIGNED NOT NULL DEFAULT 0,
    etat ENUM('CONFORME', 'ABIME', 'MANQUANT') DEFAULT 'CONFORME',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_lcl_lc (livraison_client_id),
    CONSTRAINT fk_lcl_lc FOREIGN KEY (livraison_client_id) REFERENCES livraison_client(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_lcl_cl FOREIGN KEY (commande_client_ligne_id) REFERENCES commande_client_ligne(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Facture client
CREATE TABLE facture_client (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NOT NULL,
    commande_client_id INT UNSIGNED NULL,
    livraison_client_id INT UNSIGNED NULL,
    reference VARCHAR(50) UNIQUE NOT NULL,
    date_facture DATE NOT NULL,
    date_echeance DATE NOT NULL,
    montant_ht DECIMAL(14,2) NOT NULL DEFAULT 0,
    taux_tva DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    montant_tva DECIMAL(14,2) NOT NULL DEFAULT 0,
    montant_ttc DECIMAL(14,2) NOT NULL DEFAULT 0,
    statut ENUM('BROUILLON', 'EMITTEE', 'PARTIELLEMENT_PAYEE', 'PAYEE', 'EN_RETARD', 'ANNULEE') DEFAULT 'BROUILLON',
    utilisateur_id INT UNSIGNED NOT NULL,
    commentaire TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_fc_client (client_id),
    CONSTRAINT fk_fc_client FOREIGN KEY (client_id) REFERENCES client(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_fc_cc FOREIGN KEY (commande_client_id) REFERENCES commande_client(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_fc_lc FOREIGN KEY (livraison_client_id) REFERENCES livraison_client(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_fc_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE facture_client_ligne (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    facture_client_id INT UNSIGNED NOT NULL,
    article_id INT UNSIGNED NOT NULL,
    quantite INT UNSIGNED NOT NULL,
    prix_unitaire DECIMAL(14,2) NOT NULL,
    remise_pourcent DECIMAL(5,2) DEFAULT 0,
    montant_ligne DECIMAL(14,2) NOT NULL,
    taux_tva_fige DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_fcl_fc (facture_client_id),
    CONSTRAINT fk_fcl_fc FOREIGN KEY (facture_client_id) REFERENCES facture_client(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_fcl_article FOREIGN KEY (article_id) REFERENCES article(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Encaissements
CREATE TABLE encaissement (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NOT NULL,
    montant DECIMAL(14,2) NOT NULL,
    mode_paiement ENUM('VIREMENT', 'CHEQUE', 'EMP', 'CARTE', 'AUTRE') NOT NULL,
    reference VARCHAR(100),
    date_encaissement DATE NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ec_client (client_id),
    KEY idx_ec_date (date_encaissement),
    CONSTRAINT fk_ec_client FOREIGN KEY (client_id) REFERENCES client(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ec_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE encaissement_affectation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    encaissement_id INT UNSIGNED NOT NULL,
    facture_client_id INT UNSIGNED NOT NULL,
    montant_applique DECIMAL(14,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_ec_affect (encaissement_id, facture_client_id),
    KEY idx_ec_encaissement (encaissement_id),
    CONSTRAINT fk_ec_encaissement FOREIGN KEY (encaissement_id) REFERENCES encaissement(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ec_facture FOREIGN KEY (facture_client_id) REFERENCES facture_client(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;


-- Clés étrangères de rattachement de l'utilisateur (hiérarchie / département / poste)
ALTER TABLE utilisateur
    ADD CONSTRAINT fk_utilisateur_manager FOREIGN KEY (manager_id) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL,
    ADD CONSTRAINT fk_utilisateur_departement FOREIGN KEY (departement_id) REFERENCES departement(id) ON UPDATE CASCADE ON DELETE SET NULL,
    ADD CONSTRAINT fk_utilisateur_poste FOREIGN KEY (poste_id) REFERENCES poste(id) ON UPDATE CASCADE ON DELETE SET NULL;

-- Colonnes virtuelles d'alias attendues par les modèles (article.code/libelle/seuil_mini)
ALTER TABLE article
  ADD COLUMN reference VARCHAR(50) AS (code) VIRTUAL,
  ADD COLUMN designation VARCHAR(100) AS (libelle) VIRTUAL,
  ADD COLUMN seuil_alerte INT AS (seuil_mini) VIRTUAL;

-- ============================================================
-- PROFORMAS (module consultation/choix fournisseur, ancienne génération)
-- ============================================================
CREATE TABLE IF NOT EXISTS proforma (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    demande_achat_id INT UNSIGNED NOT NULL,
    fournisseur_id INT UNSIGNED NOT NULL,
    reference_fournisseur VARCHAR(100) NULL,
    date_proforma DATE NULL,
    delai_paiement INT UNSIGNED NULL,
    conditions_paiement VARCHAR(255) NULL,
    conditions TEXT NULL,
    montant_ht DECIMAL(14,2) NOT NULL DEFAULT 0,
    montant_tva DECIMAL(14,2) NOT NULL DEFAULT 0,
    montant_ttc DECIMAL(14,2) NOT NULL DEFAULT 0,
    statut VARCHAR(30) NOT NULL DEFAULT 'EN_ATTENTE',
    urgence TINYINT(1) NOT NULL DEFAULT 0,
    notes_analyse TEXT NULL,
    score_comparatif DECIMAL(10,2) NULL,
    est_choisi TINYINT(1) NOT NULL DEFAULT 0,
    choisi_par INT UNSIGNED NULL,
    date_choix DATETIME NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_proforma_da (demande_achat_id),
    KEY idx_proforma_fournisseur (fournisseur_id),
    KEY idx_proforma_statut (statut),
    CONSTRAINT fk_proforma_da FOREIGN KEY (demande_achat_id) REFERENCES demande_achat(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_proforma_fournisseur FOREIGN KEY (fournisseur_id) REFERENCES fournisseur(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_proforma_choisi_par FOREIGN KEY (choisi_par) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- PARAMÈTRES APPLICATIFS
-- ============================================================
CREATE TABLE IF NOT EXISTS parametre (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cle VARCHAR(80) NOT NULL,
    valeur TEXT NULL,
    description VARCHAR(255) NULL,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_parametre_cle (cle)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;


-- ============================================================
-- VUES UTILES
-- ============================================================

-- Vue de compatibilité : ancien nom des seuils d'approbation (lecture seule)
CREATE OR REPLACE VIEW approval_config AS
SELECT s.id, t.document_type, s.niveau AS level, s.niveau AS ordre,
       s.role_approver, s.montant_max, s.cumulatif, s.actif
FROM seuil_approbation s
CROSS JOIN (
    SELECT 'demande_achat' AS document_type
    UNION ALL SELECT 'proforma'
    UNION ALL SELECT 'bon_commande'
    UNION ALL SELECT 'choix_fournisseur'
    UNION ALL SELECT 'facture_fournisseur'
) t;

-- Vue : Stock disponible par article
-- (sous-requêtes pour éviter la multiplication des lignes entre lots et réservations)
CREATE OR REPLACE VIEW v_stock_disponible AS
SELECT
    a.id AS article_id,
    a.code,
    a.libelle,
    a.unite_mesure,
    a.seuil_mini,
    COALESCE(sl.dispo, 0)       AS dispo,
    COALESCE(sl.quarantaine, 0) AS quarantaine,
    COALESCE(rs.reserve, 0)     AS reserve
FROM article a
LEFT JOIN (
    SELECT article_id,
           SUM(CASE WHEN statut = 'DISPONIBLE'  THEN quantite ELSE 0 END) AS dispo,
           SUM(CASE WHEN statut = 'QUARANTAINE' THEN quantite ELSE 0 END) AS quarantaine
    FROM stock_lot
    GROUP BY article_id
) sl ON sl.article_id = a.id
LEFT JOIN (
    SELECT sl2.article_id, SUM(rs2.quantite_reservee) AS reserve
    FROM reservation_stock rs2
    JOIN stock_lot sl2 ON sl2.id = rs2.stock_lot_id
    WHERE rs2.statut = 'ACTIVE'
    GROUP BY sl2.article_id
) rs ON rs.article_id = a.id
WHERE a.actif = 1;

-- Vue : Factures à payer
-- (sous-requêtes séparées pour additionner correctement avoirs et paiements)
CREATE OR REPLACE VIEW v_factures_a_payer AS
SELECT * FROM (
    SELECT
        f.id, f.numero_facture, f.date_facture, f.date_echeance,
        f.montant_ttc, f.statut_reglement,
        fo.nom AS fournisseur_nom,
        (f.montant_ttc - COALESCE(av.total_avoirs, 0) - COALESCE(pa.total_paye, 0)) AS reste_a_payer,
        DATEDIFF(CURDATE(), f.date_echeance) AS jours_retard
    FROM facture_fournisseur f
    JOIN fournisseur fo ON fo.id = f.fournisseur_id
    LEFT JOIN (
        SELECT facture_fournisseur_id, SUM(montant_ttc) AS total_avoirs
        FROM avoir_fournisseur WHERE statut = 'VALIDE'
        GROUP BY facture_fournisseur_id
    ) av ON av.facture_fournisseur_id = f.id
    LEFT JOIN (
        SELECT facture_fournisseur_id, SUM(montant_applique) AS total_paye
        FROM paiement_affectation
        GROUP BY facture_fournisseur_id
    ) pa ON pa.facture_fournisseur_id = f.id
    WHERE f.statut_validation = 'VALIDEE'
      AND f.statut_reglement IN ('À_PAYER', 'PARTIELLEMENT_PAYEE', 'EN_RETARD')
) x
WHERE x.reste_a_payer > 0.01;

-- Vue : Échéancier fournisseurs
CREATE OR REPLACE VIEW v_echeancier_fournisseurs AS
SELECT
    DATE_FORMAT(f.date_echeance, '%Y-%m') AS periode,
    COUNT(*) AS nb_factures,
    SUM(f.montant_ttc) AS total_ttc,
    SUM(f.montant_ttc - COALESCE(a.total_avoirs,0) - COALESCE(p.total_paye,0)) AS total_reste
FROM facture_fournisseur f
LEFT JOIN (
    SELECT facture_fournisseur_id, SUM(montant_ttc) AS total_avoirs
    FROM avoir_fournisseur WHERE statut = 'VALIDE'
    GROUP BY facture_fournisseur_id
) a ON a.facture_fournisseur_id = f.id
LEFT JOIN (
    SELECT facture_fournisseur_id, SUM(montant_applique) AS total_paye
    FROM paiement_affectation GROUP BY facture_fournisseur_id
) p ON p.facture_fournisseur_id = f.id
WHERE f.statut_validation = 'VALIDEE'
  AND f.statut_reglement IN ('À_PAYER', 'PARTIELLEMENT_PAYEE', 'EN_RETARD')
  AND f.date_echeance IS NOT NULL
GROUP BY DATE_FORMAT(f.date_echeance, '%Y-%m')
ORDER BY periode;