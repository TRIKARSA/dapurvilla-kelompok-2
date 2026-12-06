CREATE FUNCTION test_assert(ok boolean, msg text) RETURNS void LANGUAGE plpgsql AS $$
BEGIN
    IF ok IS DISTINCT FROM true THEN RAISE EXCEPTION 'Test failed: %',msg; END IF;
END $$;

CREATE FUNCTION expect_rejection(command text) RETURNS void LANGUAGE plpgsql AS $$
BEGIN
    BEGIN EXECUTE command;
    EXCEPTION WHEN raise_exception THEN RETURN;
    END;
    RAISE EXCEPTION 'Expected rejection: %',command;
END $$;

INSERT INTO users(name,email,password,is_admin) VALUES ('Admin','a@example.test','x',true),('Buyer','b@example.test','x',false),('Other','c@example.test','x',false);
INSERT INTO orders(user_id,item,quantity,fulfillment,address) VALUES (2,'Paket A',2,'delivery','Alamat A'),(2,'Paket B',1,'pickup',NULL),(2,'Paket C',1,'pickup',NULL);

SELECT expect_rejection('SELECT move_order(1,2,''confirmed'',100)'),
       expect_rejection('SELECT move_order(1,1,''confirmed'')'),
       expect_rejection('SELECT move_order(1,1,''processing'')');

SELECT move_order(1,1,'confirmed',100);
SELECT test_assert((SELECT count(*)=1 AND min(kind)='invoice' FROM documents),'invoice on final price');
INSERT INTO payments(order_id,amount,reference,method) VALUES (1,50,'REF-A','Transfer'),(1,150,'REF-B','Tunai'),(1,190,'REF-C','Transfer');
SELECT expect_rejection('SELECT verify_payment(1,2)');
SELECT test_assert((SELECT count(*)=1 FROM documents),'no receipt before verification');
SELECT verify_payment(1,1);
SELECT verify_payment(1,1);
SELECT test_assert((SELECT payment_status='partially_paid' AND status='confirmed' FROM orders WHERE id=1),'partial independently'),
       test_assert((SELECT count(*)=2 FROM documents),'retry creates nothing');
SELECT expect_rejection('SELECT verify_payment(3,1)');
SELECT test_assert((SELECT verified_at IS NULL FROM payments WHERE id=3),'overpayment rolls back');
UPDATE users SET name='Updated buyer' WHERE id=2;
SELECT verify_payment(2,1);
SELECT test_assert((SELECT count(*)=4 FROM documents WHERE order_id=1),'two individual receipts and one settlement'),
       test_assert((SELECT snapshot->>'balance'='150' AND snapshot->'customer'->>'name'='Buyer' AND snapshot->'payments'->0->>'reference'='REF-A' FROM documents WHERE payment_id=1),'old receipt remains historically accurate'),
       test_assert((SELECT snapshot->>'balance'='0' AND jsonb_array_length(snapshot->'payments')=2 FROM documents WHERE kind='paid_receipt'),'settlement snapshot'),
       test_assert((SELECT payment_status='paid' AND status='confirmed' FROM orders WHERE id=1),'paid before production');
SELECT move_order(1,1,'processing');
SELECT move_order(1,1,'ready');
SELECT expect_rejection('SELECT move_order(1,2,''received'')');
SELECT move_order(1,1,'shipped');
SELECT move_order(1,1,'delivered');
SELECT expect_rejection('SELECT move_order(1,3,''received'')'),expect_rejection('SELECT move_order(1,1,''received'')');
SELECT move_order(1,2,'received');
SELECT move_order(1,1,'completed');
SELECT test_assert((SELECT array_agg(status ORDER BY id)=ARRAY['pending','confirmed','processing','ready','shipped','delivered','received','completed'] FROM order_history WHERE order_id=1),'delivery timeline'),
       test_assert((SELECT count(*)=8 FROM notifications n JOIN order_history h ON n.created_at=h.occurred_at AND n.data->>'status'=h.status WHERE h.order_id=1 AND n.notifiable_id=2 AND n.data->>'order_id'='1'),'persisted event notifications');
SELECT move_order(2,1,'confirmed',85);
SELECT move_order(2,1,'processing');
SELECT move_order(2,1,'ready');
SELECT expect_rejection('SELECT move_order(2,1,''shipped'')'),expect_rejection('SELECT move_order(2,1,''delivered'')');
SELECT move_order(2,2,'received');
SELECT move_order(2,1,'completed');
SELECT test_assert((SELECT payment_status='unpaid' FROM orders WHERE id=2),'unpaid completion');
INSERT INTO payments(order_id,amount,reference,method) VALUES (2,85,'AFTER','Tunai');
SELECT verify_payment(4,1);
SELECT test_assert((SELECT count(*)=3 FROM documents WHERE order_id=2),'settlement after completion');
SELECT refund_order(2,1,'RETURN-2');
SELECT test_assert((SELECT amount=85 FROM refunds WHERE order_id=2),'refund ledger'),
       test_assert((SELECT payment_status='refunded' AND status='completed' FROM orders WHERE id=2),'independent refund'),
       test_assert((SELECT snapshot->>'paid'='85' FROM documents WHERE order_id=2 AND kind='paid_receipt'),'refund preserves settled snapshot');
SELECT move_order(3,1,'cancelled');
SELECT expect_rejection('SELECT move_order(3,1,''confirmed'',20)'),expect_rejection('DELETE FROM documents WHERE payment_id=1'),
       expect_rejection('DELETE FROM order_history WHERE order_id=1'),expect_rejection('UPDATE payments SET amount=1 WHERE id=1');

SELECT 'dapurvilla_checks_complete' AS result;
