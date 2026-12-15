ALTER TABLE payments ADD COLUMN gateway_status text CHECK (gateway_status IN ('pending','settled','closed')),
    ADD COLUMN gateway_url text, ADD COLUMN gateway_transaction_id text UNIQUE;
ALTER TABLE payments DROP CONSTRAINT payments_check;
ALTER TABLE payments ADD CONSTRAINT payments_verification_actor CHECK (
    CASE
        WHEN gateway_status IS NULL THEN (verified_at IS NULL) = (verified_by IS NULL)
        WHEN gateway_status='settled' THEN verified_at IS NOT NULL AND verified_by IS NULL
        ELSE verified_at IS NULL AND verified_by IS NULL
    END
);
CREATE UNIQUE INDEX payments_one_pending_gateway ON payments(order_id) WHERE gateway_status='pending';

CREATE OR REPLACE FUNCTION issue_document(o orders, doc_kind text, payment bigint DEFAULT NULL) RETURNS void LANGUAGE plpgsql AS $$
DECLARE transactions jsonb; paid bigint; customer jsonb;
BEGIN
    SELECT coalesce(jsonb_agg(jsonb_build_object('id',p.id,'amount',p.amount,'method',p.method,'reference',p.reference,
        'recorded_at',p.created_at,'verified_at',p.verified_at,'verified_by',CASE WHEN p.gateway_status IS NULL THEN u.name ELSE 'Midtrans Sandbox' END) ORDER BY p.id),'[]'), coalesce(sum(p.amount),0)
        INTO transactions,paid FROM payments p LEFT JOIN users u ON u.id=p.verified_by WHERE p.order_id=o.id AND p.verified_at IS NOT NULL;
    SELECT jsonb_build_object('name',name,'email',email,'phone',phone) INTO STRICT customer FROM users WHERE id=o.user_id;
    INSERT INTO documents(order_id,kind,payment_id,snapshot) VALUES(o.id,doc_kind,payment,jsonb_build_object(
        'seller','Dapurvilla','currency','IDR','customer',customer,'item',o.item,'quantity',o.quantity,'unit_price',o.unit_price,
        'address',o.address,'recipient_name',o.delivery_recipient_name,'recipient_phone',o.delivery_phone,
        'delivery_instructions',o.delivery_instructions,'delivery_maps_url',o.delivery_maps_url,
        'fulfillment',o.fulfillment,'scheduled_at',o.scheduled_at,'customer_notes',o.customer_notes,
        'delivery_fee',o.delivery_fee,'discount',o.discount,'total',o.total,'paid',paid,'balance',o.total-paid,'payments',transactions));
END $$;

CREATE OR REPLACE FUNCTION verify_payment(payment_key bigint, actor bigint) RETURNS void LANGUAGE plpgsql AS $$
DECLARE o orders; p payments; paid bigint;
BEGIN
    IF actor IS NOT NULL AND NOT EXISTS (SELECT FROM users WHERE id=actor AND is_admin) THEN RAISE EXCEPTION 'Verifikasi memerlukan admin'; END IF;
    SELECT orders.* INTO STRICT o FROM orders JOIN payments ON payments.order_id=orders.id WHERE payments.id=payment_key FOR UPDATE OF orders;
    SELECT * INTO STRICT p FROM payments WHERE id=payment_key FOR UPDATE;
    IF p.verified_at IS NOT NULL THEN RETURN; END IF;
    IF actor IS NULL THEN
        IF p.gateway_status IS DISTINCT FROM 'pending' OR p.gateway_transaction_id IS NULL THEN
            RAISE EXCEPTION 'Pembayaran Midtrans belum dikonfirmasi';
        END IF;
    ELSIF p.gateway_status IS NOT NULL OR EXISTS (
        SELECT FROM payments WHERE order_id=o.id AND gateway_status='pending'
    ) THEN
        RAISE EXCEPTION 'Selesaikan pembayaran Midtrans sebelum memverifikasi transfer manual';
    END IF;
    IF p.rejection_reason IS NOT NULL THEN RAISE EXCEPTION 'Pembayaran yang ditolak tidak dapat diverifikasi'; END IF;
    SELECT coalesce(sum(amount),0) INTO paid FROM payments WHERE order_id=o.id AND verified_at IS NOT NULL;
    IF o.total IS NULL OR o.payment_status='refunded' OR p.amount > o.total-paid THEN
        RAISE EXCEPTION 'Pembayaran melebihi saldo atau tagihan tidak tersedia';
    END IF;
    UPDATE payments SET verified_at=clock_timestamp(),verified_by=actor,
        gateway_status=CASE WHEN actor IS NULL THEN 'settled' ELSE NULL END WHERE id=p.id;
    UPDATE orders SET payment_status=CASE WHEN paid+p.amount=o.total THEN 'paid' ELSE 'partially_paid' END WHERE id=o.id;
    PERFORM issue_document(o,'payment_receipt',p.id);
    IF paid+p.amount=o.total THEN PERFORM issue_document(o,'paid_receipt'); END IF;
    INSERT INTO notifications(type,notifiable_type,notifiable_id,data,created_at,updated_at)
    VALUES ('payment_verified','App\Models\User',o.user_id,jsonb_build_object('order_id',o.id,'payment_id',p.id),clock_timestamp(),clock_timestamp());
END $$;

CREATE OR REPLACE FUNCTION reject_payment(payment_key bigint, actor bigint, reason text) RETURNS void LANGUAGE plpgsql AS $$
DECLARE p payments; o orders;
BEGIN
    IF NOT EXISTS (SELECT FROM users WHERE id=actor AND is_admin) THEN RAISE EXCEPTION 'Penolakan memerlukan admin'; END IF;
    SELECT * INTO STRICT p FROM payments WHERE id=payment_key FOR UPDATE;
    IF p.gateway_status IS NOT NULL OR p.verified_at IS NOT NULL OR p.rejection_reason IS NOT NULL THEN RAISE EXCEPTION 'Pembayaran sudah diproses'; END IF;
    UPDATE payments SET rejection_reason=reason WHERE id=p.id;
    SELECT * INTO STRICT o FROM orders WHERE id=p.order_id;
    INSERT INTO notifications(type,notifiable_type,notifiable_id,data,created_at,updated_at)
    VALUES ('payment_rejected','App\Models\User',o.user_id,jsonb_build_object('order_id',o.id,'payment_id',p.id,'reason',reason),clock_timestamp(),clock_timestamp());
END $$;
CREATE FUNCTION guard_pending_gateway() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF EXISTS (SELECT FROM payments WHERE order_id=OLD.id AND gateway_status='pending') THEN
        RAISE EXCEPTION 'Pembayaran Midtrans masih menunggu konfirmasi';
    END IF;
    RETURN NEW;
END $$;
CREATE TRIGGER pending_gateway_order_guard BEFORE UPDATE ON orders FOR EACH ROW
WHEN ((NEW.status='cancelled' AND OLD.status IS DISTINCT FROM NEW.status)
    OR (NEW.payment_status='refunded' AND OLD.payment_status IS DISTINCT FROM NEW.payment_status))
EXECUTE FUNCTION guard_pending_gateway();
