<?php

$context = stream_context_create(['http' => ['timeout' => 3]]);
exit(@file_get_contents('http://127.0.0.1:8080/up', false, $context) === false ? 1 : 0);
