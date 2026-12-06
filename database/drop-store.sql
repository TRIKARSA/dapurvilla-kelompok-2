DROP FUNCTION reject_payment(bigint,bigint,text), confirm_order(bigint,bigint,bigint,bigint,bigint);
DROP FUNCTION refund_order(bigint,bigint,text), verify_payment(bigint,bigint), move_order(bigint,bigint,text,bigint), issue_document(orders,text,bigint);
DROP TRIGGER initial_event ON orders;
DROP FUNCTION order_created(), record_order_event(orders,bigint);
DROP TABLE documents, refunds, payments, notifications, order_history, orders, customer_addresses, users;
DROP FUNCTION keep_history();
