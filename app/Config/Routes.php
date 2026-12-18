<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ------------------------------------------------------------
// Public
// ------------------------------------------------------------
$routes->get('/', 'Annonce::index');
$routes->get('annonces', 'Annonce::index');
$routes->get('annonces/(:num)', 'Annonce::show/$1');
$routes->get('annonces/(:num)/postuler', 'Annonce::postulerForm/$1');
$routes->post('annonces/(:num)/postuler', 'Annonce::postuler/$1');

$routes->get('login', 'Auth::loginForm');
$routes->post('login', 'Auth::login');
$routes->get('inscription', 'Auth::inscriptionForm');
$routes->post('inscription', 'Auth::inscription');
$routes->post('logout', 'Auth::logout');
$routes->get('logout', 'Auth::logout');

// API JSON de consultation.
$routes->get('api/annonces', 'Api::annonces');
$routes->get('api/annonces/(:num)', 'Api::annonce/$1');
$routes->get('api/departements', 'Api::departements');
$routes->get('api/postes', 'Api::postes');

// ------------------------------------------------------------
// Espace connecté
// ------------------------------------------------------------
$routes->get('dashboard', 'Dashboard::index');
$routes->get('notifications', 'Dashboard::notifications');

// Besoins — Bloc 1
$routes->get('besoins', 'Besoin::index');
$routes->get('besoins/creer', 'Besoin::form');
$routes->get('besoins/file-rh', 'Besoin::fileRH');
$routes->get('besoins/file-dg', 'Besoin::fileDG');
$routes->post('besoins', 'Besoin::store');
$routes->get('besoins/(:num)', 'Besoin::show/$1');
$routes->post('besoins/(:num)/decider', 'Besoin::decider/$1');
$routes->post('besoins/(:num)/annonce', 'Besoin::creerAnnonce/$1');

// Annonces (gestion RH/DG)
$routes->get('admin/annonces', 'Annonce::admin');
$routes->get('admin/annonces/creer', 'Annonce::form');
$routes->post('admin/annonces', 'Annonce::store');
$routes->get('admin/annonces/(:num)/modifier', 'Annonce::edit/$1');
$routes->post('admin/annonces/(:num)', 'Annonce::update/$1');
$routes->post('annonces/(:num)/cloturer', 'Annonce::cloturer/$1');

// Candidatures
$routes->get('candidatures', 'Candidature::index');
$routes->get('candidatures/mes', 'Candidature::mes');
$routes->get('candidatures/(:num)', 'Candidature::show/$1');
$routes->post('candidatures/(:num)/statut', 'Candidature::changerStatut/$1');
$routes->get('candidatures/(:num)/proposition', 'Proposition::form/$1');
$routes->post('candidatures/(:num)/proposition', 'Proposition::store/$1');

// Entretiens
$routes->get('entretiens', 'Entretien::index');
$routes->get('entretiens/mes', 'Entretien::mes');
$routes->post('candidatures/(:num)/entretien', 'Entretien::planifier/$1');
$routes->post('entretiens/(:num)/repondre', 'Entretien::repondre/$1');
$routes->post('entretiens/(:num)/evaluer', 'Entretien::evaluer/$1');

// Propositions
$routes->get('propositions', 'Proposition::index');
$routes->get('propositions/mes', 'Proposition::mes');
$routes->get('propositions/file-rh', 'Proposition::fileRH');
$routes->get('propositions/file-dg', 'Proposition::fileDG');
$routes->get('propositions/(:num)/modifier', 'Proposition::editer/$1');
$routes->post('propositions/(:num)/modifier', 'Proposition::mettreAJour/$1');
$routes->post('propositions/(:num)/envoyer', 'Proposition::envoyer/$1');
$routes->get('propositions/(:num)/confirmation', 'Proposition::confirmation/$1');
$routes->get('propositions/(:num)', 'Proposition::show/$1');
$routes->post('propositions/elements/(:num)/repondre', 'Proposition::repondre/$1');
$routes->post('propositions/elements/(:num)/decider', 'Proposition::decider/$1');
$routes->post('propositions/(:num)/confirmer', 'Proposition::confirmer/$1');
$routes->post('propositions/(:num)/renoncer', 'Proposition::renoncer/$1');

