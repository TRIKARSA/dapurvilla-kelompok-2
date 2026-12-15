SELECT test_assert(
    (SELECT count(*) = 1 AND count(public_id) = 1 FROM orders WHERE id = 1),
    'existing order retains its internal ID and gets a public UUID'
);

INSERT INTO orders(user_id,item,quantity,fulfillment) VALUES (2,'Paket baru',1,'pickup');

SELECT test_assert(
    (SELECT count(DISTINCT public_id) = 2 FROM orders),
    'a new order gets a distinct UUID automatically'
);

SELECT test_assert(
    (SELECT count(*) = 3 FROM documents WHERE order_id = 1),
    'existing documents still point to the original order'
);
