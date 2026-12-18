<?php

namespace Tests\Unit;

use App\Services\AchatWorkflowService;
use PHPUnit\Framework\TestCase;

class AchatWorkflowServiceTest extends TestCase
{
    public function testUneOffreMoinsChereGagneEnModeNormalQuandLEcartDepasseUnPourcent(): void
    {
        $offreA = ['montant_total' => 100 * 100, 'delai_livraison' => 2, 'delai_paiement' => 30];
        $offreB = ['montant_total' => 100 * 95, 'delai_livraison' => 10, 'delai_paiement' => 15];

        self::assertGreaterThan(0, AchatWorkflowService::comparerOffres($offreA, $offreB, false));
    }

    public function testLeDelaiLePlusCourtEstPrioritaireEnUrgence(): void
    {
        $offreA = ['montant_total' => 10000, 'delai_livraison' => 2, 'delai_paiement' => 30];
        $offreB = ['montant_total' => 9500, 'delai_livraison' => 10, 'delai_paiement' => 15];

        self::assertLessThan(0, AchatWorkflowService::comparerOffres($offreA, $offreB, true));
    }

    public function testLePaiementDepartageDesPrixDansLaMargeDUnPourcent(): void
    {
        $offreA = ['montant_total' => 10000, 'delai_livraison' => 5, 'delai_paiement' => 15];
        $offreB = ['montant_total' => 9950, 'delai_livraison' => 5, 'delai_paiement' => 30];

        self::assertGreaterThan(0, AchatWorkflowService::comparerOffres($offreA, $offreB, false));
    }

    public function testLeSeuilBloqueUneConsultationAvecMoinsDeTroisOffres(): void
    {
        self::assertTrue(AchatWorkflowService::consultationBloquee(100001, 100000, 2));
        self::assertFalse(AchatWorkflowService::consultationBloquee(100000, 100000, 2));
        self::assertFalse(AchatWorkflowService::consultationBloquee(100001, 100000, 3));
    }
}