// Contrats
$routes->get('contrats', 'Contrat::index');
$routes->get('contrats/mes', 'Contrat::mes');
$routes->get('contrats/echeance', 'Contrat::echeance');
$routes->get('contrats/salarie/(:num)', 'Contrat::salarie/$1');
$routes->get('contrats/onboarding/(:num)', 'Contrat::onboarding/$1');
$routes->post('contrats/onboarding/taches/(:num)', 'Contrat::onboardingTache/$1');
$routes->get('contrats/(:num)/renouveler', 'Contrat::renouveler/$1');
$routes->post('contrats/(:num)/renouveler', 'Contrat::renouveler/$1');
$routes->get('contrats/(:num)', 'Contrat::show/$1');
$routes->get('contrats/(:num)/pdf', 'Contrat::pdf/$1');
$routes->post('contrats/(:num)/rompre', 'Contrat::rompre/$1');

// Salariés et GED
$routes->get('salaries', 'Salarie::index');
$routes->get('salaries/(:num)', 'Salarie::show/$1');
$routes->get('salaries/(:num)/modifier', 'Salarie::modifier/$1');
$routes->post('salaries/(:num)/modifier', 'Salarie::modifier/$1');
$routes->post('salaries/(:num)/affectation', 'Salarie::affecter/$1');
$routes->get('dossiers', 'Salarie::dossiers');
$routes->get('dossiers/(:num)', 'Salarie::dossier/$1');
$routes->post('dossiers/(:num)/documents', 'Salarie::upload/$1');
$routes->get('documents/(:num)/download', 'Salarie::download/$1');
$routes->post('documents/(:num)/supprimer', 'Salarie::supprimerDocument/$1');

// Temps, pointage, planning, absences
$routes->get('pointages/mes', 'Pointage::mes');
$routes->get('pointages/feuille', 'Pointage::feuille');
$routes->get('pointages/equipe', 'Pointage::equipe');
$routes->post('pointages/calcul', 'Pointage::calculer');
$routes->post('pointages/entree', 'Pointage::entree');
$routes->post('pointages/sortie', 'Pointage::sortie');
$routes->post('pointages/saisir', 'Pointage::saisir');
$routes->get('pointages', 'Pointage::index');
$routes->get('pointages/anomalies', 'Pointage::anomalies');
$routes->post('pointages/anomalies/(:num)/resoudre', 'Pointage::resoudreAnomalie/$1');
$routes->post('pointages/absents', 'Pointage::marquerAbsents');
$routes->get('planning', 'Pointage::planning');
$routes->post('planning', 'Pointage::storePlanning');
$routes->get('absences', 'Pointage::absences');
$routes->post('absences', 'Pointage::storeAbsence');

// Congés
$routes->get('conges/mes', 'Conge::mes');
$routes->get('conges/creer', 'Conge::form');
$routes->post('conges', 'Conge::store');
$routes->get('conges/validation', 'Conge::validation');
$routes->get('conges/calendrier', 'Conge::calendrier');
$routes->get('conges/soldes', 'Conge::soldes');
$routes->get('conges/(:num)', 'Conge::show/$1');
$routes->post('conges/(:num)/manager', 'Conge::validerManager/$1');
$routes->post('conges/(:num)/rh', 'Conge::validerRh/$1');
$routes->post('conges/(:num)/refuser', 'Conge::refuser/$1');
$routes->post('conges/(:num)/annuler', 'Conge::annuler/$1');

// Paie variable
$routes->get('paie', 'Paie::index');
$routes->post('paie/variables', 'Paie::storeVariable');
$routes->post('paie/variables/(:num)/supprimer', 'Paie::supprimerVariable/$1');
$routes->get('paie/export', 'Paie::export');

// Rapports
$routes->get('rapports', 'Rapport::index');
$routes->get('rapports/export/(:segment)', 'Rapport::export/$1');

