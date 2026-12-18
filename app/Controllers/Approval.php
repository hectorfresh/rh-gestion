<?php

namespace App\Controllers;

use App\Services\ApprovalService;

/**
 * Contrôleur mince autour de ApprovalService (circuit d'approbation générique).
 */
class Approval extends BaseController
{
    private function service(): ApprovalService
    {
        return new ApprovalService();
    }

    public function etapesEnCours()
    {
        $user = $this->utilisateur();
        if (! $user) {
            return redirect()->to('/login');
        }

        $documentType = (string) ($this->request->getGet('document_type') ?? 'demande_achat');
        $documentId   = (int) ($this->request->getGet('document_id') ?? 0);

        $etapes = $this->service()->obtenirEtapesEnCours($documentType, $documentId, (int) $user['id']);

        return $this->vue('approval/etapes', [
            'titre'         => 'Étapes d\'approbation',
            'active'        => 'approuval',
            'etapes'        => $etapes,
            'document_type' => $documentType,
            'document_id'   => $documentId,
        ]);
    }

    public function enregistrerDecision()
    {
        $user = $this->utilisateur();
        if (! $user) {
            return redirect()->to('/login');
        }

        $documentType = (string) $this->request->getPost('document_type');
        $documentId   = (int) $this->request->getPost('document_id');
        $decision     = (string) $this->request->getPost('decision');
        $commentaire  = (string) ($this->request->getPost('commentaire') ?? '');

        $resultat = $this->service()->enregistrerDecision(
            $documentType,
            $documentId,
            (int) $user['id'],
            $decision,
            $commentaire
        );

        $message = $resultat['message'] ?? ($resultat['ok'] ?? false ? 'Décision enregistrée.' : 'Décision refusée.');

        return redirect()->back()->with(($resultat['ok'] ?? false) ? 'success' : 'error', $message);
    }

    public function obtenirStatutGlobal($id = null)
    {
        $id = (int) $id;
        $statut = $this->service()->obtenirStatutGlobal('demande_achat', $id);

        return $this->response->setJSON($statut);
    }
}
