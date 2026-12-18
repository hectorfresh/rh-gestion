<?php

namespace App\Services;

use App\Models\AuditLogModel;

/**
 * Envoi d'emails applicatifs (réclamations, notifications…).
 *
 * L'envoi est « best effort » : si le serveur SMTP n'est pas configuré,
 * l'erreur est journalisée et renvoyée au contrôleur, sans bloquer le traitement.
 */
class MailService
{
    public function envoyer(string $destinataire, string $sujet, string $message, ?int $utilisateurId = null): array
    {
        if (! filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Adresse email du destinataire invalide ou absente.'];
        }

        try {
            $email = service('email');
            $email->clear(true);
            $email->setTo($destinataire);
            $email->setSubject($sujet);
            $email->setMessage($message);

            $ok = $email->send();
            $detail = $ok ? 'Email envoyé à ' . $destinataire : 'Échec de l\'envoi : ' . strip_tags($email->printDebugger(['headers']));
        } catch (\Throwable $e) {
            $ok = false;
            $detail = 'Envoi impossible (configuration email) : ' . $e->getMessage();
            log_message('error', 'MailService : ' . $e->getMessage());
        }

        // Journalise la tentative dans l'audit
        try {
            (new AuditLogModel())->insert([
                'utilisateur_id' => $utilisateurId,
                'action'         => $ok ? 'email.envoye' : 'email.echec',
                'entite'         => 'email',
                'entite_id'      => null,
                'details_json'   => json_encode(['destinataire' => $destinataire, 'sujet' => $sujet, 'detail' => $detail]),
                'ip'             => service('request')->getIPAddress(),
            ]);
        } catch (\Throwable $e) {
            // l'audit ne doit jamais faire échouer l'envoi
        }

        return ['ok' => $ok, 'message' => $detail];
    }
}