// Administration
$routes->get('admin', 'Admin::index');
$routes->get('admin/budgets', 'Admin::budgets');
$routes->post('admin/departements', 'Admin::storeDepartement');
$routes->post('admin/postes', 'Admin::storePoste');
$routes->post('admin/budgets', 'Admin::storeBudget');
$routes->get('admin/types-conge', 'Admin::typesConge');
$routes->post('admin/types-conge', 'Admin::storeTypeConge');
$routes->post('admin/droits-conge', 'Admin::storeDroitConge');
$routes->post('admin/jours-feries', 'Admin::storeJourFerie');
$routes->get('audit', 'Admin::audit');

// Demande d'Achat
$routes->get('demande_achat', 'DemandeAchatController::index');
$routes->get('demande_achat/creer', 'DemandeAchatController::create');
$routes->post('demande_achat', 'DemandeAchatController::store');
$routes->get('demande_achat/(:num)', 'DemandeAchatController::detail/$1');
$routes->get('demande_achat/mes', 'DemandeAchatController::mesDA');
$routes->get('demande_achat/mes/validation', 'DemandeAchatController::mesDAValidation');
$routes->post('demande_achat/(:num)/valider', 'DemandeAchatController::valider/$1');
$routes->post('demande_achat/(:num)/approuver', 'DemandeAchatController::approuver/$1');
$routes->post('demande_achat/(:num)/rejetter', 'DemandeAchatController::rejeter/$1');

// Étape service achat des demandes approuvées
$routes->get('achats', 'AchatController::index');
$routes->get('achats/(:num)/stock', 'AchatController::stock/$1');
$routes->post('achats/(:num)/stock', 'AchatController::stock/$1');
$routes->post('achats/(:num)/stock/confirmer', 'AchatController::confirmerStock/$1');
$routes->get('achats/(:num)/offres', 'AchatController::offres/$1');
$routes->post('achats/(:num)/offres', 'AchatController::enregistrerOffre/$1');
$routes->get('achats/(:num)/comparatif', 'AchatController::comparatif/$1');
$routes->post('achats/(:num)/choix', 'AchatController::proposerChoix/$1');
$routes->get('achats/(:num)/circuit', 'AchatController::circuit/$1');
$routes->post('achats/(:num)/circuit', 'AchatController::decider/$1');
$routes->get('achats/proformas/(:num)', 'AchatController::telechargerProforma/$1');

// Approbation
$routes->get('approuval/etapes', 'Approval::etapesEnCours');
$routes->post('approuval/decision', 'Approval::enregistrerDecision');
$routes->get('approuval/statut/(:num)', 'Approval::obtenirStatutGlobal/$1');

// ------------------------------------------------------------
// Réception, Réclamation, Retour (Module Achats - Réception partielle)
// ------------------------------------------------------------

// Bon de réception
$routes->get('bon_reception', 'BonReceptionController::index');
$routes->get('bon_reception/creer/(:num)', 'BonReceptionController::create/$1');
$routes->post('bon_reception/store', 'BonReceptionController::store');
$routes->get('bon_reception/show/(:num)', 'BonReceptionController::show/$1');
$routes->post('bon_reception/cloturer/(:num)', 'BonReceptionController::cloturer/$1');

// Réclamation
$routes->get('reclamation', 'ReclamationController::index');
$routes->get('reclamation/creer/(:num)', 'ReclamationController::create/$1');
$routes->post('reclamation/store', 'ReclamationController::store');
$routes->get('reclamation/show/(:num)', 'ReclamationController::show/$1');
$routes->post('reclamation/changer_statut/(:num)', 'ReclamationController::changerStatut/$1');
$routes->get('reclamation/bon_retour/(:num)', 'ReclamationController::creerBonRetour/$1');

// Bon de retour fournisseur
$routes->get('retour', 'BonRetourController::index');
$routes->get('retour/creer/(:num)', 'BonRetourController::create/$1');
$routes->get('retour/creer_reclamation/(:num)', 'BonRetourController::createFromReclamation/$1');
$routes->post('retour/store', 'BonRetourController::store');
$routes->get('retour/show/(:num)', 'BonRetourController::show/$1');
$routes->post('retour/changer_statut/(:num)', 'BonRetourController::changerStatut/$1');
$routes->post('retour/lier_avoir/(:num)', 'BonRetourController::lierAvoir/$1');

