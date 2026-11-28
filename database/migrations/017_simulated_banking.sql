-- Migration 017: simulated banking; apply once with ALL financial writers gated.
-- DDL implicitly commits. Stop on any error; inspect partial state before recovery.
CREATE TABLE banking_transactions (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id INT UNSIGNED NOT NULL,
 public_reference VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 kind ENUM('top_up','withdrawal') NOT NULL,
 request_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 request_fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 amount DECIMAL(10,2) NOT NULL,
 currency CHAR(3) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'MYR',
 bank_code VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 bank_name_snapshot VARCHAR(100) NOT NULL,
 account_mask VARCHAR(32) NOT NULL,
 account_fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 status ENUM('pending','succeeded','failed','cancelled','expired') NOT NULL DEFAULT 'pending',
 failure_code VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 expires_at DATETIME NOT NULL,
 completed_at DATETIME NULL,
 receipt_version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 PRIMARY KEY(id), UNIQUE KEY uq_bank_public(public_reference),
 UNIQUE KEY uq_bank_request(user_id,kind,request_key), UNIQUE KEY uq_bank_owner(id,user_id),
 KEY ix_bank_history(user_id,created_at,id), KEY ix_bank_expiry(status,expires_at,id),
 CONSTRAINT fk_bank_user FOREIGN KEY(user_id) REFERENCES users(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
 CONSTRAINT ck_bank_amount CHECK(amount>0 AND currency='MYR'),
 CONSTRAINT ck_bank_expiry CHECK(expires_at>created_at),
 CONSTRAINT ck_bank_terminal CHECK((status='pending' AND completed_at IS NULL AND failure_code IS NULL)
 OR (status='succeeded' AND completed_at IS NOT NULL AND failure_code IS NULL)
 OR (status IN ('failed','cancelled','expired') AND completed_at IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE wallet_entries
 ADD COLUMN bank_transaction_id INT UNSIGNED NULL DEFAULT NULL,
 ADD UNIQUE KEY uq_wallet_bank(bank_transaction_id),
 ADD KEY ix_wallet_bank_owner(bank_transaction_id,wallet_user_id),
 ADD CONSTRAINT fk_wallet_bank_owner FOREIGN KEY(bank_transaction_id,wallet_user_id)
 REFERENCES banking_transactions(id,user_id) ON UPDATE RESTRICT ON DELETE RESTRICT,
 MODIFY COLUMN entry_type ENUM('demo_credit','escrow_fund','escrow_release','escrow_refund','milestone_release','bank_top_up','bank_withdrawal') NOT NULL,
 MODIFY COLUMN source ENUM('demo_seed','client_funding','client_approval','mutual_cancellation','admin_decision','milestone_approval','simulated_banking') NOT NULL,
 DROP CONSTRAINT ck_wallet_entry_semantics,
 ADD CONSTRAINT ck_wallet_entry_semantics CHECK (
 (bank_transaction_id IS NULL AND (
 (entry_type='demo_credit' AND escrow_id IS NULL AND amount_delta>0 AND source='demo_seed' AND disbursement_id IS NULL)
 OR (entry_type='escrow_fund' AND escrow_id IS NOT NULL AND amount_delta<0 AND source='client_funding' AND disbursement_id IS NULL)
 OR (entry_type='escrow_release' AND escrow_id IS NOT NULL AND amount_delta>0 AND source IN ('client_approval','admin_decision'))
 OR (entry_type='escrow_refund' AND escrow_id IS NOT NULL AND amount_delta>0 AND source IN ('mutual_cancellation','admin_decision'))
 OR (entry_type='milestone_release' AND escrow_id IS NOT NULL AND amount_delta>0 AND source='milestone_approval' AND disbursement_id IS NOT NULL)))
 OR (bank_transaction_id IS NOT NULL AND escrow_id IS NULL AND disbursement_id IS NULL AND source='simulated_banking'
 AND actor_id=wallet_user_id AND ((entry_type='bank_top_up' AND amount_delta>0) OR (entry_type='bank_withdrawal' AND amount_delta<0))));
DELIMITER $$
CREATE TRIGGER trg_bank_initial BEFORE INSERT ON banking_transactions FOR EACH ROW
BEGIN
 IF NEW.status<>'pending' OR NEW.completed_at IS NOT NULL OR NEW.failure_code IS NOT NULL THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bank intent must start pending'; END IF;
END$$
CREATE TRIGGER trg_bank_transition BEFORE UPDATE ON banking_transactions FOR EACH ROW
BEGIN
 DECLARE matches_count INT DEFAULT 0;
 IF OLD.status<>'pending' OR NEW.status='pending'
 OR NOT (NEW.id <=> OLD.id) OR NOT (NEW.user_id <=> OLD.user_id)
 OR NOT (NEW.public_reference <=> OLD.public_reference) OR NOT (NEW.kind <=> OLD.kind)
 OR NOT (NEW.request_key <=> OLD.request_key) OR NOT (NEW.request_fingerprint <=> OLD.request_fingerprint)
 OR NOT (NEW.amount <=> OLD.amount) OR NOT (NEW.currency <=> OLD.currency)
 OR NOT (BINARY NEW.bank_code <=> BINARY OLD.bank_code) OR NOT (BINARY NEW.bank_name_snapshot <=> BINARY OLD.bank_name_snapshot)
 OR NOT (BINARY NEW.account_mask <=> BINARY OLD.account_mask) OR NOT (NEW.account_fingerprint <=> OLD.account_fingerprint)
 OR NOT (NEW.created_at <=> OLD.created_at) OR NOT (NEW.expires_at <=> OLD.expires_at)
 OR NOT (NEW.receipt_version <=> OLD.receipt_version) THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bank request and terminal state are immutable'; END IF;
 SELECT COUNT(*) INTO matches_count FROM wallet_entries WHERE bank_transaction_id=OLD.id;
 IF NEW.status='succeeded' THEN
 SELECT COUNT(*) INTO matches_count FROM wallet_entries WHERE bank_transaction_id=OLD.id
 AND wallet_user_id=OLD.user_id AND actor_id=OLD.user_id AND source='simulated_banking'
 AND BINARY operation_key=BINARY CONCAT('bank:',OLD.public_reference)
 AND ((OLD.kind='top_up' AND entry_type='bank_top_up' AND amount_delta=OLD.amount)
 OR (OLD.kind='withdrawal' AND entry_type='bank_withdrawal' AND amount_delta=-OLD.amount));
 IF matches_count<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bank success requires matching ledger'; END IF;
 ELSEIF matches_count<>0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Unsuccessful bank intent cannot have ledger'; END IF;
END$$
CREATE TRIGGER trg_bank_no_delete BEFORE DELETE ON banking_transactions FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bank history cannot be deleted'$$
DELIMITER ;
