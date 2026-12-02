-- Additive migration; back up the target database and apply once before deploying.
SET NAMES utf8mb4;
ALTER TABLE sd_dealer ADD dealer_number VARCHAR(100) NULL;
-- Only import an unambiguous number from already approved requests.
UPDATE sd_dealer d JOIN (
 SELECT m.dealer_id,MIN(r.dealer_number) AS dealer_number
 FROM sd_dealer_access_requests r JOIN sd_dealer_memberships m ON m.id=r.membership_id
 WHERE r.status='approved' AND r.dealer_number IS NOT NULL AND r.dealer_number<>''
 GROUP BY m.dealer_id HAVING COUNT(DISTINCT r.dealer_number)=1
) n ON n.dealer_id=d.id
SET d.dealer_number=n.dealer_number
WHERE (d.source_system IS NULL OR d.source_system<>'smartdock-internal') AND d.dealer_number IS NULL;