// ------------------------------------------------------------
// Stock & Inventaire (StockService = SEULE porte d'écriture)
// ------------------------------------------------------------
$routes->get('inventaire', 'InventaireController::index');
$routes->get('inventaire/creer', 'InventaireController::creer');
$routes->post('inventaire/store', 'InventaireController::store');
$routes->get('inventaire/comptage/(:num)', 'InventaireController::comptage/$1');
$routes->post('inventaire/enregistrer_comptage', 'InventaireController::enregistrerComptage');
$routes->get('inventaire/rapprochement/(:num)', 'InventaireController::rapprochement/$1');
$routes->post('inventaire/approuver/(:num)', 'InventaireController::approuver/$1');
$routes->post('inventaire/ligne/valider', 'InventaireController::enregistrerComptage');

// Stock consultation
$routes->get('stock', 'StockController::index');
$routes->get('stock/article/(:num)', 'StockController::article/$1');
$routes->get('stock/mouvements/(:num)', 'StockController::mouvements/$1');
$routes->get('stock/alertes', 'StockController::alertes');

// ------------------------------------------------------------
// Factures fournisseurs (Rapprochement 3-voies BC + Réception + Facture)
// ------------------------------------------------------------
$routes->get('facture', 'FactureController::index');
$routes->get('facture/creer', 'FactureController::create');
$routes->get('facture/creer/(:num)', 'FactureController::create/$1');
$routes->post('facture/store', 'FactureController::store');
$routes->get('facture/lignes_bc/(:num)', 'FactureController::getLignesBC/$1');
$routes->get('facture/lignes/(:num)', 'FactureController::getLignesBC/$1');
$routes->get('facture/show/(:num)', 'FactureController::show/$1');
$routes->get('facture/controle/(:num)', 'FactureController::controle/$1');
$routes->post('facture/valider_bloquee/(:num)', 'FactureController::validerBloquee/$1');
$routes->post('facture/rejeter/(:num)', 'FactureController::rejeter/$1');
$routes->get('facture/paiement/(:num)', 'FactureController::paiement/$1');
$routes->post('facture/store_paiement/(:num)', 'FactureController::storePaiement/$1');
$routes->get('facture/avoir', 'FactureController::avoir');
$routes->get('facture/avoir/(:num)', 'FactureController::avoir/$1');
$routes->post('facture/store_avoir', 'FactureController::storeAvoir');

// ------------------------------------------------------------
// Paiements fournisseurs (Paiement + Affectation + Échéancier + Avoirs)
// ------------------------------------------------------------
$routes->get('paiement', 'PaiementController::index');
$routes->get('paiement/creer', 'PaiementController::creer');
$routes->post('paiement/store', 'PaiementController::store');
$routes->get('paiement/show/(:num)', 'PaiementController::show/$1');
$routes->get('paiement/affecter/(:num)', 'PaiementController::affecter/$1');
$routes->post('paiement/store_affectation/(:num)', 'PaiementController::storeAffectation/$1');

$routes->get('paiement/a_payer', 'PaiementController::aPayer');
$routes->get('paiement/echeancier', 'PaiementController::echeancier');
$routes->get('paiement/retards', 'PaiementController::retards');
$routes->get('paiement/situation', 'PaiementController::situation');

$routes->get('paiement/avoirs', 'PaiementController::avoirs');
$routes->get('paiement/avoir_show/(:num)', 'PaiementController::showAvoir/$1');
$routes->post('paiement/valider_avoir/(:num)', 'PaiementController::validerAvoir/$1');

// ------------------------------------------------------------
// Paiements fournisseurs v2 (Modèle refactorisé PaiementFournisseurModel)
// ------------------------------------------------------------
$routes->get('paiement_fournisseur', 'PaiementFournisseurController::index');
$routes->get('paiement_fournisseur/creer', 'PaiementFournisseurController::creer');
$routes->post('paiement_fournisseur/store', 'PaiementFournisseurController::store');
$routes->get('paiement_fournisseur/show/(:num)', 'PaiementFournisseurController::show/$1');

$routes->get('paiement_fournisseur/a_payer', 'PaiementFournisseurController::aPayer');
$routes->get('paiement_fournisseur/echeancier', 'PaiementFournisseurController::echeancier');
$routes->get('paiement_fournisseur/retards', 'PaiementFournisseurController::retards');
$routes->get('paiement_fournisseur/situation', 'PaiementFournisseurController::situation');

