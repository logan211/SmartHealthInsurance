<?php
// ============================================================
// includes/fraud.php – Rule-Based Fraud Detection Engine
// ============================================================
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';

class FraudEngine {

    /**
     * Compute fraud score for a claim (by numeric DB id) and persist it.
     */
    public static function evaluate(int $claimId): array {
        $pdo  = db();
        $stmt = $pdo->prepare("SELECT c.*, p.id AS ph_id FROM claims c JOIN policyholders p ON p.id = c.policyholder_id WHERE c.id = ?");
        $stmt->execute([$claimId]);
        $claim = $stmt->fetch();

        if (!$claim) return ['score' => 0, 'risk_level' => 'low'];

        $score       = 0;
        $amountFlag  = 0;
        $freqFlag    = 0;
        $docsFlag    = 0;
        $dupFlag     = 0;
        $notes       = [];

        // ── Rule 1: High claim amount ─────────────────────────
        if ((float)$claim['claim_amount'] > HIGH_CLAIM_THRESHOLD) {
            $score     += 30;
            $amountFlag = 1;
            $notes[]    = 'Claim amount exceeds threshold (PKR ' . number_format(HIGH_CLAIM_THRESHOLD) . ').';
        }

        // ── Rule 2: Multiple claims in 30 days ────────────────
        $freqStmt = $pdo->prepare("
            SELECT COUNT(*) FROM claims
            WHERE policyholder_id = ?
              AND id != ?
              AND submission_date BETWEEN DATE_SUB(?, INTERVAL 30 DAY) AND ?
        ");
        $freqStmt->execute([$claim['policyholder_id'], $claimId, $claim['submission_date'], $claim['submission_date']]);
        $freq = (int)$freqStmt->fetchColumn();
        if ($freq >= 1) {
            $score   += 25;
            $freqFlag = 1;
            $notes[]  = "Found {$freq} other claim(s) within 30 days from same policyholder.";
        }

        // ── Rule 3: Missing documents ─────────────────────────
        $docStmt = $pdo->prepare("SELECT COUNT(*) FROM claim_documents WHERE claim_id = ?");
        $docStmt->execute([$claimId]);
        if ((int)$docStmt->fetchColumn() === 0) {
            $score   += 20;
            $docsFlag = 1;
            $notes[]  = 'No supporting documents uploaded.';
        }

        // ── Rule 4: Duplicate diagnosis code ─────────────────
        if (!empty($claim['diagnosis_code'])) {
            $dupStmt = $pdo->prepare("
                SELECT COUNT(*) FROM claims
                WHERE policyholder_id = ?
                  AND diagnosis_code  = ?
                  AND id != ?
                  AND YEAR(submission_date) = YEAR(?)
            ");
            $dupStmt->execute([$claim['policyholder_id'], $claim['diagnosis_code'], $claimId, $claim['submission_date']]);
            $dups = (int)$dupStmt->fetchColumn();
            if ($dups > 0) {
                $score  += 25;
                $dupFlag = 1;
                $notes[] = "Duplicate diagnosis code ({$claim['diagnosis_code']}) found {$dups} time(s) this year.";
            }
        }

        // ── Cap at 100 ────────────────────────────────────────
        $score = min(100, $score);

        // ── Risk level ────────────────────────────────────────
        $risk = 'low';
        if ($score > 60)      $risk = 'high';
        elseif ($score > 30)  $risk = 'medium';

        // ── Persist (upsert) ──────────────────────────────────
        $pdo->prepare("
            INSERT INTO fraud_scores
                (claim_id, score, risk_level, score_amount_flag, score_frequency_flag, score_missing_docs_flag, score_duplicate_flag, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                score                  = VALUES(score),
                risk_level             = VALUES(risk_level),
                score_amount_flag      = VALUES(score_amount_flag),
                score_frequency_flag   = VALUES(score_frequency_flag),
                score_missing_docs_flag= VALUES(score_missing_docs_flag),
                score_duplicate_flag   = VALUES(score_duplicate_flag),
                notes                  = VALUES(notes),
                computed_at            = NOW()
        ")->execute([$claimId, $score, $risk, $amountFlag, $freqFlag, $docsFlag, $dupFlag, implode(' | ', $notes)]);

        return [
            'score'      => $score,
            'risk_level' => $risk,
            'flags'      => ['amount'=>$amountFlag,'freq'=>$freqFlag,'docs'=>$docsFlag,'dup'=>$dupFlag],
            'notes'      => implode(' | ', $notes),
        ];
    }
}
