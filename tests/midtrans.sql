INSERT INTO users(name,email,password,is_admin) VALUES
('Admin','midtrans-admin@example.test','test',true),
('Pembeli','midtrans-buyer@example.test','test',false);

INSERT INTO orders(user_id,item,quantity,fulfillment) VALUES (2,'Paket rapat',2,'pickup');

SELECT confirm_order(1,1,20000);

INSERT INTO payments(order_id,amount,reference,method,gateway_status)
VALUES (1,40000,'DV-SANDBOX-TEST','Midtrans Sandbox','pending');

INSERT INTO payments(order_id,amount,reference,method)
VALUES (1,40000,'MANUAL-TEST','Transfer');

SELECT expect_rejection('SELECT verify_payment(2,1)'),
    expect_rejection('SELECT verify_payment(1,1)'),
    expect_rejection('SELECT verify_payment(1,NULL)'),
    expect_rejection('SELECT move_order(1,1,''cancelled'')');

UPDATE payments SET gateway_transaction_id='sandbox-payment-test' WHERE id=1;

SELECT verify_payment(1,NULL);

SELECT verify_payment(1,NULL);

SELECT test_assert((SELECT payment_status='paid' AND status='confirmed' FROM orders WHERE id=1), 'Midtrans settles without advancing fulfillment'),
    test_assert((SELECT gateway_status='settled' AND verified_at IS NOT NULL AND verified_by IS NULL FROM payments WHERE id=1), 'Midtrans has no administrator verifier'),
    test_assert((SELECT count(*)=2 FROM documents WHERE order_id=1 AND kind IN ('payment_receipt','paid_receipt')), 'Midtrans generates both receipts once'),
    test_assert((SELECT snapshot->'payments'->0->>'verified_by'='Midtrans Sandbox' FROM documents WHERE kind='paid_receipt' AND order_id=1), 'receipt attributes verification to Midtrans');