$routes->get('paiement_fournisseur/avoirs', 'PaiementFournisseurController::avoirs');
$routes->post('paiement_fournisseur/valider_avoir/(:num)', 'PaiementFournisseurController::validerAvoir/$1');
$routes->post('paiement_fournisseur/marquer_utilise/(:num)', 'PaiementFournisseurController::marquerUtilise/$1');

// ------------------------------------------------------------
// Cycle Ventes : Devis -> Commande -> Livraison -> Facture -> Encaissement
// ------------------------------------------------------------

// Clients
$routes->get('client', 'ClientController::index');
$routes->get('client/creer', 'ClientController::creer');
$routes->post('client/store', 'ClientController::store');
$routes->get('client/show/(:num)', 'ClientController::show/$1');
$routes->get('client/modifier/(:num)', 'ClientController::modifier/$1');
$routes->post('client/update/(:num)', 'ClientController::update/$1');

// Devis
$routes->get('devis', 'DevisController::index');
$routes->get('devis/creer', 'DevisController::creer');
$routes->post('devis/store', 'DevisController::store');
$routes->get('devis/show/(:num)', 'DevisController::show/$1');
$routes->post('devis/envoyer/(:num)', 'DevisController::envoyer/$1');
$routes->post('devis/accepter/(:num)', 'DevisController::accepter/$1');
$routes->post('devis/refuser/(:num)', 'DevisController::refuser/$1');

// Commande Client
$routes->get('commande_client', 'CommandeClientController::index');
$routes->get('commande_client/creer', 'CommandeClientController::creer');
$routes->get('commande_client/creer/(:num)', 'CommandeClientController::creer/$1');
$routes->post('commande_client/store', 'CommandeClientController::store');
$routes->get('commande_client/show/(:num)', 'CommandeClientController::show/$1');
$routes->post('commande_client/annuler/(:num)', 'CommandeClientController::annuler/$1');
$routes->get('commande_client/lignes_livraison/(:num)', 'CommandeClientController::getLignesPourLivraison/$1');
$routes->get('commande_client/lignes_facturation/(:num)', 'CommandeClientController::getLignesPourFacturation/$1');

// Livraison Client
$routes->get('livraison_client', 'LivraisonClientController::index');
$routes->get('livraison_client/creer/(:num)', 'LivraisonClientController::creer/$1');
$routes->post('livraison_client/store', 'LivraisonClientController::store');
$routes->get('livraison_client/show/(:num)', 'LivraisonClientController::show/$1');
$routes->post('livraison_client/changer_statut/(:num)', 'LivraisonClientController::changerStatut/$1');

// Facture Client
$routes->get('facture_client', 'FactureClientController::index');
$routes->get('facture_client/creer', 'FactureClientController::creer');
$routes->get('facture_client/creer/(:num)', 'FactureClientController::creer/$1');
$routes->post('facture_client/store', 'FactureClientController::store');
$routes->get('facture_client/show/(:num)', 'FactureClientController::show/$1');
$routes->get('facture_client/lignes_facturation/(:num)', 'FactureClientController::getLignesPourFacturation/$1');
$routes->get('facture_client/echeancier', 'FactureClientController::echeancier');
$routes->get('facture_client/a_encaisser', 'FactureClientController::aEncaisser');
$routes->get('facture_client/retards', 'FactureClientController::retards');

// Encaissement
$routes->get('encaissement', 'EncaissementController::index');
$routes->get('encaissement/creer', 'EncaissementController::creer');
$routes->get('encaissement/creer/(:num)', 'EncaissementController::creer/$1');
$routes->post('encaissement/store', 'EncaissementController::store');
$routes->get('encaissement/show/(:num)', 'EncaissementController::show/$1');
$routes->get('encaissement/situation', 'EncaissementController::situation');
$routes->get('facture_client/api/a_encaisser/(:num)', 'FactureClientController::getLignesPourFacturation/$1');

// ------------------------------------------------------------
// Dashboard par rôle & Permissions
// ------------------------------------------------------------
$routes->get('dashboard', 'DashboardRoleController::index');
$routes->get('dashboard/dg', 'DashboardRoleController::dashboardDG');
$routes->get('dashboard/finance', 'DashboardRoleController::dashboardFinance');
$routes->get('dashboard/acheteur', 'DashboardRoleController::dashboardAcheteur');
$routes->get('dashboard/magasinier', 'DashboardRoleController::dashboardMagasinier');
$routes->get('dashboard/commercial', 'DashboardRoleController::dashboardCommercial');
$routes->get('dashboard/manager', 'DashboardRoleController::dashboardManager');
$routes->get('dashboard/employe', 'DashboardRoleController::dashboardEmploye');
$routes->get('dashboard/export/(:segment)', 'DashboardRoleController::exportCsv/$1');

// Module 1 : référentiels complémentaires (fournisseurs, articles)
$routes->get('fournisseur', 'FournisseurController::index');
$routes->get('fournisseur/creer', 'FournisseurController::create');
$routes->post('fournisseur/store', 'FournisseurController::store');
$routes->get('fournisseur/modifier/(:num)', 'FournisseurController::edit/$1');
$routes->post('fournisseur/update/(:num)', 'FournisseurController::update/$1');
$routes->get('fournisseur/supprimer/(:num)', 'FournisseurController::delete/$1');

$routes->get('article', 'ArticleController::index');
$routes->get('article/creer', 'ArticleController::create');
$routes->post('article/store', 'ArticleController::store');
$routes->get('article/modifier/(:segment)', 'ArticleController::edit/$1');
$routes->post('article/update/(:segment)', 'ArticleController::update/$1');
$routes->get('article/supprimer/(:segment)', 'ArticleController::delete/$1');
$routes->get('article/detail/(:segment)', 'ArticleController::detail/$1');

// Module 5 : bons de commande
$routes->get('bon_commande', 'BonCommandeController::index');
$routes->get('bon_commande/(:num)', 'BonCommandeController::show/$1');
$routes->get('bon_commande/(:num)/pdf', 'BonCommandeController::pdf/$1');
$routes->post('bon_commande/(:num)/statut', 'BonCommandeController::updateStatut/$1');
$routes->post('bon_commande/(:num)/reception', 'BonCommandeController::creerReception/$1');

// Module 4 : proformas / comparatif fournisseurs
$routes->get('proforma', 'ProformaController::index');
$routes->get('proforma/comparatif/(:num)', 'ProformaController::comparatif/$1');
$routes->post('proforma/choisir/(:num)', 'ProformaController::choisir/$1');
$routes->get('proforma/approuver/(:num)', 'ProformaController::demarrerApprobation/$1');
$routes->get('proforma/(:num)', 'ProformaController::voirApprobation/$1');

// Module 6 : retours fournisseur
$routes->get('retour', 'BonRetourController::index');
$routes->get('retour/creer', 'BonRetourController::create');
$routes->get('retour/creer/(:num)', 'BonRetourController::createFromReclamation/$1');
$routes->post('retour/store', 'BonRetourController::store');
$routes->get('retour/(:num)', 'BonRetourController::show/$1');
$routes->post('retour/(:num)/avoir', 'BonRetourController::lierAvoir/$1');
$routes->post('retour/(:num)/statut', 'BonRetourController::changerStatut/$1');

// Alias rétro-compatibles (liens historiques du noyau ERP)
$routes->get('bon_commande/show/(:num)', 'BonCommandeController::show/$1');
$routes->get('bon_commande/pdf/(:num)', 'BonCommandeController::pdf/$1');
$routes->get('bon_commande/creer_reception/(:num)', 'BonCommandeController::creerReception/$1');
$routes->get('demande_achat/detail/(:num)', 'DemandeAchatController::detail/$1');
$routes->get('demande_achat/show/(:num)', 'DemandeAchatController::detail/$1');
$routes->post('facture_client/emettre/(:num)', 'FactureClientController::emettre/$1');
$routes->post('facture_client/annuler/(:num)', 'FactureClientController::annuler/$1');
$routes->get('reclamation/envoyer_email/(:num)', 'ReclamationController::envoyerEmail/$1');
